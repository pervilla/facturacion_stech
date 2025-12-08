<?php

namespace App\Console\Commands;

use App\Mail\ComprobantesFallidos;
use App\Models\Comprobante;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificarComprobantesFallidos extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sunat:notificar-fallidos 
                            {--email= : Email destinatario (por defecto usa el configurado)}
                            {--horas=24 : Horas mínimas desde la creación del comprobante}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envía un correo con los comprobantes que no pudieron ser enviados a SUNAT después de N horas';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $horas = (int) $this->option('horas');
        $email = $this->option('email') ?: config('mail.from.address');

        $this->info("Buscando comprobantes fallidos de las últimas {$horas} horas...");

        // Buscar comprobantes que:
        // 1. Fueron creados hace más de N horas
        // 2. No fueron enviados exitosamente (estado_sunat != 1)
        // 3. No están anulados ni eliminados
        // 4. Son facturas o boletas
        $fechaLimite = Carbon::now()->subHours($horas);

        $comprobantesFallidos = Comprobante::query()
            ->whereIn('tipo_documento_id', [1, 3]) // Facturas y boletas
            ->where('eliminado', 0)
            ->where('anulado', 0)
            ->where('fecha_insert', '<=', $fechaLimite)
            ->where(function ($query) {
                $query->where('estado_sunat', '!=', 1)
                    ->orWhereNull('estado_sunat');
            })
            ->with(['entidadComercial', 'tipoDocumento'])
            ->orderBy('fecha_insert', 'desc')
            ->get();

        if ($comprobantesFallidos->isEmpty()) {
            $this->info('✓ No se encontraron comprobantes fallidos.');

            return 0;
        }

        $this->warn("Se encontraron {$comprobantesFallidos->count()} comprobantes fallidos:");

        // Mostrar resumen en consola
        foreach ($comprobantesFallidos as $comprobante) {
            $this->line(sprintf(
                '  - %s %s-%s | Cliente: %s | Error: %s',
                $comprobante->tipoDocumento->descripcion ?? 'N/A',
                $comprobante->serie,
                $comprobante->numero,
                $comprobante->entidadComercial->razon_social ?? 'N/A',
                $comprobante->des_sunat ?? 'Sin descripción'
            ));
        }

        // Enviar correo
        try {
            Mail::to($email)->send(new ComprobantesFallidos($comprobantesFallidos));

            $this->info("\n✓ Correo enviado exitosamente a: {$email}");

            Log::info('Notificación de comprobantes fallidos enviada', [
                'destinatario' => $email,
                'cantidad' => $comprobantesFallidos->count(),
                'comprobantes' => $comprobantesFallidos->pluck('id')->toArray(),
            ]);

            return 0;
        } catch (\Exception $e) {
            $this->error('✗ Error al enviar correo: '.$e->getMessage());

            Log::error('Error al enviar notificación de comprobantes fallidos', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return 1;
        }
    }
}
