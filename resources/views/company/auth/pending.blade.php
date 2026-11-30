<x-public-layout title="Company Registration Submitted" :noindex="true">
    <section class="flex min-h-[65vh] items-center bg-[var(--color-paper)] py-12 sm:py-16">
        <div class="mx-auto w-full max-w-xl px-4 sm:px-6">
            <div class="space-y-5 rounded-[var(--radius-card)] border border-[var(--color-rule)] border-t-[3px] border-t-[var(--miros-gold)] bg-[var(--color-surface)] p-6 sm:p-8">
                <div class="inline-flex items-center gap-2 rounded-full border border-[var(--color-warning)]/40 bg-[var(--color-warning-soft)] px-3 py-1 text-xs font-bold text-[var(--color-warning)]">
                    Pending MIROS Staff Approval
                </div>
                <h1 class="text-2xl font-bold text-[var(--color-ink)]">Company Registration Submitted</h1>
                <p class="text-sm leading-relaxed text-[var(--color-ink-2)]">
                    Your company registration
                    @if(session('registered_company_name'))
                        for <strong class="text-[var(--color-ink)]">{{ session('registered_company_name') }}</strong>
                    @endif
                    has been received and is awaiting MIROS approval.
                </p>
                <p class="text-sm leading-relaxed text-[var(--color-ink-2)]">
                    After approval, you can sign in using the email address and password you created during registration.
                </p>
                <div class="space-y-2 rounded-[var(--radius-md)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4 text-sm text-[var(--color-ink-2)]">
                    <p class="font-semibold text-[var(--color-ink)]">What happens next?</p>
                    <ol class="list-inside list-decimal space-y-1">
                        <li>Authorized MIROS training officers review your company details and duplicate checks.</li>
                        <li>MIROS verifies the representative’s authority using an approved verification process.</li>
                        <li>Once approved, sign in immediately at the Company Portal using your registered email and password to manage employees, submit training bookings, and download authorized certificates.</li>
                    </ol>
                </div>
                <div class="flex flex-wrap gap-3 pt-2">
                    <a href="{{ route('company.login') }}" class="btn-primary">Go to Company Login</a>
                    <a href="{{ route('home') }}" class="btn-secondary">Return to Portal Home</a>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
