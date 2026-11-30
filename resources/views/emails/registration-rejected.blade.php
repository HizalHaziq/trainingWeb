<x-emails.layout :subject="'Registration Update — ' . $registration->reference">
    <p>Dear {{ $recipientName }},</p>

    <p>We are writing to inform you that your registration application for <strong>{{ $training->title }}</strong> could not be approved.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Reference Number:</span>
            <span class="info-value">{{ $registration->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Training:</span>
            <span class="info-value">{{ $training->title }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-cancelled">Rejected</span>
        </div>
        @if($reason)
        <div class="info-row">
            <span class="info-label">Reason:</span>
            <span class="info-value">{{ $reason }}</span>
        </div>
        @endif
    </div>

    <p>Any temporary seat reservations associated with this application have been released.</p>
    <p>If you believe this decision was made in error or wish to apply for an alternative date, please contact our support team or explore other available sessions.</p>

    <a href="{{ route('trainings.index') }}" class="btn">Browse Other Programmes</a>
</x-emails.layout>

