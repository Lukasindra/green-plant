<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class BalasanKontakMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $pesanId,
        public string $judul,
        public string $balasan,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Balasan Green Plant #'.$this->pesanId);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.balasan-kontak');
    }
}
