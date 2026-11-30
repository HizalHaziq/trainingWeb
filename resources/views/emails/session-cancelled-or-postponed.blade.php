<x-emails.layout :subject="'Important Notice Regarding Your Training Session — ' . $session->training->title">
    <p>Dear {{ $recipientName }},</p>

    <p>We are writing to provide an important update regarding your upcoming training session for <strong>{{ $session->training->title }}</strong> scheduled on <strong>{{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }}</strong>.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Training:</span>
            <span class="info-value">{{ $session->training->title }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Update Type:</span>
            <span class="info-value">{{ ucfirst($session->status->value) }}</span>
        </div>
        @if($reason)
        <div class="info-row">
            <span class="info-label">Reason / Notes:</span>
            <span class="info-value">{{ $reason }}</span>
        </div>
        @endif
    </div>

    @if($session->status->value === 'postponed')
        <p>This session has been postponed. Our administrative team will contact you with rescheduled dates. Your registration records remain safely preserved.</p>
    @else
        <p>This session has been cancelled. Our team will contact you regarding alternative arrangements or reconciliation.</p>
    @endif

    <p>For any urgent questions, please reach out to our support team.</p>

    <a href="{{ route('registration.status') }}" class="btn">Check Registration Status</a>
</x-emails.layout>

