<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use App\Models\Item;
use App\Models\Almacene;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportesController extends Controller
{
    public function ventas()
    {
        $almacenes = Almacene::join('almacen_user', 'almacen_user.alm_id', '=', 'almacenes.alm_id')
            ->where('almacen_user.id_user', '=', auth()->user()->id)
            ->where('almacenes.alm_estado', 1)
            ->get();
            
        return view('admin.reportes.ventas', compact('almacenes'));
    }

    public function ventasData(Request $request)
    {
        $fechaInicio = Carbon::createFromFormat('d/m/Y', explode(" - ", $request->fechas)[0])->startOfDay();
        $fechaFin = Carbon::createFromFormat('d/m/Y', explode(" - ", $request->fechas)[1])->endOfDay();
        
        $query = Comprobante::with(['entidadComercial', 'tipoDocumento', 'items'])
            ->whereBetween('fecha_de_emision', [$fechaInicio, $fechaFin])
            ->whereIn('tipo_documento_id', [1, 3, 100])
            ->where('eliminado', 0)
            ->where('anulado', 0);

        if ($request->filled('almacen') && $request->almacen != 0) {
            $query->where('alm_id', $request->almacen);
        }

        $comprobantes = $query->get();
        
        $resumen = [
            'total_ventas' => 0,
            'total_costo' => 0,
            'margen_bruto' => 0,
            'porcentaje_margen' => 0,
            'cantidad_comprobantes' => $comprobantes->count()
        ];

        $detalleVentas = [];

        foreach ($comprobantes as $comprobante) {
            $totalVenta = $comprobante->total_a_pagar;
            $totalCosto = $comprobante->items->sum(function($item) {
                return $item->costo * $item->cantidad;
            });
            
            $margenBruto = $totalVenta - $totalCosto;
            $porcentajeMargen = $totalVenta > 0 ? ($margenBruto / $totalVenta) * 100 : 0;

            $detalleVentas[] = [
                'id' => $comprobante->id,
                'fecha' => Carbon::parse($comprobante->fecha_de_emision)->format('d/m/Y'),
                'tipo_doc' => $comprobante->tipoDocumento->abr ?? '',
                'serie_numero' => $comprobante->serie . '-' . str_pad($comprobante->numero, 8, '0', STR_PAD_LEFT),
                'cliente' => $comprobante->entidadComercial->razon_social ?? 'Cliente Genérico',
                'total_venta' => $totalVenta,
                'total_costo' => $totalCosto,
                'margen_bruto' => $margenBruto,
                'porcentaje_margen' => $porcentajeMargen
            ];

            $resumen['total_ventas'] += $totalVenta;
            $resumen['total_costo'] += $totalCosto;
        }

        $resumen['margen_bruto'] = $resumen['total_ventas'] - $resumen['total_costo'];
        $resumen['porcentaje_margen'] = $resumen['total_ventas'] > 0 ? 
            ($resumen['margen_bruto'] / $resumen['total_ventas']) * 100 : 0;

        return response()->json([
            'resumen' => $resumen,
            'detalle' => $detalleVentas
        ]);
    }

    public function produccion()
    {
        return view('admin.reportes.produccion');
    }

    public function produccionData(Request $request)
    {
        $fechaInicio = Carbon::createFromFormat('d/m/Y', explode(" - ", $request->fechas)[0])->startOfDay();
        $fechaFin = Carbon::createFromFormat('d/m/Y', explode(" - ", $request->fechas)[1])->endOfDay();

        // Obtener órdenes finalizadas en el rango
        $ordenes = \App\Models\OrdenProduccion::with(['detalles.producto', 'detalles.receta.detalles.insumo'])
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->where('estado', 'FINALIZADO')
            ->get();

        $produccionAgrupada = [];
        $consumoInsumos = [];
        $totalCostoProduccion = 0;

        foreach ($ordenes as $orden) {
            foreach ($orden->detalles as $detalle) {
                $prodId = $detalle->producto_id;
                $nombre = $detalle->producto->prod_nombre;
                
                if (!isset($produccionAgrupada[$prodId])) {
                    $produccionAgrupada[$prodId] = [
                        'nombre' => $nombre,
                        'cantidad' => 0,
                        'costo_total' => 0
                    ];
                }
                
                $produccionAgrupada[$prodId]['cantidad'] += $detalle->cantidad_producida;
                $produccionAgrupada[$prodId]['costo_total'] += ($detalle->cantidad_producida * $detalle->costo_unitario);
                $totalCostoProduccion += ($detalle->cantidad_producida * $detalle->costo_unitario);

                // Consumo de insumos segun receta
                if ($detalle->receta) {
                    $factorValue = $detalle->receta->cantidad_base > 0 ? ($detalle->cantidad_producida / $detalle->receta->cantidad_base) : 0;
                    foreach ($detalle->receta->detalles as $rd) {
                        $insId = $rd->insumo_id;
                        $insNombre = $rd->insumo->prod_nombre;
                        $cantConsumida = $rd->cantidad * $factorValue;

                        if (!isset($consumoInsumos[$insId])) {
                            $consumoInsumos[$insId] = [
                                'nombre' => $insNombre,
                                'cantidad' => 0
                            ];
                        }
                        $consumoInsumos[$insId]['cantidad'] += $cantConsumida;
                    }
                }
            }
        }

        return response()->json([
            'produccion' => array_values($produccionAgrupada),
            'insumos' => array_values($consumoInsumos),
            'total_costo' => $totalCostoProduccion
        ]);
    }

    public function stockConsolidado()
    {
        $almacenes = Almacene::where('alm_estado', 1)->get();
        
        // Obtener stock de cada producto en cada almacen
        $productos = DB::table('productos')
            ->leftJoin('producto_almacen', 'productos.prod_id', '=', 'producto_almacen.prod_id')
            ->select('productos.prod_id', 'productos.prod_nombre', 'productos.prod_codigo', 'producto_almacen.alm_id', 'producto_almacen.saldo')
            ->where('productos.prod_estado', 1)
            ->get();

        $data = [];
        foreach ($productos as $p) {
            if (!isset($data[$p->prod_id])) {
                $data[$p->prod_id] = [
                    'codigo' => $p->prod_codigo,
                    'nombre' => $p->prod_nombre,
                    'stocks' => array_fill_keys($almacenes->pluck('alm_id')->toArray(), 0)
                ];
            }
            if ($p->alm_id) {
                $data[$p->prod_id]['stocks'][$p->alm_id] = (float)$p->saldo;
            }
        }

        return view('admin.reportes.stock_consolidado', [
            'almacenes' => $almacenes,
            'productos' => array_values($data)
        ]);
    }
}