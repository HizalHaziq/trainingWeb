<x-emails.layout :subject="'Registration Confirmed — ' . $registration->reference">
    <p>Dear {{ $recipientName }},</p>

    <p>Great news! Your training registration has been <strong>confirmed</strong>. Your seats are secured.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Reference Number:</span>
            <span class="info-value">{{ $registration->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Training Programme:</span>
            <span class="info-value">{{ $training->title }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Schedule Date:</span>
            <span class="info-value">{{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT</span>
        </div>
        <div class="info-row">
            <span class="info-label">Venue / Location:</span>
            <span class="info-value">{{ $session->venue?->name ?? ($training->delivery_type->value === 'online' ? 'Online Training' : 'To be announced') }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Registered Seats:</span>
            <span class="info-value">{{ $registration->seat_count }} seat(s)</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-confirmed">Confirmed</span>
        </div>
    </div>

    @if($session->venue && $session->venue->address)
        <p><strong>Venue Address:</strong><br>{{ $session->venue->address }}, {{ $session->venue->city }}@if($session->venue->state), {{ $session->venue->state }}@endif</p>
    @endif

    <p>Please arrive at least 15 minutes before the scheduled start time. We look forward to welcoming you.</p>

    <a href="{{ route('registration.status') }}" class="btn">View Registration Details</a>
</x-emails.layout>

