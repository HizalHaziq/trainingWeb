<x-public-layout title="Registration submitted" :noindex="true" :local-assets-only="true">
    <div data-tracking-print-container class="registration-summary mx-auto max-w-3xl py-10 px-4 sm:px-6 lg:px-8">
        {{-- Success Header Card --}}
        <div class="rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-6 sm:p-8 text-center">
            <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-[var(--color-accent)] text-[var(--color-accent-ink)]">
                <x-heroicon-o-check class="size-6"/>
            </div>

            <h1 class="mt-4 text-xl sm:text-2xl font-bold tracking-tight text-[var(--color-ink)]">
                Registration submitted
            </h1>
            <p class="mt-1 text-sm text-[var(--color-muted)]">
                Your registration has been recorded. Save your reference:
            </p>
            
            <div class="mt-3 max-w-full inline-flex items-center gap-2 rounded-lg bg-[var(--color-surface)] border border-[var(--color-rule)] px-4 py-2 font-sans text-base font-bold text-[var(--color-accent)] tabular-nums">
                <span class="min-w-0 break-all">{{ $registration->reference }}</span>
            </div>
            
            <p class="mt-2 text-sm text-[var(--color-muted)]">
                Your status below shows whether any further action is needed.
            </p>
        </div>

        @if($accessCode)
            <x-private-registration-access :reference="$registration->reference" :code="$accessCode" :allow-print="true" />
        @endif

        {{-- Details Card --}}
        <div class="mt-6 card-surface p-6 sm:p-8">
            <h2 class="text-sm font-bold text-[var(--color-ink)] pb-3 border-b border-[var(--color-rule)]">
                Your registration details
            </h2>

            <div class="mt-2 divide-y divide-[var(--color-rule)] text-sm">
                <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Training programme</span>
                    <strong class="font-bold text-[var(--color-ink)] sm:text-right">{{ $registration->session->training->title }}</strong>
                </div>
                <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Date &amp; time</span>
                    <span class="font-medium text-[var(--color-ink)] sm:text-right tabular-nums">
                        {{ $registration->session->displaySchedule() }}
                    </span>
                </div>
                <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Location</span>
                    <span class="font-medium text-[var(--color-ink)] sm:text-right">
                        {{ $registration->session->venue?->name ?? ($registration->session->training->delivery_type->value === 'online' ? 'Online Training' : 'To be announced') }}
                    </span>
                </div>
                <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Participants</span>
                    <span class="font-bold text-[var(--color-ink)] tabular-nums">{{ $registration->seat_count }} participant(s)</span>
                </div>
                <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Sponsorship</span>
                    <span class="font-medium text-[var(--color-ink)] capitalize">{{ $registration->sponsorship }}</span>
                </div>
                @if($registration->company || $registration->companyDisplayName())
                    <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                        <span class="text-[var(--color-muted)]">Organization</span>
                        <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                            <span class="font-medium text-[var(--color-ink)]">{{ $registration->companyDisplayName() }}</span>
                            @if($registration->company?->isPendingVerification())
                                <span class="badge-pill badge-warning text-xs" data-test="confirmation-company-pending-badge">
                                    Pending company verification
                                </span>
                            @elseif($registration->company?->needsCorrection())
                                <span class="badge-pill badge-warning text-xs">
                                    Organization details under review
                                </span>
                            @endif
                        </div>
                    </div>
                @endif
                <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Total fee</span>
                    <span class="text-base font-bold text-[var(--color-accent)] tabular-nums">{{ $registration->totalFeeLabel() }}</span>
                </div>
                <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Registration status</span>
                    <span class="badge-neutral">
                        {{ ['pending' => 'Pending review', 'awaiting_approval' => 'Pending approval', 'awaiting_payment' => 'Awaiting payment', 'confirmed' => 'Confirmed', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'completed' => 'Completed'][$registration->status->value] ?? ucfirst(str_replace('_', ' ', $registration->status->value)) }}
                    </span>
                </div>
                <div class="py-3 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Seat reservation</span>
                    @if($registration->seatReservation)
                        @php
                            $holdEndsAt = $registration->isAwaitingApproval()
                                ? $registration->companyApprovalHoldExpiresAt()
                                : $registration->seatReservation->expires_at;
                        @endphp
                        <span class="badge-accent tabular-nums">
                            @if($registration->seatReservation->status->value === 'held' && $holdEndsAt?->lte(now()))
                                Hold expired · {{ $holdEndsAt->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT
                            @else
                                {{ ucfirst($registration->seatReservation->status->value) }}
                                @if($registration->seatReservation->status->value === 'held' && $holdEndsAt)
                                    (until {{ $holdEndsAt->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT)
                                @endif
                            @endif
                        </span>
                    @else
                        <span class="badge-neutral">Pending allocation</span>
                    @endif
                </div>
            </div>

            {{-- Participant Roster --}}
            @if($registration->registrationParticipants->isNotEmpty())
                <div class="mt-6 border-t border-[var(--color-rule)] pt-4">
                    <h3 class="text-sm font-bold text-[var(--color-ink)] mb-3">
                        Registered participants
                    </h3>
                    <ul class="divide-y divide-[var(--color-rule)] text-sm">
                        @foreach($registration->registrationParticipants as $rp)
                            <li class="py-2 flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                                <div>
                                    <span class="font-semibold text-[var(--color-ink)]">{{ $rp->participant->full_name }}</span>
                                    @if($rp->participant->job_title)
                                        <span class="text-[var(--color-muted)]">· {{ $rp->participant->job_title }}</span>
                                    @endif
                                    <p class="text-sm text-[var(--color-muted)]">{{ $rp->participant->email }}</p>
                                </div>
                                <span class="badge-neutral">Registered</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Next Steps Notice --}}
            <div class="mt-6 rounded-lg bg-[var(--color-paper-2)] p-4 text-sm leading-relaxed text-[var(--color-ink-2)] border border-[var(--color-rule)]">
                <p class="font-bold text-[var(--color-ink)]">What happens next?</p>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-[var(--color-muted)]">
                    <li>Keep your registration reference for enquiries.</li>
                    @if($registration->company?->isPendingVerification())
                        <li data-test="confirmation-pending-company-message">
                            New company details for <strong class="text-[var(--color-ink)]">{{ $registration->companyDisplayName() }}</strong> are pending MIROS verification.@if(\App\Models\CompanyCoordinator::supportsCompanyPortalSchema()) Submitting a company sponsorship declaration does not create a Company Portal login or password; authorized company representatives can apply at <a href="{{ route('company.register') }}" class="text-link inline font-semibold">Register Company</a>.@endif
                        </li>
                    @endif
                    @if($registration->isAwaitingApproval())
                        <li>Company-sponsored registrations require administrator review. Your approved coordinator can check the outcome in the Company Portal.</li>
                    @elseif($registration->isAwaitingPayment())
                        <li>{{ \App\Services\Payment\PaymentService::isCheckoutAvailable() ? 'Open your payment details to complete Stripe TEST checkout. Your registration is confirmed after payment verification.' : 'Online payment is currently unavailable. Check your registration guidance for payment instructions.' }}</li>
                    @elseif($registration->status === \App\Enums\RegistrationStatus::Confirmed)
                        <li>Your place is confirmed. Check the session date and venue before attending.</li>
                    @endif
                    @if($trackingAvailable)
                        <li>Use your private access details to check your latest status. Contact the Training Secretariat if you need a code.</li>
                    @elseif($individualTracking)
                        <li>Online tracking is awaiting activation. Contact the Training Secretariat for an update.</li>
                    @elseif($registration->sponsorship !== 'company')
                        <li>Contact the Training Secretariat for updates about this booking.</li>
                    @endif
                </ul>
                @php
                    $registrationGuidance = trim((string) ($company['company.registration_instructions'] ?? ''));
                @endphp
                @if($registrationGuidance !== '')
                    <div class="mt-3 border-t border-[var(--color-rule)] pt-3" data-test="confirmation-registration-guidance">
                        <p class="font-bold text-[var(--color-ink)]">Registration guidance</p>
                        <p class="mt-1 whitespace-pre-line break-words text-[var(--color-muted)]">{{ $registrationGuidance }}</p>
                    </div>
                @endif
            </div>

            @if($registration->isAwaitingPayment() && \App\Services\Payment\PaymentService::isEligibleForPayment($registration))
                <div class="mt-6 rounded-lg bg-[var(--color-accent-soft)] p-5 border border-[var(--color-accent)]/30 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-sm font-bold text-[var(--color-accent)] block">Payment required</span>
                        <p class="text-sm text-[var(--color-ink)] mt-0.5">Registration fee: <strong class="tabular-nums font-bold">{{ $registration->totalFeeLabel() }}</strong>. Payment must be verified before seats are confirmed.</p>
                    </div>
                    <a href="{{ route('payments.checkout', ['reference' => $registration->reference]) }}" class="btn-primary text-sm text-[var(--color-accent-ink)] whitespace-nowrap">
                        View payment details &rarr;
                    </a>
                </div>
            @endif

            @if($registration->receipt)
                <div class="mt-6 rounded-lg bg-[var(--color-success-soft)] dark:bg-[var(--color-success-soft)] p-4 border border-[var(--color-success)] dark:border-[var(--color-success)] flex items-center justify-between gap-4 text-sm">
                    <div>
                        <span class="font-bold text-[var(--color-success)] dark:text-[var(--color-success)] block">Payment verified</span>
                        <span class="text-[var(--color-success)] dark:text-[var(--color-success)]">Receipt #{{ $registration->receipt->number }}</span>
                    </div>
                    <a href="{{ route('receipts.download', ['number' => $registration->receipt->number]) }}" class="btn-secondary">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Download receipt (PDF)
                    </a>
                </div>
            @endif

            <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--color-rule)] pt-5">
                <a href="{{ route('home') }}" class="btn-secondary text-sm">
                    Return home
                </a>
                <div class="flex flex-wrap items-center gap-3">
                    @php
                        $companyPortalReady = \App\Models\CompanyCoordinator::supportsCompanyPortalSchema();
                    @endphp
                    @if($companyPortalReady && $registration->sponsorship === 'company' && $registration->company?->isPendingVerification())
                        <a href="{{ route('company.register') }}" class="btn-secondary text-sm">
                            Register Company Account &rarr;
                        </a>
                    @endif
                    <a href="{{ ($registration->sponsorship === 'company' && $companyPortalReady) ? route('company.login') : ($individualTracking ? route('registration.status') : route('home').'#contact') }}" class="btn-primary text-sm text-[var(--color-accent-ink)]">
                        {{ ($registration->sponsorship === 'company' && $companyPortalReady) ? 'Company Portal' : ($individualTracking ? 'Track Registration' : 'Contact the Training Secretariat') }} &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-public-layout>
