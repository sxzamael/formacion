<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo personalizado a una figura (invitación, aviso o seguimiento). El texto llega ya con los datos de la figura;
 * se envía en cola para no detener la pantalla cuando son cientos de destinatarios.
 */
class MensajeFigura extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public string $asunto,
        public string $mensaje,
        public ?string $responderA = null,
        public ?string $responderNombre = null,
        public ?string $imagen = null,
        public ?string $color = null,
        public ?string $enlace = null,
        public ?string $textoEnlace = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->asunto,
            replyTo: $this->responderA ? [new Address($this->responderA, $this->responderNombre)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.mensaje-figura', text: 'mail.mensaje-figura-texto');
    }
}
