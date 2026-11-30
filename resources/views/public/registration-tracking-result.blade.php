@php
    use App\Enums\PaymentStatus;
    use App\Enums\RegistrationStatus;
    use App\Enums\SessionStatus;
    use App\Services\Payment\PaymentService;

    $session = $registration->session;
    $training = $session->training;
    $certificate = $registration->registrationParticipants->first()?->certificate;
    $registrationStatus = match ($registration->status) {
        RegistrationStatus::Pending => 'Pending review',
        RegistrationStatus::AwaitingApproval => 'Pending approval',
        RegistrationStatus::AwaitingPayment => 'Awaiting payment',
        RegistrationStatus::Confirmed => 'Confirmed',
        RegistrationStatus::Rejected => 'Rejected',
        RegistrationStatus::Cancelled => 'Cancelled',
        RegistrationStatus::Completed => 'Completed',
    };
    $paymentStatus = match ($registration->latestPayment?->status) {
        PaymentStatus::Pending => 'Pending',
        PaymentStatus::Succeeded => 'Payment received',
        PaymentStatus::Failed => 'Unsuccessful',
        PaymentStatus::Cancelled => 'Cancelled',
        PaymentStatus::Refunded => 'Refunded',
        null => $registration->total_cents === 0 ? 'No payment required' : 'Contact MIROS for payment status',
    };
    $nextStep = match (true) {
        $session->status === SessionStatus::Cancelled => 'This session has been cancelled. Contact the Training Secretariat for assistance.',
        $session->status === SessionStatus::Postponed => 'This session has been postponed. Contact the Training Secretariat for the revised arrangements.',
        $registration->requiresResolution() => 'Contact the Training Secretariat to review your payment status.',
        default => match ($registration->status) {
            RegistrationStatus::Pending, RegistrationStatus::AwaitingApproval => 'MIROS is reviewing your registration. Check back for the outcome.',
            RegistrationStatus::AwaitingPayment => match (true) {
                $registration->reservation_expires_at?->lte(now()) => 'Your seat hold has expired. Contact the Training Secretariat before making a payment.',
                ! PaymentService::isCheckoutAvailable() => 'Online payment is currently unavailable. Contact the Training Secretariat for payment instructions.',
                default => 'Use your booking confirmation to review the available online checkout, or contact the Training Secretariat for assistance.',
            },
            RegistrationStatus::Confirmed => 'Your place is confirmed. Review the schedule and location before attending.',
            RegistrationStatus::Rejected => 'Your registration was declined. Contact the Training Secretariat if you have questions.',
            RegistrationStatus::Cancelled => 'Your registration was cancelled. Contact the Training Secretariat if you have questions.',
            RegistrationStatus::Completed => 'Your training registration is complete.',
        },
    };
@endphp
<x-public-layout title="Registration Status" :noindex="true" :local-assets-only="true">
    <section class="page-container mx-auto max-w-5xl! py-8 sm:py-12 lg:py-16" aria-labelledby="result-title">
        <header class="portal-page-heading mb-6 flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
            <h1 id="result-title">Registration Status</h1>
            <form method="POST" action="{{ route('registration.status.clear') }}">
                @csrf
                <button type="submit" class="btn-secondary">End tracking session</button>
            </form>
        </header>

        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,19rem)] lg:gap-12">
            <article class="min-w-0 rounded-[var(--radius-card)] border border-[var(--color-rule)] border-t-[3px] border-t-[var(--miros-gold)] bg-[var(--color-surface)] p-5 sm:p-8">
                <h2 class="break-words text-2xl font-bold text-[var(--color-ink)]">{{ $training->title }}</h2>
                <dl class="mt-4 divide-y divide-[var(--color-rule)]">
                    <div class="grid gap-1 py-3 sm:grid-cols-[minmax(0,10rem)_1fr] sm:gap-4">
                        <dt class="text-[var(--color-muted)]">Registration reference</dt>
                        <dd class="break-all font-semibold tabular-nums">{{ $registration->reference }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[minmax(0,10rem)_1fr] sm:gap-4">
                        <dt class="text-[var(--color-muted)]">Registration status</dt>
                        <dd class="font-semibold text-[var(--color-accent-text)]">{{ $registrationStatus }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[minmax(0,10rem)_1fr] sm:gap-4">
                        <dt class="text-[var(--color-muted)]">Session date and time</dt>
                        <dd class="font-semibold tabular-nums">{{ $session->displaySchedule() }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[minmax(0,10rem)_1fr] sm:gap-4">
                        <dt class="text-[var(--color-muted)]">Location</dt>
                        <dd class="break-words font-semibold">{{ $session->venue?->name ?? ($training->delivery_type->value === 'online' ? 'Online' : 'To be announced') }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[minmax(0,10rem)_1fr] sm:gap-4">
                        <dt class="text-[var(--color-muted)]">Payment status</dt>
                        <dd class="font-semibold">{{ $paymentStatus }}</dd>
                    </div>
                    <div class="grid gap-1 py-3 sm:grid-cols-[minmax(0,10rem)_1fr] sm:gap-4">
                        <dt class="text-[var(--color-muted)]">Certificate</dt>
                        <dd class="space-y-1">
                            @if ($certificate && $certificate->isValid())
                                <p class="font-semibold text-[var(--color-success)]">Issued ({{ $certificate->number }})</p>
                                <a href="{{ route('certificates.my') }}" class="text-link inline-flex items-center text-sm">
                                    Verify email on My Certificates to download
                                    <x-heroicon-o-arrow-right class="ml-1.5 size-4" aria-hidden="true" />
                                </a>
                            @elseif ($certificate && $certificate->isRevoked())
                                <p class="font-semibold text-[var(--color-error)]">Revoked — contact the Training Secretariat for assistance</p>
                            @elseif ($certificate && $certificate->isExpired())
                                <p class="font-semibold text-[var(--color-muted)]">Expired — contact the Training Secretariat for renewal information</p>
                            @else
                                <p class="font-semibold text-[var(--color-ink-2)]">Available after confirmed completion and issuance</p>
                            @endif
                        </dd>
                    </div>
                </dl>
            </article>

            <section class="min-w-0 rounded-[var(--radius-card)] border border-[var(--color-rule)] bg-[var(--color-surface)] p-5 sm:p-6" aria-labelledby="next-steps-title">
                <h2 id="next-steps-title" class="text-lg font-bold text-[var(--color-ink)]">Next steps</h2>
                <p class="mt-1.5 text-sm leading-relaxed text-[var(--color-muted)]">{{ $nextStep }}</p>
                <div class="mt-3 flex flex-col items-start gap-1">
                    @if ($certificate && $certificate->isValid())
                        <a href="{{ route('certificates.my') }}" class="text-link inline-flex min-h-11 items-center">Open My Certificates<x-heroicon-o-arrow-right class="ml-2 size-4" aria-hidden="true" /></a>
                    @endif
                    <a href="{{ route('home') }}#contact" class="text-link inline-flex min-h-11 items-center">Contact the Training Secretariat<x-heroicon-o-arrow-right class="ml-2 size-4" aria-hidden="true" /></a>
                </div>
            </section>
        </div>
    </section>
</x-public-layout>
