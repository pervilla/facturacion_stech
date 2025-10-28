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
            $table->string('codigo')->unique();
            $table->string('nombre');
            $table->integer('alm_id');
            $table->bigInteger('usuario_id');
            $table->enum('estado', ['en_proceso', 'finalizado', 'cancelado'])->default('en_proceso');
            $table->text('observaciones')->nullable();
            $table->timestamp('fecha_inicio');
            $table->timestamp('fecha_finalizacion')->nullable();
            $table->integer('total_productos')->default(0);
            $table->integer('productos_contados')->default(0);
            $table->decimal('valor_diferencia_total', 15, 2)->default(0);
            $table->timestamps();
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
