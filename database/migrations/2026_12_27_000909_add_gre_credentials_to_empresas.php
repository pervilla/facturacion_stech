<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            if (! Schema::hasColumn('empresas', 'sunat_gre_client_id')) {
                $table->string('sunat_gre_client_id', 255)->nullable()->after('sunat_client_secret');
            }
            if (! Schema::hasColumn('empresas', 'sunat_gre_client_secret')) {
                $table->string('sunat_gre_client_secret', 255)->nullable()->after('sunat_gre_client_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            if (Schema::hasColumn('empresas', 'sunat_gre_client_id')) {
                $table->dropColumn('sunat_gre_client_id');
            }
            if (Schema::hasColumn('empresas', 'sunat_gre_client_secret')) {
                $table->dropColumn('sunat_gre_client_secret');
            }
        });
    }
};
