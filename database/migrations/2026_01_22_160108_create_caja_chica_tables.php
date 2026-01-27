<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('caja_chica', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->decimal('saldo', 10, 2)->default(0);
            $table->string('estado')->default('ABIERTA'); // ABIERTA, CERRADA
            $table->unsignedBigInteger('responsable_id')->nullable();
            $table->timestamps();
        });

        Schema::create('caja_chica_movimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_chica_id')->constrained('caja_chica')->onDelete('cascade');
            $table->string('tipo'); // INGRESO, EGRESO
            $table->decimal('monto', 10, 2);
            $table->string('concepto');
            $table->string('evidencia')->nullable(); // Foto, recibo, etc.
            $table->foreignId('compra_id')->nullable(); // Link opcional a una compra
            $table->foreignId('usuario_id');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('caja_chica_movimientos');
        Schema::dropIfExists('caja_chica');
    }
};
