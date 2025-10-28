<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CrearTablasFinancieras extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finanzas:crear-tablas';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crear tablas del sistema financiero';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🏗️ Creando tablas del sistema financiero...');

        try {
            // Crear tabla categorias_financieras
            DB::statement("
                CREATE TABLE IF NOT EXISTS categorias_financieras (
                    id BIGINT PRIMARY KEY AUTO_INCREMENT,
                    nombre VARCHAR(100) NOT NULL,
                    tipo ENUM('ingreso', 'egreso') NOT NULL,
                    color VARCHAR(7) DEFAULT '#007bff',
                    icono VARCHAR(50) DEFAULT 'fas fa-money-bill',
                    activo BOOLEAN DEFAULT TRUE,
                    orden INT DEFAULT 0,
                    created_at TIMESTAMP NULL,
                    updated_at TIMESTAMP NULL
                )
            ");
            $this->line('✅ Tabla categorias_financieras creada');

            // Crear tabla subcategorias_financieras
            DB::statement("
                CREATE TABLE IF NOT EXISTS subcategorias_financieras (
                    id BIGINT PRIMARY KEY AUTO_INCREMENT,
                    categoria_id BIGINT NOT NULL,
                    nombre VARCHAR(100) NOT NULL,
                    activo BOOLEAN DEFAULT TRUE,
                    orden INT DEFAULT 0,
                    created_at TIMESTAMP NULL,
                    updated_at TIMESTAMP NULL,
                    FOREIGN KEY (categoria_id) REFERENCES categorias_financieras(id) ON DELETE CASCADE
                )
            ");
            $this->line('✅ Tabla subcategorias_financieras creada');

            // Crear tabla movimientos_financieros (sin foreign keys por ahora)
            DB::statement("
                CREATE TABLE IF NOT EXISTS movimientos_financieros (
                    id BIGINT PRIMARY KEY AUTO_INCREMENT,
                    fecha DATE NOT NULL,
                    tipo ENUM('ingreso', 'egreso') NOT NULL,
                    categoria_id BIGINT NOT NULL,
                    subcategoria_id BIGINT NULL,
                    concepto VARCHAR(255) NOT NULL,
                    monto DECIMAL(15,2) NOT NULL,

                    comprobante_id INT NULL,
                    import_fact_id INT NULL,
                    caja_movimiento_id INT NULL,
                    proveedor_id INT NULL,
                    cliente_id INT NULL,

                    estado_pago ENUM('pendiente', 'pagado', 'parcial', 'vencido') DEFAULT 'pendiente',
                    fecha_vencimiento DATE NULL,
                    fecha_pago DATE NULL,
                    metodo_pago ENUM('efectivo', 'transferencia', 'tarjeta', 'yape', 'plin', 'cheque', 'deposito') NULL,

                    numero_documento VARCHAR(50) NULL,
                    observaciones TEXT NULL,
                    archivo_adjunto VARCHAR(255) NULL,

                    monto_pagado DECIMAL(15,2) DEFAULT 0,
                    monto_pendiente DECIMAL(15,2) DEFAULT 0,

                    usuario_id INT NOT NULL,
                    created_at TIMESTAMP NULL,
                    updated_at TIMESTAMP NULL,

                    INDEX idx_fecha_tipo (fecha, tipo),
                    INDEX idx_estado_pago (estado_pago),
                    INDEX idx_comprobante (comprobante_id),
                    INDEX idx_proveedor (proveedor_id),
                    INDEX idx_cliente (cliente_id)
                )
            ");
            $this->line('✅ Tabla movimientos_financieros creada');

            $this->info('🎉 Todas las tablas creadas exitosamente!');

        } catch (\Exception $e) {
            $this->error('❌ Error al crear tablas: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
