<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('traslados', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->unsignedInteger('almacen_origen_id');
            $table->unsignedInteger('almacen_destino_id');
            $table->string('estado')->default('PENDIENTE'); // PENDIENTE, COMPLETADO, ANULADO
            $table->unsignedBigInteger('usuario_id');
            $table->string('observaciones')->nullable();
            $table->timestamps();

            // Foreign keys to almacenes
            // $table->foreign('almacen_origen_id')->references('alm_id')->on('almacenes');
            // $table->foreign('almacen_destino_id')->references('alm_id')->on('almacenes');
        });

        Schema::create('traslado_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('traslado_id')->constrained('traslados')->onDelete('cascade');
            $table->unsignedInteger('producto_id');
            $table->unsignedInteger('unidad_id');
            $table->decimal('cantidad', 15, 4);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('traslado_detalles');
        Schema::dropIfExists('traslados');
    }
};
