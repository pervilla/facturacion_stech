<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CrearDatosFinancierosDemo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finanzas:demo';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crear datos de demostración para el sistema financiero';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🎭 Creando datos de demostración...');

        try {
            // Obtener categorías
            $categorias = DB::table('categorias_financieras')->get()->keyBy('nombre');

            if ($categorias->isEmpty()) {
                $this->error('❌ No hay categorías. Ejecuta primero: php artisan finanzas:crear-categorias');
                return 1;
            }

            // Limpiar datos existentes de demo
            DB::table('movimientos_financieros')->where('concepto', 'LIKE', '%DEMO%')->delete();

            $movimientos = [];

            // Crear movimientos de los últimos 30 días
            for ($i = 30; $i >= 0; $i--) {
                $fecha = Carbon::now()->subDays($i);

                // Ingresos (ventas)
                if ($categorias->has('Ventas')) {
                    $ventasDelDia = rand(2, 8);
                    for ($v = 0; $v < $ventasDelDia; $v++) {
                        $monto = rand(50, 500);
                        $movimientos[] = [
                            'fecha' => $fecha->format('Y-m-d'),
                            'tipo' => 'ingreso',
                            'categoria_id' => $categorias['Ventas']->id,
                            'concepto' => "DEMO - Venta #{$fecha->format('md')}{$v}",
                            'monto' => $monto,
                            'estado_pago' => rand(0, 10) > 2 ? 'pagado' : 'pendiente',
                            'fecha_pago' => rand(0, 10) > 2 ? $fecha->format('Y-m-d') : null,
                            'metodo_pago' => rand(0, 10) > 2 ? ['efectivo', 'tarjeta', 'yape', 'transferencia'][rand(0, 3)] : null,
                            'monto_pagado' => rand(0, 10) > 2 ? $monto : 0,
                            'monto_pendiente' => rand(0, 10) > 2 ? 0 : $monto,
                            'usuario_id' => 1,
                            'created_at' => $fecha,
                            'updated_at' => $fecha
                        ];
                    }
                }

                // Egresos varios
                if (rand(0, 10) > 6) { // 30% de probabilidad de gastos por día
                    $tiposGastos = [
                        'Compras de Mercadería' => ['Compra de productos', 'Reposición de stock', 'Mercadería nueva'],
                        'Gastos de Personal' => ['Sueldo empleado', 'Adelanto', 'Gratificación'],
                        'Servicios Básicos' => ['Luz', 'Agua', 'Internet', 'Teléfono'],
                        'Transporte y Delivery' => ['Combustible', 'Delivery', 'Transporte'],
                        'Otros Gastos' => ['Gastos varios', 'Imprevistos', 'Mantenimiento']
                    ];

                    foreach ($tiposGastos as $categoria => $conceptos) {
                        if ($categorias->has($categoria) && rand(0, 10) > 7) { // 30% probabilidad por categoría
                            $concepto = $conceptos[array_rand($conceptos)];
                            $monto = match($categoria) {
                                'Compras de Mercadería' => rand(200, 1000),
                                'Gastos de Personal' => rand(500, 1500),
                                'Servicios Básicos' => rand(50, 200),
                                'Transporte y Delivery' => rand(20, 100),
                                default => rand(30, 300)
                            };

                            $esPagado = rand(0, 10) > 3; // 70% pagado
                            $movimientos[] = [
                                'fecha' => $fecha->format('Y-m-d'),
                                'tipo' => 'egreso',
                                'categoria_id' => $categorias[$categoria]->id,
                                'concepto' => "DEMO - $concepto",
                                'monto' => $monto,
                                'estado_pago' => $esPagado ? 'pagado' : 'pendiente',
                                'fecha_pago' => $esPagado ? $fecha->format('Y-m-d') : null,
                                'fecha_vencimiento' => !$esPagado ? $fecha->addDays(rand(1, 15))->format('Y-m-d') : null,
                                'metodo_pago' => $esPagado ? ['efectivo', 'transferencia', 'tarjeta'][rand(0, 2)] : null,
                                'monto_pagado' => $esPagado ? $monto : 0,
                                'monto_pendiente' => $esPagado ? 0 : $monto,
                                'usuario_id' => 1,
                                'created_at' => $fecha,
                                'updated_at' => $fecha
                            ];
                        }
                    }
                }
            }

            // Insertar movimientos en lotes
            $chunks = array_chunk($movimientos, 50);
            foreach ($chunks as $chunk) {
                DB::table('movimientos_financieros')->insert($chunk);
            }

            $totalMovimientos = count($movimientos);
            $totalIngresos = collect($movimientos)->where('tipo', 'ingreso')->sum('monto');
            $totalEgresos = collect($movimientos)->where('tipo', 'egreso')->sum('monto');
            $balance = $totalIngresos - $totalEgresos;

            $this->info("✅ $totalMovimientos movimientos creados");
            $this->line("💰 Total ingresos: S/ " . number_format($totalIngresos, 2));
            $this->line("💸 Total egresos: S/ " . number_format($totalEgresos, 2));
            $this->line("📊 Balance: S/ " . number_format($balance, 2));
            $this->info('🎉 Datos de demostración creados exitosamente!');
            $this->line('');
            $this->line('🌐 Accede al dashboard: /admin/finanzas');

        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
