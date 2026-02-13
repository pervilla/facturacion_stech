<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Agregar AUTO_INCREMENT a productos_ecommerce.id
        DB::statement('ALTER TABLE productos_ecommerce MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
        
        // Agregar AUTO_INCREMENT a producto_categoria_ecommerce.id
        DB::statement('ALTER TABLE producto_categoria_ecommerce MODIFY COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remover AUTO_INCREMENT (no suele ser necesario revertir)
        DB::statement('ALTER TABLE productos_ecommerce MODIFY COLUMN id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE producto_categoria_ecommerce MODIFY COLUMN id BIGINT UNSIGNED NOT NULL');
    }
};
