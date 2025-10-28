<?php

namespace App\Console\Commands;

use App\Models\Inventario;
use App\Models\InventarioDetalle;
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\Almacene;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TestInventario extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:test 
                            {--crear-datos : Crear datos de prueba}
                            {--crear-inventario : Crear inventario de prueba}
                            {--simular-conteo : Simular conteo de productos}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Comando para probar el sistema de inventario';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Iniciando pruebas del sistema de inventario');

        if ($this->option('crear-datos')) {
            $this->crearDatosPrueba();
        }

        if ($this->option('crear-inventario')) {
            $this->crearInventarioPrueba();
        }

        if ($this->option('simular-conteo')) {
            $this->simularConteo();
        }

        if (!$this->option('crear-datos') && !$this->option('crear-inventario') && !$this->option('simular-conteo')) {
            $this->mostrarEstadoSistema();
        }

        return 0;
    }

    private function crearDatosPrueba()
    {
        $this->info('📦 Creando datos de prueba...');

        try {
            // Verificar si existen almacenes
            $almacen = Almacene::first();
            if (!$almacen) {
                $this->error('❌ No hay almacenes configurados. Crea al menos un almacén primero.');
                return;
            }

            // Verificar si existen productos
            $productos = Producto::where('prod_estado', 1)->limit(10)->get();
            if ($productos->isEmpty()) {
                $this->error('❌ No hay productos activos. Crea algunos productos primero.');
                return;
            }

            // Crear stock de prueba para los productos
            foreach ($productos as $producto) {
                $stockAleatorio = rand(0, 100);

                // Verificar si ya existe el registro
                $existente = DB::table('producto_almacen')
                    ->where('prod_id', $producto->prod_id)
                    ->where('alm_id', $almacen->alm_id)
                    ->first();

                if ($existente) {
                    DB::table('producto_almacen')
                        ->where('prod_id', $producto->prod_id)
                        ->where('alm_id', $almacen->alm_id)
                        ->update([
                            'saldo' => $stockAleatorio,
                            'modification_time' => now()
                        ]);
                } else {
                    // Crear nuevo registro manualmente
                    DB::table('producto_almacen')->insert([
                        'prod_id' => $producto->prod_id,
                        'alm_id' => $almacen->alm_id,
                        'saldo' => $stockAleatorio,
                        'minimo' => 0,
                        'maximo' => 0,
                        'creation_time' => now(),
                        'modification_time' => now()
                    ]);
                }

                $this->line("✅ Stock creado para {$producto->prod_codigo}: {$stockAleatorio} unidades");
            }

            $this->info("✅ Datos de prueba creados exitosamente");

        } catch (\Exception $e) {
            $this->error("❌ Error al crear datos de prueba: " . $e->getMessage());
        }
    }

    private function crearInventarioPrueba()
    {
        $this->info('📋 Creando inventario de prueba...');

        try {
            $almacen = Almacene::first();
            $usuario = User::first();

            if (!$almacen || !$usuario) {
                $this->error('❌ Necesitas al menos un almacén y un usuario configurados.');
                return;
            }

            // Crear inventario
            $inventario = Inventario::create([
                'codigo' => Inventario::generarCodigo(),
                'nombre' => 'Inventario de Prueba - ' . now()->format('d/m/Y'),
                'alm_id' => $almacen->alm_id,
                'usuario_id' => $usuario->id,
                'observaciones' => 'Inventario creado automáticamente para pruebas',
                'fecha_inicio' => now()
            ]);

            // Obtener productos con stock
            $productosConStock = DB::table('productos')
                ->join('producto_almacen', 'productos.prod_id', '=', 'producto_almacen.prod_id')
                ->where('productos.prod_estado', 1)
                ->where('producto_almacen.alm_id', $almacen->alm_id)
                ->select('productos.*', 'producto_almacen.saldo')
                ->limit(20)
                ->get();

            if ($productosConStock->isEmpty()) {
                $this->warn('⚠️ No hay productos con stock. Ejecuta --crear-datos primero.');
                return;
            }

            // Crear detalles del inventario
            $detalles = [];
            foreach ($productosConStock as $producto) {
                $detalles[] = [
                    'inventario_id' => $inventario->id,
                    'prod_id' => $producto->prod_id,
                    'producto_codigo' => $producto->prod_codigo,
                    'producto_nombre' => $producto->prod_nombre,
                    'stock_sistema' => $producto->saldo,
                    'costo_unitario' => rand(10, 100) / 10, // Costo aleatorio entre 1 y 10
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }

            InventarioDetalle::insert($detalles);

            // Actualizar total de productos
            $inventario->total_productos = count($detalles);
            $inventario->save();

            $this->info("✅ Inventario creado: {$inventario->codigo}");
            $this->info("📊 Total de productos: {$inventario->total_productos}");
            $this->line("🔗 URL: /admin/inventario/{$inventario->id}/contar");

        } catch (\Exception $e) {
            $this->error("❌ Error al crear inventario: " . $e->getMessage());
        }
    }

    private function simularConteo()
    {
        $this->info('🎯 Simulando conteo de productos...');

        try {
            $inventario = Inventario::where('estado', 'en_proceso')->latest()->first();

            if (!$inventario) {
                $this->error('❌ No hay inventarios en proceso. Crea uno con --crear-inventario');
                return;
            }

            $detallesPendientes = $inventario->detallesPendientes()->limit(10)->get();

            if ($detallesPendientes->isEmpty()) {
                $this->warn('⚠️ No hay productos pendientes de contar en el inventario.');
                return;
            }

            $usuario = User::first();

            foreach ($detallesPendientes as $detalle) {
                // Simular stock físico con variaciones aleatorias
                $variacion = rand(-5, 5); // Variación entre -5 y +5
                $stockFisico = max(0, $detalle->stock_sistema + $variacion);

                $observaciones = null;
                if ($variacion != 0) {
                    $observaciones = $variacion > 0 ? 
                        "Encontrados {$variacion} productos adicionales" : 
                        "Faltan " . abs($variacion) . " productos";
                }

                $detalle->registrarConteo($stockFisico, $usuario->id, $observaciones);

                $diferencia = $stockFisico - $detalle->stock_sistema;
                $estado = $diferencia == 0 ? '✅' : ($diferencia > 0 ? '📈' : '📉');
                
                $this->line("{$estado} {$detalle->producto_codigo}: Sistema({$detalle->stock_sistema}) → Físico({$stockFisico}) = {$diferencia}");
            }

            $inventario->refresh();
            $this->info("📊 Progreso del inventario: {$inventario->porcentaje_avance}%");
            $this->info("✅ Conteo simulado completado");

        } catch (\Exception $e) {
            $this->error("❌ Error al simular conteo: " . $e->getMessage());
        }
    }

    private function mostrarEstadoSistema()
    {
        $this->info('📊 Estado actual del sistema de inventario');
        $this->line('');

        // Verificar tablas
        try {
            $inventarios = DB::table('inventarios')->count();
            $detalles = DB::table('inventario_detalles')->count();
            $this->info("✅ Tablas creadas correctamente");
            $this->line("   - Inventarios: {$inventarios}");
            $this->line("   - Detalles: {$detalles}");
        } catch (\Exception $e) {
            $this->error("❌ Error con las tablas: " . $e->getMessage());
            return;
        }

        // Verificar datos básicos
        $almacenes = Almacene::count();
        $productos = Producto::where('prod_estado', 1)->count();
        $usuarios = User::count();

        $this->line('');
        $this->info('📦 Datos del sistema:');
        $this->line("   - Almacenes: {$almacenes}");
        $this->line("   - Productos activos: {$productos}");
        $this->line("   - Usuarios: {$usuarios}");

        // Inventarios recientes
        $inventariosRecientes = Inventario::latest()->limit(5)->get();
        if ($inventariosRecientes->count() > 0) {
            $this->line('');
            $this->info('📋 Inventarios recientes:');
            foreach ($inventariosRecientes as $inv) {
                $estado = $inv->estado == 'en_proceso' ? '🔄' : ($inv->estado == 'finalizado' ? '✅' : '❌');
                $this->line("   {$estado} {$inv->codigo} - {$inv->nombre} ({$inv->porcentaje_avance}%)");
            }
        }

        $this->line('');
        $this->info('🚀 Comandos disponibles:');
        $this->line('   php artisan inventario:test --crear-datos');
        $this->line('   php artisan inventario:test --crear-inventario');
        $this->line('   php artisan inventario:test --simular-conteo');
    }
}
