<?php

namespace App\Mail;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class CertificateIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Certificate $certificate,
        public string $recipientName = 'Participant'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Official Certificate Issued — '.$this->certificate->number,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.certificate-issued',
            with: [
                'certificate' => $this->certificate,
                'recipientName' => $this->recipientName,
                'verificationUrl' => route('certificates.verify', ['verificationToken' => $this->certificate->verification_token]),
                'downloadUrl' => URL::temporarySignedRoute('certificates.download', now()->addDay(), ['number' => $this->certificate->number]),
            ],
        );
    }
}
