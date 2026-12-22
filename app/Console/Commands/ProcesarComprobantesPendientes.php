<?php

namespace App\Console\Commands;

use App\Jobs\ReenviarComprobanteSunat;
use App\Models\Comprobante;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcesarComprobantesPendientes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sunat:procesar-pendientes 
                            {--limite=50 : Número máximo de comprobantes a procesar}
                            {--dias=7 : Días hacia atrás para buscar comprobantes}
                            {--force : Forzar el reenvío incluso si ya se intentó}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Procesa comprobantes pendientes de envío a SUNAT y los encola para reenvío';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $limite = (int) $this->option('limite');
        $dias = (int) $this->option('dias');
        $force = $this->option('force');

        $this->info("Buscando comprobantes pendientes de envío a SUNAT...");
        $this->info("Límite: {$limite} comprobantes");
        $this->info("Días hacia atrás: {$dias}");

        // Buscar comprobantes que necesitan ser reenviados
        $query = Comprobante::query()
            ->whereIn('tipo_documento_id', [1, 3]) // Solo facturas y boletas
            ->where('eliminado', 0)
            ->where('anulado', 0)
            ->where('fecha_de_emision', '>=', now()->subDays($dias))
            ->with(['entidadComercial', 'items']);

        // Excluir comprobantes con rechazo definitivo de SUNAT (1032 y códigos 2xxx)
        $query->where(function ($q) {
            $q->whereNull('cod_sunat')
              ->orWhere(function ($q2) {
                  $q2->where('cod_sunat', '!=', 1032)
                     ->whereNotBetween('cod_sunat', [2000, 3999]);
              });
        });

        if (!$force) {
            // Solo comprobantes que no han sido enviados exitosamente
            $query->where(function ($q) {
                $q->where('enviado_sunat', '!=', 1)
                  ->orWhere('estado_sunat', '!=', 1)
                  ->orWhereNull('enviado_sunat')
                  ->orWhereNull('estado_sunat');
            });
        }

        $comprobantes = $query->limit($limite)->get();

        if ($comprobantes->isEmpty()) {
            $this->info("No se encontraron comprobantes pendientes.");
            return 0;
        }

        $this->info("Encontrados {$comprobantes->count()} comprobantes pendientes.");

        $procesados = 0;
        $errores = 0;

        foreach ($comprobantes as $comprobante) {
            try {
                // Validaciones básicas
                if (!$comprobante->entidadComercial) {
                    $this->warn("Comprobante {$comprobante->id} no tiene entidad comercial asociada");
                    $errores++;
                    continue;
                }

                if ($comprobante->items->isEmpty()) {
                    $this->warn("Comprobante {$comprobante->id} no tiene items");
                    $errores++;
                    continue;
                }

                if (!$comprobante->empresa_id) {
                    $this->warn("Comprobante {$comprobante->id} no tiene empresa asociada");
                    $errores++;
                    continue;
                }

                // Encolar el job para reenvío
                ReenviarComprobanteSunat::dispatch($comprobante->id, $comprobante->empresa_id)
                    ->delay(now()->addSeconds(rand(1, 30))); // Delay aleatorio para evitar sobrecarga

                $this->line("✓ Comprobante {$comprobante->serie}-{$comprobante->numero} encolado para reenvío");
                $procesados++;

                Log::info("Comprobante encolado para reenvío", [
                    'comprobante_id' => $comprobante->id,
                    'serie' => $comprobante->serie,
                    'numero' => $comprobante->numero,
                    'empresa_id' => $comprobante->empresa_id
                ]);

            } catch (\Exception $e) {
                $this->error("Error al procesar comprobante {$comprobante->id}: " . $e->getMessage());
                $errores++;

                Log::error("Error al encolar comprobante para reenvío", [
                    'comprobante_id' => $comprobante->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $this->info("\n--- Resumen ---");
        $this->info("Comprobantes procesados: {$procesados}");
        if ($errores > 0) {
            $this->warn("Errores encontrados: {$errores}");
        }

        return 0;
    }
}
