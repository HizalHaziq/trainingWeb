<?php

namespace App\Mail;

use App\Models\TrainingEvaluation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TrainingFeedbackInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TrainingEvaluation $evaluation,
        public string $recipientName = 'Participant'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Course Feedback & Evaluation — '.$this->evaluation->session->training->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.feedback-invitation',
            with: [
                'evaluation' => $this->evaluation,
                'session' => $this->evaluation->session,
                'recipientName' => $this->recipientName,
                'feedbackUrl' => route('evaluations.feedback', ['token' => $this->evaluation->token]),
            ],
        );
    }
}
