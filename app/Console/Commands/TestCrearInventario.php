<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\InventarioController;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class TestCrearInventario extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:test-crear';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prueba la creación de inventario simulando la interfaz web';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🧪 Probando creación de inventario desde interfaz web...');

        try {
            // Simular usuario autenticado
            $usuario = User::first();
            if (!$usuario) {
                $this->error('❌ No hay usuarios en el sistema');
                return 1;
            }

            Auth::login($usuario);

            // Crear request simulado
            $request = new Request([
                'nombre' => 'INICIO',
                'alm_id' => 1,
                'incluir_productos' => 'todos',
                'categoria_id' => null,
                'observaciones' => 'Inventario Inicial de DRMedina.'
            ]);

            // Simular validación
            $this->info('📝 Datos de entrada:');
            $this->line("  - Nombre: {$request->nombre}");
            $this->line("  - Almacén ID: {$request->alm_id}");
            $this->line("  - Incluir productos: {$request->incluir_productos}");
            $this->line("  - Categoría ID: " . ($request->categoria_id ?? 'null'));
            $this->line("  - Observaciones: {$request->observaciones}");

            // Crear controlador y ejecutar método store
            $controller = new InventarioController();
            $response = $controller->store($request);

            // Verificar respuesta
            $responseData = $response->getData(true);
            
            if ($responseData['success']) {
                $this->info('✅ Inventario creado exitosamente!');
                $this->line("📋 ID del inventario: {$responseData['inventario_id']}");
                $this->line("💬 Mensaje: {$responseData['message']}");
                
                // Mostrar URL para acceder
                $this->line("🔗 URL de conteo: /admin/inventario/{$responseData['inventario_id']}/contar");
            } else {
                $this->error('❌ Error al crear inventario');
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
