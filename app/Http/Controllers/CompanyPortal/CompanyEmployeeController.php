<?php

namespace App\Http\Controllers\CompanyPortal;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\CompanyEmployee;
use App\Models\RegistrationParticipant;
use App\Services\CompanyCertificateAccessService;
use App\Services\CompanyEmployeeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyEmployeeController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        /** @var Company $company */
        $company = $coordinator->company;

        $search = trim((string) $request->query('q', ''));
        $department = trim((string) $request->query('department', ''));

        $employees = CompanyEmployee::query()
            ->forCompany($company->id)
            ->active()
            ->with('participant')
            ->when($search !== '', function ($q) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $q->where(function ($sub) use ($escaped): void {
                    $sub->where('employee_code', 'like', "%{$escaped}%")
                        ->orWhere('department', 'like', "%{$escaped}%")
                        ->orWhere('job_title', 'like', "%{$escaped}%")
                        ->orWhere('work_email', 'like', "%{$escaped}%")
                        ->orWhere(fn ($owned) => $owned->whereHas('rosterProfileOrigin')
                            ->whereHas('participant', fn ($profile) => $profile->whereColumn('participants.company_id', 'company_employees.company_id')
                                ->whereNull('user_id')->where('full_name', 'like', "%{$escaped}%")));
                });
            })
            ->when($department !== '', fn ($q) => $q->where('department', $department))
            ->join('participants', 'company_employees.participant_id', '=', 'participants.id')
            ->orderBy('company_employees.work_email')
            ->select('company_employees.*')
            ->withExists('rosterProfileOrigin')
            ->paginate(20)
            ->withQueryString();

        $participantIds = $employees->getCollection()->pluck('participant_id')->all();

        // Batch-load authorized sponsored certificate counts & training counts to avoid N+1
        $validCertsByParticipant = CompanyCertificateAccessService::authorizedCertificatesQuery($company)
            ->whereIn('participant_id', $participantIds)
            ->currentlyValid()
            ->with(['training', 'session'])
            ->get()
            ->groupBy('participant_id');

        $trainingCountsByParticipant = RegistrationParticipant::query()
            ->whereIn('participant_id', $participantIds)
            ->whereHas('registration', fn ($q) => $q->where('company_id', $company->id)->where('sponsorship', 'company'))
            ->selectRaw('participant_id, COUNT(*) as total')
            ->groupBy('participant_id')
            ->pluck('total', 'participant_id');

        $departments = CompanyEmployee::query()
            ->forCompany($company->id)
            ->active()
            ->whereNotNull('department')
            ->where('department', '!=', '')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        return view('company.employees.index', [
            'coordinator' => $coordinator,
            'company' => $company,
            'employees' => $employees,
            'validCertsByParticipant' => $validCertsByParticipant,
            'trainingCountsByParticipant' => $trainingCountsByParticipant,
            'departments' => $departments,
            'search' => $search,
            'selectedDepartment' => $department,
        ]);
    }

    public function former(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        /** @var Company $company */
        $company = $coordinator->company;

        $search = trim((string) $request->query('q', ''));

        $employees = CompanyEmployee::query()
            ->forCompany($company->id)
            ->former()
            ->with(['participant', 'removedBy'])
            ->when($search !== '', function ($q) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $q->where(function ($sub) use ($escaped): void {
                    $sub->where('employee_code', 'like', "%{$escaped}%")
                        ->orWhere('department', 'like', "%{$escaped}%")
                        ->orWhere('work_email', 'like', "%{$escaped}%")
                        ->orWhere(fn ($owned) => $owned->whereHas('rosterProfileOrigin')
                            ->whereHas('participant', fn ($profile) => $profile->whereColumn('participants.company_id', 'company_employees.company_id')
                                ->whereNull('user_id')->where('full_name', 'like', "%{$escaped}%")));
                });
            })
            ->withExists('rosterProfileOrigin')
            ->orderByDesc('ended_at')
            ->paginate(20)
            ->withQueryString();

        $participantIds = $employees->getCollection()->pluck('participant_id')->all();

        $certCountsByParticipant = CompanyCertificateAccessService::authorizedCertificatesQuery($company)
            ->whereIn('participant_id', $participantIds)
            ->currentlyValid()
            ->selectRaw('participant_id, COUNT(*) as total')
            ->groupBy('participant_id')
            ->pluck('total', 'participant_id');

        $trainingCountsByParticipant = RegistrationParticipant::query()
            ->whereIn('participant_id', $participantIds)
            ->whereHas('registration', fn ($q) => $q->where('company_id', $company->id)->where('sponsorship', 'company'))
            ->selectRaw('participant_id, COUNT(*) as total')
            ->groupBy('participant_id')
            ->pluck('total', 'participant_id');

        return view('company.employees.former', [
            'coordinator' => $coordinator,
            'company' => $company,
            'employees' => $employees,
            'certCountsByParticipant' => $certCountsByParticipant,
            'trainingCountsByParticipant' => $trainingCountsByParticipant,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        return view('company.employees.create', [
            'coordinator' => $coordinator,
            'company' => $coordinator->company,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'id_number' => ['nullable', 'string', 'max:64'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:120'],
            'employee_code' => ['nullable', 'string', 'max:64'],
            'started_at' => ['nullable', 'date'],
        ]);

        try {
            $employee = CompanyEmployeeService::addEmployee($coordinator->company, $validated, $coordinator->user);
        } catch (BookingException $exception) {
            return back()->withInput()->withErrors(['email' => $exception->getMessage()]);
        }

        return redirect()->route('company.employees.index')
            ->with('status', "{$employee->displayName()} has been added to your active employee list.");
    }

    public function importCsv(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        try {
            $summary = CompanyEmployeeService::importCsv($coordinator->company, $request->file('csv_file'), $coordinator->user);
        } catch (BookingException $exception) {
            return back()->withErrors(['csv_file' => $exception->getMessage()]);
        }

        return redirect()->route('company.employees.index')
            ->with('status', "CSV import completed: {$summary['imported']} employee(s) added, {$summary['skipped']} skipped.")
            ->with('csv_import_errors', $summary['errors']);
    }

    public function show(Request $request, CompanyEmployee $employee): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        abort_unless((int) $employee->company_id === (int) $company->id, 403);

        $employee->load(['participant', 'removedBy', 'restoredBy']);

        // Strictly show ONLY trainings sponsored by THIS company
        $sponsoredRegistrations = RegistrationParticipant::query()
            ->where('participant_id', $employee->participant_id)
            ->whereHas('registration', fn ($q) => $q->where('company_id', $company->id)->where('sponsorship', 'company'))
            ->with(['registration.session.training', 'registration.session.venue', 'completionRecord', 'certificate'])
            ->latest('id')
            ->get();

        $certificates = CompanyCertificateAccessService::certificatesForEmployee($company, $employee);

        return view('company.employees.show', [
            'coordinator' => $coordinator,
            'company' => $company,
            'employee' => $employee,
            'sponsoredRegistrations' => $sponsoredRegistrations,
            'certificates' => $certificates,
        ]);
    }

    public function edit(Request $request, CompanyEmployee $employee): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        abort_unless((int) $employee->company_id === (int) $company->id, 403);

        if (! $employee->isActive()) {
            abort(403, 'Former employees cannot be edited from the active roster.');
        }

        $employee->load('participant');

        return view('company.employees.edit', [
            'coordinator' => $coordinator,
            'company' => $company,
            'employee' => $employee,
        ]);
    }

    public function update(Request $request, CompanyEmployee $employee): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        abort_unless((int) $employee->company_id === (int) $company->id, 403);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'id_number' => ['nullable', 'string', 'max:64'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:120'],
            'employee_code' => ['nullable', 'string', 'max:64'],
            'started_at' => ['nullable', 'date'],
        ]);

        try {
            $updated = CompanyEmployeeService::updateEmployee($employee, $company, $validated, $coordinator->user);
        } catch (BookingException $exception) {
            return back()->withInput()->withErrors(['full_name' => $exception->getMessage()]);
        }

        return redirect()->route('company.employees.index')
            ->with('status', "Updated employee details for {$updated->displayName()}.");
    }

    public function destroy(Request $request, CompanyEmployee $employee): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        abort_unless((int) $employee->company_id === (int) $company->id, 403);

        $validated = $request->validate([
            'removal_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $removed = CompanyEmployeeService::removeEmployee(
                employee: $employee,
                company: $company,
                actor: $coordinator->user,
                reason: $validated['removal_reason'] ?? null
            );
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('company.employees.index')
            ->with('status', "{$removed->displayName()} has been removed from your active employee list and moved to Former Employees. Historical training records and certificates remain safely preserved in MIROS Training Portal.");
    }

    public function restore(Request $request, CompanyEmployee $employee): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        abort_unless((int) $employee->company_id === (int) $company->id, 403);
        abort_unless($coordinator->role->canManageCoordinators(), 403, 'Only Primary Coordinators or authorized MIROS staff can restore a former employee.');

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        try {
            $restored = CompanyEmployeeService::restoreEmployee($employee, $coordinator->user, $validated['reason']);
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('company.employees.index')
            ->with('status', "{$restored->displayName()} has been restored to your active employee list.");
    }

    public function downloadCertificates(Request $request, CompanyEmployee $employee): StreamedResponse|BinaryFileResponse|RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        $company = $coordinator->company;

        abort_unless((int) $employee->company_id === (int) $company->id, 403);

        $throttleKey = 'company-cert-download:'.$coordinator->user_id;
        if (RateLimiter::tooManyAttempts($throttleKey, 20)) {
            return back()->with('error', 'Download rate limit reached. Please wait a moment and try again.');
        }
        RateLimiter::hit($throttleKey, 60);

        $certificates = CompanyCertificateAccessService::certificatesForEmployee($company, $employee, onlyValid: true);

        if ($certificates->isEmpty()) {
            return back()->with('error', 'No active authorized certificates are available to download for this employee.');
        }

        try {
            if ($certificates->count() === 1) {
                /** @var Certificate $single */
                $single = $certificates->first();

                return CompanyCertificateAccessService::downloadSingle($coordinator, $single);
            }

            return CompanyCertificateAccessService::downloadZip(
                coordinator: $coordinator,
                certificateIds: $certificates->pluck('id')->all(),
                archiveLabel: $employee->displayName().'-certificates'
            );
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
