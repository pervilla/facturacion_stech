<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotificacionInterna extends Notification
{
    use Queueable;

    public function __construct(
        private string $titulo,
        private string $mensaje,
        private ?string $url = null
    ) {
    }

    /**
     * Canales: siempre base de datos; correo y WhatsApp son opcionales y se
     * habilitan por configuración (NOTIFICACIONES_EMAIL_INTERNO / NOTIFICACIONES_WHATSAPP_INTERNO).
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (config('services.notificaciones.email_interno', false) && ! empty($notifiable->email ?? null)) {
            $channels[] = 'mail';
        }

        if (config('services.notificaciones.whatsapp_interno', false) && ! empty($notifiable->telefono ?? null)) {
            $channels[] = WhatsAppChannel::class;
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'titulo' => $this->titulo,
            'mensaje' => $this->mensaje,
            'url' => $this->url,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())
            ->subject($this->titulo)
            ->greeting('Hola '.($notifiable->name ?? ''))
            ->line($this->mensaje);

        if ($this->url) {
            $mail->action('Ver en el sistema', $this->url);
        }

        return $mail->line('Notificación interna de '.config('app.name', 'Facturación'));
    }

    public function toWhatsApp(object $notifiable): string
    {
        $texto = '*'.$this->titulo."*\n".$this->mensaje;

        if ($this->url) {
            $texto .= "\n".$this->url;
        }

        return $texto;
    }
}
