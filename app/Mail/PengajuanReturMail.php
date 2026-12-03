<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class PengajuanReturMail extends Mailable implements ShouldQueue
{
    use Queueable;

    /** @param list<array{nama: string, qty: int}> $item */
    public function __construct(
        public string $referensi,
        public string $alasan,
        public array $item,
        public string $tautan,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Pengajuan retur baru - '.$this->referensi);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.pengajuan-retur');
    }
}
