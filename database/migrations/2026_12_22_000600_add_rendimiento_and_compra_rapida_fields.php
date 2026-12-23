<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->decimal('prod_rendimiento', 8, 4)->default(1)->after('prod_es_insumo');
        });

        Schema::table('comprobantes', function (Blueprint $table) {
            $table->string('origen_compra', 20)->nullable()->after('tipo_documento_id');
            $table->string('soporte_compra', 255)->nullable()->after('origen_compra');
            $table->string('evidencia_compra', 255)->nullable()->after('soporte_compra');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->decimal('cantidad', 12, 4)->nullable()->change();
            $table->decimal('rendimiento', 8, 4)->default(1)->after('cantidad');
        });

        Schema::table('caja_chica_movimientos', function (Blueprint $table) {
            $table->unsignedBigInteger('comprobante_id')->nullable()->after('compra_id');
        });
    }

    public function down(): void
    {
        Schema::table('caja_chica_movimientos', function (Blueprint $table) {
            $table->dropColumn('comprobante_id');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('rendimiento');
            $table->integer('cantidad')->nullable()->change();
        });

        Schema::table('comprobantes', function (Blueprint $table) {
            $table->dropColumn(['origen_compra', 'soporte_compra', 'evidencia_compra']);
        });

        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn('prod_rendimiento');
        });
    }
};
