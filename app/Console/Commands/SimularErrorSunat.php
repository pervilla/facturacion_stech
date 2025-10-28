<?php

namespace App\Console\Commands;

use App\Jobs\ReenviarComprobanteSunat;
use App\Models\Comprobante;
use App\Models\Empresa;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SimularErrorSunat extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sunat:simular-error 
                            {comprobante-id : ID del comprobante a procesar}
                            {--tipo=temporal : Tipo de error: temporal, permanente}
                            {--delay=0 : Delay en minutos antes de procesar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Simula errores de SUNAT para probar el sistema de colas';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $comprobanteId = $this->argument('comprobante-id');
        $tipoError = $this->option('tipo');
        $delay = (int) $this->option('delay');

        $this->info("🎭 Simulando error de SUNAT");
        $this->line("Comprobante ID: {$comprobanteId}");
        $this->line("Tipo de error: {$tipoError}");
        $this->line("Delay: {$delay} minutos");

        // Verificar que el comprobante existe
        $comprobante = Comprobante::find($comprobanteId);
        if (!$comprobante) {
            $this->error("❌ Comprobante {$comprobanteId} no encontrado");
            return 1;
        }

        // Verificar que tiene empresa
        if (!$comprobante->empresa_id) {
            $this->error("❌ Comprobante no tiene empresa asociada");
            return 1;
        }

        // Verificar que tiene entidad comercial
        if (!$comprobante->entidadComercial) {
            $this->error("❌ Comprobante no tiene entidad comercial asociada");
            return 1;
        }

        // Verificar que tiene items
        if ($comprobante->items->isEmpty()) {
            $this->error("❌ Comprobante no tiene items");
            return 1;
        }

        $this->info("✅ Comprobante válido para procesamiento");
        $this->line("Serie-Número: {$comprobante->serie}-{$comprobante->numero}");
        $this->line("Cliente: {$comprobante->entidadComercial->razon_social}");
        $this->line("Items: {$comprobante->items->count()}");

        // Simular el error marcando el comprobante como no enviado
        $comprobante->update([
            'enviado_sunat' => 0,
            'estado_sunat' => 0,
            'cod_sunat' => null,
            'des_sunat' => null,
            'ticket' => null
        ]);

        $this->info("🔄 Comprobante marcado como no enviado");

        // Encolar el job
        $job = ReenviarComprobanteSunat::dispatch($comprobante->id, $comprobante->empresa_id);
        
        if ($delay > 0) {
            $job->delay(now()->addMinutes($delay));
            $this->info("⏰ Job encolado con delay de {$delay} minutos");
        } else {
            $this->info("🚀 Job encolado para procesamiento inmediato");
        }

        // Registrar en logs
        Log::info("Simulación de error SUNAT iniciada", [
            'comprobante_id' => $comprobanteId,
            'tipo_error' => $tipoError,
            'delay_minutos' => $delay,
            'comando' => 'sunat:simular-error'
        ]);

        $this->line("");
        $this->info("📋 PRÓXIMOS PASOS:");
        $this->line("1. Ejecutar worker de colas:");
        $this->line("   php artisan queue:work --queue=sunat,default");
        $this->line("");
        $this->line("2. Monitorear logs:");
        $this->line("   tail -f storage/logs/laravel.log");
        $this->line("");
        $this->line("3. Ver jobs en cola:");
        $this->line("   php artisan queue:monitor");
        $this->line("");

        if ($tipoError === 'temporal') {
            $this->warn("⚠️  NOTA: Para simular error temporal, el job reintentará automáticamente");
            $this->line("El sistema detectará errores como 'timeout', 'connection', etc.");
        } else {
            $this->warn("⚠️  NOTA: Para simular error permanente, el job fallará después de los reintentos");
            $this->line("El sistema detectará errores como 'invalid document', 'not found', etc.");
        }

        return 0;
    }
}
