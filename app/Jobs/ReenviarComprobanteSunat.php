<?php

namespace App\Jobs;

use App\Models\Comprobante;
use App\Models\Empresa;
use App\Services\SunatIntegration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

class ReenviarComprobanteSunat implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $comprobanteId;
    protected $empresaId;
    
    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 5;

    /**
     * The maximum number of unhandled exceptions to allow before failing.
     *
     * @var int
     */
    public $maxExceptions = 3;

    /**
     * Calculate the number of seconds to wait before retrying the job.
     *
     * @return array
     */
    public function backoff()
    {
        return [60, 300, 900, 1800, 3600]; // 1min, 5min, 15min, 30min, 1hour
    }

    /**
     * Create a new job instance.
     */
    public function __construct(int $comprobanteId, int $empresaId)
    {
        $this->comprobanteId = $comprobanteId;
        $this->empresaId = $empresaId;
        
        // Configurar la cola específica para SUNAT
        $this->onQueue('sunat');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Obtener el comprobante y la empresa
            $comprobante = Comprobante::find($this->comprobanteId);
            $empresa = Empresa::find($this->empresaId);

            if (!$comprobante) {
                Log::warning("Comprobante no encontrado para reenvío", [
                    'comprobante_id' => $this->comprobanteId
                ]);
                return;
            }

            if (!$empresa) {
                Log::warning("Empresa no encontrada para reenvío", [
                    'empresa_id' => $this->empresaId
                ]);
                return;
            }

            // Verificar si el comprobante ya fue enviado exitosamente
            if ($comprobante->enviado_sunat == 1 && $comprobante->estado_sunat == 1) {
                Log::info("Comprobante ya fue enviado exitosamente a SUNAT", [
                    'comprobante_id' => $this->comprobanteId
                ]);
                return;
            }

            // Verificar que el comprobante tenga entidad comercial
            if (!$comprobante->entidadComercial) {
                Log::error('El comprobante no tiene una entidad comercial asociada', [
                    'comprobante_id' => $this->comprobanteId
                ]);
                $this->fail(new Exception('El comprobante no tiene una entidad comercial asociada'));
                return;
            }

            // Obtener los items del comprobante
            $items = $comprobante->items;
            if ($items->isEmpty()) {
                Log::error('El comprobante no tiene items', [
                    'comprobante_id' => $this->comprobanteId
                ]);
                $this->fail(new Exception('El comprobante no tiene items'));
                return;
            }

            Log::info("Intentando reenviar comprobante a SUNAT", [
                'comprobante_id' => $this->comprobanteId,
                'serie' => $comprobante->serie,
                'numero' => $comprobante->numero,
                'intento' => $this->attempts()
            ]);

            // Crear instancia de SunatIntegration y enviar
            $sunatIntegration = new SunatIntegration($empresa);
            $result = $sunatIntegration->sendInvoice($comprobante, $items);

            if ($result['success']) {
                Log::info("Comprobante reenviado exitosamente a SUNAT", [
                    'comprobante_id' => $this->comprobanteId,
                    'serie' => $comprobante->serie,
                    'numero' => $comprobante->numero,
                    'codigo_sunat' => $result['code'] ?? null,
                    'mensaje_sunat' => $result['message'] ?? null
                ]);
            } else {
                // Si el error es de conectividad o servicio no disponible, reintentamos
                $errorMessage = $result['message'] ?? 'Error desconocido';
                
                if ($this->isRetryableError($errorMessage)) {
                    Log::warning("Error temporal al reenviar comprobante, se reintentará", [
                        'comprobante_id' => $this->comprobanteId,
                        'error' => $errorMessage,
                        'intento' => $this->attempts(),
                        'max_intentos' => $this->tries
                    ]);
                    
                    throw new Exception("Error temporal de SUNAT: " . $errorMessage);
                } else {
                    // Error permanente, no reintentamos
                    Log::error("Error permanente al reenviar comprobante", [
                        'comprobante_id' => $this->comprobanteId,
                        'error' => $errorMessage
                    ]);
                    
                    $this->fail(new Exception("Error permanente de SUNAT: " . $errorMessage));
                }
            }

        } catch (Exception $e) {
            Log::error("Excepción en ReenviarComprobanteSunat", [
                'comprobante_id' => $this->comprobanteId,
                'error' => $e->getMessage(),
                'intento' => $this->attempts(),
                'trace' => $e->getTraceAsString()
            ]);

            // Si es un error retryable y aún tenemos intentos, relanzamos la excepción
            if ($this->isRetryableError($e->getMessage()) && $this->attempts() < $this->tries) {
                throw $e;
            } else {
                // Marcar como fallido
                $this->fail($e);
            }
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error("Job ReenviarComprobanteSunat falló definitivamente", [
            'comprobante_id' => $this->comprobanteId,
            'empresa_id' => $this->empresaId,
            'error' => $exception->getMessage(),
            'intentos_realizados' => $this->attempts()
        ]);

        // Aquí podrías enviar una notificación al administrador
        // o marcar el comprobante con un estado especial
    }

    /**
     * Determinar si un error es retryable
     */
    private function isRetryableError(string $errorMessage): bool
    {
        $retryableErrors = [
            'timeout',
            'connection',
            'network',
            'unavailable',
            'service temporarily unavailable',
            'server error',
            'internal server error',
            'bad gateway',
            'service unavailable',
            'gateway timeout',
            'temporarily unavailable',
            'connection refused',
            'connection timed out',
            'no route to host',
            'network unreachable'
        ];

        $errorLower = strtolower($errorMessage);
        
        foreach ($retryableErrors as $retryableError) {
            if (strpos($errorLower, $retryableError) !== false) {
                return true;
            }
        }

        return false;
    }
}
