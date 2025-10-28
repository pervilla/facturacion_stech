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
        Schema::create('movimientos_financieros', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->enum('tipo', ['ingreso', 'egreso']);
            $table->foreignId('categoria_id')->constrained('categorias_financieras');
            $table->foreignId('subcategoria_id')->nullable()->constrained('subcategorias_financieras');
            $table->string('concepto');
            $table->decimal('monto', 15, 2);
            
            // Referencias a otros sistemas
            $table->unsignedInteger('comprobante_id')->nullable();
            $table->unsignedInteger('import_fact_id')->nullable();
            $table->unsignedInteger('caja_movimiento_id')->nullable();
            $table->unsignedInteger('proveedor_id')->nullable();
            $table->unsignedInteger('cliente_id')->nullable();
            
            // Control de pagos
            $table->enum('estado_pago', ['pendiente', 'pagado', 'parcial', 'vencido'])->default('pendiente');
            $table->date('fecha_vencimiento')->nullable();
            $table->date('fecha_pago')->nullable();
            $table->enum('metodo_pago', ['efectivo', 'transferencia', 'tarjeta', 'yape', 'plin', 'cheque', 'deposito'])->nullable();
            
            // Información adicional
            $table->string('numero_documento', 50)->nullable();
            $table->text('observaciones')->nullable();
            $table->string('archivo_adjunto')->nullable();
            
            // Para pagos parciales
            $table->decimal('monto_pagado', 15, 2)->default(0);
            $table->decimal('monto_pendiente', 15, 2)->default(0);
            
            // Auditoría
            $table->unsignedInteger('usuario_id');
            $table->timestamps();
            
            // Índices para mejor rendimiento
            $table->index(['fecha', 'tipo']);
            $table->index(['estado_pago']);
            $table->index(['comprobante_id']);
            $table->index(['proveedor_id']);
            $table->index(['cliente_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimientos_financieros');
    }
};
