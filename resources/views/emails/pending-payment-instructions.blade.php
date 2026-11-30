<x-emails.layout :subject="'Payment Instructions — ' . $registration->reference">
    <p>Dear {{ $recipientName }},</p>

    <p>Your registration for <strong>{{ $training->title }}</strong> is awaiting payment to confirm your booking.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Reference Number:</span>
            <span class="info-value">{{ $registration->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Amount Due:</span>
            <span class="info-value">{{ $registration->totalFeeLabel() }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-pending">Awaiting Payment</span>
        </div>
        @if($registration->reservation_expires_at)
        <div class="info-row">
            <span class="info-label">Seat Hold Expires:</span>
            <span class="info-value">{{ $registration->reservation_expires_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT</span>
        </div>
        @endif
    </div>

    @if(! \App\Services\Payment\PaymentService::isCheckoutAvailable() || config('payment.mode') === 'simulated')
        <p><strong>Payment information:</strong> Online payment is currently unavailable. Contact the training team for payment guidance.</p>
    @else
        <p>Review the payment instructions in your registration record before proceeding.</p>
    @endif

    <p>Please note that your seats are temporarily held until the expiration timestamp above.</p>

    <a href="{{ route('registration.status') }}" class="btn">View Registration Status</a>
</x-emails.layout>

