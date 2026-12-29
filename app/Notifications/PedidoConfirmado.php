<?php

namespace App\Notifications;

use App\Models\Pedido;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PedidoConfirmado extends Notification implements ShouldQueue
{
    use Queueable;

    protected $pedido;

    /**
     * Create a new notification instance.
     */
    public function __construct(Pedido $pedido)
    {
        $this->pedido = $pedido;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Pedido Confirmado - #' . $this->pedido->numero_pedido)
                    ->greeting('¡Hola ' . $this->pedido->cliente_nombre . '!')
                    ->line('Tu pedido ha sido confirmado y está siendo procesado.')
                    ->line('**Detalles del Pedido:**')
                    ->line('Número de Pedido: #' . $this->pedido->numero_pedido)
                    ->line('Total: S/ ' . number_format($this->pedido->total, 2))
                    ->line('Método de Pago: ' . ucfirst($this->pedido->metodo_pago))
                    ->line('Dirección de Envío: ' . $this->pedido->direccion_entrega)
                    ->action('Ver Detalles del Pedido', route('tienda.cuenta.pedido', $this->pedido->id))
                    ->line('Tu pedido será enviado en las próximas 24-48 horas.')
                    ->line('¡Gracias por confiar en nosotros!')
                    ->salutation('Equipo de Farmacia Online');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'pedido_id' => $this->pedido->id,
            'numero_pedido' => $this->pedido->numero_pedido,
            'total' => $this->pedido->total,
            'mensaje' => 'Tu pedido #' . $this->pedido->numero_pedido . ' ha sido confirmado'
        ];
    }
}
