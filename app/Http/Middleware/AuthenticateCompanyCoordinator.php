<?php

namespace App\Http\Middleware;

use App\Models\CompanyCoordinator;
use App\Models\TrainingSession;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateCompanyCoordinator
{
    public const MFA_SESSION_KEY = 'company_portal_mfa_verified_user_id';

    public const REVISION_SESSION_KEY = 'company_portal_access_revision';

    private const INTENDED_TRAINING_SESSION = 'company_portal_training_after_sign_in';

    public function handle(Request $request, Closure $next, string $mode = 'verified'): Response
    {
        if (! CompanyCoordinator::supportsCompanyPortalSchema()) {
            abort(503, 'Company Portal is pending database activation by MIROS IT.');
        }

        $guard = Auth::guard('company');
        $user = $guard->user();

        if (! $user instanceof User) {
            $this->rememberTrainingSession($request);

            return redirect()->route('company.login')
                ->with('error', 'Please sign in with your approved MIROS Company Portal account.');
        }

        $coordinator = $user->activeCompanyCoordinator();

        $revision = $coordinator?->accessRevision();
        if ($guard->viaRemember()) {
            $request->session()->put(self::REVISION_SESSION_KEY, $revision);
        }
        if (! $user->is_active || ! $coordinator instanceof CompanyCoordinator || $revision !== $request->session()->get(self::REVISION_SESSION_KEY)) {
            $guard->logout();
            $request->session()->forget(self::MFA_SESSION_KEY);
            $request->session()->regenerateToken();

            return redirect()->route('company.login')
                ->with('error', 'Your company coordinator access is no longer active or verified. Contact MIROS Training Secretariat for assistance.');
        }

        if ($mode === 'verified' && $coordinator->hasMfaEnabled() && $request->session()->get(self::MFA_SESSION_KEY) !== $user->id) {
            $this->rememberTrainingSession($request);

            return redirect()->route('company.mfa.challenge');
        }

        $request->attributes->set('company_coordinator', $coordinator);
        $request->attributes->set('company_tenant', $coordinator->company);

        return $next($request);
    }

    public static function redirectAfterSignIn(Request $request, CompanyCoordinator $coordinator): RedirectResponse
    {
        $sessionId = $request->session()->pull(self::INTENDED_TRAINING_SESSION);
        if ($sessionId && $coordinator->role->canRegisterTraining()) {
            return redirect()->route('company.trainings.register-session', $sessionId);
        }

        return redirect()->route('company.dashboard');
    }

    private function rememberTrainingSession(Request $request): void
    {
        if ($request->routeIs('company.trainings.register-session')) {
            $session = $request->route('session');
            $id = $session instanceof TrainingSession ? $session->getKey() : filter_var($session, FILTER_VALIDATE_INT);
            if ($id) {
                $request->session()->put(self::INTENDED_TRAINING_SESSION, $id);
            }
        }
    }
}
