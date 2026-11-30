<x-public-layout :title="'Processing Payment — ' . $registration->reference">
    <div class="mx-auto max-w-2xl py-12 px-4 sm:px-6 lg:px-8 text-center" x-data="{
        pollCount: 0,
        maxPolls: 10,
        checkStatus() {
            if (this.pollCount >= this.maxPolls) return;
            this.pollCount++;
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        }
    }" x-init="checkStatus()">
        <div class="rounded-2xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-8">
            <div class="mx-auto flex size-14 items-center justify-center rounded-full bg-[var(--color-accent-soft)] text-[var(--color-accent)] border border-[var(--color-rule)]">
                <svg class="size-7 animate-spin text-[var(--color-accent)]" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
            </div>

            <h1 class="mt-5 text-xl sm:text-2xl font-bold tracking-tight text-[var(--color-ink)]">
                Payment Pending Confirmation
            </h1>
            <p class="mt-2 text-sm text-[var(--color-muted)] max-w-md mx-auto">
                The payment provider has returned you to this page. Your payment is confirmed only after the portal verifies the provider’s response.
            </p>

            <div class="mt-4 inline-flex items-center gap-2 rounded-lg bg-[var(--color-surface)] border border-[var(--color-rule)] px-4 py-2 text-sm font-bold text-[var(--color-accent)] tabular-nums">
                <span>{{ $registration->reference }}</span>
            </div>

            <div class="mt-6 rounded-lg bg-[var(--color-paper-3)] p-4 text-sm text-[var(--color-ink-2)] text-left space-y-2 border border-[var(--color-rule)]">
                <div class="flex justify-between items-center">
                    <span class="text-[var(--color-muted)]">Course:</span>
                    <strong class="font-semibold text-right">{{ $training->title }}</strong>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[var(--color-muted)]">Seats:</span>
                    <span class="font-bold tabular-nums">{{ $registration->seat_count }} participant(s)</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[var(--color-muted)]">Amount:</span>
                    <span class="font-bold text-[var(--color-accent)] tabular-nums">{{ $registration->totalFeeLabel() }}</span>
                </div>
            </div>

            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <button type="button" onclick="window.location.reload()" class="btn-primary text-sm text-[var(--color-accent-ink)] px-5 py-2.5 flex items-center justify-center gap-2">
                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Refresh payment status
                </button>
                <a href="{{ route('registration.status') }}" class="btn-secondary text-sm">
                    Track Registration
                </a>
            </div>

            <p class="mt-6 text-sm text-[var(--color-muted)]">
                If the status does not update, contact the training team before attempting another payment.
            </p>
        </div>
    </div>
</x-public-layout>
