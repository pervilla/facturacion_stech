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
        Schema::create('categorias_financieras', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->enum('tipo', ['ingreso', 'egreso']);
            $table->string('color', 7)->default('#007bff');
            $table->string('icono', 50)->default('fas fa-money-bill');
            $table->boolean('activo')->default(true);
            $table->integer('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('subcategorias_financieras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias_financieras')->onDelete('cascade');
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);
            $table->integer('orden')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subcategorias_financieras');
        Schema::dropIfExists('categorias_financieras');
    }
};
