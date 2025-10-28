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
        // Tabla para productos del e-commerce
        Schema::create('productos_ecommerce', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('producto_id'); // Referencia a productos existentes
            $table->boolean('activo')->default(true);
            $table->boolean('destacado')->default(false);
            $table->boolean('banner_principal')->default(false);
            $table->integer('orden')->default(0);
            $table->decimal('precio_online', 10, 2)->nullable(); // Precio específico para online
            $table->integer('stock_minimo')->default(0);
            $table->text('descripcion_corta')->nullable();
            $table->text('descripcion_larga')->nullable();
            $table->json('imagenes')->nullable(); // Array de rutas de imágenes
            $table->string('slug')->unique()->nullable();
            $table->json('tags')->nullable(); // Etiquetas para búsqueda
            $table->timestamps();
            
            $table->index(['activo', 'destacado']);
            $table->index(['banner_principal']);
            $table->index(['orden']);
        });

        // Tabla para categorías del e-commerce
        Schema::create('categorias_ecommerce', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('slug')->unique();
            $table->text('descripcion')->nullable();
            $table->string('imagen')->nullable();
            $table->string('color', 7)->default('#007bff');
            $table->boolean('activo')->default(true);
            $table->integer('orden')->default(0);
            $table->timestamps();
        });

        // Tabla pivot para productos y categorías e-commerce
        Schema::create('producto_categoria_ecommerce', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_ecommerce_id')->constrained('productos_ecommerce')->onDelete('cascade');
            $table->foreignId('categoria_ecommerce_id')->constrained('categorias_ecommerce')->onDelete('cascade');
            $table->timestamps();
        });

        // Tabla para clientes del e-commerce
        Schema::create('clientes_ecommerce', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('apellidos');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('telefono')->nullable();
            $table->string('dni', 8)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->enum('genero', ['M', 'F', 'O'])->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamp('ultimo_acceso')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        // Tabla para direcciones de clientes
        Schema::create('direcciones_clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes_ecommerce')->onDelete('cascade');
            $table->string('alias', 50); // Casa, Trabajo, etc.
            $table->string('direccion');
            $table->string('referencia')->nullable();
            $table->string('distrito', 100);
            $table->string('provincia', 100)->default('Lima');
            $table->string('departamento', 100)->default('Lima');
            $table->string('codigo_postal', 10)->nullable();
            $table->boolean('predeterminada')->default(false);
            $table->timestamps();
        });

        // Tabla para pedidos
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('numero_pedido', 20)->unique();
            $table->foreignId('cliente_id')->constrained('clientes_ecommerce');
            $table->enum('estado', ['pendiente', 'confirmado', 'preparando', 'enviado', 'entregado', 'cancelado'])->default('pendiente');
            
            // Datos del cliente (snapshot)
            $table->string('cliente_nombre');
            $table->string('cliente_email');
            $table->string('cliente_telefono');
            
            // Dirección de entrega
            $table->text('direccion_entrega');
            $table->string('distrito_entrega');
            
            // Totales
            $table->decimal('subtotal', 10, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('costo_envio', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            
            // Método de pago
            $table->enum('metodo_pago', ['yape', 'plin', 'deposito', 'transferencia', 'efectivo']);
            $table->enum('estado_pago', ['pendiente', 'pagado', 'rechazado'])->default('pendiente');
            $table->string('comprobante_pago')->nullable(); // Ruta del archivo
            $table->text('observaciones_pago')->nullable();
            
            // Fechas importantes
            $table->timestamp('fecha_confirmacion')->nullable();
            $table->timestamp('fecha_envio')->nullable();
            $table->timestamp('fecha_entrega')->nullable();
            
            // Observaciones
            $table->text('observaciones')->nullable();
            $table->text('observaciones_admin')->nullable();
            
            $table->timestamps();
            
            $table->index(['estado']);
            $table->index(['estado_pago']);
            $table->index(['fecha_confirmacion']);
        });

        // Tabla para detalles de pedidos
        Schema::create('pedido_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->onDelete('cascade');
            $table->unsignedInteger('producto_id'); // Referencia al producto original
            $table->string('producto_codigo');
            $table->string('producto_nombre');
            $table->text('producto_descripcion')->nullable();
            $table->decimal('precio_unitario', 10, 2);
            $table->integer('cantidad');
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });

        // Tabla para carrito de compras
        Schema::create('carrito', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes_ecommerce')->onDelete('cascade');
            $table->foreignId('producto_ecommerce_id')->constrained('productos_ecommerce')->onDelete('cascade');
            $table->integer('cantidad');
            $table->timestamps();
            
            $table->unique(['cliente_id', 'producto_ecommerce_id']);
        });

        // Tabla para wishlist/favoritos
        Schema::create('favoritos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes_ecommerce')->onDelete('cascade');
            $table->foreignId('producto_ecommerce_id')->constrained('productos_ecommerce')->onDelete('cascade');
            $table->timestamps();
            
            $table->unique(['cliente_id', 'producto_ecommerce_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('favoritos');
        Schema::dropIfExists('carrito');
        Schema::dropIfExists('pedido_detalles');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('direcciones_clientes');
        Schema::dropIfExists('clientes_ecommerce');
        Schema::dropIfExists('producto_categoria_ecommerce');
        Schema::dropIfExists('categorias_ecommerce');
        Schema::dropIfExists('productos_ecommerce');
    }
};
