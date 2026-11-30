@component('emails.layout', ['subject' => 'Refund Processed — ' . $refund->reference])
    <p>Dear {{ $recipientName }},</p>

    <p>Your refund request for training payment <strong>{{ $payment->reference }}</strong> has been processed.</p>

    <div class="info-card">
        <div class="info-row">
            <span class="info-label">Refund Reference:</span>
            <span class="info-value font-mono">{{ $refund->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Original Payment:</span>
            <span class="info-value font-mono">{{ $payment->reference }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Refunded Amount:</span>
            <span class="info-value">MYR {{ number_format($refund->amount_cents / 100, 2) }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Reason:</span>
            <span class="info-value">{{ $refund->reason }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Status:</span>
            <span class="badge badge-confirmed">{{ $refund->status->label() }}</span>
        </div>
    </div>

    @if($refund->bank_account_number)
        <p>The refunded amount is scheduled for credit to your designated account (ending in {{ substr($refund->bank_account_number, -4) }}).</p>
    @endif

    <p>Please allow 3–5 business days for banking processing.</p>
@endcomponent

