<?php

namespace App\Console\Commands;

use App\Models\Empresa;
use App\Services\SunatIntegration;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class EnviarResumenDiario extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sunat:enviar-resumen {fecha? : Fecha de emisión de las boletas (YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envía un Resumen Diario (RC) de boletas pendientes o rechazadas a SUNAT';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $fecha = $this->argument('fecha') ?? date('Y-m-d');

        // Validar fecha
        try {
            $fechaObj = Carbon::createFromFormat('Y-m-d', $fecha);
        } catch (\Exception $e) {
            $this->error('Formato de fecha inválido. Use YYYY-MM-DD.');

            return 1;
        }

        $this->info("Iniciando envío de Resumen Diario para la fecha: $fecha");

        try {
            // Obtener empresa (asumimos solo una por ahora o la primera)
            $empresa = Empresa::first();
            if (! $empresa) {
                $this->error('No se encontró configuración de empresa.');

                return 1;
            }

            $sunat = new SunatIntegration($empresa);

            $result = $sunat->sendDailySummary($fecha);

            // Mostrar separador visual
            $this->line(str_repeat('=', 70));

            if ($result['success']) {
                $this->info('✅ RESUMEN ENVIADO EXITOSAMENTE');
                $this->line(str_repeat('=', 70));

                // Información principal
                $this->line('');
                $this->line('📋 INFORMACIÓN DEL ENVÍO:');
                $this->line('  • Fecha de boletas:     '.$fecha);
                $this->line('  • Ticket SUNAT:         '.($result['ticket'] ?? 'N/A'));
                $this->line('  • ID Resumen (XML):     '.($result['summary_id'] ?? 'N/A'));
                $this->line('  • Boletas procesadas:   '.($result['boletas_count'] ?? 0));

                // Mensaje adicional
                $this->line('');
                $this->line('💬 MENSAJE:');
                $this->line('  '.$result['message']);

                // Información adicional si existe
                if (isset($result['details'])) {
                    $this->line('');
                    $this->line('📝 DETALLES ADICIONALES:');
                    foreach ($result['details'] as $key => $value) {
                        $this->line('  • '.ucfirst($key).': '.$value);
                    }
                }

                $this->line('');
                $this->line(str_repeat('=', 70));
                $this->info('ℹ️  PRÓXIMOS PASOS:');
                $this->line('  1. Guarda el TICKET: '.($result['ticket'] ?? 'N/A'));
                $this->line('  2. Consulta el estado del resumen en 1-2 horas usando:');
                $this->line('     php artisan sunat:consultar-ticket '.($result['ticket'] ?? ''));
                $this->line('  3. O verifica en SUNAT Operaciones en Línea');
                $this->line(str_repeat('=', 70));

                // Mostrar respuesta completa en formato JSON para debugging
                $this->line('');
                $this->comment('🔍 RESPUESTA COMPLETA (JSON):');
                $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                Log::info('Resumen Diario enviado exitosamente', $result);
            } else {
                $this->error('❌ ERROR AL ENVIAR RESUMEN');
                $this->line(str_repeat('=', 70));

                $this->line('');
                $this->line('⚠️  DETALLES DEL ERROR:');
                $this->line('  • Mensaje: '.$result['message']);

                if (isset($result['code'])) {
                    $this->line('  • Código:  '.$result['code']);
                }

                // Mostrar respuesta completa para debugging
                $this->line('');
                $this->comment('🔍 RESPUESTA COMPLETA (JSON):');
                $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                $this->line('');
                $this->line(str_repeat('=', 70));

                Log::error('Error enviando Resumen Diario', $result);

                return 1;
            }

        } catch (\Exception $e) {
            $this->error('Excepción: '.$e->getMessage());
            Log::error('Excepción en comando sunat:enviar-resumen: '.$e->getMessage());

            return 1;
        }

        return 0;
    }
}
