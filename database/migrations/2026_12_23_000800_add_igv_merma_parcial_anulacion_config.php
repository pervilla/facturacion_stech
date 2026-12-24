<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->decimal('igv_porcentaje', 5, 2)->default(18)->after('activo');
        });

        Schema::table('almacenes', function (Blueprint $table) {
            $table->boolean('es_taller')->default(false)->after('alm_estado');
        });

        DB::table('almacenes')->where('alm_nombre', 'like', '%TALLER%')->update(['es_taller' => 1]);

        Schema::table('orden_produccion', function (Blueprint $table) {
            $table->text('motivo_anulacion')->nullable()->after('observaciones');
            $table->unsignedBigInteger('anulado_por')->nullable()->after('motivo_anulacion');
            $table->timestamp('anulado_at')->nullable()->after('anulado_por');
        });

        Schema::table('orden_produccion_detalles', function (Blueprint $table) {
            $table->decimal('merma_cantidad', 12, 4)->default(0)->after('cantidad_producida');
            $table->decimal('merma_costo', 14, 4)->default(0)->after('merma_cantidad');
        });

        Schema::table('requerimientos_produccion', function (Blueprint $table) {
            $table->decimal('cantidad_atendida', 12, 2)->default(0)->after('cantidad');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->decimal('costo', 14, 6)->default(0)->change();
            $table->decimal('precio_base', 14, 6)->default(0)->change();
            $table->decimal('importe', 14, 6)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('costo', 10, 3)->default(0)->change();
            $table->decimal('precio_base', 11, 2)->default(0)->change();
            $table->float('importe', 10, 2)->nullable()->change();
        });

        Schema::table('requerimientos_produccion', function (Blueprint $table) {
            $table->dropColumn('cantidad_atendida');
        });

        Schema::table('orden_produccion_detalles', function (Blueprint $table) {
            $table->dropColumn(['merma_cantidad', 'merma_costo']);
        });

        Schema::table('orden_produccion', function (Blueprint $table) {
            $table->dropColumn(['motivo_anulacion', 'anulado_por', 'anulado_at']);
        });

        Schema::table('almacenes', function (Blueprint $table) {
            $table->dropColumn('es_taller');
        });

        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn('igv_porcentaje');
        });
    }
};
