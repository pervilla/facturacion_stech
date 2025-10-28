<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\InventarioController;
use App\Models\Inventario;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestMovimientoCompleto extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:test-completo {inventario_id?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prueba completa de generación de movimientos';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Prueba completa de generación de movimientos...');

        try {
            // Simular usuario autenticado
            $usuario = User::first();
            if (!$usuario) {
                $this->error('❌ No hay usuarios en el sistema');
                return 1;
            }

            Auth::login($usuario);
            $this->line("👤 Usuario autenticado: {$usuario->name}");

            // Obtener inventario
            $inventarioId = $this->argument('inventario_id') ?? 4;
            
            $inventario = Inventario::find($inventarioId);
            if (!$inventario) {
                $this->error("❌ Inventario $inventarioId no encontrado");
                return 1;
            }

            // Finalizar inventario si no está finalizado
            if ($inventario->estado !== 'finalizado') {
                $inventario->estado = 'finalizado';
                $inventario->fecha_finalizacion = now();
                $inventario->save();
                $this->line("✅ Inventario finalizado: {$inventario->codigo}");
            }

            // Verificar detalles con diferencias
            $detalles = DB::table('inventario_detalles')
                ->where('inventario_id', $inventarioId)
                ->where('diferencia', '!=', 0)
                ->get();

            $this->line("📊 Detalles con diferencias: " . $detalles->count());

            if ($detalles->isEmpty()) {
                $this->warn('⚠️ No hay diferencias para generar movimiento');
                return 0;
            }

            // Mostrar algunas diferencias
            $this->line("\n📋 Primeras 5 diferencias:");
            foreach ($detalles->take(5) as $detalle) {
                $tipo = $detalle->diferencia > 0 ? 'SOBRANTE' : 'FALTANTE';
                $this->line("  - {$detalle->producto_codigo}: {$detalle->diferencia} ({$tipo})");
            }

            // Usar ingreso por defecto para la prueba
            $tipoMovimiento = 'ingreso';

            $this->line("\n🔄 Generando movimiento de $tipoMovimiento...");

            // Crear request
            $request = new Request([
                'tipo_movimiento' => $tipoMovimiento,
                'observaciones' => 'Movimiento generado desde comando de prueba completo'
            ]);

            // Ejecutar método del controlador
            $controller = new InventarioController();
            $response = $controller->generarMovimiento($request, $inventarioId);

            // Verificar respuesta
            $responseData = $response->getData(true);
            
            if ($responseData['success']) {
                $this->info('✅ Movimiento generado exitosamente!');
                $this->line("💬 Mensaje: {$responseData['message']}");
                $this->line("📄 Comprobante ID: {$responseData['comprobante_id']}");
                
                // Verificar comprobante creado
                $comprobante = DB::table('comprobantes')
                    ->where('id', $responseData['comprobante_id'])
                    ->first();
                
                if ($comprobante) {
                    $this->line("📋 Serie-Número: {$comprobante->serie}-{$comprobante->numero}");
                    $this->line("📅 Fecha: {$comprobante->fecha_de_emision}");
                    
                    // Verificar items creados
                    $items = DB::table('items')
                        ->where('comprobante_id', $comprobante->id)
                        ->count();
                    
                    $this->line("📦 Items creados: $items");
                }
                
            } else {
                $this->error('❌ Error al generar movimiento');
                $this->line("💬 Mensaje: {$responseData['message']}");
            }

        } catch (\Exception $e) {
            $this->error('❌ Excepción: ' . $e->getMessage());
            $this->line('📍 Archivo: ' . $e->getFile() . ':' . $e->getLine());
            
            if ($this->option('verbose')) {
                $this->line('📚 Stack trace:');
                $this->line($e->getTraceAsString());
            }
        }

        return 0;
    }
}
