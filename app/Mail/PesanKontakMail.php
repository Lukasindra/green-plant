<?php

namespace App\Mail;

use App\Models\PesanKontak;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PesanKontakMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public PesanKontak $pesanKontak) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->pesanKontak->email)],
            subject: 'Pesan kontak Green Plant #'.$this->pesanKontak->id,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.kontak');
    }
}
