<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BienvenidaCliente extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        //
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
                    ->subject('¡Bienvenido a Farmacia Online!')
                    ->greeting('¡Hola ' . $notifiable->nombre . '!')
                    ->line('¡Bienvenido a nuestra farmacia online! Nos alegra tenerte como parte de nuestra familia.')
                    ->line('**Beneficios de tu cuenta:**')
                    ->line('✓ Historial de pedidos y seguimiento')
                    ->line('✓ Direcciones guardadas para envío rápido')
                    ->line('✓ Lista de productos favoritos')
                    ->line('✓ Ofertas y descuentos exclusivos')
                    ->line('✓ Proceso de compra más rápido')
                    ->action('Explorar Productos', route('tienda.productos.index'))
                    ->line('Si tienes alguna pregunta, no dudes en contactarnos.')
                    ->line('¡Esperamos que disfrutes de tu experiencia de compra!')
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
            'mensaje' => '¡Bienvenido a Farmacia Online, ' . $notifiable->nombre . '!'
        ];
    }
}
