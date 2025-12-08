<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class ComprobantesFallidos extends Mailable
{
    use Queueable, SerializesModels;

    public $comprobantes;
    public $totalFallidos;
    public $agrupadosPorError;

    /**
     * Create a new message instance.
     */
    public function __construct(Collection $comprobantes)
    {
        $this->comprobantes = $comprobantes;
        $this->totalFallidos = $comprobantes->count();
        
        // Agrupar por tipo de error para el resumen
        $this->agrupadosPorError = $comprobantes->groupBy(function ($comprobante) {
            return $comprobante->des_sunat ?? 'Sin descripción de error';
        })->map(function ($grupo) {
            return $grupo->count();
        })->sortDesc();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "⚠️ Comprobantes Fallidos SUNAT - {$this->totalFallidos} pendientes",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.comprobantes_fallidos',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
