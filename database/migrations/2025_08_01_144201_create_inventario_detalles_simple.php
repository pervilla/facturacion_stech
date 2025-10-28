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
        Schema::create('inventario_detalles', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('inventario_id');
            $table->integer('prod_id');
            $table->string('producto_codigo');
            $table->string('producto_nombre');
            $table->integer('stock_sistema');
            $table->integer('stock_fisico')->nullable();
            $table->integer('diferencia')->default(0);
            $table->decimal('costo_unitario', 10, 4)->default(0);
            $table->decimal('valor_diferencia', 15, 2)->default(0);
            $table->enum('estado', ['pendiente', 'contado', 'revisado'])->default('pendiente');
            $table->text('observaciones')->nullable();
            $table->timestamp('fecha_conteo')->nullable();
            $table->bigInteger('usuario_conteo_id')->nullable();
            $table->timestamps();

            $table->unique(['inventario_id', 'prod_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventario_detalles');
    }
};
