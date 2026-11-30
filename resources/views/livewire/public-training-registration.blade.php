<div class="registration-workspace page-container py-8" x-data x-init="$watch('$wire.currentStep', () => $nextTick(() => $el.querySelector('[data-step-heading]')?.focus()))">
    {{-- Breadcrumb --}}
    <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-sm text-[var(--color-muted)]">
        <a href="{{ route('home') }}" class="hover:text-[var(--color-accent)] transition-colors">Home</a>
        <span aria-hidden="true" class="text-[var(--color-rule)]">/</span>
        <a href="{{ route('trainings.index') }}" class="hover:text-[var(--color-accent)] transition-colors">Training Programmes</a>
        <span aria-hidden="true" class="text-[var(--color-rule)]">/</span>
        <a href="{{ route('trainings.show', $training->slug) }}" class="hover:text-[var(--color-accent)] transition-colors">{{ $training->title }}</a>
        <span aria-hidden="true" class="text-[var(--color-rule)]">/</span>
        <span class="font-medium text-[var(--color-ink)]">Register</span>
    </nav>

    <header class="registration-heading portal-page-heading"><h1>Register for training</h1><p>Review your session, add participant details and choose your sponsorship. You will review everything before submitting. Fields marked * are required.</p></header>
    @if($errors->any())
        <div class="validation-summary" role="alert" tabindex="-1"><p class="font-bold">Please check the following information:</p><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
    @endif

    {{-- Error Banner --}}
    @if($errorMessage)
        <div class="mb-6 rounded-xl border border-[var(--color-error)] bg-[var(--color-error-soft)] p-4 text-sm text-[var(--color-error)] flex items-start gap-3" role="alert">
            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-[var(--color-error)] mt-0.5"/>
            <div>
                <p class="font-bold">Unable to proceed</p>
                <p class="mt-0.5 text-sm text-[var(--color-error)]">{{ $errorMessage }}</p>
            </div>
        </div>
    @endif

    {{-- Step Tracker --}}
    <nav aria-label="Registration progress" class="registration-progress">
        <ol class="registration-progress-list">
            @foreach([
                1 => ['label' => 'Session', 'desc' => 'Schedule & Date'],
                2 => ['label' => 'Participants', 'desc' => 'Contact details'],
                3 => ['label' => 'Sponsorship', 'desc' => 'Individual / Company'],
                4 => ['label' => 'Review', 'desc' => 'Confirm & Submit'],
            ] as $stepNumber => $step)
                <li @if($currentStep === $stepNumber) aria-current="step" @endif>
                    <button type="button"
                        wire:click="goToStep({{ $stepNumber }})"
                        @disabled($stepNumber > $currentStep)
                        class="registration-step-button">
                        <span @class([
                            'flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-bold transition-colors',
                            'bg-[var(--color-accent)] text-[var(--color-accent-ink)]' => $currentStep === $stepNumber,
                            'bg-[var(--color-accent-soft)] text-[var(--color-accent)]' => $currentStep > $stepNumber,
                            'bg-[var(--color-paper-2)] text-[var(--color-muted)]' => $currentStep < $stepNumber,
                        ])>
                            @if($currentStep > $stepNumber)
                                <x-heroicon-s-check class="size-4"/>
                            @else
                                {{ $stepNumber }}
                            @endif
                        </span>
                        <span class="mt-2 text-sm font-bold text-[var(--color-ink)]">{{ $step['label'] }}</span>
                        <span class="hidden text-sm text-[var(--color-muted)] sm:inline">{{ $step['desc'] }}</span>
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    <p wire:loading wire:target="nextStep,previousStep,goToStep,changeSession,addParticipant,removeParticipant" class="mb-4 text-sm text-[var(--color-muted)]" role="status">Updating your registration…</p>

    {{-- Form Container --}}
    <div class="card-surface p-6 sm:p-8">

        {{-- STEP 1: TRAINING & SESSION SELECTION --}}
        @if($currentStep === 1)
            <div>
                <div class="flex flex-col sm:flex-row gap-6 items-start justify-between border-b border-[var(--color-rule)] pb-6">
                    <div>
                        <h2 tabindex="-1" data-step-heading class="mt-3 text-xl sm:text-2xl font-bold tracking-tight text-[var(--color-ink)]">{{ $training->title }}</h2>
                        <p class="mt-1 text-sm text-[var(--color-muted)]">{{ $training->short_description }}</p>
                    </div>
                    @if($training->coverUrl())
                        <img src="{{ $training->coverUrl() }}" alt="{{ $training->title }}" class="h-20 w-32 rounded-xl object-cover shrink-0 border border-[var(--color-rule)]">
                    @endif
                </div>

                <div class="mt-6">
                    <h3 class="text-sm font-bold text-[var(--color-ink)]">Your selected session</h3>
                    <div class="mt-3 rounded-xl bg-[var(--color-paper-2)] p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-base font-bold text-[var(--color-ink)]">
                                    {{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }}
                                    @if($session->ends_at->timezone(config('training.display_timezone'))->toDateString() !== $session->starts_at->timezone(config('training.display_timezone'))->toDateString())
                                        – {{ $session->ends_at->timezone(config('training.display_timezone'))->format('d M Y') }}
                                    @endif
                                </p>
                                <p class="mt-0.5 text-sm text-[var(--color-muted)]">
                                    {{ $session->starts_at->timezone(config('training.display_timezone'))->format('H:i') }} – {{ $session->ends_at->timezone(config('training.display_timezone'))->format('H:i') }} MYT
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="badge-neutral bg-[var(--color-surface)]">
                                    {{ $session->availableSeats() }} seats available
                                </span>
                                <span class="badge-accent">
                                    {{ $training->feeLabel($feePerSeat) }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-3 text-sm text-[var(--color-ink-2)] sm:grid-cols-2 border-t border-[var(--color-rule)] pt-3">
                            <div>
                                <span class="font-semibold text-[var(--color-ink)]">Delivery:</span>
                                <p class="capitalize text-[var(--color-muted)]">{{ $training->delivery_type->value }}</p>
                                @if($session->venue)
                                    <p class="mt-0.5 text-[var(--color-muted)]">{{ $session->venue->name }} ({{ $session->venue->city }})</p>
                                @endif
                            </div>
                            <div>
                                <span class="font-semibold text-[var(--color-ink)]">Registration deadline:</span>
                                <p class="text-[var(--color-muted)]">{{ $session->registration_deadline->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT</p>
                            </div>
                        </div>
                    </div>
                </div>

                @if(filled($registrationGuidance))
                    <div class="mt-6 rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4 text-sm leading-relaxed text-[var(--color-ink-2)]" data-test="site-registration-guidance">
                        <p class="font-bold text-[var(--color-ink)]">Registration guidance</p>
                        <p class="mt-1 whitespace-pre-line break-words text-[var(--color-muted)]">{{ $registrationGuidance }}</p>
                    </div>
                @endif

                @if(filled($training->registration_instructions))
                    <div class="mt-4 rounded-xl border border-[var(--color-rule)] bg-[var(--color-surface)] p-4 text-sm leading-relaxed text-[var(--color-ink-2)]" data-test="programme-registration-instructions">
                        <p class="font-bold text-[var(--color-ink)]">Programme booking notes</p>
                        <p class="mt-1 whitespace-pre-line break-words text-[var(--color-muted)]">{{ $training->registration_instructions }}</p>
                    </div>
                @endif

                @if($otherSessions->isNotEmpty())
                    <div class="mt-6 border-t border-[var(--color-rule)] pt-5">
                        <label for="changeSessionSelect" class="form-label">Choose another available session</label>
                        <select id="changeSessionSelect" wire:change="changeSession($event.target.value)" class="form-input text-sm" @error('session') aria-invalid="true" aria-describedby="registration-session-error" @enderror>
                            <option value="{{ $session->id }}" selected>Current: {{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} ({{ $session->availableSeats() }} seats left)</option>
                            @foreach($otherSessions as $s)
                                <option value="{{ $s->id }}">
                                    {{ $s->starts_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} — {{ $s->venue?->name ?? 'Venue to be announced' }} ({{ $s->availableSeats() }} seats left)
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @error('session')
                    <p id="registration-session-error" class="mt-3 text-sm text-[var(--color-error)] font-medium">{{ $message }}</p>
                @enderror

                <div class="registration-actions mt-8 flex flex-wrap gap-3 items-center justify-between border-t border-[var(--color-rule)] pt-6">
                    <a href="{{ route('trainings.show', $training->slug) }}" class="btn-secondary text-sm">
                        Back to training details
                    </a>
                    <button type="button" wire:click="nextStep" wire:loading.attr="disabled" class="btn-primary text-sm text-[var(--color-accent-ink)]">
                        Continue to participants
                    </button>
                </div>
            </div>
        @endif

        {{-- STEP 2: PARTICIPANT INFORMATION --}}
        @if($currentStep === 2)
            <div>
                <div class="border-b border-[var(--color-rule)] pb-5">
                    <h2 tabindex="-1" data-step-heading class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-[var(--color-ink)]">Who will be attending?</h2>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        Enter details for all attendees. For group registration, you can add up to {{ $this->participantLimit() }} participants.
                    </p>
                </div>

                @error('participants')
                    <div class="mt-4 rounded-lg bg-[var(--color-error-soft)] border border-[var(--color-error)] p-3 text-sm text-[var(--color-error)] font-medium">
                        {{ $message }}
                    </div>
                @enderror

                <div class="mt-6 space-y-5">
                    @foreach($participants as $index => $participant)
                        <div class="rounded-xl bg-[var(--color-paper-2)] p-5 relative" wire:key="participant-{{ $index }}">
                            <div class="flex items-center justify-between border-b border-[var(--color-rule)] pb-3 mb-4">
                                <h3 class="text-sm font-bold text-[var(--color-ink)]">
                                    Participant #{{ $index + 1 }}
                                    @if($index === 0) <span class="ml-1 text-sm font-normal text-[var(--color-muted)]">(primary contact)</span>@endif
                                </h3>
                                @if(count($participants) > 1)
                                    <button type="button" wire:click="removeParticipant({{ $index }})" aria-label="Remove participant {{ $index + 1 }}" class="min-h-11 text-sm font-semibold text-[var(--color-error)] hover:text-[var(--color-error)] flex items-center gap-1 transition-colors">
                                        <x-heroicon-o-trash class="size-3.5"/> Remove
                                    </button>
                                @endif
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="form-label" for="registration-participants-{{ $index }}-full_name">
                                        Full Name <span class="text-[var(--color-error)]">*</span>
                                    </label>
                                    <input id="registration-participants-{{ $index }}-full_name" type="text" autocomplete="name" aria-required="true"
                                        wire:model="participants.{{ $index }}.full_name"
                                        placeholder="e.g. Ahmad bin Abdullah"
                                        class="form-input text-sm" @error("participants.{$index}.full_name") aria-invalid="true" aria-describedby="registration-participants-{{ $index }}-full_name-error" @enderror>
                                    @error("participants.{$index}.full_name")
                                        <p id="registration-participants-{{ $index }}-full_name-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="form-label" for="registration-participants-{{ $index }}-email">
                                        Email Address <span class="text-[var(--color-error)]">*</span>
                                    </label>
                                    <input id="registration-participants-{{ $index }}-email" type="email" autocomplete="email" inputmode="email" aria-required="true"
                                        wire:model="participants.{{ $index }}.email"
                                        placeholder="e.g. ahmad@example.com"
                                        class="form-input text-sm" @error("participants.{$index}.email") aria-invalid="true" aria-describedby="registration-participants-{{ $index }}-email-error" @enderror>
                                    @error("participants.{$index}.email")
                                        <p id="registration-participants-{{ $index }}-email-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="form-label" for="registration-participants-{{ $index }}-phone">
                                        Phone Number <span class="text-[var(--color-error)]">*</span>
                                    </label>
                                    <input id="registration-participants-{{ $index }}-phone" type="tel" autocomplete="tel" inputmode="tel" aria-required="true"
                                        wire:model="participants.{{ $index }}.phone"
                                        placeholder="e.g. +6012-3456789"
                                        class="form-input text-sm" @error("participants.{$index}.phone") aria-invalid="true" aria-describedby="registration-participants-{{ $index }}-phone-error" @enderror>
                                    @error("participants.{$index}.phone")
                                        <p id="registration-participants-{{ $index }}-phone-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="form-label" for="registration-participants-{{ $index }}-job_title">
                                        Job Title / Designation <span class="text-[var(--color-muted)] font-normal">(optional)</span>
                                    </label>
                                    <input id="registration-participants-{{ $index }}-job_title" type="text" autocomplete="organization-title"
                                        wire:model="participants.{{ $index }}.job_title"
                                        placeholder="e.g. Safety Officer"
                                        class="form-input text-sm" @error("participants.{$index}.job_title") aria-invalid="true" aria-describedby="registration-participants-{{ $index }}-job_title-error" @enderror>
                                    @error("participants.{$index}.job_title")
                                        <p id="registration-participants-{{ $index }}-job_title-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="form-label" for="registration-participants-{{ $index }}-id_number">
                                        Identification Number (IC / Passport) <span class="text-[var(--color-muted)] font-normal">(only if required by your organization)</span>
                                    </label>
                                    <input id="registration-participants-{{ $index }}-id_number" type="text"
                                        wire:model="participants.{{ $index }}.id_number"
                                        placeholder="e.g. 900101-14-1234 or Passport A12345678"
                                        class="form-input text-sm" @error("participants.{$index}.id_number") aria-invalid="true" aria-describedby="registration-participants-{{ $index }}-id_number-error" @enderror>
                                    <p class="mt-1 text-sm text-[var(--color-muted)]">Provide an identification number only when it is required for your training registration.</p>
                                    @error("participants.{$index}.id_number")
                                        <p id="registration-participants-{{ $index }}-id_number-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if(count($participants) < $this->participantLimit() && count($participants) < $session->availableSeats())
                    <div class="mt-4">
                        <button type="button" wire:click="addParticipant" class="btn-secondary text-sm">
                            <x-heroicon-o-user-plus class="size-4 text-[var(--color-accent)]"/> Add another participant
                        </button>
                    </div>
                @endif

                <div class="registration-actions mt-8 flex flex-wrap gap-3 items-center justify-between border-t border-[var(--color-rule)] pt-6">
                    <button type="button" wire:click="previousStep" wire:loading.attr="disabled" class="btn-secondary text-sm">
                        Back
                    </button>
                    <button type="button" wire:click="nextStep" wire:loading.attr="disabled" class="btn-primary text-sm text-[var(--color-accent-ink)]">
                        Continue to sponsorship
                    </button>
                </div>
            </div>
        @endif

        {{-- STEP 3: SPONSORSHIP & COMPANY SELECTION / REGISTRATION --}}
        @if($currentStep === 3)
            <div>
                <div class="border-b border-[var(--color-rule)] pb-5">
                    <h2 tabindex="-1" data-step-heading class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-[var(--color-ink)]">Who is sponsoring this registration?</h2>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        Choose whether the participant or an organization will fund this registration.
                    </p>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <label @class([
                        'relative flex cursor-pointer flex-col rounded-xl border p-5 transition-colors',
                        'border-[var(--color-accent)] bg-[var(--color-accent-soft)]/20 ring-1 ring-[var(--color-accent)]' => $sponsorship === 'self',
                        'border-[var(--color-rule)] hover:border-[var(--color-ink-2)]' => $sponsorship !== 'self',
                    ])>
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-[var(--color-ink)]">Self sponsored</span>
                            <input type="radio" name="registration-sponsorship" wire:model.live="sponsorship" value="self" class="size-4 text-[var(--color-accent)] focus:ring-[var(--color-accent)]">
                        </div>
                        <p class="mt-2 text-sm text-[var(--color-muted)] leading-relaxed">Individual registration funded directly by the participant.</p>
                    </label>

                    <div class="rounded-xl border border-[var(--color-rule)] p-5">
                        <p class="font-semibold">Company sponsored</p>
                        <p class="mt-2 text-sm">Use a verified company account to book employee seats and request company approval.</p>
                        <a class="mt-2 inline-flex min-h-11 items-center font-semibold underline" href="{{ route('company.trainings.register-session', $session) }}">Continue in Company Portal</a>
                    </div>
                </div>

                @if($sponsorship === 'company')
                    <div class="mt-6 rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-5 sm:p-6 space-y-6" data-test="company-information-section">
                        <div>
                            <h3 class="text-base font-bold text-[var(--color-ink)]">Company Information</h3>
                            <p class="mt-1 text-sm text-[var(--color-muted)]">
                                Search for your verified organization in the MIROS directory, or declare a sponsoring company for this booking if yours is not listed.
                            </p>
                        </div>

                        {{-- Company Selection Mode Cards --}}
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2" role="radiogroup" aria-label="Company selection mode">
                            <button
                                type="button"
                                wire:click="switchCompanyMode('existing')"
                                data-test="company-mode-existing"
                                aria-pressed="{{ $companyMode === 'existing' ? 'true' : 'false' }}"
                                @class([
                                    'flex items-start gap-3 rounded-xl border p-4 text-left transition-all',
                                    'border-[var(--color-accent)] bg-[var(--color-surface)] ring-1 ring-[var(--color-accent)]' => $companyMode === 'existing',
                                    'border-[var(--color-rule)] bg-[var(--color-paper)] hover:border-[var(--color-ink-2)]' => $companyMode !== 'existing',
                                ])
                            >
                                <span @class([
                                    'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border',
                                    'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-ink)]' => $companyMode === 'existing',
                                    'border-[var(--color-rule)] bg-[var(--color-surface)]' => $companyMode !== 'existing',
                                ])>
                                    @if($companyMode === 'existing')
                                        <span class="size-2 rounded-full bg-current"></span>
                                    @endif
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-bold text-[var(--color-ink)]">Select an existing company</span>
                                    <span class="mt-0.5 block text-xs text-[var(--color-muted)] leading-relaxed">
                                        Search verified organizations registered with MIROS.
                                    </span>
                                </span>
                            </button>

                            <button
                                type="button"
                                wire:click="switchCompanyMode('new')"
                                data-test="company-mode-new"
                                aria-pressed="{{ $companyMode === 'new' ? 'true' : 'false' }}"
                                @class([
                                    'flex items-start gap-3 rounded-xl border p-4 text-left transition-all',
                                    'border-[var(--color-accent)] bg-[var(--color-surface)] ring-1 ring-[var(--color-accent)]' => $companyMode === 'new',
                                    'border-[var(--color-rule)] bg-[var(--color-paper)] hover:border-[var(--color-ink-2)]' => $companyMode !== 'new',
                                ])
                            >
                                <span @class([
                                    'mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border',
                                    'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-ink)]' => $companyMode === 'new',
                                    'border-[var(--color-rule)] bg-[var(--color-surface)]' => $companyMode !== 'new',
                                ])>
                                    @if($companyMode === 'new')
                                        <span class="size-2 rounded-full bg-current"></span>
                                    @endif
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-bold text-[var(--color-ink)]">My company is not listed</span>
                                    <span class="mt-0.5 block text-xs text-[var(--color-muted)] leading-relaxed">
                                        Declare a sponsoring company for this booking only (no portal account or password required).
                                    </span>
                                </span>
                            </button>
                        </div>

                        {{-- MODE 1: Existing Verified Company Search --}}
                        @if($companyMode === 'existing')
                            <div class="space-y-4" data-test="existing-company-lookup">
                                @if($selectedCompanyId && $selectedCompanyName)
                                    <div class="rounded-xl border border-[var(--color-accent)] bg-[var(--color-surface)] p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" data-test="selected-company-card">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="badge-pill badge-success text-xs">Verified organization</span>
                                            </div>
                                            <p class="mt-1.5 text-base font-bold text-[var(--color-ink)] break-words">
                                                {{ $selectedCompanyName }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-[var(--color-muted)]">
                                                Your registration will be linked to this verified organization for MIROS approval.
                                            </p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            <button
                                                type="button"
                                                wire:click="clearSelectedCompany"
                                                class="btn-secondary text-xs"
                                                data-test="change-selected-company"
                                            >
                                                Change company
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <div>
                                        <label for="company-directory-search" class="form-label">
                                            Search for your company <span class="text-[var(--color-error)]">*</span>
                                        </label>
                                        <div class="relative mt-1">
                                            <input
                                                id="company-directory-search"
                                                type="search"
                                                wire:model.live.debounce.250ms="companySearch"
                                                class="form-input text-sm"
                                                placeholder="Type at least 2 characters (e.g. Borneo Engineering, PetroChem, Acme)..."
                                                autocomplete="off"
                                                aria-controls="company-search-results-listbox"
                                                aria-describedby="company-search-help"
                                                data-test="company-search-input"
                                            >
                                        </div>
                                        <p id="company-search-help" class="mt-1.5 text-xs text-[var(--color-muted)]">
                                            Only verified organizations are shown in the directory. Private company contact details are never displayed publicly.
                                        </p>

                                        @error('selectedCompanyId')
                                            <p id="selected-company-error" role="alert" class="mt-2 text-sm font-medium text-[var(--color-error)]">
                                                {{ $message }}
                                            </p>
                                        @enderror

                                        @php
                                            $trimmedQuery = trim($companySearch);
                                        @endphp

                                        @if(mb_strlen($trimmedQuery) >= 2)
                                            <div
                                                id="company-search-results-listbox"
                                                role="listbox"
                                                aria-label="Matching verified companies"
                                                class="mt-3 overflow-hidden rounded-xl border border-[var(--color-rule)] bg-[var(--color-surface)] divide-y divide-[var(--color-rule)]"
                                                data-test="company-search-results"
                                            >
                                                @forelse($companySearchResults as $item)
                                                    <div
                                                        wire:key="company-result-{{ $item['id'] }}"
                                                        role="option"
                                                        aria-selected="{{ $selectedCompanyId === $item['id'] ? 'true' : 'false' }}"
                                                        class="p-3.5 sm:px-4 flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between hover:bg-[var(--color-paper-2)] transition-colors"
                                                    >
                                                        <div class="min-w-0">
                                                            <p class="text-sm font-bold text-[var(--color-ink)] break-words">
                                                                {{ $item['name'] }}
                                                            </p>
                                                            <span class="mt-0.5 inline-flex items-center gap-1 text-xs font-medium text-[var(--color-success)]">
                                                                Verified in MIROS directory
                                                            </span>
                                                        </div>
                                                        <button
                                                            type="button"
                                                            wire:click="selectExistingCompany({{ $item['id'] }})"
                                                            data-test="select-company-{{ $item['id'] }}"
                                                            class="btn-primary text-xs text-[var(--color-accent-ink)] self-start sm:self-center shrink-0"
                                                        >
                                                            Select company
                                                        </button>
                                                    </div>
                                                @empty
                                                    <div class="p-4 text-sm text-[var(--color-muted)] space-y-3" data-test="company-search-empty">
                                                        <p class="font-semibold text-[var(--color-ink)]">
                                                            No verified company matched "{{ $trimmedQuery }}".
                                                        </p>
                                                        <p class="text-xs leading-relaxed">
                                                            If your organization is registering for the first time or is still awaiting verification, you can submit your company details now.
                                                        </p>
                                                        <div class="flex flex-wrap items-center gap-3">
                                                            <button
                                                                type="button"
                                                                wire:click="switchCompanyMode('new')"
                                                                data-test="switch-to-new-company-from-empty"
                                                                class="btn-secondary text-xs"
                                                            >
                                                                My company is not listed &mdash; Submit sponsoring company for this booking &rarr;
                                                            </button>
                                                            @if(\App\Models\CompanyCoordinator::supportsCompanyPortalSchema())
                                                                <a href="{{ route('company.register') }}" class="text-link text-xs font-semibold">
                                                                    Or register a Company Portal account with password &rarr;
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforelse
                                            </div>
                                        @endif

                                        <div class="mt-4 pt-3 border-t border-[var(--color-rule)] flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--color-muted)]">
                                            <span>Cannot find your organization in the list?</span>
                                            <button
                                                type="button"
                                                wire:click="switchCompanyMode('new')"
                                                class="text-link font-semibold"
                                                data-test="switch-to-new-company-link"
                                            >
                                                My company is not listed &rarr;
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- MODE 2: Submit a New Company Proposal --}}
                        @if($companyMode === 'new')
                            <div class="space-y-5" data-test="new-company-form">
                                {{-- Verification Guidance Notice --}}
                                <div class="rounded-lg border border-[var(--color-accent)]/40 bg-[var(--color-surface)] p-4 text-sm text-[var(--color-ink-2)] flex items-start gap-3" role="note" data-test="new-company-verification-notice">
                                    <x-heroicon-o-information-circle class="size-5 shrink-0 text-[var(--color-accent)] mt-0.5" aria-hidden="true" />
                                    <div class="space-y-2">
                                        <p class="font-bold text-[var(--color-ink)]">
                                            Company sponsorship declaration only &mdash; New company details will be reviewed before verification.
                                        </p>
                                        <p class="text-xs text-[var(--color-muted)] leading-relaxed">
                                            Submitting this section links a sponsoring organization to <strong>this training booking only</strong> (with <strong>Pending verification</strong> status). It does <strong>not</strong> create a Company Portal login or password &mdash; ordinary employees do not need a password to register.
                                        </p>
                                        @if(\App\Models\CompanyCoordinator::supportsCompanyPortalSchema())
                                            <p class="text-xs text-[var(--color-ink-2)] leading-relaxed">
                                                Are you a company representative setting up a Company Portal account with your own login password to manage employees and certificates?
                                                <a href="{{ route('company.register') }}" class="text-link inline text-xs font-bold">Register Company Account &rarr;</a>
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                {{-- Duplicate Detection Warning Banner --}}
                                @if($duplicateWarning)
                                    <div
                                        role="alert"
                                        data-test="duplicate-company-warning"
                                        class="rounded-xl border border-[var(--color-warning,var(--color-accent))] bg-[var(--color-surface)] p-4 sm:p-5 text-sm space-y-3"
                                    >
                                        <div class="flex items-start gap-3">
                                            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 text-[var(--color-accent)] mt-0.5" aria-hidden="true" />
                                            <div class="min-w-0">
                                                <p class="font-bold text-[var(--color-ink)]">
                                                    {{ $duplicateWarning['type'] === 'strong' ? 'Existing organization record found' : 'Similar organization detected in MIROS directory' }}
                                                </p>
                                                <p class="mt-1 text-[var(--color-ink-2)] leading-relaxed">
                                                    {{ $duplicateWarning['message'] }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-3 pt-1">
                                            @if(!empty($duplicateWarning['can_select_existing']) && !empty($duplicateWarning['matched_company_id']))
                                                <button
                                                    type="button"
                                                    wire:click="useSuggestedCompany({{ (int) $duplicateWarning['matched_company_id'] }})"
                                                    data-test="use-suggested-company-button"
                                                    class="btn-primary text-xs text-[var(--color-accent-ink)]"
                                                >
                                                    Select "{{ $duplicateWarning['matched_company_name'] }}"
                                                </button>
                                            @endif

                                            @if($duplicateWarning['type'] === 'possible' || !empty($duplicateWarning['is_pending_match']))
                                                <button
                                                    type="button"
                                                    wire:click="proceedWithPossibleDuplicate"
                                                    data-test="proceed-possible-duplicate-button"
                                                    class="btn-secondary text-xs"
                                                >
                                                    {{ !empty($duplicateWarning['is_pending_match']) ? 'Link registration to pending organization review' : 'Continue as separate organization for MIROS review' }} &rarr;
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="form-label" for="registration-company-name">Organization name <span class="text-[var(--color-error)]">*</span></label>
                                        <input id="registration-company-name" type="text" aria-required="true" autocomplete="organization" wire:model="company.name" placeholder="Registered organization name" class="form-input text-sm" @error('company.name') aria-invalid="true" aria-describedby="registration-company-name-error" @enderror>
                                        @error('company.name') <p id="registration-company-name-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="form-label" for="registration-company-registration_number">Company Registration / SSM Number <span class="text-[var(--color-muted)] font-normal">(recommended)</span></label>
                                        <input id="registration-company-registration_number" type="text" wire:model="company.registration_number" placeholder="e.g. 202101012345 (123456-X)" class="form-input text-sm" @error('company.registration_number') aria-invalid="true" aria-describedby="registration-company-registration_number-error" @enderror>
                                        @error('company.registration_number') <p id="registration-company-registration_number-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="form-label" for="registration-company-billing_email">Billing email address <span class="text-[var(--color-error)]">*</span></label>
                                        <input id="registration-company-billing_email" type="email" autocomplete="email" inputmode="email" aria-required="true" wire:model="company.billing_email" placeholder="billing@example.com" class="form-input text-sm" @error('company.billing_email') aria-invalid="true" aria-describedby="registration-company-billing_email-error" @enderror>
                                        @error('company.billing_email') <p id="registration-company-billing_email-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="form-label" for="registration-company-contact_person">Contact person <span class="text-[var(--color-error)]">*</span></label>
                                        <input id="registration-company-contact_person" type="text" aria-required="true" autocomplete="name" wire:model="company.contact_person" placeholder="Name of your organization’s contact" class="form-input text-sm" @error('company.contact_person') aria-invalid="true" aria-describedby="registration-company-contact_person-error" @enderror>
                                        @error('company.contact_person') <p id="registration-company-contact_person-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="form-label" for="registration-company-phone">Organization phone number <span class="text-[var(--color-error)]">*</span></label>
                                        <input id="registration-company-phone" type="tel" autocomplete="tel" inputmode="tel" aria-required="true" wire:model="company.phone" placeholder="e.g. +603-78901234" class="form-input text-sm" @error('company.phone') aria-invalid="true" aria-describedby="registration-company-phone-error" @enderror>
                                        @error('company.phone') <p id="registration-company-phone-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="form-label" for="registration-company-billing_address">Billing address <span class="text-[var(--color-muted)] font-normal">(optional)</span></label>
                                        <textarea id="registration-company-billing_address" wire:model="company.billing_address" rows="2" placeholder="Your organization’s postal address" class="form-input text-sm" @error('company.billing_address') aria-invalid="true" aria-describedby="registration-company-billing_address-error" @enderror></textarea>
                                        @error('company.billing_address') <p id="registration-company-billing_address-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="form-label" for="registration-company-verification_notes">Notes for MIROS verification <span class="text-[var(--color-muted)] font-normal">(optional)</span></label>
                                        <textarea id="registration-company-verification_notes" wire:model="company.verification_notes" rows="2" placeholder="Optional division, branch, LO/PO reference or verification note for MIROS staff" class="form-input text-sm" @error('company.verification_notes') aria-invalid="true" aria-describedby="registration-company-verification_notes-error" @enderror></textarea>
                                        @error('company.verification_notes') <p id="registration-company-verification_notes-error" class="mt-1 text-sm text-[var(--color-error)]">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="registration-actions mt-8 flex flex-wrap gap-3 items-center justify-between border-t border-[var(--color-rule)] pt-6">
                    <button type="button" wire:click="previousStep" wire:loading.attr="disabled" class="btn-secondary text-sm">
                        Back
                    </button>
                    <button type="button" wire:click="nextStep" wire:loading.attr="disabled" class="btn-primary text-sm text-[var(--color-accent-ink)]">
                        Review registration
                    </button>
                </div>
            </div>
        @endif

        {{-- STEP 4: REVIEW & SUBMIT --}}
        @if($currentStep === 4)
            <div>
                <div class="border-b border-[var(--color-rule)] pb-5">
                    <h2 tabindex="-1" data-step-heading class="mt-2 text-xl sm:text-2xl font-bold tracking-tight text-[var(--color-ink)]">Review your registration</h2>
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        Check your details below. Use Edit to make changes before you submit.
                    </p>
                </div>

                {{-- Summary Cards --}}
                <div class="mt-6 space-y-4">
                    {{-- Training & Schedule Summary --}}
                    <div class="rounded-xl bg-[var(--color-paper-2)] p-4">
                        <div class="flex justify-between items-center mb-2">
                            <h3 class="text-sm font-bold text-[var(--color-ink)]">Training &amp; session</h3>
                            <button type="button" wire:click="goToStep(1)" aria-label="Edit training session" class="min-h-11 px-2 text-sm font-semibold text-[var(--color-accent)] hover:underline">Edit</button>
                        </div>
                        <p class="text-sm font-bold text-[var(--color-ink)]">{{ $training->title }}</p>
                        <p class="text-sm text-[var(--color-muted)] mt-1 tabular-nums">
                            {{ $session->displaySchedule() }}
                        </p>
                        <p class="text-sm text-[var(--color-muted)] mt-0.5">
                            Venue: {{ $session->venue?->name ?? ($training->delivery_type->value === 'online' ? 'Online Training' : 'To be announced') }}
                        </p>
                    </div>

                    {{-- Participants Summary --}}
                    <div class="rounded-xl bg-[var(--color-paper-2)] p-4">
                        <div class="flex justify-between items-center mb-2">
                            <h3 class="text-sm font-bold text-[var(--color-ink)]">
                                Participants ({{ count($participants) }})
                            </h3>
                            <button type="button" wire:click="goToStep(2)" aria-label="Edit participant details" class="min-h-11 px-2 text-sm font-semibold text-[var(--color-accent)] hover:underline">Edit</button>
                        </div>
                        <ul class="divide-y divide-[var(--color-rule)] text-sm text-[var(--color-ink-2)]">
                            @foreach($participants as $idx => $p)
                                <li class="py-2.5 flex justify-between items-center">
                                    <div>
                                        <span class="font-semibold text-[var(--color-ink)]">{{ $p['full_name'] }}</span>
                                        @if(!empty($p['job_title'])) <span class="text-[var(--color-muted)]">({{ $p['job_title'] }})</span> @endif
                                        <p class="text-sm text-[var(--color-muted)] mt-0.5">{{ $p['email'] }} · {{ $p['phone'] }}</p>
                                    </div>
                                    <span class="text-sm font-bold text-[var(--color-ink)] tabular-nums">
                                        {{ $training->feeLabel($feePerSeat) }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    {{-- Sponsorship Summary --}}
                    <div class="rounded-xl bg-[var(--color-paper-2)] p-4">
                        <div class="flex justify-between items-center mb-2">
                            <h3 class="text-sm font-bold text-[var(--color-ink)]">Sponsorship</h3>
                            <button type="button" wire:click="goToStep(3)" aria-label="Edit sponsorship details" class="min-h-11 px-2 text-sm font-semibold text-[var(--color-accent)] hover:underline">Edit</button>
                        </div>
                        @if($sponsorship === 'company')
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-[var(--color-ink)]">
                                    Company sponsored: {{ $companyMode === 'existing' ? $selectedCompanyName : $company['name'] }}
                                </p>
                                @if($companyMode === 'existing')
                                    <span class="badge-pill badge-success text-xs" data-test="review-company-status-verified">
                                        Verified organization
                                    </span>
                                @else
                                    <span class="badge-pill badge-warning text-xs" data-test="review-company-status-pending">
                                        Pending verification
                                    </span>
                                @endif
                            </div>
                            @if($companyMode === 'new')
                                <p class="text-sm text-[var(--color-muted)] mt-1">
                                    @if(!empty($company['registration_number']))SSM: {{ $company['registration_number'] }} · @endif
                                    Contact: {{ $company['contact_person'] }} ({{ $company['phone'] }})
                                </p>
                                <p class="text-sm text-[var(--color-muted)]">Billing Email: {{ $company['billing_email'] }}</p>
                                <p class="mt-2 rounded-lg border border-[var(--color-rule)] bg-[var(--color-surface)] p-3 text-xs text-[var(--color-ink-2)]" data-test="review-new-company-notice">
                                    <strong>New company details will be reviewed before verification.</strong> Your training seats will be held while MIROS staff review your registration and organization record.
                                </p>
                            @endif
                        @else
                            <p class="text-sm font-semibold text-[var(--color-ink)]">Self sponsored (Individual)</p>
                        @endif
                    </div>

                    {{-- Financial Calculation --}}
                    <div class="rounded-xl bg-[var(--color-accent-soft)]/40 p-5">
                        <div class="flex justify-between items-center text-sm text-[var(--color-muted)]">
                            <span>Fee per Participant:</span>
                            <span class="font-semibold text-[var(--color-ink)] tabular-nums">{{ $training->feeLabel($feePerSeat) }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm text-[var(--color-muted)] mt-1">
                            <span>Number of Participants:</span>
                            <span class="font-semibold text-[var(--color-ink)] tabular-nums">× {{ count($participants) }}</span>
                        </div>
                        <div class="flex justify-between items-center text-base font-bold text-[var(--color-ink)] border-t border-[var(--color-accent)]/20 mt-3 pt-3">
                            <span>Total Amount Due:</span>
                            <span class="text-[var(--color-accent)] text-lg tabular-nums">RM {{ number_format($totalFeeCents / 100, 2) }}</span>
                        </div>
                        <p class="text-sm text-[var(--color-muted)] mt-2">
                            * Currency in Malaysian Ringgit (MYR). Your total is checked again when you submit.
                        </p>
                    </div>
                </div>

                @if($showTrackingInstructions)
                    <p class="mt-5 text-sm text-[var(--color-muted)]">After submitting, save the registration reference and one-time private access code from your confirmation. You’ll need both to track this booking.</p>
                @endif

                {{-- Terms & Conditions Checkboxes --}}
                <div class="mt-6 space-y-3 border-t border-[var(--color-rule)] pt-5">
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" wire:model="termsAccepted" aria-required="true" @error('termsAccepted') aria-invalid="true" aria-describedby="registration-termsAccepted-error" @enderror class="mt-0.5 size-4 rounded border-[var(--color-rule)] text-[var(--color-accent)] focus:ring-[var(--color-accent)]">
                        <span class="text-sm text-[var(--color-muted)] leading-relaxed">
                            I confirm that the information provided is true and accurate, and I agree to the <a href="{{ route('information', 'terms') }}" target="_blank" rel="noopener" class="text-[var(--color-accent)] underline hover:text-[var(--color-accent-hover)] font-medium">Terms and Conditions</a>.
                        </span>
                    </label>
                    @error('termsAccepted') <p id="registration-termsAccepted-error" class="text-sm text-[var(--color-error)] pl-7">{{ $message }}</p> @enderror

                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="checkbox" wire:model="privacyAccepted" aria-required="true" @error('privacyAccepted') aria-invalid="true" aria-describedby="registration-privacyAccepted-error" @enderror class="mt-0.5 size-4 rounded border-[var(--color-rule)] text-[var(--color-accent)] focus:ring-[var(--color-accent)]">
                        <span class="text-sm text-[var(--color-muted)] leading-relaxed">
                            I acknowledge the <a href="{{ route('information', 'privacy') }}" target="_blank" rel="noopener" class="text-[var(--color-accent)] underline hover:text-[var(--color-accent-hover)] font-medium">Privacy Notice</a> and consent to the processing of personal data for training administration purposes.
                        </span>
                    </label>
                    @error('privacyAccepted') <p id="registration-privacyAccepted-error" class="text-sm text-[var(--color-error)] pl-7">{{ $message }}</p> @enderror
                </div>

                <div class="registration-actions mt-8 flex flex-wrap gap-3 items-center justify-between border-t border-[var(--color-rule)] pt-6">
                    <button type="button" wire:click="previousStep" wire:loading.attr="disabled" class="btn-secondary text-sm">
                        Back
                    </button>
                    <button type="button" wire:click="submit" wire:loading.attr="disabled" class="btn-primary text-sm text-[var(--color-accent-ink)] flex items-center gap-2">
                        <span wire:loading.remove wire:target="submit">Submit registration</span>
                        <span wire:loading wire:target="submit">Submitting registration…</span>
                        <x-heroicon-o-arrow-right class="size-4" wire:loading.remove wire:target="submit"/>
                    </button>
                </div>
            </div>
        @endif

    </div>
</div>
