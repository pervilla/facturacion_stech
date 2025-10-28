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
            $table->unsignedBigInteger('inventario_id');
            $table->unsignedInteger('prod_id'); // ID del producto
            $table->string('producto_codigo'); // Código del producto (para histórico)
            $table->string('producto_nombre'); // Nombre del producto (para histórico)
            $table->integer('stock_sistema'); // Stock según el sistema
            $table->integer('stock_fisico')->nullable(); // Stock físico contado
            $table->integer('diferencia')->default(0); // Diferencia (físico - sistema)
            $table->decimal('costo_unitario', 10, 4)->default(0); // Costo unitario del producto
            $table->decimal('valor_diferencia', 15, 2)->default(0); // Valor de la diferencia (diferencia * costo)
            $table->enum('estado', ['pendiente', 'contado', 'revisado'])->default('pendiente');
            $table->text('observaciones')->nullable();
            $table->timestamp('fecha_conteo')->nullable();
            $table->unsignedBigInteger('usuario_conteo_id')->nullable(); // Usuario que realizó el conteo
            $table->timestamps();

            // $table->foreign('inventario_id')->references('id')->on('inventarios')->onDelete('cascade');
            // $table->foreign('prod_id')->references('prod_id')->on('productos')->onDelete('cascade');
            // $table->foreign('usuario_conteo_id')->references('id')->on('users')->onDelete('set null');
            
            $table->unique(['inventario_id', 'prod_id']);
            $table->index(['inventario_id', 'estado']);
            $table->index('estado');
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
