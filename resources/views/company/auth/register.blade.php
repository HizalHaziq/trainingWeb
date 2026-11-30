<x-public-layout title="Register Company" :noindex="true">
    <section class="page-container mx-auto max-w-5xl! py-8 sm:py-12 lg:py-14" aria-labelledby="company-register-title">
        <header class="portal-page-heading mb-7 sm:mb-8">
            <h1 id="company-register-title" class="max-w-none">Register Company</h1>
            @if ($registrationAvailable)
                <p class="max-w-3xl text-lg text-[var(--color-muted)]">
                    Register your organization for the MIROS Company Portal. Complete your company details, representative details, and create your own login password below. After MIROS staff approve your registration, sign in with the email and password you created here.
                </p>
            @else
                <p class="max-w-3xl text-lg text-[var(--color-muted)]">
                    Self-service Company Portal account creation is awaiting activation on this environment. Use the authorized booking options below for company-sponsored training.
                </p>
            @endif
        </header>

        @if ($registrationAvailable)
            <div class="rounded-[var(--radius-card)] border border-[var(--color-rule)] border-t-[3px] border-t-[var(--miros-gold)] bg-[var(--color-surface)] px-5 py-6 sm:p-8">
                @if ($errors->any())
                    <div role="alert" data-test="company-register-error-summary" class="mb-6 rounded-[var(--radius-sm)] border border-[var(--color-error)]/40 bg-[var(--color-error-soft)] px-4 py-3 text-sm text-[var(--color-error)]">
                        <p class="font-semibold">Please check the following before submitting:</p>
                        <ul class="mt-1.5 list-inside list-disc space-y-1">
                            @foreach ($errors->getMessages() as $field => $messages)
                                @foreach ($messages as $message)
                                    @if ($field === 'registration')
                                        <li>{{ $message }}</li>
                                    @else
                                        <li><a href="#{{ $field }}" class="underline">{{ $message }}</a></li>
                                    @endif
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('company.register.submit') }}" class="space-y-7">
                    @csrf

                    <div class="grid gap-6 md:grid-cols-2 md:gap-8">
                        <fieldset class="min-w-0 space-y-3.5">
                            <legend class="mb-3 w-full border-b border-[var(--color-rule)] pb-2 text-base font-bold text-[var(--color-ink)]">
                                1. Company Information
                            </legend>
                            <div>
                                <label for="company_name" class="form-label">Registered Company Name *</label>
                                <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" required maxlength="255" autocomplete="organization"
                                    @error('company_name') aria-invalid="true" aria-describedby="company_name-error" @enderror
                                    class="form-input">
                                @error('company_name')
                                    <p id="company_name-error" role="alert" class="mt-1 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div class="grid gap-3.5 lg:grid-cols-2 lg:items-end">
                                <div>
                                    <label for="registration_number" class="form-label">SSM / Business Registration Number</label>
                                    <input id="registration_number" name="registration_number" type="text" value="{{ old('registration_number') }}" maxlength="100" placeholder="Where applicable"
                                        @error('registration_number') aria-invalid="true" aria-describedby="registration_number-error" @enderror
                                        class="form-input">
                                    @error('registration_number')
                                        <p id="registration_number-error" role="alert" class="mt-1 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="company_phone" class="form-label">Company Contact Number *</label>
                                    <input id="company_phone" name="company_phone" type="tel" value="{{ old('company_phone') }}" required maxlength="32" autocomplete="tel"
                                        @error('company_phone') aria-invalid="true" aria-describedby="company_phone-error" @enderror
                                        class="form-input">
                                    @error('company_phone')
                                        <p id="company_phone-error" role="alert" class="mt-1 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div>
                                <label for="company_email" class="form-label">Company Contact Email *</label>
                                <input id="company_email" name="company_email" type="email" value="{{ old('company_email') }}" required maxlength="255"
                                    @error('company_email') aria-invalid="true" aria-describedby="company_email-error" @enderror
                                    class="form-input">
                                @error('company_email')
                                    <p id="company_email-error" role="alert" class="mt-1 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="billing_address" class="form-label">Company Address (optional)</label>
                                <textarea id="billing_address" name="billing_address" rows="2" maxlength="1000" autocomplete="street-address"
                                    @error('billing_address') aria-invalid="true" aria-describedby="billing_address-error" @enderror
                                    class="form-input">{{ old('billing_address') }}</textarea>
                                @error('billing_address')
                                    <p id="billing_address-error" role="alert" class="mt-1 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                                @enderror
                            </div>
                        </fieldset>

                        <fieldset class="min-w-0 space-y-3.5">
                            <legend class="mb-3 w-full border-b border-[var(--color-rule)] pb-2 text-base font-bold text-[var(--color-ink)]">
                                2. Company Representative
                            </legend>
                            <p class="text-sm text-[var(--color-muted)]">
                                This representative will initially be the company’s authorized coordinator, pending MIROS verification.
                            </p>
                            <div>
                                <label for="representative_name" class="form-label">Representative Full Name *</label>
                                <input id="representative_name" name="representative_name" type="text" value="{{ old('representative_name') }}" required maxlength="255" autocomplete="name"
                                    @error('representative_name') aria-invalid="true" aria-describedby="representative_name-error" @enderror
                                    class="form-input">
                                @error('representative_name')
                                    <p id="representative_name-error" role="alert" class="mt-1 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="representative_position" class="form-label">Position / Job Title *</label>
                                <input id="representative_position" name="representative_position" type="text" value="{{ old('representative_position') }}" required maxlength="150" autocomplete="organization-title"
                                    @error('representative_position') aria-invalid="true" aria-describedby="representative_position-error" @enderror
                                    class="form-input">
                                @error('representative_position')
                                    <p id="representative_position-error" role="alert" class="mt-1 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="login_email" class="form-label">Login Email Address *</label>
                                <input id="login_email" name="login_email" type="email" value="{{ old('login_email') }}" required maxlength="255" autocomplete="username"
                                    aria-describedby="login_email-hint{{ $errors->has('login_email') ? ' login_email-error' : '' }}"
                                    @error('login_email') aria-invalid="true" @enderror
                                    class="form-input">
                                <p id="login_email-hint" class="mt-1 text-xs text-[var(--color-muted)]">Use a dedicated corporate email address for your Company Portal login.</p>
                                @error('login_email')
                                    <p id="login_email-error" role="alert" class="mt-1 text-sm font-medium text-[var(--color-error)]">{{ $message }}</p>
                                @enderror
                            </div>
                        </fieldset>
                    </div>

                    <fieldset class="min-w-0">
                        <legend class="mb-2 w-full border-b-2 border-[var(--miros-gold)] pb-2 text-base font-bold text-[var(--color-ink)]">
                            3. Create Login Password
                        </legend>
                        <div class="rounded-[var(--radius-md)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4 sm:p-5">
                            <p id="password-requirements" class="mb-4 text-sm text-[var(--color-ink-2)]">
                                Create your own personal login password for your representative account. Use at least <strong>{{ $minPasswordLength }} characters</strong> with uppercase and lowercase letters, a number, and a symbol.
                                @if ($bcryptMaxPasswordBytes)
                                    Maximum {{ $bcryptMaxPasswordBytes }} bytes.
                                @else
                                    Maximum {{ $maxPasswordLength }} characters.
                                @endif
                            </p>
                            <div class="grid gap-4 sm:grid-cols-2">
                                @foreach (['password' => ['Create Password', 'password'], 'password_confirmation' => ['Confirm Password', 'password confirmation']] as $field => [$label, $toggleTarget])
                                    <div class="min-w-0" x-data="{ revealed: false }">
                                        <label for="{{ $field }}" class="form-label">{{ $label }} *</label>
                                        <div class="flex gap-2">
                                            <input id="{{ $field }}" name="{{ $field }}" type="password" :type="revealed ? 'text' : 'password'"
                                                required autocomplete="new-password" minlength="{{ $minPasswordLength }}" maxlength="{{ $maxPasswordLength }}"
                                                aria-describedby="password-requirements{{ $errors->has($field) ? ' '.$field.'-error' : '' }}"
                                                @if ($errors->has($field)) aria-invalid="true" @endif
                                                class="form-input min-w-0 scroll-mt-20 aria-invalid:border-[var(--color-error)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]">
                                            <button type="button" aria-controls="{{ $field }}" :aria-pressed="revealed.toString()" @click="revealed = !revealed"
                                                class="btn-secondary shrink-0 px-3.5">
                                                <span x-text="revealed ? 'Hide' : 'Show'">Show</span><span class="sr-only"> {{ $toggleTarget }}</span>
                                            </button>
                                        </div>
                                        @error($field)
                                            <p id="{{ $field }}-error" role="alert" class="mt-1.5 text-sm font-semibold text-[var(--color-error)]">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </fieldset>

                    <div @class([
                        'rounded-[var(--radius-md)] border p-3.5',
                        'border-[var(--color-error)]/50 bg-[var(--color-error-soft)]/50' => $errors->has('acknowledge_possible_duplicate'),
                        'border-transparent p-0' => ! $errors->has('acknowledge_possible_duplicate'),
                    ])>
                        <label for="acknowledge_possible_duplicate" class="flex items-start gap-2.5 text-sm text-[var(--color-ink-2)]">
                            <input id="acknowledge_possible_duplicate" type="checkbox" name="acknowledge_possible_duplicate" value="1"
                                @checked(old('acknowledge_possible_duplicate'))
                                @error('acknowledge_possible_duplicate') aria-invalid="true" aria-describedby="acknowledge_possible_duplicate-error" @enderror
                                class="mt-1">
                            <span>If a similar organization exists in MIROS records, I confirm that this application is for a distinct organization or branch that requires MIROS staff review.</span>
                        </label>
                        @error('acknowledge_possible_duplicate')
                            <p id="acknowledge_possible_duplicate-error" role="alert" class="mt-2 text-sm font-semibold text-[var(--color-error)]">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn-primary min-h-12 w-full">
                        Register Company
                    </button>
                </form>

                <div class="mt-6 rounded-[var(--radius-md)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] px-4 py-3.5 text-sm text-[var(--color-ink-2)]">
                    <p class="font-semibold text-[var(--color-ink)]">Already listed in MIROS Training Portal?</p>
                    <p class="mt-1">
                        If your organization already exists in MIROS records and you need authorized representative access, do not create a duplicate company.
                        <a href="{{ route('company.recovery') }}" class="text-link inline font-semibold">Request verified access</a>
                        or <a href="{{ route('home') }}#contact" class="text-link inline font-semibold">contact the MIROS Training Secretariat</a>.
                    </p>
                </div>

                <p class="mt-5 flex flex-wrap items-center justify-between gap-x-4 border-t border-[var(--color-rule)] pt-3 text-sm text-[var(--color-ink-2)]">
                    <span>Already have an approved Company Portal account?</span>
                    <a href="{{ route('company.login') }}" class="text-link font-semibold">Company Sign In</a>
                </p>
            </div>
        @else
            <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] lg:gap-12">
                <section class="min-w-0 rounded-[var(--radius-card)] border border-[var(--color-rule)] border-t-[3px] border-t-[var(--miros-gold)] bg-[var(--color-surface)] p-6 sm:p-8" aria-labelledby="register-unavailable-heading">
                    <h2 id="register-unavailable-heading" class="text-xl font-bold text-[var(--color-ink)] sm:text-2xl">Company registration status</h2>

                    <p role="status" class="mt-4 rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-accent-soft)] px-4 py-3.5 text-sm leading-relaxed text-[var(--color-ink)]">
                        <strong>Company registration is temporarily unavailable.</strong> Contact the MIROS Training Secretariat for assistance.
                    </p>

                    <div class="mt-6 border-t border-[var(--color-rule)] pt-6">
                        <h3 class="text-lg font-bold text-[var(--color-ink)]">How to book company-sponsored training now</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-[var(--color-muted)]">
                            While Company Portal coordinator accounts await activation, organizations can submit company-sponsored bookings directly through any open training session:
                        </p>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div class="rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4">
                                <p class="font-bold text-[var(--color-ink)]">1. Choose an open session</p>
                                <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">
                                    Browse published programmes, select your preferred date, and choose <strong class="text-[var(--color-ink)]">Company sponsored</strong> at Step 3 of registration.
                                </p>
                            </div>
                            <div class="rounded-[var(--radius-sm)] border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4">
                                <p class="font-bold text-[var(--color-ink)]">2. Select or declare your company</p>
                                <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)]">
                                    Select a verified organization from the directory or submit your organization’s sponsorship details for MIROS staff review.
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
                </section>

                <aside class="grid gap-5" aria-label="Alternative assistance">
                    <section class="rounded-[var(--radius-card)] border border-[var(--color-rule)] bg-[var(--color-surface)] p-5 sm:p-6">
                        <h2 class="text-lg font-bold text-[var(--color-ink)]">Need direct coordinator support?</h2>
                        <p class="mt-1.5 text-sm leading-relaxed text-[var(--color-muted)]">
                            Our Training Secretariat can assist corporate representatives with group enrolments, official quotations, and organization verification.
                        </p>
                        @if (filled($company['company.contact_info'] ?? null))
                            <p class="mt-3 whitespace-pre-line break-words text-sm text-[var(--color-ink)]">{{ $company['company.contact_info'] }}</p>
                        @endif
                        <a href="{{ route('home') }}#contact" class="text-link mt-3 inline-flex items-center">
                            View Secretariat contact details
                            <x-heroicon-o-arrow-right class="ml-1.5 size-4" aria-hidden="true" />
                        </a>
                    </section>
                </aside>
            </div>
        @endif
    </section>
</x-public-layout>
