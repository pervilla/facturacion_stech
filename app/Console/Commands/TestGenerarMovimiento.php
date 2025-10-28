<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\InventarioController;
use App\Models\Inventario;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class TestGenerarMovimiento extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:test-movimiento {inventario_id?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prueba la generación de movimientos de inventario';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Probando generación de movimientos de inventario...');

        try {
            // Simular usuario autenticado
            $usuario = User::first();
            if (!$usuario) {
                $this->error('❌ No hay usuarios en el sistema');
                return 1;
            }

            Auth::login($usuario);

            // Obtener inventario
            $inventarioId = $this->argument('inventario_id');
            
            if (!$inventarioId) {
                // Buscar inventario finalizado con diferencias
                $inventario = Inventario::where('estado', 'finalizado')
                    ->whereHas('detalles', function($query) {
                        $query->where('diferencia', '!=', 0);
                    })
                    ->first();
                    
                if (!$inventario) {
                    $this->error('❌ No hay inventarios finalizados con diferencias');
                    $this->line('💡 Ejecuta: php artisan inventario:test --simular-conteo');
                    return 1;
                }
                
                $inventarioId = $inventario->id;
            }

            $this->info("📋 Usando inventario ID: $inventarioId");

            // Verificar inventario
            $inventario = Inventario::with(['detalles' => function($query) {
                $query->where('diferencia', '!=', 0);
            }])->find($inventarioId);

            if (!$inventario) {
                $this->error('❌ Inventario no encontrado');
                return 1;
            }

            $this->line("📊 Inventario: {$inventario->codigo}");
            $this->line("📦 Estado: {$inventario->estado}");
            $this->line("🔢 Detalles con diferencias: " . $inventario->detalles->count());

            if ($inventario->estado !== 'finalizado') {
                $this->error('❌ El inventario debe estar finalizado');
                return 1;
            }

            if ($inventario->detalles->isEmpty()) {
                $this->error('❌ No hay diferencias para generar movimiento');
                return 1;
            }

            // Mostrar detalles
            $this->line("\n📋 Detalles con diferencias:");
            foreach ($inventario->detalles->take(5) as $detalle) {
                $tipo = $detalle->diferencia > 0 ? 'SOBRANTE' : 'FALTANTE';
                $this->line("  - {$detalle->producto_codigo}: {$detalle->diferencia} ({$tipo})");
            }

            // Preguntar tipo de movimiento
            $tipoMovimiento = $this->choice(
                '¿Qué tipo de movimiento generar?',
                ['ingreso', 'salida'],
                0
            );

            // Crear request simulado
            $request = new Request([
                'tipo_movimiento' => $tipoMovimiento,
                'observaciones' => 'Movimiento generado desde comando de prueba'
            ]);

            $this->info("\n🔄 Generando movimiento de $tipoMovimiento...");

            // Crear controlador y ejecutar método
            $controller = new InventarioController();
            $response = $controller->generarMovimiento($request, $inventarioId);

            // Verificar respuesta
            $responseData = $response->getData(true);
            
            if ($responseData['success']) {
                $this->info('✅ Movimiento generado exitosamente!');
                $this->line("💬 Mensaje: {$responseData['message']}");
                $this->line("📄 Comprobante ID: {$responseData['comprobante_id']}");
            } else {
                $this->error('❌ Error al generar movimiento');
                $this->line("💬 Mensaje: {$responseData['message']}");
            }

        } catch (\Exception $e) {
            $this->error('❌ Excepción capturada: ' . $e->getMessage());
            $this->line('📍 Archivo: ' . $e->getFile() . ':' . $e->getLine());
            
            if ($this->option('verbose')) {
                $this->line('📚 Stack trace:');
                $this->line($e->getTraceAsString());
            }
        }

        return 0;
    }
}
