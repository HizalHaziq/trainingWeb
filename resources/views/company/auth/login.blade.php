<x-public-layout title="Company Portal Sign In" :noindex="true">
    <section class="page-container mx-auto max-w-5xl! py-8 sm:py-12 lg:py-16" aria-labelledby="company-login-title">
        <header class="portal-page-heading mb-7 sm:mb-9">
            <h1 id="company-login-title" class="max-w-none">Company Portal Sign In</h1>
            @if ($loginAvailable)
                <p class="max-w-2xl text-lg text-[var(--color-muted)]">
                    Sign in with your MIROS-approved corporate coordinator account to manage employees, submit training bookings, and access authorized certificates.
                </p>
            @else
                <p class="max-w-2xl text-lg text-[var(--color-muted)]">
                    Dedicated corporate coordinator sign-in and self-service company account registration are awaiting database activation on this portal.
                </p>
            @endif
        </header>

        <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] lg:gap-12">
            <section class="min-w-0 rounded-[var(--radius-card)] border border-[var(--color-rule)] border-t-[3px] border-t-[var(--miros-gold)] bg-[var(--color-surface)] p-6 sm:p-8" aria-labelledby="company-login-card-title">
                @if ($loginAvailable)
                    <h2 id="company-login-card-title" class="text-2xl font-bold text-[var(--color-ink)]">Coordinator account sign-in</h2>
                    <p class="mt-1.5 text-sm text-[var(--color-muted)]">
                        Enter the corporate login email and password created for your approved MIROS coordinator profile.
                    </p>

                    @if (session('status'))
                        <div role="status" class="mt-5 rounded-[var(--radius-sm)] border border-[var(--color-success)]/40 bg-[var(--color-success-soft)] px-4 py-3 text-sm text-[var(--color-success)]">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div role="alert" class="mt-5 rounded-[var(--radius-sm)] border border-[var(--color-error)]/40 bg-[var(--color-error-soft)] px-4 py-3 text-sm text-[var(--color-error)]">
                            {{ session('error') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('company.login.submit') }}" class="mt-6 space-y-5">
                        @csrf
                        <div>
                            <label for="email" class="form-label">Coordinator Login Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                                class="form-input">
                            @error('email')
                                <p id="email-error" role="alert" class="mt-1.5 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div x-data="{ revealed: false }">
                            <label for="password" class="form-label">Password</label>
                            <div class="flex gap-2">
                                <input id="password" name="password" type="password" :type="revealed ? 'text' : 'password'" required autocomplete="current-password"
                                    @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                                    class="form-input min-w-0">
                                <button type="button" aria-controls="password" :aria-pressed="revealed.toString()" @click="revealed = !revealed" class="btn-secondary shrink-0 px-3.5">
                                    <span x-text="revealed ? 'Hide' : 'Show'">Show</span><span class="sr-only"> password</span>
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" role="alert" class="mt-1.5 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-4 text-sm">
                            <label class="inline-flex min-h-11 items-center gap-2.5 text-[var(--color-ink-2)]">
                                <input type="checkbox" name="remember" value="1" class="size-4 rounded border-[var(--color-rule-strong)]">
                                <span>Keep me signed in</span>
                            </label>
                            <a href="{{ route('company.recovery') }}" class="text-link text-sm font-semibold">Need account recovery?</a>
                        </div>

                        <button type="submit" class="btn-primary min-h-12 w-full">
                            Sign In to Company Portal
                        </button>
                    </form>
                @else
                    <h2 id="company-login-card-title" class="text-xl font-bold text-[var(--color-ink)] sm:text-2xl">Service activation status</h2>

                    <p role="status" class="mt-4 rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-accent-soft)] px-4 py-3.5 text-sm leading-relaxed text-[var(--color-ink)]">
                        Company Portal sign-in and account registration are awaiting activation. <a class="text-link inline font-semibold" href="{{ route('home') }}#contact">Contact the Training Secretariat</a> for help with company bookings.
                    </p>

                    @if (session('error'))
                        <div role="alert" class="mt-4 rounded-[var(--radius-sm)] border border-[var(--color-error)]/40 bg-[var(--color-error-soft)] px-4 py-3 text-sm text-[var(--color-error)]">
                            {{ session('error') }}
                        </div>
                    @endif

                    <div class="mt-6 border-t border-[var(--color-rule)] pt-6">
                        <h3 class="text-lg font-bold text-[var(--color-ink)]">Authorized ways to arrange company training today</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-[var(--color-muted)]">
                            Organizations can still register sponsored participants through the public MIROS schedule without needing a Company Portal password:
                        </p>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div class="rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4">
                                <p class="font-bold text-[var(--color-ink)]">1. Book on the public schedule</p>
                                <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">
                                    Open any available programme session and choose <strong class="text-[var(--color-ink)]">Company sponsored</strong> during registration to select or declare your organization for MIROS review.
                                </p>
                            </div>
                            <div class="rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4">
                                <p class="font-bold text-[var(--color-ink)]">2. Coordinate with MIROS staff</p>
                                <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">
                                    For multi-seat group bookings, invoice enquiries, or status updates on an existing company registration, contact the Training Secretariat directly.
                                </p>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <a href="{{ route('trainings.index') }}" class="btn-primary">
                                Explore Training Programmes
                                <x-heroicon-o-arrow-right aria-hidden="true" />
                            </a>
                            <a href="{{ route('home') }}#contact" class="btn-secondary">
                                Contact the Training Secretariat
                            </a>
                        </div>
                    </div>
                @endif
            </section>

            <aside class="grid gap-5" aria-label="Company Portal information">
                @if ($loginAvailable)
                    <section class="rounded-[var(--radius-card)] border border-[var(--color-rule)] bg-[var(--color-surface)] p-5 sm:p-6">
                        <h2 class="text-lg font-bold text-[var(--color-ink)]">Registering your company for the first time?</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-[var(--color-muted)]">
                            Add your organization details, authorized representative information, and create your own login password in one step for MIROS staff approval.
                        </p>
                        <a href="{{ route('company.register') }}" class="btn-secondary mt-4 w-full">
                            Register Company
                        </a>
                    </section>

                    <section class="border-t border-[var(--color-rule)] pt-5">
                        <h2 class="text-base font-bold text-[var(--color-ink)]">Booking a single session as an employee?</h2>
                        <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">
                            Employees attending a single session do not need a Company Portal login. Choose an open session and select company sponsorship during registration.
                        </p>
                        <a href="{{ route('trainings.index') }}" class="text-link mt-1.5 inline-flex items-center">
                            Browse Training Programmes
                            <x-heroicon-o-arrow-right class="ml-1.5 size-4" aria-hidden="true" />
                        </a>
                    </section>
                @else
                    <section class="rounded-[var(--radius-card)] border border-[var(--color-rule)] bg-[var(--color-surface)] p-5 sm:p-6">
                        <h2 class="text-lg font-bold text-[var(--color-ink)]">Need an issued certificate?</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-[var(--color-muted)]">
                            Individual participants can verify their email address on My Certificates to access certificates already issued by MIROS.
                        </p>
                        <a href="{{ route('certificates.my') }}" class="btn-secondary mt-4 w-full">
                            Open My Certificates
                        </a>
                    </section>

                    <section class="border-t border-[var(--color-rule)] pt-5">
                        <h2 class="text-base font-bold text-[var(--color-ink)]">Direct Secretariat assistance</h2>
                        <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">
                            Include your organization name and booking reference (if available) when contacting MIROS.
                        </p>
                        @if (filled($company['company.contact_info'] ?? null))
                            <p class="mt-2 whitespace-pre-line break-words text-sm text-[var(--color-ink)]">{{ $company['company.contact_info'] }}</p>
                        @endif
                        <a href="{{ route('home') }}#contact" class="text-link mt-1.5 inline-flex items-center">
                            View contact details
                            <x-heroicon-o-arrow-right class="ml-1.5 size-4" aria-hidden="true" />
                        </a>
                    </section>
                @endif
            </aside>
        </div>
    </section>
</x-public-layout>
