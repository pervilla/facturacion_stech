<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('caja_chica', function (Blueprint $table) {
            $table->timestamp('fecha_cierre')->nullable()->after('responsable_id');
            $table->unsignedBigInteger('cerrada_por')->nullable()->after('fecha_cierre');
            $table->decimal('saldo_final', 10, 2)->nullable()->after('cerrada_por');
            $table->decimal('diferencia_arqueo', 10, 2)->default(0)->after('saldo_final');
            $table->text('observaciones_cierre')->nullable()->after('diferencia_arqueo');
        });

        Schema::table('inventario_detalles', function (Blueprint $table) {
            $table->decimal('stock_sistema', 12, 4)->default(0)->change();
            $table->decimal('stock_fisico', 12, 4)->nullable()->change();
            $table->decimal('diferencia', 12, 4)->default(0)->change();
            $table->decimal('costo_unitario', 14, 6)->default(0)->change();
            $table->decimal('valor_diferencia', 15, 2)->default(0)->change();
        });

        DB::table('caja_chica')->whereNull('empresa_id')->update(['empresa_id' => 1]);
    }

    public function down(): void
    {
        Schema::table('inventario_detalles', function (Blueprint $table) {
            $table->integer('stock_sistema')->default(0)->change();
            $table->integer('stock_fisico')->nullable()->change();
            $table->integer('diferencia')->default(0)->change();
            $table->decimal('costo_unitario', 10, 4)->default(0)->change();
            $table->decimal('valor_diferencia', 15, 2)->default(0)->change();
        });

        Schema::table('caja_chica', function (Blueprint $table) {
            $table->dropColumn(['fecha_cierre', 'cerrada_por', 'saldo_final', 'diferencia_arqueo', 'observaciones_cierre']);
        });
    }
};
