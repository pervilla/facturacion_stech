<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\EntidadComercial;
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\ProductoUnidad;
use App\Models\Almacene;
use App\Models\MovimientoFinanciero;
use App\Models\CategoriaFinanciera;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class CompraController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Compra::with(['proveedor', 'usuario'])->select('compras.*');

            if ($request->filled('fecha_inicio') && $request->filled('fecha_fin')) {
                $query->whereBetween('fecha', [$request->fecha_inicio, $request->fecha_fin]);
            }

            return DataTables::of($query)
                ->addColumn('proveedor_nombre', function ($compra) {
                    return $compra->proveedor ? $compra->proveedor->razon_social : 'Sin Proveedor';
                })
                ->addColumn('usuario_nombre', function ($compra) {
                    return $compra->usuario ? $compra->usuario->name : '-';
                })
                ->addColumn('estado_badge', function ($compra) {
                    $badges = [
                        'BORRADOR' => 'warning',
                        'FINALIZADO' => 'success',
                        'ANULADO' => 'danger'
                    ];
                    $clase = $badges[$compra->estado] ?? 'secondary';
                    return "<span class='badge badge-$clase'>{$compra->estado}</span>";
                })
                ->addColumn('acciones', function ($compra) {
                    $btn = '<a href="'.route('admin.compras.show', $compra->id).'" class="btn btn-sm btn-info mr-1"><i class="fas fa-eye"></i></a>';
                    if ($compra->estado === 'BORRADOR') {
                        $btn .= '<button onclick="finalizarCompra('.$compra->id.')" class="btn btn-sm btn-success"><i class="fas fa-check"></i></button>';
                    }
                    return $btn;
                })
                ->rawColumns(['estado_badge', 'acciones'])
                ->make(true);
        }

        return view('admin.compras.index');
    }

    public function create()
    {
        $proveedores = EntidadComercial::where('es_proveedor', 1)->get();
        $productos = Producto::active()->get(); 
        $almacenes = Almacene::all();
        $cajasChicas = \App\Models\CajaChica::where('estado', 'ABIERTA')->get();
        $empresas = \App\Models\Empresa::all();

        return view('admin.compras.create', compact('proveedores', 'productos', 'almacenes', 'cajasChicas', 'empresas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'empresa_id' => 'required|exists:empresas,id',
            'almacen_id' => 'required|exists:almacenes,alm_id',
            'fecha' => 'required|date',
            'proveedor_id' => 'nullable|exists:entidades_comerciales,id',
            'detalles' => 'required|array|min:1',
            'detalles.*.producto_id' => 'required|exists:productos,prod_id',
            'detalles.*.unidad_id' => 'required|exists:producto_unidades,prod_unidad_id',
            'detalles.*.cantidad' => 'required|numeric|min:0.01',
            'detalles.*.precio_unitario' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        try {
            $compra = Compra::create([
                'empresa_id' => $request->empresa_id,
                'almacen_id' => $request->almacen_id,
                'proveedor_id' => $request->proveedor_id,
                'fecha' => $request->fecha,
                'tipo_doc' => $request->tipo_doc,
                'serie_doc' => $request->serie_doc,
                'numero_doc' => $request->numero_doc,
                'total' => 0, // Se calculará
                'metodo_pago' => $request->metodo_pago ?? 'CONTADO',
                'estado' => 'BORRADOR',
                'usuario_id' => Auth::id(),
                'observaciones' => $request->observaciones,
            ]);

            // Si es pago con CAJA CHICA
            if ($request->metodo_pago === 'CAJA_CHICA') {
                $caja = \App\Models\CajaChica::find($request->caja_chica_id);
                if (!$caja) throw new \Exception("Caja chica no encontrada");
                
                // Sumamos total primero para validar saldo
                $totalCompra = 0;
                foreach ($request->detalles as $d) {
                    $totalCompra += $d['cantidad'] * $d['precio_unitario'];
                }

                if ($caja->saldo < $totalCompra) {
                    throw new \Exception("Saldo insuficiente en {$caja->nombre} (Saldo: {$caja->saldo}, Compra: {$totalCompra})");
                }

                // Registrar Egreso
                \App\Models\CajaChicaMovimiento::create([
                    'caja_chica_id' => $caja->id,
                    'tipo' => 'EGRESO',
                    'monto' => $totalCompra,
                    'concepto' => 'Compra Insumos Ref: ' . $request->serie_doc . '-' . $request->numero_doc,
                    'compra_id' => $compra->id,
                    'usuario_id' => Auth::id()
                ]);

                // Actualizar saldo caja
                $caja->saldo -= $totalCompra;
                $caja->save();
            }

            $total = 0;

            foreach ($request->detalles as $detalle) {
                $subtotal = $detalle['cantidad'] * $detalle['precio_unitario'];
                $total += $subtotal;

                CompraDetalle::create([
                    'compra_id' => $compra->id,
                    'producto_id' => $detalle['producto_id'],
                    'unidad_id' => $detalle['unidad_id'],
                    'cantidad' => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio_unitario'],
                    'subtotal' => $subtotal
                ]);
            }

            $compra->update(['total' => $total]);

            // Si el usuario marcó "Finalizar inmediatamente"
            if ($request->filled('finalizar') && $request->finalizar == 1) {
               $this->finalizarCompraLogica($compra);
            }

            DB::commit();

            return response()->json(['success' => true, 'message' => 'Compra registrada correctamente', 'id' => $compra->id]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al guardar compra: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        $compra = Compra::with(['detalles.producto', 'detalles.unidad.medida', 'proveedor'])->findOrFail($id);
        return view('admin.compras.show', compact('compra'));
    }

    public function finalizar($id)
    {
        $compra = Compra::findOrFail($id);
        
        if ($compra->estado !== 'BORRADOR') {
            return response()->json(['success' => false, 'message' => 'La compra ya no está en borrador'], 400);
        }

        try {
            DB::beginTransaction();
            $this->finalizarCompraLogica($compra);
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Compra finalizada y stock actualizado']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al finalizar: ' . $e->getMessage()], 500);
        }
    }

    private function finalizarCompraLogica(Compra $compra)
    {
        $almacenId = $compra->almacen_id;

        foreach ($compra->detalles as $detalle) {
            // Actualizar Costo Promedio y Stock
            $this->actualizarCostoYStock($detalle, $almacenId);
        }

        $compra->update(['estado' => 'FINALIZADO']);

        // Registrar en Finanzas
        $cat = CategoriaFinanciera::where('nombre', 'Compras de Insumos')->first();
        
        MovimientoFinanciero::create([
            'empresa_id' => $compra->empresa_id,
            'fecha' => $compra->fecha,
            'tipo' => 'egreso',
            'categoria_id' => $cat ? $cat->id : 1,
            'concepto' => 'Compra de Insumos #' . $compra->id . ' Rep: ' . ($compra->serie_doc . '-' . $compra->numero_doc),
            'monto' => $compra->total,
            'proveedor_id' => $compra->proveedor_id,
            'estado_pago' => ($compra->metodo_pago === 'CREDITO') ? 'pendiente' : 'pagado',
            'fecha_pago' => ($compra->metodo_pago === 'CREDITO') ? null : now(),
            'metodo_pago' => ($compra->metodo_pago === 'CAJA_CHICA') ? 'efectivo' : (($compra->metodo_pago === 'CREDITO') ? null : 'efectivo'), // Simplificado, idealmente registrar el metodo exacto
            'usuario_id' => Auth::id(),
            'observaciones' => 'Generado automaticamente desde modulo Compras'
        ]);
    }

    private function actualizarCostoYStock($detalle, $almacenId)
    {
        $productoId = $detalle->producto_id;
        
        // Obtener la unidad de compra para ver su factor
        $unidadCompra = ProductoUnidad::find($detalle->unidad_id);
        $factor = $unidadCompra ? $unidadCompra->factor_conversion : 1;

        // Convertir cantidad de compra a unidad base
        $cantidadCompraBase = $detalle->cantidad * $factor;
        
        // Calcular costo unitario base (Costo Total Compra / Cantidad Base)
        // Costo Total Compra = CantidadCompra * PrecioUnitarioCompra
        $costoTotalCompra = $detalle->cantidad * $detalle->precio_unitario;
        $costoUnitarioBaseCompra = ($cantidadCompraBase > 0) ? ($costoTotalCompra / $cantidadCompraBase) : 0;

        // Buscar unidad base del producto (factor 1)
        $unidadBase = ProductoUnidad::where('prod_id', $productoId)->where('factor_conversion', 1)->first();
        if (!$unidadBase) {
             $unidadBase = ProductoUnidad::where('prod_id', $productoId)->first();
        }

        // Stock total actual en base
        $stockTotal = ProductoAlmacen::where('prod_id', $productoId)->sum('saldo');
        
        // Costo Actual Promedio Base
        $costoActualPromedio = $unidadBase->costo ?? 0;

        // Calcular Nuevo Costo Promedio Ponderado
        // (ValorActual + ValorCompra) / (StockTotal + CantidadCompraBase)
        $valorActual = $stockTotal * $costoActualPromedio;
        $nuevoStockTotal = $stockTotal + $cantidadCompraBase;

        if ($nuevoStockTotal > 0) {
            $nuevoCostoPromedioBase = ($valorActual + $costoTotalCompra) / $nuevoStockTotal;
        } else {
            $nuevoCostoPromedioBase = $costoUnitarioBaseCompra;
        }

        // Actualizar Costo en TODAS las unidades (Base * Factor)
        $todasLasUnidades = ProductoUnidad::where('prod_id', $productoId)->get();
        
        foreach($todasLasUnidades as $unidad) {
            // Calcular costo de esta unidad basado en el nuevo costo base
            // Si la unidad es la base (factor 1), será exacto.
            // Si es mayor (saco), será costoBase * factor.
            $nuevoCostoUnidad = $nuevoCostoPromedioBase * $unidad->factor_conversion;
            
            // Fix: Si el costo base es muy pequeño (ej 0.00015) y la BD es decimal(10,2), se guarda como 0.00.
            // Esto es inevitable sin cambiar el schema.
            // PERO, si estamos comprando en SACOS, el precio del SACO deberia mantenerse correcto.
            
            $unidad->costo = $nuevoCostoUnidad;
            $unidad->save();
        }

        // Actualizar Stock en Almacen Específico
        $stockAlmacen = ProductoAlmacen::findOrCreateByCompositeKey($productoId, $almacenId);
        $nuevoSaldo = $stockAlmacen->saldo + $cantidadCompraBase;
        
        // Usar método estático seguro para actualizar por clave compuesta
        ProductoAlmacen::actualizarSaldo($productoId, $almacenId, $nuevoSaldo);
    }
    
    // API para buscar productos (opcional, para select2)
    public function buscarProductos(Request $request)
    {
        $term = $request->term;
        $productos = Producto::where('prod_nombre', 'LIKE', "%$term%")
            ->orWhere('prod_codigo', 'LIKE', "%$term%")
            ->take(20)
            ->get();
            
        return response()->json($productos->map(function($p) {
            return ['id' => $p->prod_id, 'text' => $p->prod_nombre . ' (' . $p->prod_codigo . ')'];
        }));
    }
}
