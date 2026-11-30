<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Registration;
use App\Models\RegistrationAccessCredential;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RegistrationAccessService
{
    public const SESSION_KEY = 'individual_registration_tracking';

    public const REFERENCE_PATTERN = '/\AREG-[0-7][0-9A-HJKMNP-TV-Z]{25}\z/';

    public static function isAvailable(): bool
    {
        return Schema::hasTable('registration_access_credentials');
    }

    public static function isIndividual(Registration $registration): bool
    {
        return $registration->sponsorship === 'self'
            && $registration->company_id === null
            && (int) $registration->seat_count === 1
            && preg_match(self::REFERENCE_PATTERN, strtoupper($registration->reference)) === 1;
    }

    public static function issueForNewBooking(Registration $registration): ?string
    {
        return DB::transaction(function () use ($registration): ?string {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            if (! self::isIndividual($locked) || $locked->accessCredential()->exists()) {
                return null;
            }

            return self::issue($locked);
        }, 3);
    }

    public static function manage(
        Registration $registration,
        User $staff,
        ?string $expectedRevision,
        string $caseReference,
        bool $revoke,
    ): ?string {
        return DB::transaction(function () use ($registration, $staff, $expectedRevision, $caseReference, $revoke): ?string {
            $locked = Registration::query()->lockForUpdate()->findOrFail($registration->id);
            Gate::forUser($staff)->authorize('manageTrackingAccess', $locked);

            $credential = $locked->accessCredential;
            abort_if($credential?->revision !== $expectedRevision, 409, 'The access code changed. Return to the registration and try again.');

            if (! $revoke) {
                return self::issue($locked, $staff, $caseReference);
            }

            abort_if(! $credential || $credential->revoked_at, 409, 'There is no active code to revoke.');
            $credential->update(['revoked_at' => now()]);
            self::audit($locked, 'revoked', $staff, $caseReference);

            return null;
        }, 3);
    }

    public static function verify(string $reference, #[\SensitiveParameter] string $code): ?RegistrationAccessCredential
    {
        $credential = RegistrationAccessCredential::query()
            ->select('registration_access_credentials.*')
            ->join('registrations', 'registrations.id', '=', 'registration_access_credentials.registration_id')
            ->where('registrations.reference', $reference)
            ->where('registrations.sponsorship', 'self')
            ->whereNull('registrations.company_id')
            ->where('registrations.seat_count', 1)
            ->whereNull('registration_access_credentials.revoked_at')
            ->where('registration_access_credentials.expires_at', '>', now())
            ->first();

        $candidate = self::verifier((int) ($credential?->registration_id ?? 0), $code);
        $matches = hash_equals($credential?->verifier ?? str_repeat('0', 64), $candidate);

        return $matches ? $credential : null;
    }

    public static function registrationForSession(int $credentialId, string $revision): ?Registration
    {
        $credential = RegistrationAccessCredential::query()
            ->whereKey($credentialId)
            ->where('revision', $revision)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->whereHas('registration', fn (Builder $query) => $query
                ->where('sponsorship', 'self')
                ->whereNull('company_id')
                ->where('seat_count', 1))
            ->with(
                'registration.session.training',
                'registration.session.venue',
                'registration.latestPayment',
                'registration.registrationParticipants.certificate',
            )
            ->first();

        $registration = $credential?->registration;

        return $registration && self::isIndividual($registration) ? $registration : null;
    }

    private static function issue(Registration $registration, ?User $staff = null, ?string $caseReference = null): string
    {
        $code = implode('-', str_split(strtoupper(bin2hex(random_bytes(24))), 8));
        $replacing = $registration->accessCredential()->exists();

        $registration->accessCredential()->updateOrCreate([], [
            'revision' => (string) Str::uuid(),
            'verifier' => self::verifier($registration->id, $code),
            'expires_at' => now()->addYear(),
            'revoked_at' => null,
        ]);

        self::audit($registration, $replacing ? 'replaced' : 'issued', $staff, $caseReference);

        return $code;
    }

    private static function verifier(int $registrationId, #[\SensitiveParameter] string $code): string
    {
        $normalized = strtoupper(str_replace('-', '', $code));

        return hash_hmac('sha256', "miros.registration-tracking.v1:{$registrationId}:{$normalized}", config('app.key'));
    }

    private static function audit(Registration $registration, string $action, ?User $staff, ?string $caseReference): void
    {
        AuditLog::create([
            'user_id' => $staff?->id,
            'event' => 'registration.tracking_access_'.$action,
            'subject_type' => Registration::class,
            'subject_id' => $registration->id,
            'metadata' => $staff ? ['source' => 'verified_recovery', 'case_reference' => $caseReference] : ['source' => 'booking_confirmation'],
        ]);
    }
}
