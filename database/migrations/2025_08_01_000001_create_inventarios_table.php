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
        Schema::create('inventarios', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique(); // Código único del inventario
            $table->string('nombre'); // Nombre descriptivo del inventario
            $table->unsignedInteger('alm_id'); // ID del almacén
            $table->unsignedBigInteger('usuario_id'); // Usuario que realiza el inventario
            $table->enum('estado', ['en_proceso', 'finalizado', 'cancelado'])->default('en_proceso');
            $table->text('observaciones')->nullable();
            $table->timestamp('fecha_inicio');
            $table->timestamp('fecha_finalizacion')->nullable();
            $table->integer('total_productos')->default(0); // Total de productos a contar
            $table->integer('productos_contados')->default(0); // Productos ya contados
            $table->decimal('valor_diferencia_total', 15, 2)->default(0); // Valor total de las diferencias
            $table->timestamps();

            // $table->foreign('alm_id')->references('alm_id')->on('almacenes')->onDelete('cascade');
            // $table->foreign('usuario_id')->references('id')->on('users')->onDelete('cascade');
            
            $table->index(['alm_id', 'estado']);
            $table->index('fecha_inicio');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventarios');
    }
};
