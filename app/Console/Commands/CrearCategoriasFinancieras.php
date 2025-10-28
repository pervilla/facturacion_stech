<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CrearCategoriasFinancieras extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'finanzas:crear-categorias';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Crear categorías financieras básicas';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('📊 Creando categorías financieras...');

        try {
            // Verificar si ya existen categorías
            $count = DB::table('categorias_financieras')->count();
            if ($count > 0) {
                $this->warn("⚠️ Ya existen $count categorías. ¿Continuar? (y/n)");
                if (!$this->confirm('Continuar')) {
                    return 0;
                }
            }

            // Categorías de Ingresos
            $this->line('💰 Creando categorías de ingresos...');
            
            $ventasId = DB::table('categorias_financieras')->insertGetId([
                'nombre' => 'Ventas',
                'tipo' => 'ingreso',
                'color' => '#28a745',
                'icono' => 'fas fa-shopping-cart',
                'orden' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $subcategorias = ['Ventas al Contado', 'Ventas al Crédito', 'Ventas por Delivery'];
            foreach ($subcategorias as $index => $sub) {
                DB::table('subcategorias_financieras')->insert([
                    'categoria_id' => $ventasId,
                    'nombre' => $sub,
                    'orden' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            $serviciosId = DB::table('categorias_financieras')->insertGetId([
                'nombre' => 'Servicios',
                'tipo' => 'ingreso',
                'color' => '#17a2b8',
                'icono' => 'fas fa-tools',
                'orden' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $subcategorias = ['Servicios Técnicos', 'Consultoría', 'Mantenimiento'];
            foreach ($subcategorias as $index => $sub) {
                DB::table('subcategorias_financieras')->insert([
                    'categoria_id' => $serviciosId,
                    'nombre' => $sub,
                    'orden' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            // Categorías de Egresos
            $this->line('💸 Creando categorías de egresos...');

            $comprasId = DB::table('categorias_financieras')->insertGetId([
                'nombre' => 'Compras de Mercadería',
                'tipo' => 'egreso',
                'color' => '#dc3545',
                'icono' => 'fas fa-boxes',
                'orden' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $subcategorias = ['Productos para Venta', 'Materias Primas', 'Insumos'];
            foreach ($subcategorias as $index => $sub) {
                DB::table('subcategorias_financieras')->insert([
                    'categoria_id' => $comprasId,
                    'nombre' => $sub,
                    'orden' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            $personalId = DB::table('categorias_financieras')->insertGetId([
                'nombre' => 'Gastos de Personal',
                'tipo' => 'egreso',
                'color' => '#fd7e14',
                'icono' => 'fas fa-users',
                'orden' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $subcategorias = ['Sueldos y Salarios', 'Gratificaciones', 'Beneficios Sociales', 'Adelantos'];
            foreach ($subcategorias as $index => $sub) {
                DB::table('subcategorias_financieras')->insert([
                    'categoria_id' => $personalId,
                    'nombre' => $sub,
                    'orden' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            $serviciosBasicosId = DB::table('categorias_financieras')->insertGetId([
                'nombre' => 'Servicios Básicos',
                'tipo' => 'egreso',
                'color' => '#ffc107',
                'icono' => 'fas fa-bolt',
                'orden' => 3,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $subcategorias = ['Electricidad', 'Agua', 'Internet', 'Teléfono', 'Gas'];
            foreach ($subcategorias as $index => $sub) {
                DB::table('subcategorias_financieras')->insert([
                    'categoria_id' => $serviciosBasicosId,
                    'nombre' => $sub,
                    'orden' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            $transporteId = DB::table('categorias_financieras')->insertGetId([
                'nombre' => 'Transporte y Delivery',
                'tipo' => 'egreso',
                'color' => '#20c997',
                'icono' => 'fas fa-truck',
                'orden' => 4,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $subcategorias = ['Combustible', 'Mantenimiento Vehículos', 'Delivery', 'Transporte Público'];
            foreach ($subcategorias as $index => $sub) {
                DB::table('subcategorias_financieras')->insert([
                    'categoria_id' => $transporteId,
                    'nombre' => $sub,
                    'orden' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            $otrosGastosId = DB::table('categorias_financieras')->insertGetId([
                'nombre' => 'Otros Gastos',
                'tipo' => 'egreso',
                'color' => '#424242',
                'icono' => 'fas fa-minus-circle',
                'orden' => 10,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            $subcategorias = ['Gastos Varios', 'Imprevistos', 'Donaciones'];
            foreach ($subcategorias as $index => $sub) {
                DB::table('subcategorias_financieras')->insert([
                    'categoria_id' => $otrosGastosId,
                    'nombre' => $sub,
                    'orden' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            // Verificar resultados
            $totalCategorias = DB::table('categorias_financieras')->count();
            $totalSubcategorias = DB::table('subcategorias_financieras')->count();

            $this->info("✅ Categorías creadas: $totalCategorias");
            $this->info("✅ Subcategorías creadas: $totalSubcategorias");
            $this->info('🎉 Sistema financiero inicializado correctamente!');

        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}
