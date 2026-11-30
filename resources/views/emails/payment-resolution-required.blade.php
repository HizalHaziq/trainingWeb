@component('emails.layout', ['subject' => 'Payment Resolution Required — ' . $registration->reference])
    <p><strong>ATTENTION: Finance & Registration Operations</strong></p>

    <p>A payment has been successfully captured by the payment gateway, but requires manual staff resolution before registration can be finalized.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Registration Ref:</span>
            <span class="info-value font-mono">{{ $registration->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Payment Ref:</span>
            <span class="info-value font-mono">{{ $payment->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Paid Amount:</span>
            <span class="info-value">MYR {{ number_format(($payment->paid_amount_cents ?: $payment->amount_cents) / 100, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Resolution Reason:</span>
            <span class="info-value" style="color: #b45309;">{{ $reason }}</span>
        </div>
    </div>

    <p>Please review this registration in the administration panel to either adjust capacity, reschedule the participant, or initiate a refund.</p>

    <p style="text-align: center;">
        <a href="{{ url('/admin/registrations/' . $registration->id) }}" class="btn">Review in Admin Panel</a>
    </p>
@endcomponent

