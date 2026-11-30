<x-public-layout :title="'Payment details — ' . $registration->reference">
    <div class="mx-auto max-w-3xl py-10 px-4 sm:px-6 lg:px-8">
        {{-- Flash Status or Error Alerts --}}
        @if(session('error'))
            <div role="alert" class="mb-6 rounded-lg bg-[var(--color-error-soft)] border border-[var(--color-error)] p-4 text-sm text-[var(--color-error)] flex items-center gap-2">
                <svg class="size-4 shrink-0 text-[var(--color-error)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Sandbox Notice Banner --}}
        @if(! $checkoutAvailable)
            <div role="status" class="mb-6 rounded-lg bg-[var(--color-warning-soft)] border border-[var(--color-warning)] p-4 text-sm font-medium text-[var(--color-warning)]">
                {{ \App\Services\Payment\PaymentService::ONLINE_PAYMENT_UNAVAILABLE }}
            </div>
        @elseif($isStripe)
            <x-stripe-test-notice />
        @elseif($isSandbox)
            <div class="mb-6 rounded-lg bg-[var(--color-warning-soft)] border border-[var(--color-warning)] p-4 text-sm text-[var(--color-warning)] flex items-start sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex size-6 items-center justify-center rounded-full bg-[var(--color-warning-soft)] text-[var(--color-warning)] font-bold text-sm shrink-0">!</span>
                    <div>
                        <strong class="font-semibold block sm:inline">Payment environment notice:</strong>
                        <span class="text-[var(--color-warning)]">{{ $checkoutAvailable ? 'This environment uses Billplz Sandbox. No real money is charged.' : \App\Services\Payment\PaymentService::ONLINE_PAYMENT_UNAVAILABLE }}</span>
                    </div>
                </div>
                <span class="px-2 py-0.5 rounded text-sm font-semibold bg-[var(--color-warning-soft)] text-[var(--color-warning)] shrink-0">Test Mode</span>
            </div>
        @endif

        {{-- Checkout Card --}}
        <div class="card-surface p-6 sm:p-8 border border-[var(--color-rule)]">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--color-rule)] pb-5">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-[var(--color-ink)]">
                        Payment details
                    </h1>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        {{ $checkoutAvailable ? 'Review your registration fee and current payment options.' : 'Online checkout is unavailable. Your registration fee and payment status are shown below.' }}
                    </p>
                </div>
                <div class="max-w-full inline-flex items-center gap-2 rounded-lg bg-[var(--color-paper-2)] border border-[var(--color-rule)] px-3.5 py-1.5 font-sans text-sm font-bold text-[var(--color-accent)] tabular-nums self-start sm:self-auto">
                    <span class="min-w-0 break-all">{{ $registration->reference }}</span>
                </div>
            </div>

            {{-- Training & Session Context --}}
            <div class="mt-6 rounded-lg bg-[var(--color-paper-2)] p-4 text-sm border border-[var(--color-rule)] space-y-2">
                <div class="flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-start">
                    <span class="text-[var(--color-muted)]">Course Programme</span>
                    <strong class="font-bold text-[var(--color-ink)] sm:text-right">{{ $training->title }}</strong>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Schedule</span>
                    <span class="font-medium text-[var(--color-ink)] sm:text-right tabular-nums">
                        {{ $session->displaySchedule() }}
                    </span>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Venue / Delivery</span>
                    <span class="font-medium text-[var(--color-ink)] sm:text-right">
                        {{ $session->venue?->name ?? ($training->delivery_type->value === 'online' ? 'Online training' : 'Venue to be announced') }}
                    </span>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:justify-between sm:items-center">
                    <span class="text-[var(--color-muted)]">Enrolled Participants</span>
                    <span class="font-bold text-[var(--color-ink)] tabular-nums">{{ $registration->seat_count }} attendee(s)</span>
                </div>
            </div>

            {{-- Fee Breakdown Table --}}
            <div class="mt-6 border border-[var(--color-rule)] rounded-lg overflow-hidden text-sm">
                <div class="bg-[var(--color-paper-3)] px-4 py-2.5 font-semibold text-[var(--color-ink)] border-b border-[var(--color-rule)] flex justify-between">
                    <span>Item Description</span>
                    <span>Amount</span>
                </div>
                <div class="divide-y divide-[var(--color-rule)] px-4 py-1">
                    <div class="py-2.5 flex justify-between items-center">
                        <div>
                            <span class="font-medium text-[var(--color-ink)]">Course Registration Fee</span>
                            <span class="text-[var(--color-muted)] block text-sm tabular-nums">
                                {{ $registration->seat_count }} participant(s) · registration fee
                            </span>
                        </div>
                        <span class="font-semibold text-[var(--color-ink)] tabular-nums">
                            {{ $registration->totalFeeLabel() }}
                        </span>
                    </div>

                    @if(config('payment.tax.sst_registered'))
                        <div class="py-2 flex justify-between items-center text-[var(--color-muted)]">
                            <span>SST ({{ config('payment.tax.sst_rate_percent') }}% Included)</span>
                            <span class="tabular-nums">Included</span>
                        </div>
                    @endif

                    <div class="py-3 flex justify-between items-center font-bold text-sm text-[var(--color-ink)] border-t border-[var(--color-rule)]">
                        <span>Total Payable (MYR)</span>
                        <span class="text-base text-[var(--color-accent)] tabular-nums">
                            {{ $registration->totalFeeLabel() }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Seat Hold Expiry Notice --}}
            @if($registration->reservation_expires_at)
                <div class="mt-5 p-3.5 rounded-lg bg-[var(--color-accent-soft)] dark:bg-[var(--color-accent-soft)] border border-[var(--color-rule)] dark:border-[var(--color-rule)] text-sm flex items-center justify-between text-[var(--color-accent)] dark:text-[var(--color-accent)]">
                    <div class="flex items-center gap-2">
                        <svg class="size-4 text-[var(--color-accent)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Reserved seats held until:</span>
                    </div>
                    <strong class="tabular-nums font-bold">
                        {{ $registration->reservation_expires_at->timezone(config('training.display_timezone'))->format('H:i \M\Y\T (d M Y)') }}
                    </strong>
                </div>
            @endif

            {{-- Payment Action Section --}}
            <div class="mt-8 border-t border-[var(--color-rule)] pt-6">
                @if($isEligible && $checkoutAvailable)
                    <form action="{{ route('payments.initiate', ['reference' => $registration->reference]) }}" method="POST" x-data="{ loading: false }" x-on:submit="loading = true">
                        @csrf
                        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                            <div class="text-sm text-[var(--color-muted)] text-center sm:text-left">
                                <span class="flex items-center gap-1.5 justify-center sm:justify-start font-medium text-[var(--color-ink-2)]">
                                    <svg class="size-4 text-[var(--color-success)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                    Secure Checkout via {{ $isStripe ? 'Stripe (test)' : 'Billplz' }}
                                </span>
                                <span class="block mt-0.5">{{ $isStripe ? 'Test card payments only. FPX is not enabled for Stripe.' : 'Supports all major Malaysian online banks (FPX).' }}</span>
                            </div>

                            <button type="submit" 
                                    class="btn-primary w-full sm:w-auto px-6 py-3 text-sm text-[var(--color-accent-ink)] flex items-center justify-center gap-2 transition active:translate-y-px"
                                    x-bind:disabled="loading"
                                    x-bind:class="{ 'opacity-75 cursor-not-allowed': loading }">
                                <span x-show="!loading">Continue to payment ({{ $registration->totalFeeLabel() }}) &rarr;</span>
                                <span x-show="loading" class="flex items-center gap-2">
                                    <svg class="animate-spin size-4 text-[var(--color-accent-ink)]" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    Opening payment provider…
                                </span>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="p-4 rounded-lg bg-[var(--color-paper-2)] border border-[var(--color-rule)] text-sm text-[var(--color-muted)] text-center">
                        <p class="font-semibold text-[var(--color-ink)]">Online checkout is not available for this registration.</p>
                        <p class="mt-1">
                            @if(! $checkoutAvailable)
                                Your payment status has not changed. Payment must be verified before a paid booking can be confirmed.
                            @elseif($registration->isConfirmed())
                                This registration is already settled and confirmed.
                            @elseif($registration->sponsorship === 'company')
                                Corporate registrations are awaiting billing authorization and approval.
                            @else
                                Please check your registration status or contact support.
                            @endif
                        </p>
                        <a href="{{ route('registration.status') }}" class="btn-secondary text-sm inline-block mt-3">
                            View Registration Status
                        </a>
                    </div>
                @endif
            </div>

            {{-- Trust Badges --}}
            @if($checkoutAvailable)
                <div class="mt-8 border-t border-[var(--color-rule)] pt-4 flex flex-wrap items-center justify-center gap-6 text-sm text-[var(--color-muted)]">
                <span class="flex items-center gap-1.5">
                    <svg class="size-3.5 text-[var(--color-accent)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Hosted provider checkout
                </span>
                <span class="flex items-center gap-1.5">
                    <svg class="size-3.5 text-[var(--color-accent)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ $isStripe ? 'Stripe Test Mode' : 'Billplz Official Sandbox' }}
                </span>
                <span class="flex items-center gap-1.5">
                    <svg class="size-3.5 text-[var(--color-accent)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    Receipt after verified payment
                </span>
            </div>
            @endif
        </div>
    </div>
</x-public-layout>

