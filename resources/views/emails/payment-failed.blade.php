@component('emails.layout', ['subject' => 'Payment Unsuccessful — ' . $payment->reference])
    <p>Dear {{ $recipientName }},</p>

    <p>We were unable to complete your payment transaction for training registration <strong>{{ $registration->reference }}</strong>.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Payment Reference:</span>
            <span class="info-value font-mono">{{ $payment->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Amount Attempted:</span>
            <span class="info-value">MYR {{ number_format($payment->amount_cents / 100, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Notice:</span>
            <span class="info-value" style="color: #991b1b;">{{ $payment->failure_reason ?? 'Payment incomplete or cancelled' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-cancelled">Unsuccessful</span>
        </div>
    </div>

    @if(\App\Services\Payment\PaymentService::isCheckoutAvailable() && config('payment.mode') !== 'simulated')
    <p>If your reservation window is still active, you may review payment options through your payment link:</p>

    <p style="text-align: center;">
        <a href="{{ route('payments.checkout', ['reference' => $registration->reference]) }}" class="btn">Retry Payment</a>
    </p>

    @else
        <p>Online payment is currently unavailable. Check your registration status and contact the training team for payment guidance.</p>
        <a href="{{ route('registration.status') }}" class="btn">Track Registration</a>
    @endif

    <p>If you need assistance, please contact the training team.</p>
@endcomponent

