<?php

namespace App\Services;

use App\Models\OrdenServicio;
use App\Models\Comprobante;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

class HospitalityFacturacionService
{
    public function convertirOrdenAComprobante(OrdenServicio $orden, $tipoDocumento, $clienteId = null)
    {
        return DB::transaction(function () use ($orden, $tipoDocumento, $clienteId) {
            // Crear el comprobante
            $comprobante = Comprobante::create([
                'alm_id' => config('app.almacen_principal', 1),
                'cliente_id' => $clienteId,
                'tipo_documento_id' => $tipoDocumento,
                'fecha_de_emision' => now(),
                'moneda_id' => 1, // Soles
                'tipo_de_cambio' => 1,
                'descuento_global' => $orden->descuento,
                'total_gravada' => $this->calcularTotalGravada($orden),
                'total_igv' => $this->calcularIGV($orden),
                'total_a_pagar' => $orden->total,
                'observaciones' => "Orden de servicio: {$orden->numero_orden} - {$orden->unidadServicio->nombre}",
                'empresa_id' => 1,
                'empleado_insert' => auth()->id(),
                'fecha_insert' => now(),
                'condicion_venta' => 'CONTADO',
                'incluye_igv' => 1,
                'tipo_pago_id' => 1,
                'numero_tarjeta' => null,
                'tipo_nota_id' => 0,
                'com_adjunto_id' => 0,
                'ace_sunat' => 0,
                'cod_sunat' => 0,
                'enviado_sunat' => 0,
                'estado_sunat' => 0,
                'enviado_cliente' => 0,
                'enviado_equipo' => 0,
                'anulado' => 0,
                'eliminado' => 0,
                'comprobante_anticipo' => 0,
                'comprobante_anticipo_usado' => 0,
            ]);



            // Crear los items del comprobante
            foreach ($orden->detalles as $detalle) {
                Item::create([
                    'comprobante_id' => $comprobante->id,
                    'producto_id' => $detalle->producto_id,
                    'cantidad' => $detalle->cantidad,
                    'precio_unitario' => $detalle->precio_unitario,
                    'descuento' => $detalle->descuento,
                    'subtotal' => $detalle->subtotal,
                    'igv' => $this->calcularIGVItem($detalle),
                    'total' => $detalle->subtotal + $this->calcularIGVItem($detalle)
                ]);
            }

            // Marcar la orden como facturada
            $orden->update(['estado' => 'facturada']);

            return $comprobante;
        });
    }

    private function calcularTotalGravada(OrdenServicio $orden)
    {
        return round($orden->total / 1.18, 2);
    }

    private function calcularIGV(OrdenServicio $orden)
    {
        return round($orden->total - $this->calcularTotalGravada($orden), 2);
    }

    private function calcularIGVItem($detalle)
    {
        return round($detalle->subtotal * 0.18, 2);
    }
}