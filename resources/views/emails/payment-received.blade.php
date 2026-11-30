@component('emails.layout', ['subject' => 'Payment Received — ' . $payment->reference])
    <p>Dear {{ $recipientName }},</p>

    <p>Thank you. Your payment has been received and verified. Your training registration is now confirmed.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Payment Reference:</span>
            <span class="info-value font-mono">{{ $payment->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Registration Ref:</span>
            <span class="info-value font-mono">{{ $registration->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Amount Paid:</span>
            <span class="info-value">MYR {{ number_format(($payment->paid_amount_cents ?: $payment->amount_cents) / 100, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Payment Method:</span>
            <span class="info-value">{{ ucfirst($payment->payment_method ?? $payment->provider) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-confirmed">Settled / Paid</span>
        </div>
    </div>

    <p>A payment receipt has been issued and attached to your registration record.</p>

    <p style="text-align: center;">
        <a href="{{ route('registration.status') }}" class="btn">Track Registration</a>
    </p>

    <p>Thank you for using {{ config('app.name') }}.</p>
@endcomponent

