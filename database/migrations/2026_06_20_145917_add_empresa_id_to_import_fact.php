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
        Schema::table('import_fact', function (Blueprint $table) {
            $table->unsignedInteger('empresa_id')->nullable()->after('prov_id');
        });
    }

    public function down(): void
    {
        Schema::table('import_fact', function (Blueprint $table) {
            $table->dropColumn('empresa_id');
        });
    }
};
