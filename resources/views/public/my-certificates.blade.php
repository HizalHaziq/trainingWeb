<x-public-layout title="My Certificates" description="View, verify and download certificates issued for your training.">
    @php
        $localMailOnly = in_array(config('mail.default'), ['array', 'log'], true);
    @endphp
    <div class="participant-workspace page-container py-10 lg:py-14">
        <div class="mx-auto max-w-4xl">
            @if(session('status_sent'))
                <div class="mb-6 rounded-xl bg-[var(--color-paper-2)] p-4 text-sm text-[var(--color-ink-2)]" role="status">
                    <p class="font-bold text-[var(--color-ink)]">Access request received</p>
                    <p class="mt-1">{{ $localMailOnly ? 'Email delivery is currently unavailable. No access link has been delivered to an inbox; your certificates remain protected.' : session('status_sent') }}</p>
                </div>
            @endif
            @if(session('success'))
                <div class="mb-6 rounded-xl border border-[var(--color-success)] bg-[var(--color-success-soft)] p-4 text-sm text-[var(--color-success)]" role="status">
                    <p class="font-bold">Access verified</p>
                    <p class="mt-1">{{ session('success') }}</p>
                </div>
            @endif
            @if(session('error'))
                <div class="mb-6 rounded-xl border border-[var(--color-error)] bg-[var(--color-error-soft)] p-4 text-sm text-[var(--color-error)]" role="alert">
                    <p class="font-bold">Please try again</p>
                    <p class="mt-1">{{ session('error') }}</p>
                </div>
            @endif

            @if($verifiedEmail && $certificates !== null)
                <header class="portal-page-heading flex flex-col justify-between gap-5 sm:flex-row sm:items-start">
                    <div class="min-w-0">
                        <h1 class="text-3xl font-bold tracking-tight text-[var(--color-ink)]">My Certificates</h1>
                        <p class="mt-2 break-words text-[var(--color-muted)]">Certificates issued for <strong class="text-[var(--color-ink)]">{{ $verifiedEmail }}</strong></p>
                    </div>
                    @if(!auth()->check())
                        <form method="POST" action="{{ route('certificates.my.clear') }}">
                            @csrf
                            <button type="submit" class="btn-secondary">End secure session</button>
                        </form>
                    @endif
                </header>
                <nav class="participant-navigation my-7 flex flex-wrap gap-3" aria-label="Participant services">
                    <a href="{{ route('registration.status') }}" class="btn-secondary">Track Registration</a>
                    <a href="{{ route('certificates.my') }}" class="btn-primary" aria-current="page">My Certificates</a>
                    <a href="{{ route('trainings.index') }}" class="btn-secondary">Explore programmes</a>
                </nav>
                @if($certificates->isEmpty())
                    <section class="card-surface px-6 py-12 text-center" aria-labelledby="certificates-empty-title">
                        <x-heroicon-o-academic-cap class="mx-auto size-12 text-[var(--color-muted)]" aria-hidden="true" />
                        <h2 id="certificates-empty-title" class="mt-5 text-xl font-bold text-[var(--color-ink)]">No certificates issued yet</h2>
                        <p class="mx-auto mt-2 max-w-lg leading-relaxed text-[var(--color-muted)]">Certificates appear here after the training team completes its review and issues them. Completing a registration alone does not make a certificate available.</p>
                        <a href="{{ route('registration.status') }}" class="btn-primary mt-6">Track Registration</a>
                    </section>
                @else
                    <div class="space-y-6">
                        @foreach($certificates as $cert)
                            <article class="card-surface p-5 sm:p-7">
                                <div class="flex flex-col justify-between gap-5 border-b border-[var(--color-rule)] pb-5 sm:flex-row sm:items-start">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-3">
                                            <p class="break-all text-sm font-semibold tabular-nums text-[var(--color-muted)]">{{ $cert->number }}</p>
                                            @if($cert->status->value === 'valid')
                                                <span class="badge-success">Valid</span>
                                            @elseif($cert->status->value === 'revoked')
                                                <span class="badge-danger">Revoked</span>
                                            @else
                                                <span class="badge-warning">Expired</span>
                                            @endif
                                        </div>
                                        <h2 class="mt-3 text-xl font-bold text-[var(--color-ink)]">{{ $cert->snapshot['training_title'] ?? $cert->training->title }}</h2>
                                    </div>
                                    <div class="flex shrink-0 flex-wrap gap-3">
                                        <a href="{{ route('certificates.verify', ['verificationToken' => $cert->verification_token]) }}" target="_blank" rel="noopener" class="btn-secondary" aria-label="Verify certificate {{ $cert->number }} (opens in a new tab)"><x-heroicon-o-arrow-top-right-on-square class="size-4" aria-hidden="true" />Verify</a>
                                        <a href="{{ route('certificates.download', ['number' => $cert->number]) }}" class="btn-primary" aria-label="Download PDF certificate {{ $cert->number }}"><x-heroicon-o-arrow-down-tray class="size-4" aria-hidden="true" />Download PDF</a>
                                    </div>
                                </div>
                                <dl class="mt-5 grid gap-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
                                    <div><dt class="text-[var(--color-muted)]">Issued on</dt><dd class="mt-1 font-semibold tabular-nums text-[var(--color-ink)]">{{ $cert->issued_at?->format('d M Y') ?? 'Not recorded' }}</dd></div>
                                    <div><dt class="text-[var(--color-muted)]">Training dates</dt><dd class="mt-1 font-semibold tabular-nums text-[var(--color-ink)]">{{ $cert->snapshot['session_dates'] ?? ($cert->session ? $cert->session->starts_at->format('d M Y') : 'Not recorded') }}</dd></div>
                                    <div><dt class="text-[var(--color-muted)]">Expiry date</dt><dd class="mt-1 font-semibold tabular-nums text-[var(--color-ink)]">{{ $cert->expires_at ? $cert->expires_at->format('d M Y') : 'No expiry date' }}</dd></div>
                                    <div><dt class="text-[var(--color-muted)]">Downloads</dt><dd class="mt-1 font-semibold tabular-nums text-[var(--color-ink)]">{{ $cert->download_count }}</dd></div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                @endif
            @else
                <section class="mx-auto max-w-xl card-surface p-6 sm:p-10" aria-labelledby="certificate-access-title">
                    <x-heroicon-o-academic-cap class="size-9 text-[var(--color-accent)]" aria-hidden="true" />
                    <h1 id="certificate-access-title" class="mt-5 text-3xl font-bold tracking-tight text-[var(--color-ink)]">My Certificates</h1>
                    <p class="mt-3 leading-relaxed text-[var(--color-muted)]">Use the email address from your training registration to securely view and download your issued certificates.</p>
                    @if($localMailOnly)
                        <div class="mt-5 rounded-lg bg-[var(--color-paper-2)] p-4 text-sm text-[var(--color-ink-2)]" role="note">
                            <p class="font-semibold">Automated email delivery is currently unavailable</p>
                            <p class="mt-1">Access requests are recorded locally. No email is delivered, and certificate access still requires verification.</p>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('certificates.my.request') }}" class="mt-7 space-y-5">
                        @csrf
                        <div>
                            <label for="email" class="form-label">Registered email address <span aria-hidden="true">*</span></label>
                            <input type="email" id="email" name="email" required autocomplete="email" inputmode="email" placeholder="you@example.com" class="form-input" value="{{ old('email') }}" @error('email') aria-invalid="true" aria-describedby="certificate-lookup-email-error" @enderror />
                            @error('email')<p id="certificate-lookup-email-error" class="mt-2 text-sm text-[var(--color-error)]">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="btn-primary w-full"><x-heroicon-o-envelope class="size-5" aria-hidden="true" />Request secure access</button>
                    </form>
                    <p class="mt-6 text-sm leading-relaxed text-[var(--color-muted)]">Access links are single use and expire after {{ config('training.verification_token_lifetime_minutes', 30) }} minutes. A certificate appears only after it has been issued.</p>
                    <nav class="mt-7 flex flex-wrap gap-5 border-t border-[var(--color-rule)] pt-5" aria-label="More participant services">
                        <a href="{{ route('registration.status') }}" class="text-link">Track Registration</a>
                        <a href="{{ route('company.login') }}" class="text-link">Company Portal Login (No OTP Needed)</a>
                        <a href="{{ route('trainings.index') }}" class="text-link">Explore programmes</a>
                    </nav>
                </section>
            @endif
        </div>
    </div>
</x-public-layout>
