<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Finanzas ya no copia los comprobantes a movimientos_financieros:
 * - Ventas y compras se consultan directamente desde `comprobantes`.
 * - movimientos_financieros queda solo para gastos/ingresos manuales y tesorería.
 *
 * Esta migración:
 * 1. Completa empresa_id de comprobantes antiguos usando la empresa del almacén.
 * 2. Elimina los movimientos que eran copias derivadas de comprobantes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('comprobantes') && Schema::hasTable('almacenes')) {
            DB::statement('
                UPDATE comprobantes c
                INNER JOIN almacenes a ON a.alm_id = c.alm_id
                SET c.empresa_id = a.empresa_id
                WHERE c.empresa_id IS NULL AND a.empresa_id IS NOT NULL
            ');
        }

        if (Schema::hasTable('movimientos_financieros')) {
            DB::table('movimientos_financieros')->whereNotNull('comprobante_id')->delete();
        }
    }

    public function down(): void
    {
        // No reversible: los movimientos eliminados eran copias de comprobantes.
    }
};
