<?php

namespace App\Notifications;

use App\Models\Pedido;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EstadoPedidoCambiado extends Notification implements ShouldQueue
{
    use Queueable;

    protected $pedido;
    protected $estadoAnterior;

    /**
     * Create a new notification instance.
     */
    public function __construct(Pedido $pedido, $estadoAnterior)
    {
        $this->pedido = $pedido;
        $this->estadoAnterior = $estadoAnterior;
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
        $estadoTexto = $this->obtenerTextoEstado($this->pedido->estado);
        $mensaje = $this->obtenerMensajeEstado($this->pedido->estado);

        return (new MailMessage)
                    ->subject('Estado de Pedido Actualizado - #' . $this->pedido->numero_pedido)
                    ->greeting('¡Hola ' . $this->pedido->cliente_nombre . '!')
                    ->line('El estado de tu pedido ha sido actualizado.')
                    ->line('**Detalles del Pedido:**')
                    ->line('Número de Pedido: #' . $this->pedido->numero_pedido)
                    ->line('Estado Anterior: ' . $this->obtenerTextoEstado($this->estadoAnterior))
                    ->line('Estado Actual: ' . $estadoTexto)
                    ->line($mensaje)
                    ->action('Ver Detalles del Pedido', route('tienda.cuenta.pedido', $this->pedido->id))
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
            'estado_anterior' => $this->estadoAnterior,
            'estado_actual' => $this->pedido->estado,
            'mensaje' => 'Tu pedido #' . $this->pedido->numero_pedido . ' cambió a: ' . $this->obtenerTextoEstado($this->pedido->estado)
        ];
    }

    /**
     * Obtener texto legible del estado
     */
    private function obtenerTextoEstado($estado)
    {
        $estados = [
            'pendiente' => 'Pendiente',
            'confirmado' => 'Confirmado',
            'preparando' => 'Preparando',
            'enviado' => 'Enviado',
            'entregado' => 'Entregado',
            'cancelado' => 'Cancelado'
        ];

        return $estados[$estado] ?? ucfirst($estado);
    }

    /**
     * Obtener mensaje específico según el estado
     */
    private function obtenerMensajeEstado($estado)
    {
        $mensajes = [
            'confirmado' => 'Tu pedido ha sido confirmado y está siendo preparado.',
            'preparando' => 'Tu pedido está siendo preparado para el envío.',
            'enviado' => 'Tu pedido ha sido enviado y está en camino.',
            'entregado' => '¡Tu pedido ha sido entregado exitosamente!',
            'cancelado' => 'Tu pedido ha sido cancelado. Si tienes dudas, contáctanos.'
        ];

        return $mensajes[$estado] ?? 'Tu pedido ha sido actualizado.';
    }
}
