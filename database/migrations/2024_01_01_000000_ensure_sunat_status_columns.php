<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            // Verificar si las columnas no existen antes de agregarlas
            if (!Schema::hasColumn('comprobantes', 'enviado_sunat')) {
                $table->integer('enviado_sunat')->default(0)->after('com_adjunto_id');
            }
            
            if (!Schema::hasColumn('comprobantes', 'estado_sunat')) {
                $table->integer('estado_sunat')->default(0)->after('enviado_sunat');
            }
            
            if (!Schema::hasColumn('comprobantes', 'cod_sunat')) {
                $table->integer('cod_sunat')->nullable()->after('estado_sunat');
            }
            
            if (!Schema::hasColumn('comprobantes', 'des_sunat')) {
                $table->string('des_sunat')->nullable()->after('cod_sunat');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('comprobantes', function (Blueprint $table) {
            $table->dropColumn(['enviado_sunat', 'estado_sunat', 'cod_sunat', 'des_sunat']);
        });
    }
};