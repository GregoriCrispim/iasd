<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EstudoBiblicoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $nome,
        public readonly string $email,
        public readonly string $telefone,
        public readonly string $formato,
        public readonly string $mensagem,
        public readonly string $enviadoEm,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nova Solicitação de Estudo Bíblico - ' . $this->nome,
            replyTo: [
                new Address($this->email, $this->nome),
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.estudo-biblico',
        );
    }
}
