<x-public-layout title="Stripe test payment status">
    @php
        $messages = [
            'processing' => ['Payment processing', 'We are waiting for verified provider confirmation. Your browser return is not proof of payment.'],
            'successful' => ['Payment successful', 'Your Stripe test payment is verified and your registration is confirmed.'],
            'failed' => ['Payment failed', 'The test payment was not completed. View your payment details for the options currently available.'],
            'cancelled' => ['Checkout cancelled', 'You returned without completing checkout. Any later provider payment will still be verified.'],
            'review' => ['Payment under review', 'Staff need to review this payment or registration. A successful test charge does not guarantee a seat. Please contact the training team before paying again.'],
            'seat_expired' => ['Booking seat expired', 'Your original seat hold has expired. Availability must be checked again. Any successful test payment will be retained for staff review.'],
        ];
        [$heading, $description] = $messages[$state];
    @endphp
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <x-stripe-test-notice />
        <section class="card-surface p-6 sm:p-8" aria-labelledby="payment-status-heading">
            <h1 id="payment-status-heading" class="text-2xl font-bold text-[var(--color-ink)]">{{ $heading }}</h1>
            <p class="mt-3 max-w-prose text-base text-[var(--color-muted)]">{{ $description }}</p>
            @if($payment?->status === \App\Enums\PaymentStatus::Refunded)
                <p class="mt-3 text-base text-[var(--color-ink)]">This test payment has since been refunded. Please confirm any remaining booking arrangements with staff.</p>
            @endif
            <dl class="mt-6 grid gap-4 border-y border-[var(--color-rule)] py-5 sm:grid-cols-2">
                <div><dt class="text-sm text-[var(--color-muted)]">Registration reference</dt><dd class="mt-1 break-all text-sm font-medium">{{ $registration->reference }}</dd></div>
                <div><dt class="text-sm text-[var(--color-muted)]">Training programme</dt><dd class="mt-1 font-semibold">{{ $registration->session->training->title }}</dd></div>
                <div><dt class="text-sm text-[var(--color-muted)]">Participants</dt><dd class="mt-1 tabular-nums">{{ $registration->seat_count }}</dd></div>
                <div><dt class="text-sm text-[var(--color-muted)]">Registration fee</dt><dd class="mt-1 tabular-nums">{{ $registration->totalFeeLabel() }}</dd></div>
            </dl>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                @if($state === 'processing')
                    <a href="{{ route('payments.return', ['reference' => $registration->reference]) }}" class="btn-primary">Refresh payment status</a>
                @elseif(in_array($state, ['cancelled', 'failed', 'seat_expired'], true) && ! $registration->resolution_required)
                    <a href="{{ $registration->requiresCompanyApproval() ? route('company.registrations.payment', ['reference' => $registration->reference]) : route('payments.checkout', ['reference' => $registration->reference]) }}" class="btn-primary">View payment details</a>
                @endif
                @if($payment?->receipt)
                    @if($registration->requiresCompanyApproval())
                        <a href="{{ route('company.registrations.receipt', ['reference' => $registration->reference]) }}" class="btn-secondary">Download test receipt</a>
                    @else
                        <a href="{{ route('receipts.download', ['number' => $payment->receipt->number]) }}" class="btn-secondary">Download test receipt</a>
                    @endif
                @endif
                @if($registration->requiresCompanyApproval())
                    <a href="{{ route('company.registrations.payment', ['reference' => $registration->reference]) }}" class="btn-secondary">Return to Company Portal</a>
                @else
                    <a href="{{ route('registration.status') }}" class="btn-secondary">Track Registration</a>
                @endif
            </div>
        </section>
    </div>
</x-public-layout>
