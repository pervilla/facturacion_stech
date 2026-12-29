<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cobros y pagos aplicados a comprobantes al crédito (ventas y compras).
 * Permite controlar cuentas por cobrar / pagar sin copiar el comprobante.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('finanzas_pagos')) {
            return;
        }

        Schema::create('finanzas_pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('empresa_id')->nullable()->index();
            $table->unsignedInteger('comprobante_id')->nullable()->index();
            $table->enum('tipo', ['ingreso', 'egreso']);
            $table->decimal('monto', 15, 2);
            $table->date('fecha');
            $table->string('metodo_pago', 30)->nullable();
            $table->string('observacion', 255)->nullable();
            $table->unsignedInteger('usuario_id')->nullable();
            $table->timestamps();

            $table->index(['comprobante_id', 'tipo'], 'fin_pagos_comprobante_tipo_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finanzas_pagos');
    }
};
