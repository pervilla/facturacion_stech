<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1)->after('activa');
        });

        Schema::create('receta_historial', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('receta_id');
            $table->unsignedInteger('producto_id');
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->unsignedBigInteger('usuario_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receta_historial');
        Schema::table('recetas', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
