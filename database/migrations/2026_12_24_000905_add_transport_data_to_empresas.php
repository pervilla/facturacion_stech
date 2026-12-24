<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->string('transporte_placa', 20)->nullable()->after('igv_porcentaje');
            $table->string('transporte_chofer_tipo_doc', 5)->default('1')->after('transporte_placa');
            $table->string('transporte_chofer_doc', 20)->nullable()->after('transporte_chofer_tipo_doc');
            $table->string('transporte_chofer_nombres', 100)->nullable()->after('transporte_chofer_doc');
            $table->string('transporte_chofer_apellidos', 100)->nullable()->after('transporte_chofer_nombres');
            $table->string('transporte_chofer_licencia', 30)->nullable()->after('transporte_chofer_apellidos');
        });
    }

    public function down(): void
    {
        Schema::table('empresas', function (Blueprint $table) {
            $table->dropColumn([
                'transporte_placa',
                'transporte_chofer_tipo_doc',
                'transporte_chofer_doc',
                'transporte_chofer_nombres',
                'transporte_chofer_apellidos',
                'transporte_chofer_licencia',
            ]);
        });
    }
};
