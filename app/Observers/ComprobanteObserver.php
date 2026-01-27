<?php

namespace App\Observers;

use App\Models\Comprobante;
use App\Models\MovimientoFinanciero;

class ComprobanteObserver
{
    protected $accounting;

    public function __construct(\App\Services\AccountingService $accounting)
    {
        $this->accounting = $accounting;
    }

    public function created(Comprobante $comprobante)
    {
        // 1. Registrar Movimiento de Caja/Bancos (Simplificado)
        if (! MovimientoFinanciero::where('comprobante_id', $comprobante->id)->exists()) {
            $this->registrarMovimientoFinanciero($comprobante);
        }

        // 2. Registrar Asiento Contable (Debe/Haber)
        $this->registrarAsientoContable($comprobante);
    }

    public function updated(Comprobante $comprobante)
    {
        if ($comprobante->wasChanged(['total_a_pagar', 'estado_sunat', 'anulado'])) {
            $this->actualizarMovimientoFinanciero($comprobante);
        }
    }

    private function registrarAsientoContable(Comprobante $comprobante)
    {
        try {
            $tipoDoc = $comprobante->tipo_documento_id;

            // Ventas
            if ($tipoDoc == 1 || $tipoDoc == 3 || $tipoDoc == 100) {
                $this->accounting->registrarVenta($comprobante);
            }
            // Compras
            elseif ($tipoDoc == 103 || $tipoDoc == 104) {
                $this->accounting->registrarCompra($comprobante);
            }
        } catch (\Exception $e) {
            // Log error or handle gracefully
            \Log::error('Error registrando asiento contable: '.$e->getMessage());
        }
    }

    private function registrarMovimientoFinanciero(Comprobante $comprobante)
    {
        $tipoDoc = $comprobante->tipo_documento_id;

        // Ventas (Factura, Boleta, Ticket)
        if ($tipoDoc == 1 || $tipoDoc == 3 || $tipoDoc == 100) {
            $this->crearMovimientoVenta($comprobante);
        }
        // Compras
        elseif ($tipoDoc == 103 || $tipoDoc == 104) {
            $this->crearMovimientoCompra($comprobante);
        }
    }

    private function crearMovimientoVenta(Comprobante $comprobante)
    {
        // Buscar categoria adecuada por tipo
        $cat = \App\Models\CategoriaFinanciera::where('tipo', 'ingreso')->first();

        MovimientoFinanciero::create([
            'empresa_id' => $comprobante->empresa_id,
            'fecha' => $comprobante->fecha_de_emision,
            'tipo' => 'ingreso',
            'categoria_id' => $cat ? $cat->id : null,
            'subcategoria_id' => null, // Dejar nulo si no hay subcategorias
            'concepto' => "Venta {$comprobante->serie}-{$comprobante->numero}",
            'monto' => $comprobante->total_a_pagar,
            'cliente_id' => $comprobante->cliente_id,
            'comprobante_id' => $comprobante->id,
            'estado_pago' => $comprobante->anulado ? 'anulado' : 'pagado',
            'usuario_id' => $comprobante->empleado_insert ?? 1,
        ]);
    }

    private function crearMovimientoCompra(Comprobante $comprobante)
    {
        $cat = \App\Models\CategoriaFinanciera::where('tipo', 'egreso')->first();

        MovimientoFinanciero::create([
            'empresa_id' => $comprobante->empresa_id,
            'fecha' => $comprobante->fecha_de_emision,
            'tipo' => 'egreso',
            'categoria_id' => $cat ? $cat->id : null,
            'subcategoria_id' => null,
            'concepto' => "Compra {$comprobante->serie}-{$comprobante->numero}",
            'monto' => $comprobante->total_a_pagar,
            'proveedor_id' => $comprobante->cliente_id,
            'comprobante_id' => $comprobante->id,
            'estado_pago' => $comprobante->anulado ? 'anulado' : 'pagado',
            'usuario_id' => $comprobante->empleado_insert ?? 1,
        ]);
    }

    private function actualizarMovimientoFinanciero(Comprobante $comprobante)
    {
        $movimiento = MovimientoFinanciero::where('comprobante_id', $comprobante->id)->first();

        if ($movimiento) {
            $movimiento->update([
                'monto' => $comprobante->total_a_pagar,
                'estado_pago' => $comprobante->anulado ? 'anulado' : 'pagado',
            ]);
        }
    }
}
