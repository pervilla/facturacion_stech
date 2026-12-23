<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producto_unidades', function (Blueprint $table) {
            $table->decimal('costo', 15, 6)->change();
        });
    }

    public function down(): void
    {
        Schema::table('producto_unidades', function (Blueprint $table) {
            $table->decimal('costo', 15, 4)->change();
        });
    }
};
