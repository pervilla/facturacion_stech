<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('modo_precio', 10)->default('unit')->after('rendimiento');
            $table->decimal('total_pagado', 14, 2)->nullable()->after('modo_precio');
        });
    }

    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn(['modo_precio', 'total_pagado']);
        });
    }
};
