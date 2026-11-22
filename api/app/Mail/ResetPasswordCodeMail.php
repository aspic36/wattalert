<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ResetPasswordCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code, public string $userName) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'WattAlert — code de réinitialisation',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.password-reset-code',
        );
    }
}
