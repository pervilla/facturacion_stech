<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Producto Almacen: Cambiar saldo de int a decimal
        Schema::table('producto_almacen', function (Blueprint $table) {
            $table->decimal('saldo', 15, 4)->change();
            $table->decimal('minimo', 15, 4)->nullable()->change();
            $table->decimal('maximo', 15, 4)->nullable()->change();
        });

        // Producto Unidades: Cambiar costo y factor a decimal
        Schema::table('producto_unidades', function (Blueprint $table) {
            $table->decimal('costo', 15, 4)->change();
            $table->decimal('factor_conversion', 15, 4)->change();
        });
    }

    public function down()
    {
        // Opcional: revertir a los tipos originales si es necesario
    }
};
