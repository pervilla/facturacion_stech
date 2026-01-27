<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->unsignedInteger('unidad_id')->nullable()->after('cantidad_base');
        });
    }

    public function down()
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->dropColumn('unidad_id');
        });
    }
};
