<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrarEntidadesFinancieras extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finanzas:migrar-entidades';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrar datos de cliente_id y proveedor_id a entidad_comercial_id';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔄 Migrando entidades financieras...');

        try {
            // Verificar si la columna existe
            $columnExists = DB::select("SHOW COLUMNS FROM movimientos_financieros LIKE 'entidad_comercial_id'");
            
            if (empty($columnExists)) {
                $this->line('📋 Agregando columna entidad_comercial_id...');
                DB::statement('ALTER TABLE movimientos_financieros ADD COLUMN entidad_comercial_id BIGINT UNSIGNED NULL AFTER caja_movimiento_id');
                DB::statement('ALTER TABLE movimientos_financieros ADD INDEX idx_entidad_comercial (entidad_comercial_id)');
                $this->line('✅ Columna agregada');
            } else {
                $this->line('✅ Columna entidad_comercial_id ya existe');
            }

            // Migrar datos de cliente_id
            $this->line('👥 Migrando clientes...');
            $clientesMigrados = DB::update("
                UPDATE movimientos_financieros mf
                INNER JOIN entidades_comerciales ec ON mf.cliente_id = ec.id
                SET mf.entidad_comercial_id = ec.id
                WHERE mf.cliente_id IS NOT NULL 
                AND mf.entidad_comercial_id IS NULL
                AND ec.es_cliente = 1
            ");
            $this->line("   ✅ $clientesMigrados registros de clientes migrados");

            // Migrar datos de proveedor_id
            $this->line('🏢 Migrando proveedores...');
            $proveedoresMigrados = DB::update("
                UPDATE movimientos_financieros mf
                INNER JOIN entidades_comerciales ec ON mf.proveedor_id = ec.id
                SET mf.entidad_comercial_id = ec.id
                WHERE mf.proveedor_id IS NOT NULL 
                AND mf.entidad_comercial_id IS NULL
                AND ec.es_proveedor = 1
            ");
            $this->line("   ✅ $proveedoresMigrados registros de proveedores migrados");

            // Estadísticas finales
            $totalConEntidad = DB::table('movimientos_financieros')
                ->whereNotNull('entidad_comercial_id')
                ->count();

            $totalSinEntidad = DB::table('movimientos_financieros')
                ->whereNull('entidad_comercial_id')
                ->where(function($query) {
                    $query->whereNotNull('cliente_id')
                          ->orWhereNotNull('proveedor_id');
                })
                ->count();

            $this->info("📊 Resumen de migración:");
            $this->line("   ✅ Registros con entidad_comercial_id: $totalConEntidad");
            $this->line("   ⚠️ Registros sin migrar: $totalSinEntidad");

            if ($totalSinEntidad > 0) {
                $this->warn("⚠️ Hay $totalSinEntidad registros que no se pudieron migrar.");
                $this->line("   Esto puede deberse a que las entidades no existen en entidades_comerciales");
                $this->line("   o no tienen los flags es_cliente/es_proveedor correctos.");
            }

            // Crear algunos datos de prueba con entidades
            $this->line('🧪 Creando datos de prueba con entidades...');
            $this->crearDatosPruebaConEntidades();

            $this->info('🎉 Migración completada exitosamente!');

        } catch (\Exception $e) {
            $this->error('❌ Error en migración: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    private function crearDatosPruebaConEntidades()
    {
        // Obtener algunas entidades comerciales
        $clientes = DB::table('entidades_comerciales')
            ->where('es_cliente', true)
            ->limit(3)
            ->get();

        $proveedores = DB::table('entidades_comerciales')
            ->where('es_proveedor', true)
            ->limit(3)
            ->get();

        // Obtener categorías
        $categoriaVentas = DB::table('categorias_financieras')
            ->where('nombre', 'Ventas')
            ->where('tipo', 'ingreso')
            ->first();

        $categoriaCompras = DB::table('categorias_financieras')
            ->where('nombre', 'Compras de Mercadería')
            ->where('tipo', 'egreso')
            ->first();

        $movimientosPrueba = [];

        // Crear ingresos con clientes
        if ($categoriaVentas && $clientes->count() > 0) {
            foreach ($clientes->take(2) as $index => $cliente) {
                $movimientosPrueba[] = [
                    'fecha' => now()->subDays($index + 1),
                    'tipo' => 'ingreso',
                    'categoria_id' => $categoriaVentas->id,
                    'concepto' => "DEMO - Venta a {$cliente->razon_social}",
                    'monto' => rand(200, 800),
                    'entidad_comercial_id' => $cliente->id,
                    'estado_pago' => 'pagado',
                    'fecha_pago' => now()->subDays($index + 1),
                    'metodo_pago' => 'efectivo',
                    'monto_pagado' => rand(200, 800),
                    'monto_pendiente' => 0,
                    'usuario_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
        }

        // Crear egresos con proveedores
        if ($categoriaCompras && $proveedores->count() > 0) {
            foreach ($proveedores->take(2) as $index => $proveedor) {
                $monto = rand(300, 1000);
                $movimientosPrueba[] = [
                    'fecha' => now()->subDays($index + 2),
                    'tipo' => 'egreso',
                    'categoria_id' => $categoriaCompras->id,
                    'concepto' => "DEMO - Compra a {$proveedor->razon_social}",
                    'monto' => $monto,
                    'entidad_comercial_id' => $proveedor->id,
                    'estado_pago' => $index === 0 ? 'pendiente' : 'pagado',
                    'fecha_vencimiento' => $index === 0 ? now()->addDays(15) : null,
                    'fecha_pago' => $index === 0 ? null : now()->subDays($index + 2),
                    'metodo_pago' => $index === 0 ? null : 'transferencia',
                    'monto_pagado' => $index === 0 ? 0 : $monto,
                    'monto_pendiente' => $index === 0 ? $monto : 0,
                    'usuario_id' => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
        }

        if (!empty($movimientosPrueba)) {
            DB::table('movimientos_financieros')->insert($movimientosPrueba);
            $this->line("   ✅ " . count($movimientosPrueba) . " movimientos de prueba creados con entidades");
        }
    }
}
