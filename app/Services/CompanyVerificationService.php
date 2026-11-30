<?php

namespace App\Services;

use App\Enums\CompanyVerificationStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompanyVerificationService
{
    public static function verify(Company $company, User $staff, ?string $notes = null): Company
    {
        return DB::transaction(function () use ($company, $staff, $notes): Company {
            $locked = Company::lockForUpdate()->findOrFail($company->id);
            $previousStatus = $locked->resolvedVerificationStatus()->value;

            $locked->update([
                'verification_status' => CompanyVerificationStatus::Verified,
                'verified_at' => now(),
                'verified_by' => $staff->id,
                'rejection_reason' => null,
                'correction_notes' => null,
                'duplicate_review_flag' => false,
                'duplicate_review_notes' => filled($notes)
                    ? trim((string) $notes)
                    : $locked->duplicate_review_notes,
            ]);

            if (Registration::supportsCompanySnapshotSchema($locked->getConnectionName())) {
                $registrations = Registration::query()
                    ->where('company_id', $locked->id)
                    ->whereIn('status', [RegistrationStatus::AwaitingApproval, RegistrationStatus::Pending])
                    ->get();

                foreach ($registrations as $registration) {
                    $registration->update([
                        'company_snapshot' => $locked->toRegistrationSnapshot(),
                    ]);
                }
            }

            AuditLog::create([
                'user_id' => $staff->id,
                'event' => 'company.verified',
                'subject_type' => Company::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_name' => $locked->name,
                    'registration_number' => $locked->registration_number,
                    'previous_status' => $previousStatus,
                    'new_status' => CompanyVerificationStatus::Verified->value,
                    'notes' => $notes,
                ],
            ]);

            return $locked->fresh();
        });
    }

    public static function requestCorrections(Company $company, User $staff, string $notes): Company
    {
        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            throw new BookingException('Correction notes are required when requesting organization corrections.');
        }

        return DB::transaction(function () use ($company, $staff, $cleanNotes): Company {
            $locked = Company::lockForUpdate()->findOrFail($company->id);
            $previousStatus = $locked->resolvedVerificationStatus()->value;

            $locked->update([
                'verification_status' => CompanyVerificationStatus::NeedsCorrection,
                'correction_notes' => $cleanNotes,
            ]);

            AuditLog::create([
                'user_id' => $staff->id,
                'event' => 'company.corrections_requested',
                'subject_type' => Company::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_name' => $locked->name,
                    'previous_status' => $previousStatus,
                    'new_status' => CompanyVerificationStatus::NeedsCorrection->value,
                    'correction_notes' => $cleanNotes,
                ],
            ]);

            return $locked->fresh();
        });
    }

    public static function reject(Company $company, User $staff, string $reason): Company
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new BookingException('A rejection reason is required when rejecting an organization submission.');
        }

        return DB::transaction(function () use ($company, $staff, $cleanReason): Company {
            $locked = Company::lockForUpdate()->findOrFail($company->id);
            $previousStatus = $locked->resolvedVerificationStatus()->value;

            $locked->update([
                'verification_status' => CompanyVerificationStatus::Rejected,
                'rejection_reason' => $cleanReason,
                'verified_at' => null,
                'verified_by' => null,
            ]);

            $linkedRegistrations = Registration::query()
                ->where('company_id', $locked->id)
                ->get();

            foreach ($linkedRegistrations as $registration) {
                $existingNotes = trim((string) $registration->admin_notes);
                $noteLine = '[Organization Review '.now()->format('Y-m-d H:i')."]: Sponsoring company submission ({$locked->name}) was rejected: {$cleanReason}";
                $registration->update([
                    'admin_notes' => $existingNotes !== '' ? $existingNotes."\n".$noteLine : $noteLine,
                ]);

                RegistrationStatusHistory::create([
                    'registration_id' => $registration->id,
                    'from_status' => $registration->status->value,
                    'to_status' => $registration->status->value,
                    'changed_by' => $staff->id,
                    'reason' => "Sponsoring company submission rejected: {$cleanReason}. Registration preserved for staff review.",
                ]);
            }

            AuditLog::create([
                'user_id' => $staff->id,
                'event' => 'company.rejected',
                'subject_type' => Company::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_name' => $locked->name,
                    'previous_status' => $previousStatus,
                    'new_status' => CompanyVerificationStatus::Rejected->value,
                    'reason' => $cleanReason,
                    'preserved_registrations_count' => $linkedRegistrations->count(),
                ],
            ]);

            return $locked->fresh();
        });
    }

    public static function deactivate(Company $company, User $staff, string $reason): Company
    {
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new BookingException('A reason is required when marking an organization inactive.');
        }

        return DB::transaction(function () use ($company, $staff, $cleanReason): Company {
            $locked = Company::lockForUpdate()->findOrFail($company->id);
            $previousStatus = $locked->resolvedVerificationStatus()->value;

            $locked->update([
                'verification_status' => CompanyVerificationStatus::Inactive,
                'duplicate_review_notes' => $cleanReason,
            ]);

            AuditLog::create([
                'user_id' => $staff->id,
                'event' => 'company.deactivated',
                'subject_type' => Company::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_name' => $locked->name,
                    'previous_status' => $previousStatus,
                    'new_status' => CompanyVerificationStatus::Inactive->value,
                    'reason' => $cleanReason,
                ],
            ]);

            return $locked->fresh();
        });
    }

    public static function resolveDuplicate(
        Company $duplicateProposal,
        Company $targetVerifiedCompany,
        User $staff,
        ?string $notes = null
    ): Company {
        if ($duplicateProposal->id === $targetVerifiedCompany->id) {
            throw new BookingException('Cannot resolve a company record as a duplicate of itself.');
        }

        return DB::transaction(function () use ($duplicateProposal, $targetVerifiedCompany, $staff, $notes): Company {
            $source = Company::lockForUpdate()->findOrFail($duplicateProposal->id);
            $target = Company::lockForUpdate()->findOrFail($targetVerifiedCompany->id);

            if (! $target->isVerified()) {
                throw new BookingException('Target organization must be verified before duplicate registrations can be merged into it.');
            }

            $registrations = Registration::query()
                ->where('company_id', $source->id)
                ->lockForUpdate()
                ->get();

            $targetSnapshot = $target->toRegistrationSnapshot();

            foreach ($registrations as $registration) {
                $updatePayload = [
                    'company_id' => $target->id,
                ];

                if (Registration::supportsCompanySnapshotSchema($registration->getConnectionName())) {
                    $updatePayload['company_snapshot'] = $targetSnapshot;
                }

                $registration->update($updatePayload);

                RegistrationStatusHistory::create([
                    'registration_id' => $registration->id,
                    'from_status' => $registration->status->value,
                    'to_status' => $registration->status->value,
                    'changed_by' => $staff->id,
                    'reason' => "Duplicate company proposal '{$source->name}' (#{$source->id}) resolved into verified company '{$target->name}' (#{$target->id}).",
                ]);
            }

            $reassignedParticipants = Participant::query()
                ->where('company_id', $source->id)
                ->update(['company_id' => $target->id]);

            $previousStatus = $source->resolvedVerificationStatus()->value;
            $resolutionNote = trim('Resolved into verified organization #'.$target->id.' ('.$target->name.'). '.($notes ?? ''));

            $source->update([
                'verification_status' => CompanyVerificationStatus::Inactive,
                'duplicate_of_company_id' => $target->id,
                'duplicate_review_flag' => false,
                'duplicate_review_notes' => $resolutionNote,
            ]);

            AuditLog::create([
                'user_id' => $staff->id,
                'event' => 'company.duplicate_resolved',
                'subject_type' => Company::class,
                'subject_id' => $source->id,
                'metadata' => [
                    'source_company_id' => $source->id,
                    'source_company_name' => $source->name,
                    'target_company_id' => $target->id,
                    'target_company_name' => $target->name,
                    'previous_status' => $previousStatus,
                    'reassigned_registrations_count' => $registrations->count(),
                    'reassigned_participants_count' => $reassignedParticipants,
                    'notes' => $notes,
                ],
            ]);

            return $source->fresh();
        });
    }
}
