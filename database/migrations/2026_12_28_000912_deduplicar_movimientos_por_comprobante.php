<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un comprobante debe generar como máximo un movimiento financiero.
 *
 * - Depura movimientos duplicados generados por los flujos antiguos
 *   (observer + POS / venta intercompany).
 * - Normaliza montos pagados/pendientes que quedaron en cero.
 * - Elimina asientos automáticos de comprobantes anulados/eliminados y los
 *   asientos "Venta" en cero de ventas intercompany (ya contabilizadas por Traslado).
 * - Agrega un índice único en movimientos_financieros.comprobante_id para que
 *   no vuelvan a crearse duplicados.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('movimientos_financieros')) {
            return;
        }

        // 1. Un solo movimiento por comprobante
        $comprobantesDuplicados = DB::table('movimientos_financieros')
            ->select('comprobante_id')
            ->whereNotNull('comprobante_id')
            ->groupBy('comprobante_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('comprobante_id');

        foreach ($comprobantesDuplicados as $comprobanteId) {
            $movimientos = DB::table('movimientos_financieros')
                ->where('comprobante_id', $comprobanteId)
                ->orderBy('id')
                ->get();

            $conservar = null;
            $mejorPuntaje = -PHP_INT_MAX;

            foreach ($movimientos as $movimiento) {
                $puntaje = $this->puntaje($movimiento);
                if ($puntaje >= $mejorPuntaje) {
                    $mejorPuntaje = $puntaje;
                    $conservar = $movimiento;
                }
            }

            if (! $conservar) {
                continue;
            }

            DB::table('movimientos_financieros')
                ->where('comprobante_id', $comprobanteId)
                ->where('id', '!=', $conservar->id)
                ->delete();

            $this->normalizarMontos(
                (int) $conservar->id,
                (string) $conservar->estado_pago,
                (float) $conservar->monto,
                (float) $conservar->monto_pagado,
                (float) $conservar->monto_pendiente
            );
        }

        // 2. Normalizar montos en movimientos existentes que quedaron en cero
        DB::table('movimientos_financieros')
            ->where('estado_pago', 'pagado')
            ->where('monto_pagado', 0)
            ->where('monto_pendiente', 0)
            ->update([
                'monto_pagado' => DB::raw('monto'),
                'monto_pendiente' => 0,
            ]);

        DB::table('movimientos_financieros')
            ->where('estado_pago', 'pendiente')
            ->where('monto_pagado', 0)
            ->where('monto_pendiente', 0)
            ->update([
                'monto_pagado' => 0,
                'monto_pendiente' => DB::raw('monto'),
            ]);

        DB::table('movimientos_financieros')
            ->where('estado_pago', 'parcial')
            ->where('monto_pagado', '>', 0)
            ->where('monto_pendiente', 0)
            ->whereColumn('monto_pagado', '<', 'monto')
            ->update([
                'monto_pendiente' => DB::raw('monto - monto_pagado'),
            ]);

        // 3. Limpiar asientos automáticos duplicados u obsoletos
        if (Schema::hasTable('cont_asientos') && Schema::hasTable('cont_asiento_detalles') && Schema::hasTable('comprobantes')) {
            $asientosAEliminar = collect();

            // Ventas intercompany: TrasladoService ya registra los asientos 'Traslado'.
            $idsIntercompany = DB::table('comprobantes')
                ->whereRaw("UPPER(COALESCE(observaciones, '')) LIKE 'VENTA INTER-COMPANY%'")
                ->pluck('id');

            if ($idsIntercompany->isNotEmpty()) {
                $asientosAEliminar = $asientosAEliminar->merge(
                    DB::table('cont_asientos')
                        ->where('referencia_tipo', 'Venta')
                        ->whereIn('comprobante_id', $idsIntercompany)
                        ->pluck('id')
                );
            }

            // Comprobantes anulados o eliminados: su asiento automático ya no aplica.
            $idsAnulados = DB::table('comprobantes')
                ->where(function ($q) {
                    $q->where('anulado', 1)->orWhere('eliminado', 1);
                })
                ->pluck('id');

            if ($idsAnulados->isNotEmpty()) {
                $asientosAEliminar = $asientosAEliminar->merge(
                    DB::table('cont_asientos')
                        ->whereIn('referencia_tipo', ['Venta', 'Compra'])
                        ->whereIn('comprobante_id', $idsAnulados)
                        ->pluck('id')
                );
            }

            $asientosAEliminar = $asientosAEliminar->unique()->values();

            if ($asientosAEliminar->isNotEmpty()) {
                DB::table('cont_asiento_detalles')->whereIn('asiento_id', $asientosAEliminar)->delete();
                DB::table('cont_asientos')->whereIn('id', $asientosAEliminar)->delete();
            }
        }

        // 4. Índice único para impedir duplicados futuros
        $existeIndice = DB::selectOne("SHOW INDEX FROM movimientos_financieros WHERE Key_name = 'mov_fin_comprobante_unique'");

        if (! $existeIndice) {
            Schema::table('movimientos_financieros', function (Blueprint $table) {
                $table->unique('comprobante_id', 'mov_fin_comprobante_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('movimientos_financieros')) {
            return;
        }

        $existeIndice = DB::selectOne("SHOW INDEX FROM movimientos_financieros WHERE Key_name = 'mov_fin_comprobante_unique'");

        if ($existeIndice) {
            Schema::table('movimientos_financieros', function (Blueprint $table) {
                $table->dropUnique('mov_fin_comprobante_unique');
            });
        }
    }

    private function puntaje(object $movimiento): int
    {
        $concepto = (string) ($movimiento->concepto ?? '');
        $puntaje = 0;

        if (str_starts_with($concepto, 'Venta POS')) {
            $puntaje += 100;
        }
        if (str_starts_with($concepto, 'Venta Inter-Company')) {
            $puntaje += 100;
        }
        if (! empty($movimiento->metodo_pago)) {
            $puntaje += 20;
        }
        if (! empty($movimiento->fecha_pago)) {
            $puntaje += 10;
        }
        if (! empty($movimiento->observaciones)) {
            $puntaje += 5;
        }
        if (! empty($movimiento->cliente_id) || ! empty($movimiento->proveedor_id)) {
            $puntaje += 2;
        }

        return $puntaje;
    }

    private function normalizarMontos(int $id, string $estado, float $monto, float $pagado, float $pendiente): void
    {
        $datos = null;

        if ($estado === 'pagado') {
            $datos = ['monto_pagado' => $monto, 'monto_pendiente' => 0];
        } elseif ($estado === 'pendiente') {
            $datos = ['monto_pagado' => 0, 'monto_pendiente' => $monto];
        } elseif ($estado === 'parcial') {
            if ($pendiente <= 0 && $pagado > 0) {
                $datos = ['monto_pendiente' => max(0, round($monto - $pagado, 2))];
            } elseif ($pagado <= 0) {
                $datos = ['monto_pagado' => max(0, round($monto - $pendiente, 2))];
            }
        }

        if ($datos) {
            DB::table('movimientos_financieros')->where('id', $id)->update($datos);
        }
    }
};
