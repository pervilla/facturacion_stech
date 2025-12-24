<?php

namespace App\Console\Commands;

use App\Models\Empresa;
use App\Services\SunatIntegration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ConsultarTicketSunat extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sunat:consultar-ticket {ticket : Número de ticket SUNAT a consultar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consulta el estado de un ticket de Resumen Diario en SUNAT';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $ticket = $this->argument('ticket');

        $this->info("Consultando estado del ticket: $ticket");
        $this->line(str_repeat('=', 70));

        try {
            // Obtener empresa
            $empresa = Empresa::first();
            if (!$empresa) {
                $this->error('No se encontró configuración de empresa.');
                return 1;
            }

            $sunat = new SunatIntegration($empresa);
            
            // Consultar el estado del ticket
            $result = $sunat->getStatus($ticket);

            $this->line("");
            
            if ($result->isSuccess()) {
                $cdr = $result->getCdrResponse();
                
                $this->info("✅ RESPUESTA RECIBIDA DE SUNAT");
                $this->line(str_repeat('=', 70));
                
                $this->line("");
                $this->line("📋 ESTADO DEL RESUMEN:");
                $this->line("  • Ticket:           " . $ticket);
                $this->line("  • Código Respuesta: " . $cdr->getCode());
                $this->line("  • Descripción:      " . $cdr->getDescription());
                
                // Notas adicionales si existen
                if ($cdr->getNotes() && count($cdr->getNotes()) > 0) {
                    $this->line("");
                    $this->line("📝 NOTAS ADICIONALES:");
                    foreach ($cdr->getNotes() as $note) {
                        $this->line("  • " . $note);
                    }
                }
                
                $this->line("");
                $this->line(str_repeat('=', 70));
                
                // Interpretar el código de respuesta
                $code = $cdr->getCode();
                if ($code == '0') {
                    $this->info("✅ RESUMEN ACEPTADO");
                    $this->line("  El resumen fue procesado y aceptado por SUNAT.");
                } elseif (in_array($code, ['98', '99'])) {
                    $this->comment("⏳ RESUMEN EN PROCESO");
                    $this->line("  El resumen aún está siendo procesado por SUNAT.");
                    $this->line("  Intenta consultar nuevamente en unos minutos.");
                } else {
                    $this->error("❌ RESUMEN RECHAZADO");
                    $this->line("  Código: " . $code);
                    $this->line("  Motivo: " . $cdr->getDescription());
                }
                
                $this->line(str_repeat('=', 70));
                
                // Mostrar objeto completo para debugging
                $this->line("");
                $this->comment("🔍 RESPUESTA COMPLETA (CDR):");
                $this->line("  ID:          " . ($cdr->getId() ?? 'N/A'));
                $this->line("  Código:      " . $cdr->getCode());
                $this->line("  Descripción: " . $cdr->getDescription());
                
                Log::info("Consulta de ticket exitosa", [
                    'ticket' => $ticket,
                    'code' => $cdr->getCode(),
                    'description' => $cdr->getDescription()
                ]);
                
            } else {
                $error = $result->getError();
                
                $this->error("❌ ERROR AL CONSULTAR TICKET");
                $this->line(str_repeat('=', 70));
                
                $this->line("");
                $this->line("⚠️  DETALLES DEL ERROR:");
                $this->line("  • Código:  " . $error->getCode());
                $this->line("  • Mensaje: " . $error->getMessage());
                
                $this->line("");
                $this->line(str_repeat('=', 70));
                
                // Sugerencias según el error
                if (strpos($error->getMessage(), 'no existe') !== false) {
                    $this->comment("💡 SUGERENCIA:");
                    $this->line("  El ticket no existe o aún no está disponible.");
                    $this->line("  Verifica que el número de ticket sea correcto.");
                } elseif (strpos($error->getMessage(), 'timeout') !== false) {
                    $this->comment("💡 SUGERENCIA:");
                    $this->line("  Problema de conexión con SUNAT.");
                    $this->line("  Intenta nuevamente en unos minutos.");
                }
                
                Log::error("Error al consultar ticket", [
                    'ticket' => $ticket,
                    'error_code' => $error->getCode(),
                    'error_message' => $error->getMessage()
                ]);
                
                return 1;
            }

        } catch (\Exception $e) {
            $this->error("Excepción: " . $e->getMessage());
            $this->line("");
            $this->comment("Stack trace:");
            $this->line($e->getTraceAsString());
            
            Log::error("Excepción en comando sunat:consultar-ticket", [
                'ticket' => $ticket,
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }

        return 0;
    }
}
