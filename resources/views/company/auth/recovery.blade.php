<x-public-layout title="Company Account Recovery" :noindex="true">
    @php
        $recoveryAvailable = $recoveryAvailable ?? \App\Models\CompanyCoordinator::supportsCompanyPortalSchema();
    @endphp
    <section class="page-container mx-auto max-w-4xl! py-8 sm:py-12 lg:py-14" aria-labelledby="company-recovery-title">
        <header class="portal-page-heading mb-7 sm:mb-8">
            <h1 id="company-recovery-title" class="max-w-none">Staff-Assisted Account Recovery</h1>
            <p class="max-w-2xl text-lg text-[var(--color-muted)]">
                To protect corporate employee and certificate records, MIROS does not issue automated password resets to unverified email addresses.
            </p>
        </header>

        <div class="rounded-[var(--radius-card)] border border-[var(--color-rule)] border-t-[3px] border-t-[var(--miros-gold)] bg-[var(--color-surface)] p-6 sm:p-8">
            @if ($recoveryAvailable)
                <p class="text-sm leading-relaxed text-[var(--color-ink-2)]">
                    Submit your corporate coordinator details below. An authorized MIROS officer will verify your identity through your registered corporate contact channel before resetting access.
                </p>

                @if (session('recovery_submitted'))
                    <div role="status" class="mt-5 rounded-[var(--radius-sm)] border border-[var(--color-success)]/40 bg-[var(--color-success-soft)] px-4 py-3 text-sm text-[var(--color-success)]">
                        {{ session('recovery_submitted') }}
                    </div>
                @endif

                @error('identifier')
                    <div role="alert" class="mt-5 rounded-[var(--radius-sm)] border border-[var(--color-error)]/40 bg-[var(--color-error-soft)] px-4 py-3 text-sm text-[var(--color-error)]">{{ $message }}</div>
                @enderror

                <form method="POST" action="{{ route('company.recovery.submit') }}" class="mt-6 space-y-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="identifier" class="form-label">Registered Login Email *</label>
                            <input id="identifier" name="identifier" type="email" value="{{ old('identifier') }}" required class="form-input">
                        </div>
                        <div>
                            <label for="company_name" class="form-label">Company Name *</label>
                            <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" required class="form-input">
                        </div>
                        <div>
                            <label for="requester_name" class="form-label">Your Full Name *</label>
                            <input id="requester_name" name="requester_name" type="text" value="{{ old('requester_name') }}" required class="form-input">
                        </div>
                        <div>
                            <label for="contact_phone" class="form-label">Corporate Callback Phone *</label>
                            <input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone') }}" required class="form-input">
                        </div>
                    </div>
                    <div>
                        <label for="reason" class="form-label">Reason for Recovery *</label>
                        <textarea id="reason" name="reason" rows="3" required minlength="10" maxlength="1000" placeholder="e.g., Forgotten password, coordinator handover, or lost authenticator device" class="form-input">{{ old('reason') }}</textarea>
                    </div>
                    <button type="submit" class="btn-primary min-h-12 w-full sm:w-auto">
                        Submit Verified Recovery Request
                    </button>
                </form>

                <div class="mt-6 border-t border-[var(--color-rule)] pt-4 text-sm">
                    <a href="{{ route('company.login') }}" class="text-link font-semibold">&larr; Back to Company Sign In</a>
                </div>
            @else
                <p role="status" class="rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-accent-soft)] px-4 py-3.5 text-sm text-[var(--color-ink)]">
                    <strong>Company account recovery is temporarily unavailable.</strong> Company Portal accounts are awaiting activation on this environment.
                </p>
                <p class="mt-4 text-sm leading-relaxed text-[var(--color-muted)]">
                    For assistance with an existing company-sponsored booking or corporate enquiry, contact the MIROS Training Secretariat directly.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('home') }}#contact" class="btn-primary">Contact the Training Secretariat</a>
                    <a href="{{ route('trainings.index') }}" class="btn-secondary">Explore Training Programmes</a>
                </div>
            @endif
        </div>
    </section>
</x-public-layout>
