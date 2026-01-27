<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Chart of Accounts
        Schema::create('cont_cuentas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 255);
            $table->enum('tipo', ['ACTIVO', 'PASIVO', 'PATRIMONIO', 'INGRESO', 'GASTO']);
            $table->enum('naturaleza', ['DEUDORA', 'ACREEDORA']);
            $table->boolean('permite_movimiento')->default(true);
            $table->unsignedBigInteger('padre_id')->nullable();
            $table->timestamps();

            $table->foreign('padre_id')->references('id')->on('cont_cuentas');
        });

        // 2. Journal Entry Header
        Schema::create('cont_asientos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('empresa_id');
            $table->date('fecha');
            $table->string('glosa', 500);
            $table->string('referencia_tipo')->nullable(); // Venta, Compra, Traslado, etc.
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->unsignedBigInteger('comprobante_id')->nullable();
            $table->unsignedBigInteger('usuario_id');
            $table->timestamps();

            // Foreign keys depends on your existing table types (unsignedInteger vs unsignedBigInteger)
            // For now keeping it simple without hard FK to empresa if type mismatch
        });

        // 3. Journal Entry Details
        Schema::create('cont_asiento_detalles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('asiento_id');
            $table->unsignedBigInteger('cuenta_id');
            $table->decimal('debe', 15, 2)->default(0);
            $table->decimal('haber', 15, 2)->default(0);
            $table->string('nota', 255)->nullable();
            $table->timestamps();

            $table->foreign('asiento_id')->references('id')->on('cont_asientos')->onDelete('cascade');
            $table->foreign('cuenta_id')->references('id')->on('cont_cuentas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cont_asiento_detalles');
        Schema::dropIfExists('cont_asientos');
        Schema::dropIfExists('cont_cuentas');
    }
};
