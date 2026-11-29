<?php

namespace App\Mail;

use App\Models\FichaSoporte;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Mail\Mailables\Attachment;

class InformeTecnicoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public FichaSoporte $ficha,
        public $pdf,
        public string $mensaje,
        public array $data = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '🔧 Informe Técnico y Acta de Entrega - Ficha #' . $this->ficha->id,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.informe-tecnico-body',
            with: [
                'ficha'   => $this->ficha,
                'mensaje' => $this->mensaje,
                'data'    => $this->data,
            ]
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn () => $this->pdf->output(),
                'Informe_Tecnico_' . $this->ficha->id . '.pdf'
            )->withMime('application/pdf'),
        ];
    }
}