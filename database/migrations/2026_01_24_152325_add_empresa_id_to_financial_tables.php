<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->unsignedInteger('empresa_id')->nullable()->after('id');
        });

        Schema::table('caja_chica', function (Blueprint $table) {
            $table->unsignedInteger('empresa_id')->nullable()->after('id');
        });

        Schema::table('movimientos_financieros', function (Blueprint $table) {
            $table->unsignedInteger('empresa_id')->nullable()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropColumn('empresa_id');
        });

        Schema::table('caja_chica', function (Blueprint $table) {
            $table->dropColumn('empresa_id');
        });

        Schema::table('movimientos_financieros', function (Blueprint $table) {
            $table->dropColumn('empresa_id');
        });
    }
};
