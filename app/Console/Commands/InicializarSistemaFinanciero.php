<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\MovimientoFinanciero;
use App\Models\Comprobante;

class InicializarSistemaFinanciero extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finanzas:inicializar {--migrar-ventas : Migrar ventas existentes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Inicializar el sistema financiero completo';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Inicializando Sistema Financiero...');

        try {
            // Paso 1: Crear tablas
            $this->line('📋 Paso 1: Creando tablas...');
            $this->call('finanzas:crear-tablas');

            // Paso 2: Crear categorías
            $this->line('📊 Paso 2: Creando categorías...');
            $this->call('finanzas:crear-categorias');

            // Paso 3: Migrar ventas existentes si se solicita
            if ($this->option('migrar-ventas')) {
                $this->line('💰 Paso 3: Migrando ventas existentes...');
                $this->migrarVentasExistentes();
            }

            // Paso 4: Crear datos de prueba
            $this->line('🧪 Paso 4: Creando datos de prueba...');
            $this->crearDatosPrueba();

            $this->info('🎉 Sistema Financiero inicializado correctamente!');
            $this->line('');
            $this->line('📱 Accede al dashboard en: /admin/finanzas');
            $this->line('💡 Puedes empezar a registrar movimientos financieros');

        } catch (\Exception $e) {
            $this->error('❌ Error al inicializar: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * Migrar ventas existentes al sistema financiero
     */
    private function migrarVentasExistentes()
    {
        $this->line('   Migrando comprobantes de ventas...');

        // Obtener categoría de ventas
        $categoriaVentas = DB::table('categorias_financieras')
            ->where('nombre', 'Ventas')
            ->where('tipo', 'ingreso')
            ->first();

        if (!$categoriaVentas) {
            $this->warn('   ⚠️ Categoría de ventas no encontrada');
            return;
        }

        // Migrar facturas, boletas y tickets
        $tiposVenta = [1, 3, 100]; // Factura, Boleta, Ticket
        
        $ventas = DB::table('comprobantes')
            ->whereIn('tipo_documento_id', $tiposVenta)
            ->where('eliminado', 0)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('movimientos_financieros')
                    ->whereRaw('movimientos_financieros.comprobante_id = comprobantes.id');
            })
            ->get();

        $contador = 0;
        foreach ($ventas as $venta) {
            try {
                DB::table('movimientos_financieros')->insert([
                    'fecha' => $venta->fecha_de_emision,
                    'tipo' => 'ingreso',
                    'categoria_id' => $categoriaVentas->id,
                    'concepto' => "Venta {$venta->serie}-{$venta->numero}",
                    'monto' => $venta->total_a_pagar,
                    'comprobante_id' => $venta->id,
                    'cliente_id' => $venta->cliente_id,
                    'estado_pago' => $venta->condicion_venta === 'CONTADO' ? 'pagado' : 'pendiente',
                    'fecha_pago' => $venta->condicion_venta === 'CONTADO' ? $venta->fecha_de_emision : null,
                    'metodo_pago' => $venta->condicion_venta === 'CONTADO' ? 'efectivo' : null,
                    'numero_documento' => "{$venta->serie}-{$venta->numero}",
                    'monto_pagado' => $venta->condicion_venta === 'CONTADO' ? $venta->total_a_pagar : 0,
                    'monto_pendiente' => $venta->condicion_venta === 'CONTADO' ? 0 : $venta->total_a_pagar,
                    'usuario_id' => 1, // Usuario por defecto
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                $contador++;
            } catch (\Exception $e) {
                $this->warn("   ⚠️ Error al migrar venta {$venta->id}: " . $e->getMessage());
            }
        }

        $this->line("   ✅ $contador ventas migradas");
    }

    /**
     * Crear datos de prueba
     */
    private function crearDatosPrueba()
    {
        // Obtener categorías
        $categoriaVentas = DB::table('categorias_financieras')
            ->where('nombre', 'Ventas')
            ->where('tipo', 'ingreso')
            ->first();

        $categoriaGastos = DB::table('categorias_financieras')
            ->where('nombre', 'Otros Gastos')
            ->where('tipo', 'egreso')
            ->first();

        if (!$categoriaVentas || !$categoriaGastos) {
            $this->warn('   ⚠️ No se pudieron crear datos de prueba');
            return;
        }

        // Crear algunos movimientos de ejemplo
        $movimientosPrueba = [
            [
                'fecha' => now()->subDays(5),
                'tipo' => 'ingreso',
                'categoria_id' => $categoriaVentas->id,
                'concepto' => 'Venta de prueba 1',
                'monto' => 150.00,
                'estado_pago' => 'pagado',
                'fecha_pago' => now()->subDays(5),
                'metodo_pago' => 'efectivo'
            ],
            [
                'fecha' => now()->subDays(3),
                'tipo' => 'egreso',
                'categoria_id' => $categoriaGastos->id,
                'concepto' => 'Gasto de prueba - Delivery',
                'monto' => 25.00,
                'estado_pago' => 'pagado',
                'fecha_pago' => now()->subDays(3),
                'metodo_pago' => 'efectivo'
            ],
            [
                'fecha' => now()->subDays(1),
                'tipo' => 'ingreso',
                'categoria_id' => $categoriaVentas->id,
                'concepto' => 'Venta de prueba 2',
                'monto' => 200.00,
                'estado_pago' => 'pendiente',
                'fecha_vencimiento' => now()->addDays(7)
            ],
            [
                'fecha' => now(),
                'tipo' => 'egreso',
                'categoria_id' => $categoriaGastos->id,
                'concepto' => 'Gasto pendiente - Servicios',
                'monto' => 80.00,
                'estado_pago' => 'pendiente',
                'fecha_vencimiento' => now()->addDays(3)
            ]
        ];

        foreach ($movimientosPrueba as $movimiento) {
            DB::table('movimientos_financieros')->insert(array_merge($movimiento, [
                'monto_pagado' => $movimiento['estado_pago'] === 'pagado' ? $movimiento['monto'] : 0,
                'monto_pendiente' => $movimiento['estado_pago'] === 'pagado' ? 0 : $movimiento['monto'],
                'usuario_id' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]));
        }

        $this->line('   ✅ Datos de prueba creados');
    }
}
