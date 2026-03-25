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
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('sunat_client_id')->nullable();
            $table->string('sunat_client_secret')->nullable();
            $table->string('factiliza_api_url')->nullable();
            $table->text('factiliza_bearer_token')->nullable();
            $table->string('factiliza_usuario')->nullable();
            $table->string('factiliza_password')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn([
                'sunat_client_id',
                'sunat_client_secret',
                'factiliza_api_url',
                'factiliza_bearer_token',
                'factiliza_usuario',
                'factiliza_password'
            ]);
        });
    }
};
