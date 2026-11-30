<?php

namespace App\Mail;

use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentResolutionRequiredMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payment $payment,
        public Registration $registration,
        public string $reason
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'ACTION REQUIRED: Payment Resolution Needed — '.$this->registration->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-resolution-required',
            with: [
                'payment' => $this->payment,
                'registration' => $this->registration,
                'reason' => $this->reason,
            ],
        );
    }
}
