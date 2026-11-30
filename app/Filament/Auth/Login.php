<?php

namespace App\Filament\Auth;

use App\Services\StaffAccountService;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    #[Exposed]
    public function authenticate(): ?LoginResponse
    {
        $data = $this->form->getState();
        $accountKey = 'staff-login:account:'.hash('sha256', mb_strtolower(trim($data['email'])));
        $ipKey = 'staff-login:ip:'.hash('sha256', (string) request()->ip());

        foreach ([$accountKey => 5, $ipKey => 30] as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw ValidationException::withMessages([
                    'data.email' => 'Too many sign-in attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
                ]);
            }
        }

        RateLimiter::hit($accountKey, 60);
        RateLimiter::hit($ipKey, 60);
        $response = parent::authenticate();

        if ($response !== null) {
            RateLimiter::clear($accountKey);
            session()->put(StaffAccountService::SESSION_REVISION_KEY, StaffAccountService::accessRevision(Filament::auth()->user()));
        }

        return $response;
    }
}
