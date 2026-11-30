<?php

namespace App\Services;

use App\Models\Registration;
use App\Models\RegistrationVerificationToken;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class RegistrationStatusService
{
    public static function requestVerificationLink(string $email, ?string $ipAddress = null): void
    {
        $normalizedEmail = strtolower(trim($email));

        // Check if any registration exists for this email (company billing_email matches only verified organizations)
        $hasRegistrations = Registration::whereHas('user', fn ($q) => $q->where('email', $normalizedEmail))
            ->orWhereHas('registrationParticipants.participant', fn ($q) => $q->where('email', $normalizedEmail))
            ->orWhereHas('company', fn ($q) => $q->verified()->where('billing_email', $normalizedEmail))
            ->exists();

        if (! $hasRegistrations) {
            // Always return without error to resist email enumeration
            return;
        }

        $token = Str::random(64);
        $lifetime = config('training.verification_token_lifetime_minutes', 30);
        $expiresAt = now()->addMinutes($lifetime);

        RegistrationVerificationToken::create([
            'email' => $normalizedEmail,
            'token' => $token,
            'expires_at' => $expiresAt,
            'ip_address' => $ipAddress,
        ]);

        $verificationUrl = URL::route('certificates.my.verify', ['token' => $token]);

        NotificationService::sendStatusVerification($normalizedEmail, $verificationUrl, $lifetime);
    }

    public static function verifyToken(#[\SensitiveParameter] string $token): ?string
    {
        /** @var ?RegistrationVerificationToken $record */
        $record = RegistrationVerificationToken::where('token', $token)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $record || ! hash_equals($record->token, $token)) {
            return null;
        }

        $usedAt = now();
        $consumed = RegistrationVerificationToken::whereKey($record->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', $usedAt)
            ->update(['used_at' => $usedAt]);

        return $consumed === 1 ? $record->email : null;
    }
}
