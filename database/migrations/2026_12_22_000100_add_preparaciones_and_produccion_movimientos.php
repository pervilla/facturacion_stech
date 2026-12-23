<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('prod_es_preparacion')->default(false)->after('prod_es_insumo');
            $table->boolean('prod_maneja_stock')->default(true)->after('prod_es_preparacion');
        });

        Schema::create('produccion_movimientos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('orden_id')->nullable()->index();
            $table->unsignedBigInteger('detalle_orden_id')->nullable()->index();
            $table->unsignedInteger('producto_id')->index();
            $table->string('tipo', 20);
            $table->decimal('cantidad', 15, 6);
            $table->decimal('costo_unitario', 15, 6)->default(0);
            $table->decimal('costo_total', 15, 6)->default(0);
            $table->unsignedInteger('almacen_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produccion_movimientos');

        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['prod_es_preparacion', 'prod_maneja_stock']);
        });
    }
};
