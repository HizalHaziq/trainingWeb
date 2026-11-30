<x-emails.layout :subject="'Registration Received — ' . $registration->reference">
    <p>Dear {{ $recipientName }},</p>

    <p>Thank you for submitting your training registration. We have received your application and reserved your seat(s) pending processing.</p>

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
            <span class="info-label">Seat Count:</span>
            <span class="info-value">{{ $registration->seat_count }} participant(s)</span>
        </div>
        <div class="info-row">
            <span class="info-label">Total Amount:</span>
            <span class="info-value">{{ $registration->totalFeeLabel() }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-pending">{{ ucfirst(str_replace('_', ' ', $registration->status->value)) }}</span>
        </div>
    </div>

    @if($registration->sponsorship === 'company')
        <p><strong>Next Steps:</strong> Your company-sponsored registration is pending staff review. Your approved coordinator can check the decision in the Company Portal.</p>
    @elseif($registration->total_cents > 0)
        <p><strong>Next Steps:</strong> Please proceed with your payment arrangement. Your seats are held temporarily.</p>
    @else
        <p><strong>Next Steps:</strong> This training session has no fee. Check your registration status below before attending.</p>
    @endif

    @if($registration->sponsorship === 'company')
        <a href="{{ route('company.login') }}" class="btn">Company Portal</a>
    @elseif((int) $registration->seat_count === 1)
        <p>Use the reference and private access code from your booking confirmation to track your registration.</p>
        <a href="{{ route('registration.status') }}" class="btn">Track Registration</a>
    @else
        <p>Contact the Training Secretariat for updates about your group booking.</p>
        <a href="{{ route('home') }}#contact" class="btn">Contact the Training Secretariat</a>
    @endif
</x-emails.layout>

