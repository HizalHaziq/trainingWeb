<x-emails.layout :subject="'Registration Cancelled — ' . $registration->reference">
    <p>Dear {{ $recipientName }},</p>

    <p>Your registration for <strong>{{ $training->title }}</strong> (Reference: <code>{{ $registration->reference }}</code>) has been cancelled.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Reference Number:</span>
            <span class="info-value">{{ $registration->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-cancelled">Cancelled</span>
        </div>
        @if($reason)
        <div class="info-row">
            <span class="info-label">Reason:</span>
            <span class="info-value">{{ $reason }}</span>
        </div>
        @endif
    </div>

    <p>Any held seats have been released back to the session schedule. If you wish to re-register in the future, you may do so on our website.</p>

    <a href="{{ route('trainings.index') }}" class="btn">View Available Trainings</a>
</x-emails.layout>

