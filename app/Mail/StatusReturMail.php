<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StatusReturMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $referensi,
        public string $status,
        public ?int $nominal,
        public ?string $catatan,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->status.' - '.$this->referensi);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.status-retur');
    }
}
