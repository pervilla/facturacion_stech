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
}