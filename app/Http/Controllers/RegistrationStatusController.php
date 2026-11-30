<?php

namespace App\Http\Controllers;

use App\Services\RegistrationAccessService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class RegistrationStatusController extends Controller
{
    public function show(): Response
    {
        return response()->view('public.registration-status', [
            'trackingAvailable' => RegistrationAccessService::isAvailable(),
        ]);
    }

    public function unlock(Request $request): RedirectResponse|Response
    {
        $reference = $request->request->all()['reference'] ?? null;
        $reference = is_string($reference) ? strtoupper(trim($reference)) : null;
        $code = $request->request->all()['access_code'] ?? null;
        $request->request->remove('access_code');

        $ipKey = 'registration-tracking:ip:'.hash('sha256', (string) $request->ip());
        if (! $this->allowAttempt($ipKey, 8)) {
            return $this->throttled($ipKey);
        }

        $validation = Validator::make(
            ['reference' => $reference, 'access_code' => is_string($code) ? trim($code) : null],
            [
                'reference' => ['bail', 'required', 'regex:'.RegistrationAccessService::REFERENCE_PATTERN],
                'access_code' => ['bail', 'required', 'regex:/\A(?:[0-9a-f]{8}(?:-[0-9a-f]{8}){5}|[0-9a-f]{48})\z/i'],
            ],
            [
                'reference.required' => 'Enter your registration reference.',
                'reference.regex' => 'Enter the full registration reference beginning with REG-.',
                'access_code.required' => 'Enter your private access code.',
                'access_code.regex' => 'Enter the full private access code from your confirmation.',
            ],
        );

        if ($validation->fails()) {
            return redirect()->route('registration.status')
                ->withErrors($validation->errors())
                ->withInput($validation->errors()->has('reference') ? [] : ['reference' => $reference]);
        }

        $referenceKey = 'registration-tracking:reference:'.hash('sha256', $reference);
        if (! $this->allowAttempt($referenceKey, 12)) {
            return $this->throttled($referenceKey);
        }

        if (! RegistrationAccessService::isAvailable()) {
            return response()->view('public.registration-status', ['trackingAvailable' => false], 503);
        }

        $credential = RegistrationAccessService::verify($reference, $validation->validated()['access_code']);
        if (! $credential) {
            return redirect()->route('registration.status')
                ->withInput(['reference' => $reference])
                ->with('error', 'We could not verify those access details. Check both entries or contact MIROS for help.');
        }

        $request->session()->regenerate(true);
        $request->session()->put(RegistrationAccessService::SESSION_KEY, [
            'credential_id' => $credential->id,
            'revision' => $credential->revision,
            'expires_at' => now()->addMinutes(15)->timestamp,
        ]);

        return redirect()->route('registration.status.result');
    }

    public function result(Request $request): RedirectResponse|Response
    {
        $grant = $request->session()->get(RegistrationAccessService::SESSION_KEY);
        $registration = $grant !== null && $grant['expires_at'] > now()->timestamp && RegistrationAccessService::isAvailable()
            ? RegistrationAccessService::registrationForSession($grant['credential_id'], $grant['revision'])
            : null;

        if (! $registration) {
            $request->session()->forget(RegistrationAccessService::SESSION_KEY);

            return redirect()->route('registration.status')
                ->with('error', 'Enter your access details to view your registration.');
        }

        return response()->view('public.registration-tracking-result', compact('registration'));
    }

    public function clearSession(Request $request): RedirectResponse
    {
        $request->session()->forget(RegistrationAccessService::SESSION_KEY);
        $request->session()->regenerate(true);

        return redirect()->route('registration.status');
    }

    private function allowAttempt(string $key, int $limit): bool
    {
        try {
            return Cache::store(config('cache.limiter'))->lock($key.':lock', 5)->block(2, function () use ($key, $limit): bool {
                if (RateLimiter::tooManyAttempts($key, $limit)) {
                    return false;
                }

                RateLimiter::hit($key, 600);

                return true;
            });
        } catch (LockTimeoutException) {
            return false;
        }
    }

    private function throttled(string $key): Response
    {
        return response()->view('public.registration-status', [
            'trackingAvailable' => RegistrationAccessService::isAvailable(),
            'trackingError' => 'Too many attempts. Wait a few minutes and try again.',
        ], 429)->header('Retry-After', (string) max(1, RateLimiter::availableIn($key)));
    }
}
