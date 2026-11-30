<?php

namespace App\Http\Controllers\CompanyPortal;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\Registration;
use App\Services\CompanyCertificateAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class CompanyDashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        /** @var Company $company */
        $company = $coordinator->company;

        $activeEmployeesCount = $company->activeEmployees()->count();
        $formerEmployeesCount = $company->formerEmployees()->count();

        $upcomingRegistrations = Registration::query()
            ->where('company_id', $company->id)
            ->where('sponsorship', 'company')
            ->whereNotIn('status', [RegistrationStatus::Cancelled->value, RegistrationStatus::Rejected->value])
            ->whereHas('session', fn ($q) => $q->where('ends_at', '>=', now()))
            ->with(['session.training', 'session.venue'])
            ->orderByDesc('submitted_at')
            ->limit(5)
            ->get();

        $pendingApprovalsCount = Registration::query()
            ->where('company_id', $company->id)
            ->where('sponsorship', 'company')
            ->whereIn('status', [RegistrationStatus::Pending->value, RegistrationStatus::AwaitingApproval->value])
            ->count();

        $totalRegistrationsCount = Registration::query()
            ->where('company_id', $company->id)
            ->where('sponsorship', 'company')
            ->count();

        $validCertificatesCount = CompanyCertificateAccessService::authorizedCertificatesQuery($company)
            ->currentlyValid()
            ->count();

        $recentCertificates = CompanyCertificateAccessService::authorizedCertificatesQuery($company)
            ->with(['participant', 'training', 'session'])
            ->orderByDesc('issued_at')
            ->limit(5)
            ->get();

        return view('company.dashboard', [
            'coordinator' => $coordinator,
            'company' => $company,
            'activeEmployeesCount' => $activeEmployeesCount,
            'formerEmployeesCount' => $formerEmployeesCount,
            'pendingApprovalsCount' => $pendingApprovalsCount,
            'totalRegistrationsCount' => $totalRegistrationsCount,
            'validCertificatesCount' => $validCertificatesCount,
            'upcomingRegistrations' => $upcomingRegistrations,
            'recentCertificates' => $recentCertificates,
        ]);
    }
}
