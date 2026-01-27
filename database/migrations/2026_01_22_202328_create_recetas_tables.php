<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('recetas', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('producto_id'); // Producto Final (Pan Francés)
            $table->string('nombre'); // Nombre de receta (Receta Estándar)
            $table->decimal('cantidad_base', 10, 2)->default(1); // Cantidad producida por esta receta (ej: 100 panes)
            $table->string('descripcion')->nullable();
            $table->boolean('activa')->default(true);
            $table->timestamps();

            // Foreign key to productos if possible, assuming prod_id is the key
            // $table->foreign('producto_id')->references('prod_id')->on('productos');
        });

        Schema::create('receta_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receta_id')->constrained('recetas')->onDelete('cascade');
            $table->unsignedInteger('insumo_id'); // Producto Insumo (Harina)
            $table->unsignedInteger('unidad_id'); // Unidad del insumo (Kg)
            $table->decimal('cantidad', 12, 4); // Cantidad requerida (ej: 2.5000)
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('receta_detalles');
        Schema::dropIfExists('recetas');
    }
};
