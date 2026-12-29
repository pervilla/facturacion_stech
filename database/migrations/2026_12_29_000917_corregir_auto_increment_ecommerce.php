<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tablas del e-commerce cuyas PK quedaron sin AUTO_INCREMENT en la base legacy.
     */
    private array $tablas = [
        'clientes_ecommerce',
        'pedidos',
        'pedido_detalles',
    ];

    public function up(): void
    {
        foreach ($this->tablas as $tabla) {
            $this->asegurarAutoIncrement($tabla);
        }

        $this->corregirCarrito();
        $this->crearTablasFaltantes();
    }

    public function down(): void
    {
        // No se revierte: quitar AUTO_INCREMENT o borrar tablas del e-commerce rompería la tienda.
    }

    private function asegurarAutoIncrement(string $tabla): void
    {
        if (! Schema::hasTable($tabla)) {
            return;
        }

        $columna = DB::selectOne("SHOW COLUMNS FROM `{$tabla}` LIKE 'id'");
        if (! $columna) {
            return;
        }

        $extra = strtolower((string) ($columna->Extra ?? $columna->extra ?? ''));
        if (str_contains($extra, 'auto_increment')) {
            return;
        }

        DB::statement("ALTER TABLE `{$tabla}` MODIFY COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT");
    }

    private function corregirCarrito(): void
    {
        if (! Schema::hasTable('carrito')) {
            return;
        }

        $pk = DB::selectOne("SHOW KEYS FROM `carrito` WHERE Key_name = 'PRIMARY'");

        if (! $pk) {
            $columnaId = DB::selectOne("SHOW COLUMNS FROM `carrito` LIKE 'id'");
            $columnaTemporal = DB::selectOne("SHOW COLUMNS FROM `carrito` LIKE '_id_tmp'");

            if (! $columnaTemporal) {
                DB::statement("ALTER TABLE `carrito` ADD COLUMN `_id_tmp` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");

                if (! $columnaTemporal && $columnaId) {
                    DB::statement("ALTER TABLE `carrito` DROP COLUMN `id`");
                }

                DB::statement("ALTER TABLE `carrito` CHANGE `_id_tmp` `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT");
            }
        } else {
            $this->asegurarAutoIncrement('carrito');
        }

        $indice = DB::selectOne("SELECT INDEX_NAME
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'carrito'
              AND NON_UNIQUE = 0
              AND COLUMN_NAME IN ('cliente_id', 'producto_ecommerce_id')
            GROUP BY INDEX_NAME
            HAVING COUNT(DISTINCT COLUMN_NAME) = 2
            LIMIT 1");
        if (! $indice) {
            // Limpiar duplicados legacy (misma pareja cliente/producto) antes del índice único.
            DB::statement("DELETE c1 FROM `carrito` c1 INNER JOIN `carrito` c2
                ON c1.cliente_id = c2.cliente_id
                AND c1.producto_ecommerce_id = c2.producto_ecommerce_id
                AND c1.id > c2.id");

            DB::statement("ALTER TABLE `carrito` ADD UNIQUE KEY `carrito_cliente_producto_unique` (`cliente_id`, `producto_ecommerce_id`)");
        }
    }

    private function crearTablasFaltantes(): void
    {
        if (! Schema::hasTable('direcciones_clientes')) {
            Schema::create('direcciones_clientes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cliente_id')->constrained('clientes_ecommerce')->onDelete('cascade');
                $table->string('alias', 50);
                $table->string('direccion');
                $table->string('referencia')->nullable();
                $table->string('distrito', 100);
                $table->string('provincia', 100)->default('Lima');
                $table->string('departamento', 100)->default('Lima');
                $table->string('codigo_postal', 10)->nullable();
                $table->boolean('predeterminada')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('favoritos')) {
            Schema::create('favoritos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cliente_id')->constrained('clientes_ecommerce')->onDelete('cascade');
                $table->foreignId('producto_ecommerce_id')->constrained('productos_ecommerce')->onDelete('cascade');
                $table->timestamps();
                $table->unique(['cliente_id', 'producto_ecommerce_id']);
            });
        }
    }
};
