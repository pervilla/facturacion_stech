<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('orden_produccion', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->date('fecha_entrega')->nullable();
            $table->unsignedBigInteger('responsable_id')->nullable(); // User ID
            $table->string('estado')->default('PENDIENTE'); // PENDIENTE, EN_PROCESO, FINALIZADO, ANULADO
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });

        Schema::create('orden_produccion_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('orden_produccion')->onDelete('cascade');
            $table->unsignedInteger('producto_id'); // Producto a producir
            $table->unsignedBigInteger('receta_id')->nullable(); // Receta usada
            $table->decimal('cantidad_programada', 12, 4);
            $table->decimal('cantidad_producida', 12, 4)->default(0);
            $table->decimal('costo_unitario', 12, 4)->default(0); // Costo real al momento de finalizar
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('orden_produccion_detalles');
        Schema::dropIfExists('orden_produccion');
    }
};
