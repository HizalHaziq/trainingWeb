@php
    $companyPortalAvailable = \App\Models\CompanyCoordinator::supportsCompanyPortalSchema();
@endphp
<x-public-layout title="Track Registration" description="Track an individual training registration with your registration reference and private access code." :noindex="true" :local-assets-only="true">
    <section class="page-container mx-auto max-w-5xl! py-8 sm:py-12 lg:py-16" aria-labelledby="tracking-title">
        <header class="portal-page-heading mb-7 sm:mb-9">
            <h1 id="tracking-title" class="max-w-none">Track Your Training Registration</h1>
            <p class="max-w-2xl text-lg text-[var(--color-muted)]">Check your training registration status, schedule and next steps using your private registration access details.</p>
        </header>

        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] lg:gap-12">
            <section class="min-w-0 rounded-[var(--radius-card)] border border-[var(--color-rule)] border-t-[3px] border-t-[var(--miros-gold)] bg-[var(--color-surface)] p-6 sm:p-8" aria-labelledby="access-title">
                @if($trackingError = ($trackingError ?? session('error')))
                    <p role="alert" class="mb-5 rounded-[var(--radius-sm)] border border-[var(--color-error)]/40 bg-[var(--color-error-soft)] px-4 py-3 font-semibold text-[var(--color-error)]">{{ $trackingError }}</p>
                @endif

                @if($trackingAvailable)
                    <h2 id="access-title" class="text-2xl font-bold text-[var(--color-ink)]">Enter your access details</h2>
                    <p class="mt-2 text-sm leading-relaxed text-[var(--color-muted)]">Use the reference and private access code shown once on your individual booking confirmation, or provided by MIROS staff after identity verification.</p>
                    <form method="POST" action="{{ route('registration.status.access') }}" class="mt-6 grid gap-5">
                        @csrf
                        <div>
                            <label for="registration-reference" class="form-label">Registration reference</label>
                            <input id="registration-reference" name="reference" type="text" value="{{ old('reference') }}" required maxlength="30" spellcheck="false" autocapitalize="characters" autocomplete="off" placeholder="REG-..."
                                @error('reference') aria-invalid="true" aria-describedby="registration-reference-hint registration-reference-error" @else aria-describedby="registration-reference-hint" @enderror
                                class="form-input min-h-12 aria-invalid:border-[var(--color-error)]">
                            <p id="registration-reference-hint" class="mt-1.5 text-sm text-[var(--color-muted)]">Your reference begins with REG-.</p>
                            @error('reference')<p id="registration-reference-error" role="alert" class="mt-1 font-semibold text-[var(--color-error)]">{{ $message }}</p>@enderror
                        </div>
                        <div x-data="{ revealed: false }">
                            <label for="registration-access-code" class="form-label">Private access code</label>
                            <div class="flex gap-2">
                                <input id="registration-access-code" name="access_code" type="password" :type="revealed ? 'text' : 'password'" required maxlength="53" spellcheck="false" autocapitalize="off" autocomplete="off"
                                    @error('access_code') aria-invalid="true" aria-describedby="registration-access-code-error" @enderror
                                    class="form-input min-h-12 min-w-0 aria-invalid:border-[var(--color-error)]">
                                <button type="button" aria-controls="registration-access-code" :aria-pressed="revealed.toString()" @click="revealed = !revealed" class="btn-secondary min-h-12 shrink-0 px-3.5">
                                    <span x-text="revealed ? 'Hide' : 'Show'">Show</span><span class="sr-only"> private access code</span>
                                </button>
                            </div>
                            @error('access_code')<p id="registration-access-code-error" role="alert" class="mt-1.5 font-semibold text-[var(--color-error)]">{{ $message }}</p>@enderror
                        </div>
                        <button type="submit" class="btn-primary min-h-12 justify-self-stretch sm:justify-self-start">View Registration</button>
                    </form>
                @else
                    <h2 id="access-title" class="text-xl font-bold text-[var(--color-ink)] sm:text-2xl">Online tracking activation status</h2>
                    <p role="status" class="mt-4 rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-accent-soft)] px-4 py-3.5 text-sm leading-relaxed text-[var(--color-ink)]">
                        Online tracking is awaiting activation. Contact the MIROS Training Secretariat for an update on your registration.
                    </p>

                    <div class="mt-6 border-t border-[var(--color-rule)] pt-6">
                        <h3 class="text-lg font-bold text-[var(--color-ink)]">Authorized ways to check your training records today</h3>
                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div class="rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4">
                                <p class="font-bold text-[var(--color-ink)]">Registration &amp; payment updates</p>
                                <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">
                                    Quote your <strong class="text-[var(--color-ink)]">REG-</strong> booking reference to the MIROS Training Secretariat for verified status, seat hold, or payment confirmation.
                                </p>
                            </div>
                            <div class="rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4">
                                <p class="font-bold text-[var(--color-ink)]">Issued certificates</p>
                                <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">
                                    Completed participants can verify their email address on <strong class="text-[var(--color-ink)]">My Certificates</strong> to access certificates already issued to them.
                                </p>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <a href="{{ route('home') }}#contact" class="btn-primary">
                                Contact the Training Secretariat
                            </a>
                            <a href="{{ route('certificates.my') }}" class="btn-secondary">
                                Open My Certificates
                            </a>
                            <a href="{{ route('trainings.index') }}" class="text-link px-2">
                                Browse Programmes
                                <x-heroicon-o-arrow-right class="size-4" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                @endif
            </section>

            <aside class="grid gap-5" aria-label="Other ways to access training records">
                <section class="rounded-[var(--radius-card)] border border-[var(--color-rule)] bg-[var(--color-surface)] p-5 sm:p-6">
                    <h2 class="text-lg font-bold text-[var(--color-ink)]">Need help accessing your registration?</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-[var(--color-muted)]">If you lost your code or registered before codes were introduced, MIROS can help after verifying your identity.</p>
                    @if(filled($company['company.contact_info'] ?? null))
                        <p class="mt-2.5 whitespace-pre-line break-words text-sm text-[var(--color-ink)]" data-test="status-contact-assistance">{{ $company['company.contact_info'] }}</p>
                    @endif
                    <a href="{{ route('home') }}#contact" class="text-link mt-2.5 inline-flex min-h-11 items-center">Contact the Training Secretariat<x-heroicon-o-arrow-right class="ml-2 size-4" aria-hidden="true" /></a>
                </section>
                <section class="border-t border-[var(--color-rule)] pt-5">
                    <h2 class="text-lg font-bold text-[var(--color-ink)]">Managing employees for a company?</h2>
                    @if ($companyPortalAvailable)
                        <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">Approved coordinators can view company bookings, schedules and certificates in the Company Portal.</p>
                        <div class="mt-2 flex flex-col items-start gap-1">
                            <a href="{{ route('company.login') }}" class="text-link inline-flex min-h-11 items-center">Log in to Company Portal<x-heroicon-o-arrow-right class="ml-2 size-4" aria-hidden="true" /></a>
                            <a href="{{ route('company.register') }}" class="text-link inline-flex min-h-11 items-center">Register Company Account<x-heroicon-o-arrow-right class="ml-2 size-4" aria-hidden="true" /></a>
                        </div>
                    @else
                        <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">Organizations can book company-sponsored seats directly from any open session on the public schedule, or contact the Secretariat for corporate booking updates.</p>
                        <a href="{{ route('trainings.index') }}" class="text-link mt-2 inline-flex min-h-11 items-center">Browse Training Programmes<x-heroicon-o-arrow-right class="ml-2 size-4" aria-hidden="true" /></a>
                    @endif
                </section>
            </aside>
        </div>
    </section>
</x-public-layout>
