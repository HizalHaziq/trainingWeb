<?php

namespace App\Http\Controllers;

use App\Enums\StaffRole;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IndividualAccountController extends Controller
{
    public function signIn(): View
    {
        return view('public.individual-sign-in');
    }

    public function requestLink(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $email = Str::lower(trim($validated['email']));
        $user = User::firstWhere('email', $email);
        if (! $user || $user->hasIndividualAccess()) {
            $token = Str::random(64);
            $minutes = (int) config('training.verification_token_lifetime_minutes', 30);
            Cache::put($this->cacheKey($token), $email, now()->addMinutes($minutes));
            NotificationService::sendStatusVerification($email, route('individual.confirm', $token), $minutes, individual: true);
        }

        return back()->with('status', 'If this email can be used for an individual account, you’ll receive a sign-in link.');
    }

    public function confirm(#[\SensitiveParameter] string $token): View
    {
        return view('public.individual-sign-in', ['token' => $token]);
    }

    public function authenticate(Request $request, #[\SensitiveParameter] string $token): RedirectResponse
    {
        $key = $this->cacheKey($token);
        $email = Cache::lock($key.':consume', 10)->get(fn () => Cache::pull($key));

        if (! is_string($email)) {
            return redirect()->route('individual.sign-in')->with('status', 'This sign-in link has expired or was already used. Request another link.');
        }

        $user = DB::transaction(function () use ($email): ?User {
            $user = User::firstOrCreate(['email' => $email], ['name' => 'Training participant', 'password' => Str::random(64)]);
            if ($user->wasRecentlyCreated) {
                $user->assignRole(StaffRole::Participant);
            }
            if (! $user->hasIndividualAccess()) {
                return null;
            }
            if (! $user->email_verified_at) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            return $user;
        }, 5);

        if (! $user) {
            return redirect()->route('individual.sign-in')->with('status', 'This sign-in link is no longer available.');
        }

        $request->session()->regenerate(true);
        Auth::guard('individual')->login($user);

        return redirect()->route('individual.dashboard');
    }

    public function dashboard(): View|RedirectResponse
    {
        $user = Auth::guard('individual')->user();
        if (! $user?->hasIndividualAccess()) {
            return redirect()->route('individual.sign-in');
        }

        $bookings = $user->registrations()->where('sponsorship', 'self')
            ->with(['session.training', 'payments.receipt', 'registrationParticipants' => fn ($attendees) => $attendees
                ->whereHas('participant', fn ($participants) => $participants->where('email', $user->email))
                ->with(['attendance', 'certificate', 'evaluation'])])
            ->orderByDesc('submitted_at')->orderByDesc('id')->paginate(10);

        return view('public.individual-dashboard', compact('user', 'bookings'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::guard('individual')->user();
        abort_unless($user?->hasIndividualAccess(), 403);
        $user->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return back()->with('status', 'Profile saved.');
    }

    public function signOut(Request $request): RedirectResponse
    {
        Auth::guard('individual')->logoutCurrentDevice();
        $request->session()->regenerate(true);

        return redirect()->route('individual.sign-in');
    }

    private function cacheKey(#[\SensitiveParameter] string $token): string
    {
        return 'individual-sign-in:'.hash('sha256', $token);
    }
}
