<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordRecoveryCode extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Código para recuperar tu contraseña - Institución Educativa Salvatore',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auth.password-recovery-code',
            text: 'emails.auth.password-recovery-code-text',
        );
    }
}
