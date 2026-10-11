<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TemporaryPasswordMail extends Mailable
{
    public function __construct(#[\SensitiveParameter] public string $temporaryPassword, public string $expiresAt) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kata sandi sementara SIP UKDW');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.temporary-password', with: ['loginUrl' => config('super_admin.login_url')]);
    }
}
