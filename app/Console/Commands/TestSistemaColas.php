<?php

namespace App\Console\Commands;

use App\Jobs\ReenviarComprobanteSunat;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Item;
use App\Services\SunatIntegration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Mockery;

class TestSistemaColas extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sunat:test-sistema 
                            {--modo=manual : Modo de prueba: manual, automatico, mock}
                            {--comprobante-id= : ID específico de comprobante para probar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prueba el sistema de colas de SUNAT con diferentes escenarios';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $modo = $this->option('modo');
        $comprobanteId = $this->option('comprobante-id');

        $this->info("🧪 Iniciando pruebas del sistema de colas SUNAT");
        $this->info("Modo: {$modo}");

        switch ($modo) {
            case 'manual':
                return $this->pruebaManual($comprobanteId);
            case 'automatico':
                return $this->pruebaAutomatica();
            case 'mock':
                return $this->pruebaMock();
            default:
                $this->error("Modo no válido. Use: manual, automatico, mock");
                return 1;
        }
    }

    private function pruebaManual($comprobanteId)
    {
        $this->info("📋 Prueba Manual del Sistema");

        if ($comprobanteId) {
            $comprobante = Comprobante::find($comprobanteId);
            if (!$comprobante) {
                $this->error("Comprobante {$comprobanteId} no encontrado");
                return 1;
            }
        } else {
            // Buscar un comprobante pendiente
            $comprobante = Comprobante::whereIn('tipo_documento_id', [1, 3])
                ->where('eliminado', 0)
                ->where('anulado', 0)
                ->where(function ($q) {
                    $q->where('enviado_sunat', '!=', 1)
                      ->orWhere('estado_sunat', '!=', 1)
                      ->orWhereNull('enviado_sunat')
                      ->orWhereNull('estado_sunat');
                })
                ->with(['entidadComercial', 'items'])
                ->first();

            if (!$comprobante) {
                $this->warn("No se encontraron comprobantes pendientes");
                return 0;
            }
        }

        $this->line("Comprobante seleccionado:");
        $this->line("- ID: {$comprobante->id}");
        $this->line("- Serie-Número: {$comprobante->serie}-{$comprobante->numero}");
        $this->line("- Estado SUNAT: {$comprobante->estado_sunat}");
        $this->line("- Enviado SUNAT: {$comprobante->enviado_sunat}");

        if ($this->confirm('¿Desea encolar este comprobante para reenvío?')) {
            $empresa = Empresa::first();
            if (!$empresa) {
                $this->error("No se encontró empresa configurada");
                return 1;
            }

            $this->info("🚀 Encolando comprobante...");
            
            ReenviarComprobanteSunat::dispatch($comprobante->id, $empresa->id);
            
            $this->info("✅ Comprobante encolado exitosamente");
            $this->line("Para procesar el job, ejecute:");
            $this->line("php artisan queue:work --queue=sunat,default");
        }

        return 0;
    }

    private function pruebaAutomatica()
    {
        $this->info("🤖 Prueba Automática del Sistema");

        // Verificar configuración
        $this->verificarConfiguracion();

        // Crear datos de prueba
        $this->info("📝 Creando datos de prueba...");
        $datosTest = $this->crearDatosPrueba();

        // Probar diferentes escenarios
        $this->probarEscenarios($datosTest);

        return 0;
    }

    private function pruebaMock()
    {
        $this->info("🎭 Prueba con Mock del Sistema");

        // Simular diferentes respuestas de SUNAT
        $escenarios = [
            'exitoso' => ['success' => true, 'code' => '0', 'message' => 'Aceptado'],
            'error_temporal' => ['success' => false, 'message' => 'Connection timeout'],
            'error_permanente' => ['success' => false, 'message' => 'Invalid document format'],
        ];

        foreach ($escenarios as $nombre => $respuesta) {
            $this->info("🧪 Probando escenario: {$nombre}");
            $this->simularEscenario($nombre, $respuesta);
        }

        return 0;
    }

    private function verificarConfiguracion()
    {
        $this->info("🔧 Verificando configuración...");

        // Verificar tabla jobs
        if (!\Schema::hasTable('jobs')) {
            $this->warn("⚠️  Tabla 'jobs' no existe. Ejecute: php artisan migrate");
        } else {
            $this->info("✅ Tabla 'jobs' existe");
        }

        // Verificar configuración de cola
        $queueConnection = config('queue.default');
        $this->line("Cola configurada: {$queueConnection}");

        if ($queueConnection === 'sync') {
            $this->warn("⚠️  Cola configurada como 'sync' - no procesará en segundo plano");
        }
    }

    private function crearDatosPrueba()
    {
        $empresa = Empresa::first();
        if (!$empresa) {
            $this->error("No hay empresa configurada");
            return null;
        }

        $entidad = EntidadComercial::where('es_cliente', true)->first();
        if (!$entidad) {
            $this->warn("No hay entidades comerciales. Creando una de prueba...");
            $entidad = EntidadComercial::create([
                'razon_social' => 'CLIENTE TEST',
                'ruc' => '12345678901',
                'direccion' => 'AV. TEST 123',
                'es_cliente' => true,
                'estado' => 1
            ]);
        }

        return compact('empresa', 'entidad');
    }

    private function probarEscenarios($datos)
    {
        if (!$datos) return;

        $this->info("🎯 Probando escenarios...");

        // Escenario 1: Job exitoso
        $this->line("1. Probando job exitoso...");
        $this->simularJobExitoso($datos);

        // Escenario 2: Error temporal
        $this->line("2. Probando error temporal...");
        $this->simularErrorTemporal($datos);

        // Escenario 3: Error permanente
        $this->line("3. Probando error permanente...");
        $this->simularErrorPermanente($datos);
    }

    private function simularJobExitoso($datos)
    {
        try {
            $job = new ReenviarComprobanteSunat(1, $datos['empresa']->id);
            $this->info("✅ Job creado correctamente");
            
            // Verificar configuración
            $this->line("- Intentos máximos: {$job->tries}");
            $this->line("- Excepciones máximas: {$job->maxExceptions}");
            $this->line("- Delays: " . implode(', ', $job->backoff()) . " segundos");
            
        } catch (\Exception $e) {
            $this->error("❌ Error al crear job: " . $e->getMessage());
        }
    }

    private function simularErrorTemporal($datos)
    {
        $job = new ReenviarComprobanteSunat(1, $datos['empresa']->id);
        
        // Usar reflexión para probar método privado
        $reflection = new \ReflectionClass($job);
        $method = $reflection->getMethod('isRetryableError');
        $method->setAccessible(true);

        $erroresTemporales = [
            'Connection timeout',
            'Service temporarily unavailable',
            'Network unreachable'
        ];

        foreach ($erroresTemporales as $error) {
            $esRetryable = $method->invoke($job, $error);
            $status = $esRetryable ? '✅' : '❌';
            $this->line("  {$status} '{$error}' - Retryable: " . ($esRetryable ? 'Sí' : 'No'));
        }
    }

    private function simularErrorPermanente($datos)
    {
        $job = new ReenviarComprobanteSunat(1, $datos['empresa']->id);
        
        $reflection = new \ReflectionClass($job);
        $method = $reflection->getMethod('isRetryableError');
        $method->setAccessible(true);

        $erroresPermanentes = [
            'Invalid document format',
            'Authentication failed',
            'Not Found'
        ];

        foreach ($erroresPermanentes as $error) {
            $esRetryable = $method->invoke($job, $error);
            $status = !$esRetryable ? '✅' : '❌';
            $this->line("  {$status} '{$error}' - Retryable: " . ($esRetryable ? 'Sí' : 'No'));
        }
    }

    private function simularEscenario($nombre, $respuesta)
    {
        $this->line("Respuesta simulada: " . json_encode($respuesta));
        
        if ($respuesta['success']) {
            $this->info("✅ Escenario exitoso simulado");
        } else {
            $mensaje = $respuesta['message'];
            $job = new ReenviarComprobanteSunat(1, 1);
            
            $reflection = new \ReflectionClass($job);
            $method = $reflection->getMethod('isRetryableError');
            $method->setAccessible(true);
            
            $esRetryable = $method->invoke($job, $mensaje);
            
            if ($esRetryable) {
                $this->warn("⚠️  Error temporal - se reintentará");
            } else {
                $this->error("❌ Error permanente - no se reintentará");
            }
        }
        
        $this->line("");
    }
}
