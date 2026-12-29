<?php

namespace App\Observers;

use App\Models\Comprobante;
use App\Models\ContAsiento;
use App\Models\ContAsientoDetalle;

/**
 * Mantiene el asiento contable automático (Venta/Compra) de cada comprobante.
 * Los movimientos financieros NO se copian: Finanzas lee ventas y compras
 * directamente desde `comprobantes`.
 */
class ComprobanteObserver
{
    private const TIPOS_VENTA = [1, 3, 100];
    private const TIPOS_COMPRA = [103, 104];

    protected $accounting;

    public function __construct(\App\Services\AccountingService $accounting)
    {
        $this->accounting = $accounting;
    }

    public function created(Comprobante $comprobante)
    {
        if (! $this->debeGestionar($comprobante)) {
            return;
        }

        $this->sincronizarAsiento($comprobante);
    }

    public function updated(Comprobante $comprobante)
    {
        if (! $this->debeGestionar($comprobante)) {
            return;
        }

        if (! $comprobante->wasChanged(['total_a_pagar', 'anulado', 'eliminado'])) {
            return;
        }

        $this->sincronizarAsiento($comprobante);
    }

    private function debeGestionar(Comprobante $comprobante): bool
    {
        $tipo = (int) $comprobante->tipo_documento_id;

        if (! in_array($tipo, array_merge(self::TIPOS_VENTA, self::TIPOS_COMPRA), true)) {
            return false;
        }

        if (strtoupper(trim((string) $comprobante->condicion_venta)) === 'TRASLADO') {
            return false;
        }

        // La venta intercompany y su asiento los registra TrasladoService.
        if (in_array($tipo, self::TIPOS_VENTA, true) && $comprobante->esVentaIntercompany()) {
            return false;
        }

        return true;
    }

    private function sincronizarAsiento(Comprobante $comprobante): void
    {
        $esVenta = in_array((int) $comprobante->tipo_documento_id, self::TIPOS_VENTA, true);
        $referencia = $esVenta ? 'Venta' : 'Compra';

        if ((bool) $comprobante->anulado || (bool) $comprobante->eliminado || (float) $comprobante->total_a_pagar <= 0) {
            $this->eliminarAsientoAuto((int) $comprobante->id, $referencia);

            return;
        }

        $existente = ContAsiento::where('comprobante_id', $comprobante->id)
            ->where('referencia_tipo', $referencia)
            ->exists();

        if ($existente) {
            if (! $comprobante->wasChanged('total_a_pagar')) {
                return;
            }
            $this->eliminarAsientoAuto((int) $comprobante->id, $referencia);
        }

        try {
            if ($esVenta) {
                $this->accounting->registrarVenta($comprobante);
            } else {
                $this->accounting->registrarCompra($comprobante);
            }
        } catch (\Throwable $e) {
            \Log::error('Error registrando asiento contable: '.$e->getMessage(), [
                'comprobante_id' => $comprobante->id,
            ]);
        }
    }

    private function eliminarAsientoAuto(int $comprobanteId, string $referencia): void
    {
        $ids = ContAsiento::where('comprobante_id', $comprobanteId)
            ->where('referencia_tipo', $referencia)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            ContAsientoDetalle::whereIn('asiento_id', $ids)->delete();
            ContAsiento::whereIn('id', $ids)->delete();
        }
    }
}
