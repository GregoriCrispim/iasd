<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SantaCeiaMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $nome,
        public readonly string $telefone,
        public readonly string $endereco,
        public readonly string $adventista,
        public readonly string $disponibilidade,
        public readonly string $enviadoEm,
        public readonly ?string $spreadsheetUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nova Solicitação de Santa Ceia em Casa - ' . $this->nome,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.santa-ceia',
        );
    }
}
