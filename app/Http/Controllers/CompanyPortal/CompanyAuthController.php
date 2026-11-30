<?php

namespace App\Http\Controllers\CompanyPortal;

use App\Enums\CompanyCoordinatorStatus;
use App\Enums\CompanyVerificationStatus;
use App\Exceptions\BookingException;
use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateCompanyCoordinator;
use App\Models\AuditLog;
use App\Models\CompanyCoordinator;
use App\Models\User;
use App\Services\CompanyAccountService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;

class CompanyAuthController extends Controller
{
    private const MIN_PASSWORD_LENGTH = 12;

    private const MAX_PASSWORD_LENGTH = 128;

    private const BCRYPT_MAX_PASSWORD_BYTES = 72;

    public function showLogin(): View|RedirectResponse
    {
        $loginAvailable = CompanyCoordinator::supportsCompanyPortalSchema();
        if ($loginAvailable && Auth::guard('company')->check() && Auth::guard('company')->user()?->activeCompanyCoordinator()) {
            return redirect()->route('company.dashboard');
        }

        return view('company.auth.login', compact('loginAvailable'));
    }

    public function login(Request $request): RedirectResponse
    {
        if (! CompanyCoordinator::supportsCompanyPortalSchema()) {
            return back()->with('error', 'Company Portal is pending database activation by MIROS IT.');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:'.self::MAX_PASSWORD_LENGTH],
        ]);

        $email = strtolower(trim($credentials['email']));
        $throttleKey = 'company-login:'.$request->ip().'|'.$email;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Too many login attempts. Please wait {$seconds} seconds before trying again."]);
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'The provided email address or password is incorrect.']);
        }

        $coordinator = CompanyCoordinator::query()
            ->with('company')
            ->where('user_id', $user->id)
            ->orderByDesc('is_primary')
            ->latest('id')
            ->first();

        if (! $coordinator) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'No Company Portal account is associated with these credentials.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'This user account is inactive. Please contact MIROS Training Secretariat.']);
        }

        if ($coordinator->status === CompanyCoordinatorStatus::PendingApproval
            || $coordinator->company->resolvedVerificationStatus() === CompanyVerificationStatus::PendingVerification) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your company account application is currently Pending Approval by MIROS staff. You will be able to sign in once verification is complete.']);
        }

        if ($coordinator->status === CompanyCoordinatorStatus::Rejected
            || $coordinator->company->resolvedVerificationStatus() === CompanyVerificationStatus::Rejected) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your company account application was not approved. Please contact MIROS Training Secretariat for assistance.']);
        }

        if ($coordinator->status === CompanyCoordinatorStatus::Suspended
            || $coordinator->company->resolvedVerificationStatus() === CompanyVerificationStatus::Inactive
            || $coordinator->company->resolvedVerificationStatus() === CompanyVerificationStatus::NeedsCorrection) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Your company account access is currently restricted or requires correction. Please contact MIROS Training Secretariat.']);
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('company')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->forget(AuthenticateCompanyCoordinator::MFA_SESSION_KEY);

        $request->session()->put(AuthenticateCompanyCoordinator::REVISION_SESSION_KEY, $coordinator->accessRevision());

        $coordinator->updateQuietly(['last_login_at' => now()]);

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'company_account.logged_in',
            'subject_type' => CompanyCoordinator::class,
            'subject_id' => $coordinator->id,
            'metadata' => [
                'company_id' => $coordinator->company_id,
                'mfa_required' => $coordinator->hasMfaEnabled(),
            ],
        ]);

        if ($coordinator->hasMfaEnabled()) {
            return redirect()->route('company.mfa.challenge');
        }

        return AuthenticateCompanyCoordinator::redirectAfterSignIn($request, $coordinator);
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::guard('company')->check() && Auth::guard('company')->user()?->activeCompanyCoordinator()) {
            return redirect()->route('company.dashboard');
        }

        return view('company.auth.register', $this->registrationViewData());
    }

    public function register(Request $request): RedirectResponse|Response
    {
        if (! CompanyCoordinator::supportsCompanyPortalSchema()) {
            return response()->view('company.auth.register', $this->registrationViewData(), 503);
        }

        $throttleKey = 'company-register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['registration' => "Too many registration attempts. Please wait {$seconds} seconds before trying again."]);
        }
        RateLimiter::hit($throttleKey, 600);

        $usesBcrypt = config('hashing.driver') === 'bcrypt';

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'min:2', 'max:255'],
            'registration_number' => [
                'nullable',
                'string',
                'max:100',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $trimmed = trim($value);
                    $alphanumeric = preg_replace('/[^A-Za-z0-9]/', '', $trimmed) ?? '';

                    if (preg_match('/^[A-Za-z0-9\s\-\(\)\/\.]+$/', $trimmed) !== 1 || strlen($alphanumeric) < 4) {
                        $fail('Enter a valid business registration number.');
                    }
                },
            ],
            'company_email' => ['required', 'email', 'max:255'],
            'company_phone' => [
                'required',
                'string',
                'max:32',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $trimmed = is_string($value) ? trim($value) : '';
                    $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

                    if (preg_match('/^\+?[0-9\s\-()]{7,32}$/', $trimmed) !== 1 || strlen($digits) < 7) {
                        $fail('Enter a valid company contact number (for example, +60 3-8924 1200).');
                    }
                },
            ],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'representative_name' => ['required', 'string', 'min:2', 'max:255'],
            'representative_position' => ['required', 'string', 'min:2', 'max:150'],
            'login_email' => ['required', 'email', 'max:255'],
            'password' => [
                'bail',
                'required',
                'string',
                'max:'.self::MAX_PASSWORD_LENGTH,
                function (string $attribute, #[\SensitiveParameter] string $value, Closure $fail) use ($usesBcrypt): void {
                    if ($usesBcrypt && (strlen($value) > self::BCRYPT_MAX_PASSWORD_BYTES || str_contains($value, "\0"))) {
                        $fail('Use a password of at most '.self::BCRYPT_MAX_PASSWORD_BYTES.' bytes without null characters. Multibyte characters count as more than one byte.');
                    }
                },
                Password::defaults(),
            ],
            'password_confirmation' => ['bail', 'required', 'string', 'max:'.self::MAX_PASSWORD_LENGTH, 'same:password'],
            'acknowledge_possible_duplicate' => ['nullable', 'boolean'],
        ], [
            'company_name.required' => 'Please enter the registered company name.',
            'company_name.min' => 'Registered company name must be at least 2 characters.',
            'company_email.required' => 'Please enter the company contact email.',
            'company_email.email' => 'Please check the company contact email.',
            'company_phone.required' => 'Please enter the company contact number.',
            'representative_name.required' => 'Please enter the representative full name.',
            'representative_position.required' => 'Please enter the representative position or job title.',
            'login_email.required' => 'Please enter a login email address.',
            'login_email.email' => 'Please enter a valid login email address.',
            'password.required' => 'Please create a login password.',
            'password_confirmation.required' => 'Please confirm your password.',
            'password_confirmation.same' => 'The passwords do not match.',
        ]);

        try {
            $result = CompanyAccountService::registerCompanyAccount(Arr::except($validated, 'password_confirmation'));
        } catch (BookingException $exception) {
            return back()
                ->withInput(Arr::except($validated, ['password', 'password_confirmation']))
                ->withErrors([$exception->field ?? 'registration' => $exception->getMessage()]);
        }

        return redirect()->route('company.register.pending')
            ->with('registered_company_name', $result['company']->name);
    }

    public function showPendingApproval(Request $request): View|RedirectResponse
    {
        return $request->session()->has('registered_company_name')
            ? view('company.auth.pending')
            : redirect()->route('company.register');
    }

    public function showRecovery(): View
    {
        return view('company.auth.recovery', [
            'recoveryAvailable' => CompanyCoordinator::supportsCompanyPortalSchema(),
        ]);
    }

    public function submitRecovery(Request $request): RedirectResponse
    {
        if (! CompanyCoordinator::supportsCompanyPortalSchema()) {
            return back()->withErrors(['identifier' => 'Company account recovery is temporarily unavailable. Please contact MIROS Training Secretariat for assistance.']);
        }

        $throttleKey = 'company-recovery:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors(['identifier' => "Too many recovery requests. Please wait {$seconds} seconds."]);
        }

        $validated = $request->validate([
            'identifier' => ['required', 'email', 'max:255'],
            'company_name' => ['required', 'string', 'min:2', 'max:255'],
            'requester_name' => ['required', 'string', 'min:2', 'max:255'],
            'contact_phone' => ['required', 'string', 'min:7', 'max:32'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        RateLimiter::hit($throttleKey, 600);
        CompanyAccountService::submitRecoveryRequest($validated);

        return back()->with('recovery_submitted', 'Your staff-assisted account recovery request has been logged. An authorized MIROS officer will verify your identity through your registered corporate channel before resetting access.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('company')->logout();
        $request->session()->forget(AuthenticateCompanyCoordinator::MFA_SESSION_KEY);
        $request->session()->regenerate(true);

        return redirect()->route('company.login')
            ->with('status', 'You have been signed out of the Company Portal.');
    }

    /**
     * @return array{registrationAvailable: bool, minPasswordLength: int, maxPasswordLength: int, bcryptMaxPasswordBytes: ?int}
     */
    private function registrationViewData(): array
    {
        return [
            'registrationAvailable' => CompanyCoordinator::supportsCompanyPortalSchema(),
            'minPasswordLength' => self::MIN_PASSWORD_LENGTH,
            'maxPasswordLength' => self::MAX_PASSWORD_LENGTH,
            'bcryptMaxPasswordBytes' => config('hashing.driver') === 'bcrypt' ? self::BCRYPT_MAX_PASSWORD_BYTES : null,
        ];
    }
}
