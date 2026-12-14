<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrasiBumdesMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array<int, array{label: string, nama: string, username: string}> $accounts
     */
    public function __construct(
        public string $namaBumdes,
        public string $kodeBumdes,
        public string $desa,
        public array $accounts,
        public string $password,
        public string $loginUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Registrasi BUMDes ' . $this->kodeBumdes . ' Berhasil',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registrasi-bumdes',
        );
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
