<?php

namespace App\Mail;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CertificateRevokedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Certificate $certificate,
        public string $recipientName = 'Participant'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Certificate Revocation Notice — '.$this->certificate->number,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.certificate-revoked',
            with: [
                'certificate' => $this->certificate,
                'recipientName' => $this->recipientName,
                'reason' => $this->certificate->revocation_reason,
            ],
        );
    }
}
