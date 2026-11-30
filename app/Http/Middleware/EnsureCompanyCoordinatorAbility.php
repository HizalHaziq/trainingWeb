<?php

namespace App\Http\Middleware;

use App\Models\CompanyCoordinator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyCoordinatorAbility
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        /** @var CompanyCoordinator|null $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        if (! $coordinator instanceof CompanyCoordinator) {
            abort(403, 'Company coordinator context is required.');
        }

        $allowed = match ($ability) {
            'manage_employees' => $coordinator->role->canManageEmployees(),
            'register_training' => $coordinator->role->canRegisterTraining(),
            'download_certificates' => $coordinator->role->canDownloadCertificates(),
            'manage_coordinators' => $coordinator->role->canManageCoordinators(),
            'edit_profile' => $coordinator->role->canEditCompanyProfile(),
            default => false,
        };

        if (! $allowed) {
            abort(403, 'Your company coordinator role does not have permission for this action.');
        }

        return $next($request);
    }
}
