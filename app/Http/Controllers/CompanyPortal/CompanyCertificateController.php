<?php

namespace App\Http\Controllers\CompanyPortal;

use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\CompanyEmployee;
use App\Services\CompanyCertificateAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyCertificateController extends Controller
{
    public function index(Request $request): View
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');
        /** @var Company $company */
        $company = $coordinator->company;

        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $rosterFilter = trim((string) $request->query('roster', 'all'));

        $activeParticipantIds = CompanyEmployee::query()
            ->forCompany($company->id)
            ->active()
            ->pluck('participant_id')
            ->all();

        $formerParticipantIds = CompanyEmployee::query()
            ->forCompany($company->id)
            ->former()
            ->pluck('participant_id')
            ->all();

        $certificates = CompanyCertificateAccessService::authorizedCertificatesQuery($company)
            ->when($search !== '', function ($q) use ($search): void {
                $escaped = addcslashes($search, '%_\\');
                $q->where(function ($sub) use ($escaped): void {
                    $sub->where('number', 'like', "%{$escaped}%")
                        ->orWhere('snapshot->participant_name', 'like', "%{$escaped}%")
                        ->orWhereHas('training', fn ($tq) => $tq->where('title', 'like', "%{$escaped}%"));
                });
            })
            ->when($status === 'valid', fn ($q) => $q->currentlyValid())
            ->when($status === 'expired', fn ($q) => $q->whereNull('revoked_at')->where('status', '!=', 'revoked')
                ->where(fn ($expired) => $expired->where('status', 'expired')->orWhere('expires_at', '<', now())))
            ->when($status === 'revoked', fn ($q) => $q->where(fn ($revoked) => $revoked->where('status', 'revoked')->orWhereNotNull('revoked_at')))
            ->when($rosterFilter === 'active', fn ($q) => $q->whereIn('participant_id', $activeParticipantIds === [] ? [0] : $activeParticipantIds))
            ->when($rosterFilter === 'former', fn ($q) => $q->whereIn('participant_id', $formerParticipantIds === [] ? [0] : $formerParticipantIds))
            ->with(['participant', 'training', 'session', 'registrationParticipant.registration'])
            ->orderByDesc('issued_at')
            ->paginate(20)
            ->withQueryString();

        $allValidIds = CompanyCertificateAccessService::authorizedCertificatesQuery($company)
            ->currentlyValid()
            ->pluck('id')
            ->all();

        return view('company.certificates.index', [
            'coordinator' => $coordinator,
            'company' => $company,
            'certificates' => $certificates,
            'activeParticipantIds' => $activeParticipantIds,
            'formerParticipantIds' => $formerParticipantIds,
            'allValidIds' => $allValidIds,
            'search' => $search,
            'selectedStatus' => $status,
            'rosterFilter' => $rosterFilter,
            'downloadsMode' => $request->routeIs('company.certificates.downloads'),
        ]);
    }

    public function download(Request $request, Certificate $certificate): StreamedResponse|RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $throttleKey = 'company-cert-single:'.$coordinator->user_id;
        if (RateLimiter::tooManyAttempts($throttleKey, 30)) {
            return back()->with('error', 'Too many certificate downloads. Please wait one minute before trying again.');
        }
        RateLimiter::hit($throttleKey, 60);

        try {
            return CompanyCertificateAccessService::downloadSingle($coordinator, $certificate);
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    public function downloadZip(Request $request): BinaryFileResponse|RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $throttleKey = 'company-cert-zip:'.$coordinator->user_id;
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            return back()->with('error', 'Too many bulk ZIP downloads. Please wait one minute before trying again.');
        }
        RateLimiter::hit($throttleKey, 60);

        $validated = $request->validate([
            'certificate_ids' => ['required', 'array', 'min:1', 'max:100'],
            'certificate_ids.*' => ['integer'],
        ]);

        try {
            return CompanyCertificateAccessService::downloadZip(
                coordinator: $coordinator,
                certificateIds: $validated['certificate_ids'],
                archiveLabel: 'employee-certificates'
            );
        } catch (BookingException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
