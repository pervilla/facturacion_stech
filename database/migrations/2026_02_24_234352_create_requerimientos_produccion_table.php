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
        Schema::create('requerimientos_produccion', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('empresa_id')->nullable();
            $table->integer('producto_id');
            $table->decimal('cantidad', 12, 2);
            $table->integer('almacen_id')->nullable(); // alm_id is int in almacenes table
            $table->unsignedBigInteger('usuario_id');
            $table->string('estado')->default('PENDIENTE'); // PENDIENTE, APROBADO, RECHAZADO, CONSOLIDADO, ANULADO
            $table->unsignedBigInteger('orden_produccion_id')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->foreign('producto_id')->references('prod_id')->on('productos');
            $table->foreign('usuario_id')->references('id')->on('users');
            $table->foreign('orden_produccion_id')->references('id')->on('orden_produccion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requerimientos_produccion');
    }
};
