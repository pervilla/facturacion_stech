<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Arreglar el campo id para que tenga AUTO_INCREMENT
        DB::statement('ALTER TABLE movimientos_financieros MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revertir el cambio
        DB::statement('ALTER TABLE movimientos_financieros MODIFY id BIGINT UNSIGNED NOT NULL');
    }
};