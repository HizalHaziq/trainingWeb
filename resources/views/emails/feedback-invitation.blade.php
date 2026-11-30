@component('emails.layout', ['subject' => 'Course Feedback & Evaluation — ' . $session->training->title])
    <p>Dear {{ $recipientName }},</p>

    <p>Thank you for attending the recent training session on <strong>{{ $session->training->title }}</strong>.</p>

    <p>We value your insights and would love to hear your feedback on the instructor, content, materials, and overall experience. Your responses help us maintain high training quality standards.</p>

    <p style="text-align: center; margin: 25px 0;">
        <a href="{{ $feedbackUrl }}" class="btn">Submit Course Feedback</a>
    </p>

    <p style="font-size: 12px; color: #64748b;">Note: Completion of this evaluation may be required before a certificate can be issued.</p>
@endcomponent

