<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationStatusVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $email,
        public string $verificationUrl,
        public int $lifetimeMinutes = 30,
        public bool $individual = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->individual ? 'Sign in to My Training' : 'Secure Access Link — Training Certificates',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.status-verification',
            with: [
                'email' => $this->email,
                'verificationUrl' => $this->verificationUrl,
                'lifetimeMinutes' => $this->lifetimeMinutes,
                'individual' => $this->individual,
            ],
        );
    }
}
