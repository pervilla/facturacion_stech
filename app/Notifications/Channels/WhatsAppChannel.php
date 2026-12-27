<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Canal de notificaciones por WhatsApp Cloud API (Meta).
 * Se activa con WHATSAPP_API_ENABLED=true y las credenciales correspondientes.
 */
class WhatsAppChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! config('services.whatsapp.enabled', false)) {
            return;
        }

        $telefono = $notifiable->telefono ?? null;
        if (empty($telefono) || ! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $config = config('services.whatsapp');
        $phoneNumberId = $config['phone_number_id'] ?? null;
        $token = $config['token'] ?? null;
        $apiUrl = rtrim($config['api_url'] ?? 'https://graph.facebook.com/v21.0', '/');

        if (empty($phoneNumberId) || empty($token)) {
            Log::warning('WhatsAppChannel: faltan phone_number_id o token; notificación omitida.');

            return;
        }

        $numero = preg_replace('/\D+/', '', (string) $telefono);
        $codigoPais = $config['default_country_code'] ?? '51';
        if ($codigoPais && strlen($numero) === 9 && strpos($numero, $codigoPais) !== 0) {
            $numero = $codigoPais.$numero;
        }

        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->post("{$apiUrl}/{$phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $numero,
                    'type' => 'text',
                    'text' => ['preview_url' => false, 'body' => $notification->toWhatsApp($notifiable)],
                ]);

            if (! $response->successful()) {
                Log::warning('WhatsAppChannel: respuesta no exitosa', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('WhatsAppChannel: error enviando mensaje', ['error' => $e->getMessage()]);
        }
    }
}
