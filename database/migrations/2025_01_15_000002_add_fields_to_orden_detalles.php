<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('orden_detalles', function (Blueprint $table) {
            $table->unsignedInteger('unidad_id')->after('producto_id');
            $table->decimal('costo', 10, 2)->default(0)->after('precio_unitario');
        });
    }

    public function down()
    {
        Schema::table('orden_detalles', function (Blueprint $table) {
            $table->dropColumn(['unidad_id', 'costo']);
        });
    }
};