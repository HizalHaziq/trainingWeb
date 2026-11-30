<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationCancelledMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Registration $registration,
        public ?string $reason = null,
        public string $recipientName = 'Participant'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Registration Cancelled — '.$this->registration->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-cancelled',
            with: [
                'registration' => $this->registration,
                'training' => $this->registration->session->training,
                'session' => $this->registration->session,
                'reason' => $this->reason ?? $this->registration->cancellation_reason,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
