<?php

namespace App\Http\Controllers\CompanyPortal;

use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingStatus;
use App\Exceptions\BookingException;
use App\Exceptions\PaymentException;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\CompanyEmployee;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\TrainingSession;
use App\Services\BookingService;
use App\Services\CompanyPortalBookingService;
use App\Services\Payment\CompanyInvoiceService;
use App\Services\Payment\PaymentService;
use App\Services\Payment\ReceiptService;
use App\Services\RegistrationWithdrawalService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyTrainingController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $search = trim((string) $request->query('q', ''));

        $sessions = TrainingSession::query()
            ->whereHas('training', function ($q) use ($search): void {
                $q->where('status', TrainingStatus::Published->value)
                    ->where(fn ($pub) => $pub->whereNull('published_at')->orWhere('published_at', '<=', now()))
                    ->when($search !== '', function ($sq) use ($search): void {
                        $escaped = addcslashes($search, '%_\\');
                        $sq->where('title', 'like', "%{$escaped}%");
                    });
            })
            ->whereIn('status', [SessionStatus::Open->value, SessionStatus::Scheduled->value])
            ->where('starts_at', '>', now())
            ->where('registration_deadline', '>', now())
            ->with(['training.category', 'venue', 'instructor'])
            ->withSum(['registrations as reserved_seats' => fn ($q) => $q->occupyingSeats()], 'seat_count')
            ->orderBy('starts_at')
            ->paginate(12)
            ->withQueryString();

        return view('company.trainings.index', [
            'coordinator' => $coordinator,
            'company' => $coordinator->company,
            'sessions' => $sessions,
            'search' => $search,
        ]);
    }

    public function showRegister(Request $request, ?TrainingSession $session = null): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        /** @var Company $company */
        $company = $coordinator->company;

        $openSessions = TrainingSession::query()
            ->whereHas('training', fn ($q) => $q->where('status', TrainingStatus::Published->value)
                ->where(fn ($pub) => $pub->whereNull('published_at')->orWhere('published_at', '<=', now())))
            ->whereIn('status', [SessionStatus::Open->value, SessionStatus::Scheduled->value])
            ->where('starts_at', '>', now())
            ->where('registration_deadline', '>', now())
            ->with(['training', 'venue'])
            ->withSum(['registrations as reserved_seats' => fn ($q) => $q->occupyingSeats()], 'seat_count')
            ->orderBy('starts_at')
            ->get();

        $selectedSessionId = $session?->id ?? (int) $request->query('session', 0);
        $selectedSession = $openSessions->firstWhere('id', $selectedSessionId) ?? $openSessions->first();

        $activeEmployees = CompanyEmployee::query()
            ->forCompany($company->id)
            ->active()
            ->with('participant')
            ->join('participants', 'company_employees.participant_id', '=', 'participants.id')
            ->orderBy('company_employees.work_email')
            ->select('company_employees.*')
            ->withExists('rosterProfileOrigin')
            ->get();

        $alreadyEnrolledParticipantIds = [];
        if ($selectedSession) {
            $alreadyEnrolledParticipantIds = RegistrationParticipant::query()->notWithdrawn()
                ->whereIn('participant_id', $activeEmployees->pluck('participant_id'))
                ->whereHas('registration', fn ($q) => $q->where('company_id', $company->id)->where('training_session_id', $selectedSession->id)
                    ->occupyingSeats())
                ->pluck('participant_id')
                ->all();
        }

        return view('company.trainings.register', [
            'coordinator' => $coordinator,
            'company' => $company,
            'openSessions' => $openSessions,
            'selectedSession' => $selectedSession,
            'activeEmployees' => $activeEmployees,
            'alreadyEnrolledParticipantIds' => $alreadyEnrolledParticipantIds,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $validated = $request->validate([
            'training_session_id' => ['required', 'integer', 'exists:training_sessions,id'],
            'employee_ids' => ['required', 'array', 'min:1', 'max:'.CompanyPortalBookingService::participantLimit()],
            'employee_ids.*' => ['integer', 'min:1', 'distinct'],
            'terms_accepted' => ['accepted'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        $session = TrainingSession::query()->findOrFail((int) $validated['training_session_id']);

        try {
            $registration = CompanyPortalBookingService::registerEmployees(
                coordinator: $coordinator,
                session: $session,
                companyEmployeeIds: $validated['employee_ids'],
                termsAccepted: true,
                notes: $validated['notes'] ?? null,
                idempotencyKey: $validated['idempotency_key'] ?? null,
            );
        } catch (BookingException $exception) {
            return back()->withInput()->withErrors(['employee_ids' => $exception->getMessage()]);
        }

        return redirect()->route('company.registrations.upcoming')
            ->with('status', "Registration {$registration->reference} submitted for {$registration->seat_count} employee(s). Awaiting approval from your company.");
    }

    private function sponsoredBooking(CompanyCoordinator $coordinator, string $reference): Registration
    {
        return Registration::where('company_id', $coordinator->company_id)->where('sponsorship', 'company')
            ->where('reference', $reference)->with(['session.training', 'latestPayment.receipt'])->firstOrFail();
    }

    private function testCheckoutAvailable(Registration $registration): bool
    {
        return config('payment.company_test_checkout') && ! app()->isProduction()
            && ($registration->requiresCompanyApproval() || config('payment.default') === 'stripe')
            && ! config('payment.live_enabled') && config('payment.gateways.stripe.mode') === 'test'
            && PaymentService::isCheckoutAvailable('stripe') && $registration->status === RegistrationStatus::AwaitingPayment
            && PaymentService::isEligibleForPayment($registration);
    }

    public function payment(Request $request, string $reference): View
    {
        $coordinator = $request->attributes->get('company_coordinator');
        abort_unless($coordinator->role->canRegisterTraining() || $coordinator->canApproveBookings() || $coordinator->canManageBookingBilling(), 403);
        $registration = $this->sponsoredBooking($coordinator, $reference);
        $mayPay = $registration->requiresCompanyApproval() ? $coordinator->canManageBookingBilling() : $coordinator->role->canRegisterTraining();
        $registration->load('registrationParticipants.participant');

        return view('company.trainings.payment', ['coordinator' => $coordinator, 'company' => $coordinator->company,
            'registration' => $registration, 'mayPay' => $mayPay,
            'invoice' => $registration->requiresCompanyApproval() ? $registration->companyInvoice : null,
            'checkoutAvailable' => $mayPay && $this->testCheckoutAvailable($registration)]);
    }

    public function checkout(Request $request, string $reference): RedirectResponse
    {
        $coordinator = $request->attributes->get('company_coordinator');
        $registration = $this->sponsoredBooking($coordinator, $reference);
        $mayPay = $registration->requiresCompanyApproval() ? $coordinator->canManageBookingBilling() : $coordinator->role->canRegisterTraining();
        abort_unless($mayPay && $this->testCheckoutAvailable($registration), 403);
        try {
            $attempt = PaymentService::initiateCheckout($registration, $request->ip(), $coordinator->user);
            if (blank($attempt->bill_url)) {
                throw new PaymentException('No checkout link is available. Contact MIROS with your booking reference.');
            }

            return redirect()->away($attempt->bill_url);
        } catch (PaymentException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function approvals(Request $request): View
    {
        $coordinator = $request->attributes->get('company_coordinator');
        abort_unless($coordinator->canApproveBookings(), 403);
        abort_unless(Registration::supportsCompanyApproval(), 503);

        $bookings = Registration::where('company_id', $coordinator->company_id)
            ->where('company_approval_required', true)
            ->where('status', RegistrationStatus::AwaitingApproval)
            ->where('reservation_expires_at', '>', now())
            ->with(['session.training', 'user'])->orderBy('reservation_expires_at')->paginate(15);

        return view('company.trainings.approvals', ['coordinator' => $coordinator, 'company' => $coordinator->company, 'bookings' => $bookings]);
    }

    public function decide(Request $request, string $reference): RedirectResponse
    {
        $coordinator = $request->attributes->get('company_coordinator');
        $registration = $this->sponsoredBooking($coordinator, $reference);
        abort_unless($coordinator->canApproveBooking($registration), 403);
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:500'],
        ]);

        try {
            if ($validated['decision'] === 'approve') {
                BookingService::approve($registration, $coordinator->user, $validated['reason'] ?? null, companyApprover: $coordinator);
            } else {
                BookingService::reject($registration, $coordinator->user, $validated['reason'], companyApprover: $coordinator);
            }
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('company.registrations.payment', $registration->reference)->with('status', 'Company booking decision recorded.');
    }

    public function invoice(Request $request, string $reference): StreamedResponse
    {
        $coordinator = $request->attributes->get('company_coordinator');
        abort_unless($coordinator->canManageBookingBilling(), 403);
        $registration = $this->sponsoredBooking($coordinator, $reference);
        abort_unless($registration->requiresCompanyApproval() && $registration->companyInvoice, 404);
        $invoice = $registration->companyInvoice;

        return response()->streamDownload(fn () => print (CompanyInvoiceService::pdf($invoice)), $invoice->number.'.pdf', [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function receipt(Request $request, string $reference): StreamedResponse
    {
        $coordinator = $request->attributes->get('company_coordinator');
        abort_unless($coordinator->canManageBookingBilling(), 403);
        $registration = $this->sponsoredBooking($coordinator, $reference);
        $receipt = $registration->receipt()->firstOrFail();
        ReceiptService::getStoragePath($receipt);
        abort_unless(Storage::disk('local')->exists($receipt->file_path), 404);

        return Storage::disk('local')->download($receipt->file_path, $receipt->number.'.pdf', [
            'Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function requestWithdrawal(Request $request, string $reference, RegistrationParticipant $attendee): RedirectResponse
    {
        abort_unless(RegistrationParticipant::supportsWithdrawal(), 503);
        $coordinator = $request->attributes->get('company_coordinator');
        $registration = $this->sponsoredBooking($coordinator, $reference);
        abort_unless($attendee->registration_id === $registration->id, 404);
        $data = $request->validate(['withdrawal_reason' => ['required', 'string', 'max:500']]);

        try {
            RegistrationWithdrawalService::request($registration, $attendee->id, $coordinator, $data['withdrawal_reason']);
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Withdrawal requested. The seat remains reserved until staff approve the request.');
    }

    public function substitute(Request $request, string $reference): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $registration = $this->sponsoredBooking($coordinator, $reference);

        if (! config('training.employee_substitution_enabled')) {
            abort(403, 'Employee substitution awaits MIROS policy activation.');
        }

        $validated = $request->validate([
            'outgoing_employee_id' => ['required', 'integer', 'min:1'],
            'incoming_employee_id' => ['required', 'integer', 'min:1', 'different:outgoing_employee_id'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            CompanyPortalBookingService::substituteEmployee(
                coordinator: $coordinator,
                registration: $registration,
                outgoingEmployeeId: (int) $validated['outgoing_employee_id'],
                incomingEmployeeId: (int) $validated['incoming_employee_id'],
                reason: (string) $validated['reason']
            );
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'Employee substitution recorded for registration '.$registration->reference.'.');
    }

    public function upcoming(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        $registrations = Registration::query()
            ->where('company_id', $company->id)
            ->where('sponsorship', 'company')
            ->whereNotIn('status', [RegistrationStatus::Cancelled->value, RegistrationStatus::Rejected->value])
            ->whereHas('session', fn ($q) => $q->where('ends_at', '>=', now()))
            ->with(['session.training', 'session.venue', 'registrationParticipants.participant', 'latestPayment'])
            ->orderByDesc('submitted_at')
            ->paginate(15);

        return view('company.trainings.upcoming', [
            'coordinator' => $coordinator,
            'company' => $company,
            'registrations' => $registrations,
        ]);
    }

    public function history(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        $year = $request->query('year');
        $status = $request->query('status');

        $registrations = Registration::query()
            ->where('company_id', $company->id)
            ->where('sponsorship', 'company')
            ->when(filled($year) && ctype_digit((string) $year), function ($q) use ($year): void {
                $q->whereHas('session', fn ($sq) => $sq->whereYear('starts_at', (int) $year));
            })
            ->when(filled($status), fn ($q) => $q->where('status', (string) $status))
            ->with([
                'session.training',
                'session.venue',
                'registrationParticipants.participant',
                'registrationParticipants.certificate',
                'latestPayment',
            ])
            ->orderByDesc('submitted_at')
            ->paginate(15)
            ->withQueryString();

        $years = Registration::query()
            ->where('company_id', $company->id)
            ->where('sponsorship', 'company')
            ->join('training_sessions', 'registrations.training_session_id', '=', 'training_sessions.id')
            ->selectRaw('YEAR(training_sessions.starts_at) as training_year')
            ->distinct()
            ->orderByDesc('training_year')
            ->pluck('training_year');

        return view('company.trainings.history', [
            'coordinator' => $coordinator,
            'company' => $company,
            'registrations' => $registrations,
            'years' => $years,
            'selectedYear' => $year,
            'selectedStatus' => $status,
        ]);
    }
}
