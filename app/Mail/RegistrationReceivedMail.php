<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Registration $registration,
        public string $recipientName = 'Participant'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Registration Received — '.$this->registration->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-received',
            with: [
                'registration' => $this->registration,
                'training' => $this->registration->session->training,
                'session' => $this->registration->session,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
