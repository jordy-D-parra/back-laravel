<?php

namespace App\Mail;

use App\Models\Solicitud;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ActaRetiroMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Solicitud $solicitud,
        public string $pdfContent,
        public string $mensaje,
        public array $data = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '📄 Acta de Retiro - Solicitud Aprobada #' . $this->solicitud->id,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.acta-retiro-body',
            with: [
                'solicitud' => $this->solicitud,
                'mensaje'   => $this->mensaje,
                'data'      => $this->data,
            ]
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => $this->pdfContent,
                'Acta_Retiro_' . $this->solicitud->id . '.pdf'
            )->withMime('application/pdf'),
        ];
    }
}