<?php

namespace App\Mail;

use App\Models\TrainingSession;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SessionCancelledOrPostponedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TrainingSession $session,
        public ?string $reason = null,
        public string $recipientName = 'Participant'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Important Notice — Training Session '.ucfirst($this->session->status->value),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.session-cancelled-or-postponed',
            with: [
                'session' => $this->session,
                'reason' => $this->reason ?? $this->session->status_note,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
