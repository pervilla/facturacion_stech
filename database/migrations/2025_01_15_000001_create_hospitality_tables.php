<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Tipos de servicio (Restaurante, Hotel, etc.)
        Schema::create('tipos_servicio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50);
            $table->string('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Mesas/Habitaciones
        Schema::create('unidades_servicio', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 100);
            $table->unsignedBigInteger('tipo_servicio_id');
            $table->integer('capacidad')->default(1);
            $table->decimal('precio_base', 10, 2)->default(0);
            $table->enum('estado', ['disponible', 'ocupado', 'reservado', 'mantenimiento'])->default('disponible');
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Órdenes/Cuentas de servicio
        Schema::create('ordenes_servicio', function (Blueprint $table) {
            $table->id();
            $table->string('numero_orden', 20)->unique();
            $table->unsignedBigInteger('unidad_servicio_id');
            $table->unsignedInteger('cliente_id')->nullable();
            $table->enum('estado', ['abierta', 'cerrada', 'facturada', 'cancelada'])->default('abierta');
            $table->datetime('fecha_apertura');
            $table->datetime('fecha_cierre')->nullable();
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->text('observaciones')->nullable();
            $table->unsignedBigInteger('usuario_apertura');
            $table->unsignedBigInteger('usuario_cierre')->nullable();
            $table->timestamps();
        });

        // Detalles de consumo en la orden
        Schema::create('orden_detalles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('orden_servicio_id');
            $table->unsignedInteger('producto_id');
            $table->integer('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('subtotal', 10, 2);
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('orden_detalles');
        Schema::dropIfExists('ordenes_servicio');
        Schema::dropIfExists('unidades_servicio');
        Schema::dropIfExists('tipos_servicio');
    }
};