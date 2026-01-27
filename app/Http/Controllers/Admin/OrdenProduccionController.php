<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrdenProduccion;
use App\Models\OrdenProduccionDetalle;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\Almacene;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class OrdenProduccionController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = OrdenProduccion::with('responsable')->select('orden_produccion.*');

            return DataTables::of($query)
                ->addColumn('responsable_nombre', function ($orden) {
                    return $orden->responsable ? $orden->responsable->name : '-';
                })
                ->editColumn('estado', function($orden){
                    $badges = [
                        'PENDIENTE' => 'warning',
                        'EN_PROCESO' => 'info',
                        'FINALIZADO' => 'success',
                        'ANULADO' => 'danger'
                    ];
                    $color = $badges[$orden->estado] ?? 'secondary';
                    return "<span class='badge badge-$color'>{$orden->estado}</span>";
                })
                ->addColumn('acciones', function ($orden) {
                    $btn = '<a href="'.route('admin.produccion.show', $orden->id).'" class="btn btn-sm btn-info mr-1"><i class="fas fa-eye"></i></a>';
                    return $btn;
                })
                ->rawColumns(['estado', 'acciones'])
                ->make(true);
        }

        return view('admin.produccion.index');
    }

    public function create()
    {
        // Solo productos QUE TENGAN RECETA
        // Optimización: Filtrar con whereHas('receta')
        $productos = Producto::has('receta')->active()->get();
        return view('admin.produccion.create', compact('productos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,prod_id',
            'detalles.*.cantidad' => 'required|numeric|min:0.01'
        ]);

        DB::beginTransaction();
        try {
            $orden = OrdenProduccion::create([
                'fecha' => $request->fecha,
                'fecha_entrega' => $request->fecha_entrega,
                'responsable_id' => Auth::id(),
                'estado' => 'PENDIENTE',
                'observaciones' => $request->observaciones
            ]);

            foreach ($request->detalles as $detalle) {
                // Buscar receta activa del producto
                $receta = Receta::where('producto_id', $detalle['producto_id'])->where('activa', 1)->first();
                
                OrdenProduccionDetalle::create([
                    'orden_id' => $orden->id,
                    'producto_id' => $detalle['producto_id'],
                    'receta_id' => $receta ? $receta->id : null,
                    'cantidad_programada' => $detalle['cantidad'],
                    'cantidad_producida' => 0 // Aún no se produce
                ]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Orden de Producción creada']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $orden = OrdenProduccion::with(['detalles.producto', 'detalles.receta', 'responsable'])->findOrFail($id);
        return view('admin.produccion.show', compact('orden'));
    }

    public function producir(Request $request)
    {
        $ordenId = $request->orden_id;
        $orden = OrdenProduccion::findOrFail($ordenId);

        if ($orden->estado === 'FINALIZADO') {
            return response()->json(['success' => false, 'message' => 'Orden ya finalizada'], 400);
        }

        DB::beginTransaction();
        try {
            // Asumimos Almacen Principal por Defecto para Insumos y Producto Final
            $almacenId = Almacene::first()->alm_id;

            foreach ($orden->detalles as $detalle) {
                $cantidadOrden = $detalle->cantidad_programada; 
                $receta = $detalle->receta;

                if (!$receta) {
                    throw new \Exception("El producto {$detalle->producto->prod_nombre} no tiene receta activa vinculada en esta orden.");
                }

                // 1. Calcular FACTOR de la orden respecto a la receta
                // Si la receta es para 100 panes y pedimos 200, el factor es 2.
                $factorProduccion = $cantidadOrden / $receta->cantidad_base;

                // 2. Consumir Insumos
                $costoTotalInsumos = 0;
                
                foreach ($receta->detalles as $recetaDetalle) {
                     $cantidadInsumoReceta = $recetaDetalle->cantidad * $factorProduccion;
                     
                     // Convertir a unidad base del insumo para descontar stock
                     $unidadInsumoReceta = ProductoUnidad::find($recetaDetalle->unidad_id);
                     $factorInsumo = $unidadInsumoReceta ? $unidadInsumoReceta->factor_conversion : 1;
                     $cantidadInsumoBase = $cantidadInsumoReceta * $factorInsumo;

                     $insumoId = $recetaDetalle->insumo_id;
                     
                     $stockInsumo = ProductoAlmacen::findOrCreateByCompositeKey($insumoId, $almacenId);
                     $nuevoSaldoInsumo = $stockInsumo->saldo - $cantidadInsumoBase;
                     
                     ProductoAlmacen::actualizarSaldo($insumoId, $almacenId, $nuevoSaldoInsumo);

                     // Calcular Costo Insumo (Promedio en unidad base)
                     $unidadBaseInsumo = ProductoUnidad::where('prod_id', $insumoId)
                         ->where(function($q) { $q->where('factor_conversion', 1)->orWhere('factor_conversion', 0); })
                         ->first();
                     
                     $costoUnitarioInsumo = $unidadBaseInsumo ? $unidadBaseInsumo->costo : 0;
                     $costoTotalInsumos += ($cantidadInsumoBase * $costoUnitarioInsumo);
                }

                // 3. Ingresar Producto Final
                // IMPORTANTE: Considerar el factor de la unidad de la RECETA
                $unidadFinalReceta = ProductoUnidad::find($receta->unidad_id);
                $factorFinal = $unidadFinalReceta ? $unidadFinalReceta->factor_conversion : 1;
                
                // Cantidad Producida en Unidades Base (Ej: 1 Caja * 12 = 12 Unidades)
                $cantidadProducidaBase = $cantidadOrden * $factorFinal;

                $stockFinalObj = ProductoAlmacen::findOrCreateByCompositeKey($detalle->producto_id, $almacenId);
                $stockActualFinalBase = $stockFinalObj->saldo;
                
                // Calculo Costo UNITARIO de Producción (POR UNIDAD BASE)
                // Costo Total Insumos / Cantidad Base Producida
                $costoProduccionBase = ($cantidadProducidaBase > 0) ? ($costoTotalInsumos / $cantidadProducidaBase) : 0;
                
                // Actualizar Costo Promedio Ponderado del Producto Final
                $unidadBaseFinal = ProductoUnidad::where('prod_id', $detalle->producto_id)
                    ->where(function($q) { $q->where('factor_conversion', 1)->orWhere('factor_conversion', 0); })
                    ->first();
                
                $costoActualFinalBase = $unidadBaseFinal ? $unidadBaseFinal->costo : 0;
                $valorActualTotal = $stockActualFinalBase * $costoActualFinalBase;
                $valorNuevoTotal = $costoTotalInsumos;
                
                $nuevoStockTotalBase = $stockActualFinalBase + $cantidadProducidaBase;
                
                if ($nuevoStockTotalBase > 0) {
                    $nuevoCostoPromedioBase = ($valorActualTotal + $valorNuevoTotal) / $nuevoStockTotalBase;
                } else {
                    $nuevoCostoPromedioBase = $costoProduccionBase;
                }
                
                // Actualizar Stock de Producto Final
                ProductoAlmacen::actualizarSaldo($detalle->producto_id, $almacenId, $nuevoStockTotalBase);
                
                // Actualizar Costo en todas las unidades del Producto Final
                $todasUnidadesFinal = ProductoUnidad::where('prod_id', $detalle->producto_id)->get();
                foreach($todasUnidadesFinal as $u) {
                    $u->costo = $nuevoCostoPromedioBase * ($u->factor_conversion ?: 1);
                    $u->save();
                }

                // 4. Update Detalle de la Orden
                $detalle->update([
                    'cantidad_producida' => $cantidadOrden,
                    'costo_unitario' => $costoProduccionBase * $factorFinal // Guardamos el costo de la UNIDAD DE LA ORDEN
                ]);
            }

            $orden->estado = 'FINALIZADO';
            $orden->save();

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Producción registrada y stock actualizado']);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }
}
