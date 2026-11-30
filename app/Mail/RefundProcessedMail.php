<?php

namespace App\Mail;

use App\Models\Refund;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RefundProcessedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Refund $refund,
        public string $recipientName = 'Participant'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Refund Processed — '.$this->refund->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.refund-processed',
            with: [
                'refund' => $this->refund,
                'payment' => $this->refund->payment,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
