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
use Illuminate\Support\Str;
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
    public $tries = 10;

    /**
     * The maximum number of unhandled exceptions to allow before failing.
     *
     * @var int
     */
    public $maxExceptions = 5;

    /**
     * Calculate the number of seconds to wait before retrying the job.
     *
     * @return array
     */
    public function backoff()
    {
        return [60, 300, 900, 1800, 3600, 7200, 10800, 14400, 21600, 28800]; // 1min, 5min, 15min, 30min, 1h, 2h, 3h, 4h, 6h, 8h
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

            // No reenviar comprobantes anulados o ya informados como rechazados (1032)
            if ($comprobante->anulado == 1) {
                Log::info('Comprobante anulado, se omite reenvío', [
                    'comprobante_id' => $this->comprobanteId
                ]);
                return;
            }

            if ((int) $comprobante->cod_sunat === 1032) {
                Log::info('Comprobante ya informado/rechazado en SUNAT (1032), se omite reenvío', [
                    'comprobante_id' => $this->comprobanteId
                ]);
                return;
            }

            // Verificar si el comprobante ya fue enviado exitosamente
            if ($comprobante->enviado_sunat == 1 && $comprobante->estado_sunat == 1) {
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



            // Marcar como procesando
            $comprobante->update([
                'enviado_sunat' => 0,
                'estado_sunat' => 0
            ]);

            // Si SunatIntegration está enlazado en el contenedor (pruebas), usarlo;
            // en producción se instancia normalmente con la empresa del comprobante.
            $sunatIntegration = app()->bound(SunatIntegration::class)
                ? app(SunatIntegration::class)
                : new SunatIntegration($empresa);
            $result = $sunatIntegration->sendInvoice($comprobante, $items);

            if ($result['success']) {
                // Actualizar estado del comprobante
                $comprobante->update([
                    'enviado_sunat' => 1,
                    'estado_sunat' => 1,
                    'cod_sunat' => $result['code'] ?? 0,
                    'des_sunat' => Str::limit($result['message'] ?? 'Enviado correctamente', 47)
                ]);


            } else {
                // Si el error es de conectividad o servicio no disponible, reintentamos
                $errorMessage = $result['message'] ?? 'Error desconocido';
                
                // Verificar si el comprobante ya fue registrado en SUNAT
                if ($this->isAlreadyRegisteredError($errorMessage)) {
                    Log::info("Comprobante ya registrado en SUNAT, consultando estado", [
                        'comprobante_id' => $this->comprobanteId,
                        'error' => $errorMessage
                    ]);
                    
                    // Extraer ticket del mensaje de error
                    $ticket = $this->extractTicketFromError($errorMessage);
                    
                    if ($ticket) {
                        // Guardar ticket y marcar como aceptado
                        $comprobante->update([
                            'enviado_sunat' => 1,
                            'estado_sunat' => 1,
                            'cod_sunat' => 0,
                            'des_sunat' => 'Aceptado (registrado previamente)',
                            'ticket' => $ticket
                        ]);
                        
                        Log::info("Comprobante marcado como aceptado", [
                            'comprobante_id' => $this->comprobanteId,
                            'ticket' => $ticket
                        ]);
                    } else {
                        // Sin ticket, marcar como aceptado de todas formas
                        $comprobante->update([
                            'enviado_sunat' => 1,
                            'estado_sunat' => 1,
                            'cod_sunat' => 0,
                            'des_sunat' => 'Aceptado (registrado previamente)'
                        ]);
                    }
                    
                    return; // Terminar exitosamente
                }
                
                if ($this->isRetryableError($errorMessage)) {
                    throw new \Exception("Error temporal de SUNAT: " . $errorMessage);
                } else {
                    // Error permanente, marcar como rechazado
                    $comprobante->update([
                        'enviado_sunat' => 1,
                        'estado_sunat' => 0,
                        'cod_sunat' => $result['code'] ?? 0,
                        'des_sunat' => Str::limit($errorMessage, 47)
                    ]);

                    Log::error("Error permanente al reenviar comprobante", [
                        'comprobante_id' => $this->comprobanteId,
                        'error' => $errorMessage
                    ]);
                    
                    $this->fail(new \Exception("Error permanente de SUNAT: " . $errorMessage));
                }
            }

        } catch (\Throwable $e) {
            $isRetryable = $this->isRetryableError($e->getMessage());

            $context = [
                'comprobante_id' => $this->comprobanteId,
                'error' => $e->getMessage(),
                'intento' => $this->attempts(),
                'max_intentos' => $this->tries,
            ];

            if ($isRetryable && $this->attempts() < $this->tries) {
                // Error temporal: log corto (sin stack trace) y reintentar
                Log::warning("Error temporal en ReenviarComprobanteSunat, se reintentará", $context);
                throw $e;
            }

            // Error permanente o último intento: log con stack trace una sola vez
            $context['trace'] = $e->getTraceAsString();
            Log::error("Excepción en ReenviarComprobanteSunat", $context);

            $this->fail($e);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed($exception): void
    {
        $errorMessage = method_exists($exception, 'getMessage') ? $exception->getMessage() : 'Error desconocido';
        
        Log::error("Job ReenviarComprobanteSunat falló definitivamente", [
            'comprobante_id' => $this->comprobanteId,
            'empresa_id' => $this->empresaId,
            'error' => $errorMessage,
            'intentos_realizados' => $this->attempts()
        ]);

        // Verificar si es un error temporal para reencolar después de 24 horas
        if ($this->isRetryableError($errorMessage)) {
            Log::info("Reencolando comprobante con error temporal para reintento en 24 horas", [
                'comprobante_id' => $this->comprobanteId
            ]);
            
            // Reencolar para intentar nuevamente en 24 horas
            ReenviarComprobanteSunat::dispatch($this->comprobanteId, $this->empresaId)
                ->delay(now()->addHours(24));
            
            // Marcar como pendiente de reintento
            try {
                $comprobante = Comprobante::find($this->comprobanteId);
                if ($comprobante) {
                    $comprobante->update([
                        'enviado_sunat' => 0,
                        'estado_sunat' => 0,
                        'des_sunat' => 'Pendiente reintento (error temporal)'
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error al actualizar comprobante para reintento', ['error' => $e->getMessage()]);
            }
        } else {
            // Error permanente, marcar como fallido
            try {
                $comprobante = Comprobante::find($this->comprobanteId);
                if ($comprobante) {
                    $comprobante->update([
                        'enviado_sunat' => 1,
                        'estado_sunat' => 0,
                        'des_sunat' => 'Error en job: ' . Str::limit($errorMessage, 47)
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error al actualizar comprobante fallido', ['error' => $e->getMessage()]);
            }
        }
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
            'network unreachable',
            'no tiene el perfil',
            'rejected by policy',
            'servicio no disponible',
            'sistema no disponible',
            'cdr no encontrado'
        ];

        $errorLower = strtolower($errorMessage);
        
        foreach ($retryableErrors as $retryableError) {
            if (strpos($errorLower, $retryableError) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verificar si el error indica que el comprobante ya fue registrado
     */
    private function isAlreadyRegisteredError(string $errorMessage): bool
    {
        $errorLower = strtolower($errorMessage);
        return strpos($errorLower, 'fue registrado previamente') !== false ||
               strpos($errorLower, 'fue informado anteriormente') !== false ||
               strpos($errorLower, 'ya fue informado') !== false;
    }

    /**
     * Extraer ticket del mensaje de error
     */
    private function extractTicketFromError(string $errorMessage): ?string
    {
        if (preg_match('/ticket:\s*(\d+)/', $errorMessage, $matches)) {
            return $matches[1];
        }
        return null;
    }
}
