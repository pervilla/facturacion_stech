<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\Categorium;
use App\Models\Comprobante;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Item;
use App\Models\Igv;
use App\Models\TipoDocumento;
use Illuminate\Http\Request;
use Yajra\DataTables\Datatables;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MovimientoKardexController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.almacen.movimientos.index');
    }

    public function list(Request $request)
    {
        $query = Comprobante::with(['entidadComercial', 'tipoDocumento'])
            ->whereBetween('fecha_de_emision', [
                Carbon::createFromFormat('d/m/Y', explode(" - ", $request->drCustomRanges)[0])->startOfDay(),
                Carbon::createFromFormat('d/m/Y', explode(" - ", $request->drCustomRanges)[1])->endOfDay()
            ])
            ->whereIn('tipo_documento_id', [101, 102, 103, 104]);

        if ($request->filled('busqueda')) {
            $query->where('numero', $request->busqueda);
        }

        return DataTables::of($query)
            ->addColumn('razon_social', function ($comp) {
                return $comp->entidadComercial->razon_social;
            })
            ->addColumn('ruc', function ($comp) {
                return $comp->entidadComercial->ruc;
            })
            ->addColumn('tipo_documento', function ($comp) {
                return $comp->tipoDocumento->tipo_documento;
            })
            ->toJson();
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        if (!Session::has('almacen')) {
            Session::put('redireccion', 'kardex');
            return redirect()->route("admin.caja.ingreso.index")
                ->withSuccess('Se asignaron los permisos correctamente');
        }
        if (empty($request->comprobante_id)) {
            $comprobante_id = Comprobante::insertGetId(
                [
                    'alm_id' => session('almacen'),
                    'empleado_insert' => auth()->user()->id,
                    'comprobante_anticipo_usado' => 0,
                    'comprobante_anticipo' => 0,
                    'condicion_venta' => '',
                    'incluye_igv' => 0
                ]
            );
            $data['comprobante_id'] = $comprobante_id;
        } else {
            $data['comprobante_id'] = $request->comprobante_id;
        }
        $igv = Igv::where('activo', 'activo')->value('valor');
            Session::put([
                'igv' => $igv,
                'tipo_igv_id' => $igv > 0 ? 1 : 8,
                'comprobante_id' => $data['comprobante_id']
            ]);
        $data['tipo_documentos'] = TipoDocumento::where('pos', 2)
            ->join('ser_nums', 'ser_nums.tipo_documento_id', '=', 'tipo_documentos.id')
            ->where('ser_nums.almacen_id', session('almacen'))
            ->get();
        $data['almacenes'] = Almacene::all();
        $data['productos'] = Producto::where('prod_estado', '1')
            ->where('prod_venta_rapida', 1)
            ->whereHas('unidades') // Solo productos con unidades de medida
            ->with('unidades.medida')
            ->get();

        $data['alm_nombre'] = Almacene::find(session('almacen'));
        return view('admin.almacen.movimientos.index_nuevo', $data);
    }

    public function tajadas() {}
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'comprobante_id' => 'required|integer',
                'tipo_documento_id' => 'required|integer',
                'proveedor_id' => 'nullable|integer',
                'nro_comprobante' => 'nullable|string',
                'alm_id' => 'required|integer'
            ]);

            $comprobante = Comprobante::findOrFail($request->comprobante_id);
            $items = Item::where('comprobante_id', $comprobante->id)->get();
            
            if ($items->isEmpty()) {
                throw new \Exception('El comprobante no tiene items');
            }
            
            // Generar número de documento usando la misma lógica que ComprobantesController
            $nroDoc = 1 + Comprobante::where('tipo_documento_id', $request->tipo_documento_id)
                ->where('alm_id', $request->alm_id)
                ->max('numero');
            
            // Actualizar comprobante con datos requeridos
            $comprobante->update([
                'cliente_id' => $request->proveedor_id,
                'tipo_documento_id' => $request->tipo_documento_id,
                'serie' => 'GI01',
                'numero' => intval($nroDoc),
                'fecha_de_emision' => now()->timestamp,
                'fecha_de_vencimiento' => now()->timestamp,
                'observaciones' => 'Guía de ingreso - ' . ($request->nro_comprobante ?? 'Sin número'),
                'condicion_venta' => 'CONTADO',
                'incluye_igv' => 1,
                'empleado_insert' => auth()->user()->id,
                'fecha_insert' => now()
            ]);
            
            // Solo actualizar costos si es una compra (103)
            if ($request->tipo_documento_id == 103) {
                foreach ($items as $item) {
                    // Obtener la unidad usada en el item para saber su factor
                    $unidadMovimiento = \App\Models\ProductoUnidad::where('prod_id', $item->producto_id)
                                            ->where('medida_id', $item->unidad_id)
                                            ->first();
                    
                    $factor = $unidadMovimiento ? $unidadMovimiento->factor_conversion : 1;
                    
                    // El precio_base del item es el costo para esta unidad en el movimiento
                    // Calculamos el costo base (factor = 1)
                    $costoBase = ($factor > 0) ? ($item->precio_base / $factor) : $item->precio_base;
                    
                    // Actualizar costo en TODAS las unidades del producto
                    $todasLasUnidades = \App\Models\ProductoUnidad::where('prod_id', $item->producto_id)->get();
                    
                    foreach($todasLasUnidades as $unidad) {
                        $nuevoCostoUnidad = $costoBase * $unidad->factor_conversion;
                        $unidad->costo = $nuevoCostoUnidad;
                        $unidad->save();
                    }
                }
            }
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Movimiento guardado correctamente',
                'comprobante_id' => $comprobante->id
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
    
    /**
     * Actualizar stock en almacén
     */
    private function actualizarStockMovimiento($productoId, $almacenId, $cantidad)
    {
        $saldoActual = DB::table('producto_almacen')
            ->where('prod_id', $productoId)
            ->where('alm_id', $almacenId)
            ->value('saldo') ?? 0;
            
        $nuevoSaldo = $saldoActual + $cantidad;
        
        DB::table('producto_almacen')->updateOrInsert(
            [
                'prod_id' => $productoId,
                'alm_id' => $almacenId
            ],
            [
                'saldo' => $nuevoSaldo,
                'creation_time' => now(),
                'modification_time' => now()
            ]
        );
    }
}
