<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use App\Models\MovimientoFinanciero;
use Illuminate\Http\Request;

class FinanzasImportController extends Controller
{
    public function importarComprobantes(Request $request)
    {
        $request->validate([
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date|after_or_equal:fecha_desde'
        ]);

        $comprobantes = Comprobante::whereBetween('fecha_de_emision', [
            $request->fecha_desde,
            $request->fecha_hasta
        ])
        ->whereNotExists(function ($query) {
            $query->select('id')
                  ->from('movimientos_financieros')
                  ->whereColumn('comprobante_id', 'comprobantes.id');
        })
        ->get();

        $importados = 0;

        foreach ($comprobantes as $comprobante) {
            $tipoDoc = $comprobante->tipo_documento_id;
            
            if ($tipoDoc >= 1 && $tipoDoc <= 100) {
                // Venta
                MovimientoFinanciero::create([
                    'fecha' => $comprobante->fecha_de_emision,
                    'tipo' => 'ingreso',
                    'categoria_id' => 1,
                    'subcategoria_id' => 1,
                    'concepto' => "Venta {$comprobante->serie}-{$comprobante->numero}",
                    'monto' => $comprobante->total_a_pagar,
                    'cliente_id' => $comprobante->cliente_id,
                    'comprobante_id' => $comprobante->id,
                    'estado_pago' => $comprobante->anulado ? 'anulado' : 'pagado',
                    'usuario_id' => auth()->id()
                ]);
                $importados++;
            } elseif ($tipoDoc >= 102 && $tipoDoc <= 104) {
                // Compra
                MovimientoFinanciero::create([
                    'fecha' => $comprobante->fecha_de_emision,
                    'tipo' => 'egreso',
                    'categoria_id' => 2,
                    'subcategoria_id' => 3,
                    'concepto' => "Compra {$comprobante->serie}-{$comprobante->numero}",
                    'monto' => $comprobante->total_a_pagar,
                    'proveedor_id' => $comprobante->cliente_id,
                    'comprobante_id' => $comprobante->id,
                    'estado_pago' => $comprobante->anulado ? 'anulado' : 'pagado',
                    'usuario_id' => auth()->id()
                ]);
                $importados++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Se importaron {$importados} movimientos financieros"
        ]);
    }
}