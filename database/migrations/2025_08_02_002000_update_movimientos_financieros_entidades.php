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
        Schema::table('movimientos_financieros', function (Blueprint $table) {
            // Agregar nueva columna para entidades comerciales
            $table->unsignedBigInteger('entidad_comercial_id')->nullable()->after('caja_movimiento_id');
            
            // Agregar índice para mejor rendimiento
            $table->index('entidad_comercial_id');
            
            // Nota: Mantenemos las columnas cliente_id y proveedor_id por compatibilidad
            // Se pueden eliminar después de migrar los datos
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movimientos_financieros', function (Blueprint $table) {
            $table->dropIndex(['entidad_comercial_id']);
            $table->dropColumn('entidad_comercial_id');
        });
    }
};
