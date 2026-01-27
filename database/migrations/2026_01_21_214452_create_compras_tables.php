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
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('proveedor_id')->nullable(); // Puede ser null para compras sin proveedor registrado
            $table->date('fecha');
            $table->string('tipo_doc')->nullable(); // FACTURA, BOLETA, NOTA, RECIBO
            $table->string('serie_doc')->nullable();
            $table->string('numero_doc')->nullable();
            $table->decimal('total', 10, 2)->default(0);
            $table->string('estado')->default('BORRADOR'); // BORRADOR, FINALIZADO, ANULADO
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('usuario_id');
            $table->timestamps();
        });

        Schema::create('compra_detalles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('compra_id');
            $table->unsignedBigInteger('producto_id');
            $table->decimal('cantidad', 10, 2);
            $table->decimal('precio_unitario', 10, 2); // Costo unitario
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();

            $table->foreign('compra_id')->references('id')->on('compras')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compra_detalles');
        Schema::dropIfExists('compras');
    }
};
