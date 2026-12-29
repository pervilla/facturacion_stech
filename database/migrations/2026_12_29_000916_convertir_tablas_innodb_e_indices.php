<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Convierte las tablas MyISAM restantes a InnoDB para que las transacciones
 *   (ventas, compras, traslados) sean reales y atómicas.
 * - Agrega índices para consultas de comprobantes e ítems.
 */
return new class extends Migration
{
    public function up(): void
    {
        $myisam = DB::select(
            "SELECT TABLE_NAME
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'MyISAM'"
        );

        // Algunas tablas legacy contienen fechas '0000-00-00 00:00:00';
        // permitirlas temporalmente durante la conversión.
        $sqlMode = (string) (DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m ?? '');
        DB::statement("SET SESSION sql_mode = ''");

        try {
            foreach ($myisam as $tabla) {
                DB::statement("ALTER TABLE `{$tabla->TABLE_NAME}` ENGINE=InnoDB");
            }
        } finally {
            DB::statement('SET SESSION sql_mode = '.DB::getPdo()->quote($sqlMode));
        }

        $this->agregarIndice('comprobantes', 'comprobantes_empresa_fecha_tipo_idx', ['empresa_id', 'fecha_de_emision', 'tipo_documento_id']);
        $this->agregarIndice('comprobantes', 'comprobantes_almacen_fecha_idx', ['alm_id', 'fecha_de_emision']);
        $this->agregarIndice('comprobantes', 'comprobantes_fecha_emision_idx', ['fecha_de_emision']);
        $this->agregarIndice('items', 'items_comprobante_id_idx', ['comprobante_id']);
        $this->agregarIndice('items', 'items_producto_id_idx', ['producto_id']);
    }

    public function down(): void
    {
        $this->quitarIndice('comprobantes', 'comprobantes_empresa_fecha_tipo_idx');
        $this->quitarIndice('comprobantes', 'comprobantes_almacen_fecha_idx');
        $this->quitarIndice('comprobantes', 'comprobantes_fecha_emision_idx');
        $this->quitarIndice('items', 'items_comprobante_id_idx');
        $this->quitarIndice('items', 'items_producto_id_idx');
    }

    private function agregarIndice(string $tabla, string $nombre, array $columnas): void
    {
        if (! Schema::hasTable($tabla)) {
            return;
        }

        $existe = DB::selectOne(
            "SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
             LIMIT 1",
            [$tabla, $nombre]
        );

        if (! $existe) {
            Schema::table($tabla, function ($table) use ($nombre, $columnas) {
                $table->index($columnas, $nombre);
            });
        }
    }

    private function quitarIndice(string $tabla, string $nombre): void
    {
        if (! Schema::hasTable($tabla)) {
            return;
        }

        $existe = DB::selectOne(
            "SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?
             LIMIT 1",
            [$tabla, $nombre]
        );

        if ($existe) {
            Schema::table($tabla, function ($table) use ($nombre) {
                $table->dropIndex($nombre);
            });
        }
    }
};
