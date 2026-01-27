<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias_financieras', function (Blueprint $table) {
            $table->unsignedBigInteger('cont_cuenta_id')->nullable()->after('tipo');
            $table->string('tipo_gasto_ref', 20)->nullable()->after('cont_cuenta_id'); // personal, servicios, insumos, otros
            
            $table->foreign('cont_cuenta_id')->references('id')->on('cont_cuentas');
        });
    }

    public function down(): void
    {
        Schema::table('categorias_financieras', function (Blueprint $table) {
            $table->dropForeign(['cont_cuenta_id']);
            $table->dropColumn(['cont_cuenta_id', 'tipo_gasto_ref']);
        });
    }
};
