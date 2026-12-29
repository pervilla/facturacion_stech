<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Limpieza del módulo Finanzas anterior:
 * - Quita columnas obsoletas de movimientos_financieros (copias de comprobantes,
 *   subcategorías, importación antigua, caja/entidad legacy).
 * - Quita el mapeo contable de categorias_financieras (ya no se generan asientos).
 * - Elimina tablas que quedaron sin uso: subcategorias_financieras y cont_*.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('movimientos_financieros')) {
            $this->dropForeignKeyOnColumn('movimientos_financieros', 'subcategoria_id');

            $columnasObsoletas = ['subcategoria_id', 'comprobante_id', 'import_fact_id', 'caja_movimiento_id', 'entidad_comercial_id'];

            $indices = DB::select(
                "SELECT DISTINCT INDEX_NAME
                 FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'movimientos_financieros'
                   AND INDEX_NAME <> 'PRIMARY'
                   AND COLUMN_NAME IN ('subcategoria_id', 'comprobante_id', 'import_fact_id', 'caja_movimiento_id', 'entidad_comercial_id')"
            );

            foreach ($indices as $indice) {
                DB::statement("ALTER TABLE `movimientos_financieros` DROP INDEX `{$indice->INDEX_NAME}`");
            }

            $existentes = array_values(array_filter(
                $columnasObsoletas,
                fn ($col) => Schema::hasColumn('movimientos_financieros', $col)
            ));

            if ($existentes !== []) {
                Schema::table('movimientos_financieros', function (Blueprint $table) use ($existentes) {
                    $table->dropColumn($existentes);
                });
            }
        }

        if (Schema::hasTable('categorias_financieras')) {
            $this->dropForeignKeyOnColumn('categorias_financieras', 'cont_cuenta_id');

            $existentes = array_values(array_filter(
                ['cont_cuenta_id', 'tipo_gasto_ref'],
                fn ($col) => Schema::hasColumn('categorias_financieras', $col)
            ));

            if ($existentes !== []) {
                Schema::table('categorias_financieras', function (Blueprint $table) use ($existentes) {
                    $table->dropColumn($existentes);
                });
            }
        }

        Schema::dropIfExists('subcategorias_financieras');
        Schema::dropIfExists('cont_asiento_detalles');
        Schema::dropIfExists('cont_asientos');
        Schema::dropIfExists('cont_cuentas');
    }

    public function down(): void
    {
        // No reversible: se eliminaron tablas y columnas obsoletas.
    }

    private function dropForeignKeyOnColumn(string $tabla, string $columna): void
    {
        $fk = DB::selectOne(
            "SELECT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL
             LIMIT 1",
            [$tabla, $columna]
        );

        if ($fk) {
            DB::statement("ALTER TABLE `{$tabla}` DROP FOREIGN KEY `{$fk->CONSTRAINT_NAME}`");
        }
    }
};
