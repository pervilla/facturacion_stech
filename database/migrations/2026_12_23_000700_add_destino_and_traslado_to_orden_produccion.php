<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orden_produccion', function (Blueprint $table) {
            $table->unsignedInteger('almacen_destino_id')->nullable()->after('almacen_id');
            $table->unsignedBigInteger('traslado_id')->nullable()->after('almacen_destino_id');
        });
    }

    public function down(): void
    {
        Schema::table('orden_produccion', function (Blueprint $table) {
            $table->dropColumn(['almacen_destino_id', 'traslado_id']);
        });
    }
};
