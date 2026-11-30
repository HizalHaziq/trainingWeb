<?php

namespace App\Livewire;

use App\Exceptions\BookingException;
use App\Models\Company;
use App\Models\SiteSetting;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\BookingService;
use App\Services\CompanyDirectoryService;
use App\Services\CompanyPortalBookingService;
use App\Services\RegistrationAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PublicTrainingRegistration extends Component
{
    public Training $training;

    public TrainingSession $session;

    public int $selectedSessionId;

    public int $currentStep = 1;

    public array $participants = [];

    public string $sponsorship = 'self';

    public string $companyMode = 'existing';

    public string $companySearch = '';

    public ?int $selectedCompanyId = null;

    public ?string $selectedCompanyName = null;

    /**
     * @var array{
     *     type: 'strong'|'possible',
     *     reason_code: string|null,
     *     message: string,
     *     can_select_existing: bool,
     *     matched_company_id: int|null,
     *     matched_company_name: string|null,
     *     is_pending_match: bool
     * }|null
     */
    public ?array $duplicateWarning = null;

    public bool $acknowledgePossibleDuplicate = false;

    public array $company = [
        'name' => '',
        'registration_number' => '',
        'billing_email' => '',
        'contact_person' => '',
        'phone' => '',
        'billing_address' => '',
        'verification_notes' => '',
    ];

    public bool $termsAccepted = false;

    public bool $privacyAccepted = false;

    #[Locked]
    public string $idempotencyKey = '';

    public ?string $errorMessage = null;

    public function mount(Training $training, TrainingSession $session): void
    {
        $this->training = $training;
        $this->session = $session;
        $this->selectedSessionId = $session->id;
        $this->idempotencyKey = (string) Str::uuid();

        $individual = auth('individual')->user();
        $initialUser = $individual?->hasIndividualAccess() ? $individual : auth()->user();

        $this->participants = [
            [
                'full_name' => $initialUser?->name ?? '',
                'email' => $initialUser?->email ?? '',
                'phone' => '',
                'job_title' => '',
                'id_number' => '',
            ],
        ];

        // Check if session is accepting registrations
        if (! $this->session->isAcceptingRegistrations(1)) {
            $this->errorMessage = $this->session->registrationIneligibilityReason(1);
        }
    }

    public function changeSession(int $sessionId): void
    {
        $newSession = $this->training->sessions()
            ->upcoming()
            ->withReservedSeats()
            ->with(['venue', 'instructor'])
            ->findOrFail($sessionId);

        $this->selectedSessionId = $sessionId;
        $this->session = $newSession;
        $this->errorMessage = $newSession->registrationIneligibilityReason(count($this->participants));
    }

    public function addParticipant(): void
    {
        $max = $this->participantLimit();
        if (count($this->participants) >= $max) {
            $this->addError('participants', "You cannot register more than {$max} participants in a single submission.");

            return;
        }

        $available = $this->session->availableSeats();
        if (count($this->participants) >= $available) {
            $this->addError('participants', "Only {$available} seats are currently available for this session.");

            return;
        }

        $this->participants[] = [
            'full_name' => '',
            'email' => '',
            'phone' => '',
            'job_title' => '',
            'id_number' => '',
        ];
    }

    public function removeParticipant(int $index): void
    {
        if (count($this->participants) > 1) {
            unset($this->participants[$index]);
            $this->participants = array_values($this->participants);
            $this->resetValidation('participants');
        }
    }

    public function updatedSponsorship(): void
    {
        $this->duplicateWarning = null;
        $this->acknowledgePossibleDuplicate = false;
        $this->resetErrorBag([
            'selectedCompanyId',
            'company.name',
            'company.registration_number',
            'company.contact_person',
            'company.billing_email',
            'company.phone',
            'company.billing_address',
            'company.verification_notes',
        ]);
    }

    public function updatedCompany(): void
    {
        $this->duplicateWarning = null;
        $this->acknowledgePossibleDuplicate = false;
    }

    public function switchCompanyMode(string $mode): void
    {
        if (! in_array($mode, ['existing', 'new'], true)) {
            return;
        }

        $this->companyMode = $mode;
        $this->duplicateWarning = null;
        $this->acknowledgePossibleDuplicate = false;
        $this->errorMessage = null;

        if ($mode === 'new') {
            $this->selectedCompanyId = null;
            $this->selectedCompanyName = null;

            if ($this->company['name'] === '' && trim($this->companySearch) !== '') {
                $this->company['name'] = trim($this->companySearch);
            }

            if ($this->company['contact_person'] === '' && ! empty($this->participants[0]['full_name'])) {
                $this->company['contact_person'] = (string) $this->participants[0]['full_name'];
            }

            if ($this->company['billing_email'] === '' && ! empty($this->participants[0]['email'])) {
                $this->company['billing_email'] = (string) $this->participants[0]['email'];
            }

            if ($this->company['phone'] === '' && ! empty($this->participants[0]['phone'])) {
                $this->company['phone'] = (string) $this->participants[0]['phone'];
            }
        }

        $this->resetErrorBag([
            'selectedCompanyId',
            'company.name',
            'company.registration_number',
            'company.contact_person',
            'company.billing_email',
            'company.phone',
            'company.billing_address',
            'company.verification_notes',
        ]);
    }

    public function selectExistingCompany(int $companyId): void
    {
        $company = Company::query()->verified()->find($companyId);

        if (! $company) {
            $this->selectedCompanyId = null;
            $this->selectedCompanyName = null;
            $this->addError('selectedCompanyId', 'The selected company is not available for public registration. Please choose a verified company or submit a new company.');

            return;
        }

        $this->companyMode = 'existing';
        $this->selectedCompanyId = (int) $company->id;
        $this->selectedCompanyName = (string) $company->name;
        $this->companySearch = (string) $company->name;
        $this->duplicateWarning = null;
        $this->acknowledgePossibleDuplicate = false;
        $this->resetErrorBag([
            'selectedCompanyId',
            'company.name',
            'company.registration_number',
            'company.contact_person',
            'company.billing_email',
            'company.phone',
        ]);
    }

    public function clearSelectedCompany(): void
    {
        $this->selectedCompanyId = null;
        $this->selectedCompanyName = null;
        $this->companySearch = '';
        $this->resetErrorBag(['selectedCompanyId']);
    }

    public function useSuggestedCompany(int $companyId): void
    {
        $this->selectExistingCompany($companyId);
    }

    public function proceedWithPossibleDuplicate(): void
    {
        $this->acknowledgePossibleDuplicate = true;
        $this->nextStep();
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    public function companySearchResults(): array
    {
        if ($this->sponsorship !== 'company' || $this->companyMode !== 'existing') {
            return [];
        }

        if ($this->selectedCompanyId !== null && trim($this->companySearch) === (string) $this->selectedCompanyName) {
            return [];
        }

        return CompanyDirectoryService::searchVerifiedCompanies(
            $this->companySearch,
            request()->ip()
        );
    }

    public function nextStep(): void
    {
        $this->validateCurrentStep();
        $this->currentStep++;
        $this->errorMessage = null;
    }

    public function previousStep(): void
    {
        if ($this->currentStep > 1) {
            $this->currentStep--;
            $this->errorMessage = null;
        }
    }

    public function goToStep(int $step): void
    {
        if ($step < $this->currentStep) {
            $this->currentStep = $step;
            $this->errorMessage = null;
        } elseif ($step > $this->currentStep) {
            $this->validateCurrentStep();
            $this->currentStep = $step;
            $this->errorMessage = null;
        }
    }

    public function validateCurrentStep(): void
    {
        if ($this->currentStep === 1) {
            $ineligibility = $this->session->registrationIneligibilityReason(count($this->participants));
            if ($ineligibility !== null) {
                throw ValidationException::withMessages([
                    'session' => $ineligibility,
                ]);
            }
        } elseif ($this->currentStep === 2) {
            $this->validate([
                'participants' => ['required', 'array', 'min:1', 'max:'.$this->participantLimit()],
                'participants.*.full_name' => ['required', 'string', 'min:2', 'max:255'],
                'participants.*.email' => ['required', 'email', 'max:255'],
                'participants.*.phone' => ['required', 'string', 'regex:/^(\+?[0-9\s\-()]{7,20})$/'],
                'participants.*.job_title' => ['nullable', 'string', 'max:255'],
                'participants.*.id_number' => ['nullable', 'string', 'max:50'],
            ], [
                'participants.*.full_name.required' => 'The participant full name is required.',
                'participants.*.email.required' => 'The participant email address is required.',
                'participants.*.email.email' => 'Please provide a valid email address.',
                'participants.*.phone.required' => 'A valid contact phone number is required.',
                'participants.*.phone.regex' => 'Please provide a valid Malaysian or international phone number.',
            ]);

            // Check distinct emails
            $emails = array_map(fn ($p) => strtolower(trim($p['email'] ?? '')), $this->participants);
            if (count($emails) !== count(array_unique($emails))) {
                throw ValidationException::withMessages([
                    'participants' => 'Each participant must have a distinct email address.',
                ]);
            }

            // Check capacity for participant count
            $ineligibility = $this->session->registrationIneligibilityReason(count($this->participants));
            if ($ineligibility !== null) {
                throw ValidationException::withMessages([
                    'participants' => $ineligibility,
                ]);
            }
        } elseif ($this->currentStep === 3) {
            $this->validate([
                'sponsorship' => ['required', 'in:self,company'],
            ]);

            if ($this->sponsorship === 'company') {
                $this->validateCompanyStep();
            }
        } elseif ($this->currentStep === 4) {
            $this->validate([
                'termsAccepted' => ['accepted'],
                'privacyAccepted' => ['accepted'],
            ], [
                'termsAccepted.accepted' => 'You must accept the terms and conditions to proceed.',
                'privacyAccepted.accepted' => 'You must acknowledge the privacy notice to proceed.',
            ]);
        }
    }

    protected function validateCompanyStep(): void
    {
        if ($this->companyMode === 'existing' && $this->selectedCompanyId === null && filled($this->company['name'] ?? null)) {
            $this->companyMode = 'new';
        }

        if ($this->companyMode === 'existing') {
            if ($this->selectedCompanyId === null) {
                throw ValidationException::withMessages([
                    'selectedCompanyId' => 'Please search and select your verified company from the directory, or choose "My company is not listed" to submit a new organization.',
                ]);
            }

            $selected = Company::query()->verified()->find($this->selectedCompanyId);
            if (! $selected) {
                $this->selectedCompanyId = null;
                $this->selectedCompanyName = null;

                throw ValidationException::withMessages([
                    'selectedCompanyId' => 'The selected organization is not eligible for public selection. Please choose a verified company or submit a new company for review.',
                ]);
            }

            $this->selectedCompanyName = (string) $selected->name;
            $this->duplicateWarning = null;

            return;
        }

        $this->validate([
            'company.name' => ['required', 'string', 'min:2', 'max:255'],
            'company.registration_number' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9\s\-\(\)\/\.]+$/'],
            'company.billing_email' => ['required', 'email', 'max:255'],
            'company.contact_person' => ['required', 'string', 'min:2', 'max:255'],
            'company.phone' => ['required', 'string', 'regex:/^(\+?[0-9\s\-()]{7,20})$/'],
            'company.billing_address' => ['nullable', 'string', 'max:1000'],
            'company.verification_notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'company.name.required' => 'Company name is required.',
            'company.registration_number.regex' => 'Enter a valid SSM or corporate registration number.',
            'company.billing_email.required' => 'Company billing email is required.',
            'company.billing_email.email' => 'Please provide a valid company email address.',
            'company.contact_person.required' => 'Contact person name is required.',
            'company.phone.required' => 'Company telephone number is required.',
            'company.phone.regex' => 'Please enter a valid telephone number.',
        ]);

        $duplicate = CompanyDirectoryService::detectDuplicates($this->company);

        if ($duplicate['type'] === 'strong') {
            $matched = $duplicate['matched_company'];
            $isPendingMatch = $matched !== null && $matched->isPendingVerification();

            $this->duplicateWarning = [
                'type' => 'strong',
                'reason_code' => $duplicate['reason_code'],
                'message' => (string) $duplicate['message'],
                'can_select_existing' => (bool) $duplicate['can_select_existing'],
                'matched_company_id' => $duplicate['can_select_existing'] ? $matched?->id : null,
                'matched_company_name' => $duplicate['can_select_existing'] ? $matched?->name : null,
                'is_pending_match' => $isPendingMatch,
            ];

            if ($isPendingMatch && $this->acknowledgePossibleDuplicate) {
                return;
            }

            throw ValidationException::withMessages([
                'company.name' => (string) $duplicate['message'],
            ]);
        }

        if ($duplicate['type'] === 'possible') {
            $matched = $duplicate['matched_company'];

            $this->duplicateWarning = [
                'type' => 'possible',
                'reason_code' => $duplicate['reason_code'],
                'message' => (string) $duplicate['message'],
                'can_select_existing' => (bool) $duplicate['can_select_existing'],
                'matched_company_id' => $duplicate['can_select_existing'] ? $matched?->id : null,
                'matched_company_name' => $duplicate['can_select_existing'] ? $matched?->name : null,
                'is_pending_match' => false,
            ];

            if (! $this->acknowledgePossibleDuplicate) {
                throw ValidationException::withMessages([
                    'company.name' => (string) $duplicate['message'],
                ]);
            }

            return;
        }

        $this->duplicateWarning = null;
    }

    public function submit()
    {
        if ($this->sponsorship === 'company') {
            return redirect()->route('company.trainings.register-session', $this->session->id);
        }

        foreach (range(1, 4) as $step) {
            $this->currentStep = $step;
            $this->validateCurrentStep();
        }

        // Rate limiting submissions per IP: max 10 submissions per minute
        $throttleKey = 'registration_submission:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->errorMessage = "Too many registration attempts. Please wait {$seconds} seconds before trying again.";

            return null;
        }

        RateLimiter::hit($throttleKey, 60);

        try {
            $bookingPayload = [
                'session_id' => $this->session->id,
                'sponsorship' => $this->sponsorship,
                'participants' => $this->participants,
                'idempotency_key' => $this->idempotencyKey,
                'terms_accepted' => $this->termsAccepted,
            ];

            $registration = BookingService::book($bookingPayload);

            // Authorize confirmation view in session
            session()->put('registration_confirmed_'.$registration->reference, true);
            if ($registration->wasRecentlyCreated && RegistrationAccessService::isIndividual($registration)) {
                session()->put('registration_tracking_offer_'.$registration->reference, now()->addMinutes(10)->timestamp);
            }

            return redirect()->route('trainings.registration-confirmation', ['reference' => $registration->reference]);
        } catch (BookingException $e) {
            $this->errorMessage = $e->getMessage();

            return null;
        }
    }

    public function participantLimit(): int
    {
        return $this->sponsorship === 'company'
            ? CompanyPortalBookingService::participantLimit()
            : (int) config('training.max_group_participants', 10);
    }

    public function render(): View
    {
        $otherSessions = $this->training->sessions()
            ->upcoming()
            ->withReservedSeats()
            ->with('venue')
            ->where('id', '!=', $this->session->id)
            ->get();

        $feePerSeat = $this->session->fee_cents ?? $this->training->promotional_fee_cents ?? $this->training->fee_cents;
        $totalFeeCents = $feePerSeat * count($this->participants);
        $siteSettings = SiteSetting::getCompanySettings();
        $registrationGuidance = trim((string) ($siteSettings['company.registration_instructions'] ?? ''));

        return view('livewire.public-training-registration', [
            'otherSessions' => $otherSessions,
            'feePerSeat' => $feePerSeat,
            'totalFeeCents' => $totalFeeCents,
            'registrationGuidance' => $registrationGuidance !== '' ? $registrationGuidance : null,
            'companySearchResults' => $this->companySearchResults(),
            'showTrackingInstructions' => $this->currentStep === 4
                && $this->sponsorship === 'self'
                && count($this->participants) === 1
                && RegistrationAccessService::isAvailable(),
        ]);
    }
}
