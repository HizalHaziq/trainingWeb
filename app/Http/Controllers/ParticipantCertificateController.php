<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Participant;
use App\Services\CertificatePdfService;
use App\Services\RegistrationStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantCertificateController extends Controller
{
    /**
     * Show the participant's certificate portfolio / library.
     */
    public function index(Request $request): View
    {
        $verifiedEmail = null;

        if (auth()->check()) {
            $verifiedEmail = auth()->user()->email;
        } else {
            $verifiedEmail = $this->verifiedEmail($request);
        }

        $certificates = null;
        if ($verifiedEmail) {
            $certificates = Certificate::query()
                ->whereHas('participant', function ($q) use ($verifiedEmail) {
                    $q->where('email', $verifiedEmail);
                })
                ->orWhereHas('registrationParticipant.registration.user', function ($q) use ($verifiedEmail) {
                    $q->where('email', $verifiedEmail);
                })
                ->with([
                    'training.category',
                    'session.instructor',
                    'session.venue',
                    'participant',
                ])
                ->orderByDesc('issued_at')
                ->get();
        }

        return view('public.my-certificates', [
            'verifiedEmail' => $verifiedEmail,
            'certificates' => $certificates,
        ]);
    }

    /**
     * Request access link for certificate portfolio.
     */
    public function requestLookup(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $throttleKey = 'certificate_lookup:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->with('error', "Too many requests. Please wait {$seconds} seconds before trying again.");
        }

        RateLimiter::hit($throttleKey, 600);

        RegistrationStatusService::requestVerificationLink(
            email: $request->input('email'),
            ipAddress: $request->ip()
        );

        return back()->with('status_sent', 'If training certificates exist for this email address, an access link has been sent to your inbox.');
    }

    /**
     * Verify email via one-time token.
     */
    public function verifyEmail(Request $request): RedirectResponse
    {
        $token = $request->query()['token'] ?? null;

        if (! is_string($token) || $token === '' || strlen($token) > 64) {
            return redirect()->route('certificates.my')->with('error', 'The access link is invalid, expired, or has already been used.');
        }

        $verification = RegistrationStatusService::verifyToken($token);

        if (! $verification) {
            return redirect()->route('certificates.my')->with('error', 'The access link is invalid, expired, or has already been used.');
        }

        $request->session()->regenerate(true);
        $request->session()->put('verified_certificate_access', [
            'email' => $verification,
            'expires_at' => now()->addMinutes(30)->timestamp,
        ]);

        return redirect()->route('certificates.my')->with('success', 'Email verified successfully. Your certificates are displayed below.');
    }

    public function clearSession(Request $request): RedirectResponse
    {
        $request->session()->forget(['verified_certificate_access', 'verified_status_email']);
        $request->session()->regenerate(true);

        return redirect()->route('certificates.my');
    }

    private function verifiedEmail(Request $request): ?string
    {
        $grant = $request->session()->get('verified_certificate_access');
        if ($grant !== null && $grant['expires_at'] > now()->timestamp) {
            return $grant['email'];
        }

        return $request->session()->get('verified_status_email');
    }

    /**
     * Download the certificate PDF file by number.
     */
    public function download(Request $request, string $number): StreamedResponse
    {
        $certificate = Certificate::query()
            ->where('number', $number)
            ->firstOrFail();

        $email = $request->user()?->is_active && $request->user()?->email_verified_at
            ? $request->user()->email
            : $this->verifiedEmail($request);
        $certificate->loadMissing(['participant', 'registrationParticipant.registration.user']);
        $individual = auth('individual')->user();
        $ownsCertificate = $email !== null && in_array($email, [
            $certificate->participant?->email,
            $certificate->registrationParticipant?->registration?->user?->email,
        ], true);
        $ownsIndividualCertificate = $individual?->hasIndividualAccess()
            && $certificate->participant?->email === $individual->email
            && $certificate->registrationParticipant?->registration?->sponsorship === 'self';

        $hasExpiringSignature = $request->query('expires') !== null && $request->hasValidSignature();
        abort_unless($ownsCertificate || $ownsIndividualCertificate || $hasExpiringSignature || $request->user()?->can('certificates.view'), 404);

        return CertificatePdfService::download($certificate);
    }
}
