<?php

namespace App\Observers;

use App\Models\Comprobante;
use App\Models\MovimientoFinanciero;

class ComprobanteObserver
{
    public function created(Comprobante $comprobante)
    {
        $this->registrarMovimientoFinanciero($comprobante);
    }

    public function updated(Comprobante $comprobante)
    {
        if ($comprobante->wasChanged(['total_a_pagar', 'estado_sunat', 'anulado'])) {
            $this->actualizarMovimientoFinanciero($comprobante);
        }
    }

    private function registrarMovimientoFinanciero(Comprobante $comprobante)
    {
        $tipoDoc = $comprobante->tipo_documento_id;
        
        if ($tipoDoc >= 1 && $tipoDoc <= 100) {
            $this->crearMovimientoVenta($comprobante);
        } elseif ($tipoDoc >= 102 && $tipoDoc <= 104) {
            $this->crearMovimientoCompra($comprobante);
        }
    }

    private function crearMovimientoVenta(Comprobante $comprobante)
    {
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
            'usuario_id' => $comprobante->empleado_insert
        ]);
    }

    private function crearMovimientoCompra(Comprobante $comprobante)
    {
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
            'usuario_id' => $comprobante->empleado_insert
        ]);
    }

    private function actualizarMovimientoFinanciero(Comprobante $comprobante)
    {
        $movimiento = MovimientoFinanciero::where('comprobante_id', $comprobante->id)->first();
        
        if ($movimiento) {
            $movimiento->update([
                'monto' => $comprobante->total_a_pagar,
                'estado_pago' => $comprobante->anulado ? 'anulado' : 'pagado'
            ]);
        }
    }
}