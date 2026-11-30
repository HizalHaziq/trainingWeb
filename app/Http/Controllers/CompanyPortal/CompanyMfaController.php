<?php

namespace App\Http\Controllers\CompanyPortal;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateCompanyCoordinator;
use App\Models\AuditLog;
use App\Models\CompanyCoordinator;
use App\Services\TotpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class CompanyMfaController extends Controller
{
    private const SETUP_SECRET_KEY = 'company_portal_mfa_pending_secret';

    public function showChallenge(Request $request): View|RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        if (! $coordinator->hasMfaEnabled() || $request->session()->get(AuthenticateCompanyCoordinator::MFA_SESSION_KEY) === $coordinator->user_id) {
            return AuthenticateCompanyCoordinator::redirectAfterSignIn($request, $coordinator);
        }

        return view('company.auth.mfa-challenge', [
            'coordinator' => $coordinator,
            'company' => $coordinator->company,
        ]);
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $throttleKey = 'company-mfa:'.$request->ip().'|'.$coordinator->user_id;
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['code' => "Too many verification attempts. Wait {$seconds} seconds."]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $input = strtoupper(trim($validated['code']));
        $verified = false;
        $usedRecoveryCode = false;

        if ($coordinator->mfa_secret && TotpService::verifyCode($coordinator->mfa_secret, $input)) {
            $verified = true;
        } else {
            $storedCodes = is_array($coordinator->mfa_recovery_codes) ? $coordinator->mfa_recovery_codes : [];
            $remaining = [];
            foreach ($storedCodes as $hashed) {
                if (! $usedRecoveryCode && is_string($hashed) && Hash::check($input, $hashed)) {
                    $verified = true;
                    $usedRecoveryCode = true;

                    continue;
                }
                $remaining[] = $hashed;
            }

            if ($usedRecoveryCode) {
                $coordinator->update(['mfa_recovery_codes' => $remaining]);
            }
        }

        if (! $verified) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors(['code' => 'Invalid authenticator code or recovery code.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->put(AuthenticateCompanyCoordinator::MFA_SESSION_KEY, $coordinator->user_id);
        $request->session()->regenerate();

        AuditLog::create([
            'user_id' => $coordinator->user_id,
            'event' => $usedRecoveryCode ? 'company_account.mfa_recovery_code_used' : 'company_account.mfa_verified',
            'subject_type' => CompanyCoordinator::class,
            'subject_id' => $coordinator->id,
            'metadata' => ['company_id' => $coordinator->company_id],
        ]);

        return AuthenticateCompanyCoordinator::redirectAfterSignIn($request, $coordinator);
    }

    public function beginSetup(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        if ($coordinator->hasMfaEnabled()) {
            return redirect()->route('company.settings')->with('status', 'Multi-factor authentication is already enabled.');
        }

        $secret = TotpService::generateSecret();
        $request->session()->put(self::SETUP_SECRET_KEY, $secret);

        return redirect()->route('company.settings')->with('mfa_setup_started', true);
    }

    public function confirmSetup(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $secret = (string) $request->session()->get(self::SETUP_SECRET_KEY, '');
        if ($secret === '') {
            return redirect()->route('company.settings')->withErrors(['mfa_code' => 'Start MFA setup again to generate a new secret.']);
        }

        $validated = $request->validate([
            'mfa_code' => ['required', 'string', 'max:12'],
        ]);

        if (! TotpService::verifyCode($secret, $validated['mfa_code'])) {
            return redirect()->route('company.settings')->withErrors(['mfa_code' => 'The 6-digit code did not match your authenticator app. Please try again.']);
        }

        $plainCodes = TotpService::generateRecoveryCodes(8);
        $hashedCodes = array_map(fn (string $code): string => Hash::make($code), $plainCodes);

        $coordinator->update([
            'mfa_enabled' => true,
            'mfa_secret' => $secret,
            'mfa_recovery_codes' => $hashedCodes,
            'mfa_confirmed_at' => now(),
        ]);

        $request->session()->forget(self::SETUP_SECRET_KEY);
        $request->session()->put(AuthenticateCompanyCoordinator::MFA_SESSION_KEY, $coordinator->user_id);

        AuditLog::create([
            'user_id' => $coordinator->user_id,
            'event' => 'company_account.mfa_enabled',
            'subject_type' => CompanyCoordinator::class,
            'subject_id' => $coordinator->id,
            'metadata' => ['company_id' => $coordinator->company_id],
        ]);

        return redirect()->route('company.settings')
            ->with('status', 'Multi-factor authentication is now active on your coordinator account.')
            ->with('new_mfa_recovery_codes', $plainCodes);
    }

    public function disableMfa(Request $request): RedirectResponse
    {
        /** @var CompanyCoordinator $coordinator */
        $coordinator = $request->attributes->get('company_coordinator');

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['current_password'], $coordinator->user->password)) {
            return redirect()->route('company.settings')->withErrors(['current_password' => 'Your current password is incorrect.']);
        }

        $coordinator->update([
            'mfa_enabled' => false,
            'mfa_secret' => null,
            'mfa_recovery_codes' => null,
            'mfa_confirmed_at' => null,
        ]);

        $request->session()->forget(AuthenticateCompanyCoordinator::MFA_SESSION_KEY);

        AuditLog::create([
            'user_id' => $coordinator->user_id,
            'event' => 'company_account.mfa_disabled',
            'subject_type' => CompanyCoordinator::class,
            'subject_id' => $coordinator->id,
            'metadata' => ['company_id' => $coordinator->company_id],
        ]);

        return redirect()->route('company.settings')->with('status', 'Multi-factor authentication has been turned off.');
    }
}
