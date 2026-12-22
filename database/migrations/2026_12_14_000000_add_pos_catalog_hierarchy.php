<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categoria', function (Blueprint $table) {
            if (!Schema::hasColumn('categoria', 'cat_mostrar_pos')) {
                $table->boolean('cat_mostrar_pos')->default(true)->after('cat_funcion');
            }
            if (!Schema::hasColumn('categoria', 'cat_orden')) {
                $table->integer('cat_orden')->default(0)->after('cat_mostrar_pos');
            }
        });

        Schema::table('productos', function (Blueprint $table) {
            if (!Schema::hasColumn('productos', 'prod_padre_id')) {
                $table->integer('prod_padre_id')->nullable()->after('prod_categoria_id');
                $table->index('prod_padre_id');
            }
            if (!Schema::hasColumn('productos', 'prod_presentacion')) {
                $table->string('prod_presentacion', 100)->nullable()->after('prod_padre_id');
            }
            if (!Schema::hasColumn('productos', 'prod_orden')) {
                $table->integer('prod_orden')->default(0)->after('prod_presentacion');
            }
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            if (Schema::hasColumn('productos', 'prod_orden')) {
                $table->dropColumn('prod_orden');
            }
            if (Schema::hasColumn('productos', 'prod_presentacion')) {
                $table->dropColumn('prod_presentacion');
            }
            if (Schema::hasColumn('productos', 'prod_padre_id')) {
                $table->dropIndex(['prod_padre_id']);
                $table->dropColumn('prod_padre_id');
            }
        });

        Schema::table('categoria', function (Blueprint $table) {
            if (Schema::hasColumn('categoria', 'cat_orden')) {
                $table->dropColumn('cat_orden');
            }
            if (Schema::hasColumn('categoria', 'cat_mostrar_pos')) {
                $table->dropColumn('cat_mostrar_pos');
            }
        });
    }
};
