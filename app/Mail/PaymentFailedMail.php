<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentFailedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payment $payment,
        public string $recipientName = 'Participant'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment Unsuccessful — '.$this->payment->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-failed',
            with: [
                'payment' => $this->payment,
                'registration' => $this->payment->registration,
                'recipientName' => $this->recipientName,
            ],
        );
    }
}
