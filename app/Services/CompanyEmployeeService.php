<?php

namespace App\Services;

use App\Enums\CompanyEmployeeStatus;
use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\CompanyEmployee;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CompanyEmployeeService
{
    /**
     * Add an employee to a company's active roster.
     *
     * A new relationship starts with the information supplied by this company.
     * Staff review possible duplicate identities in the participant directory.
     *
     * @param  array{
     *     full_name: string,
     *     email: string,
     *     phone?: ?string,
     *     id_number?: ?string,
     *     job_title?: ?string,
     *     department?: ?string,
     *     employee_code?: ?string,
     *     started_at?: ?string,
     * }  $data
     *
     * @throws BookingException
     */
    public static function addEmployee(Company $company, array $data, User $actor): CompanyEmployee
    {
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $phone = filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null;
        $idNumber = filled($data['id_number'] ?? null) ? strtoupper(trim((string) $data['id_number'])) : null;
        $jobTitle = filled($data['job_title'] ?? null) ? trim((string) $data['job_title']) : null;
        $department = filled($data['department'] ?? null) ? trim((string) $data['department']) : null;
        $employeeCode = filled($data['employee_code'] ?? null) ? trim((string) $data['employee_code']) : null;
        $startedAt = filled($data['started_at'] ?? null) ? (string) $data['started_at'] : now()->toDateString();

        if ($fullName === '' || $email === '') {
            throw new BookingException('Employee full name and email address are required.');
        }

        return DB::transaction(function () use (
            $company,
            $actor,
            $fullName,
            $email,
            $phone,
            $idNumber,
            $jobTitle,
            $department,
            $employeeCode,
            $startedAt
        ): CompanyEmployee {
            Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
            self::authorizeRosterWrite($company, $actor);
            $existing = CompanyEmployee::forCompany($company->id)
                ->where(function (Builder $query) use ($email, $idNumber): void {
                    $query->whereRaw('LOWER(TRIM(work_email)) = ?', [$email]);
                    if ($idNumber !== null) {
                        $query->orWhere(fn (Builder $owned) => $owned->whereHas('rosterProfileOrigin')
                            ->whereHas('participant', fn (Builder $profile) => $profile->whereRaw('UPPER(TRIM(id_number)) = ?', [$idNumber])));
                    }
                })
                ->first();

            if ($existing !== null) {
                throw new BookingException($existing->isFormer()
                    ? 'A former employee in your roster has these details. Ask your Primary Coordinator to review the Former Employees list.'
                    : 'An employee in your active roster already has these details. Review the existing entry or contact MIROS.');
            }

            $participant = Participant::create([
                'company_id' => $company->id,
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone,
                'id_number' => $idNumber,
                'job_title' => $jobTitle,
            ]);

            $employee = CompanyEmployee::create([
                'company_id' => $company->id,
                'participant_id' => $participant->id,
                'employee_code' => $employeeCode,
                'department' => $department,
                'job_title' => $jobTitle,
                'work_email' => $email,
                'work_phone' => $phone,
                'status' => CompanyEmployeeStatus::Active,
                'started_at' => $startedAt,
                'created_by_user_id' => $actor->id,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'company_employee.added',
                'subject_type' => CompanyEmployee::class,
                'subject_id' => $employee->id,
                'metadata' => [
                    'company_id' => $company->id,
                    'participant_id' => $participant->id,
                    'full_name' => $participant->full_name,
                    'reused_global_participant' => false,
                ],
            ]);

            return $employee->fresh(['participant']);
        }, 5);
    }

    /**
     * Update permitted employee information for an active employee.
     *
     * Never alters historical registration company_snapshot or issued certificate snapshot records.
     *
     * @param  array{
     *     full_name: string,
     *     email: string,
     *     phone?: ?string,
     *     id_number?: ?string,
     *     job_title?: ?string,
     *     department?: ?string,
     *     employee_code?: ?string,
     *     started_at?: ?string,
     * }  $data
     *
     * @throws BookingException
     */
    public static function updateEmployee(CompanyEmployee $employee, Company $company, array $data, User $actor): CompanyEmployee
    {
        if ($employee->company_id !== $company->id) {
            throw new BookingException('You are not authorized to edit an employee outside your company.');
        }

        return DB::transaction(function () use ($employee, $company, $data, $actor): CompanyEmployee {
            Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
            self::authorizeRosterWrite($company, $actor);
            $locked = CompanyEmployee::with('participant')->forCompany($company->id)->lockForUpdate()->findOrFail($employee->id);
            if (! $locked->isActive()) {
                throw new BookingException('Former employees cannot be edited. Restore the employee first if they have rejoined.');
            }
            $participant = $locked->participant;

            $fullName = trim((string) ($data['full_name'] ?? $participant->full_name));
            $email = strtolower(trim((string) ($data['email'] ?? $locked->displayEmail())));
            $phone = filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null;
            $idNumber = filled($data['id_number'] ?? null) ? strtoupper(trim((string) $data['id_number'])) : null;
            $jobTitle = filled($data['job_title'] ?? null) ? trim((string) $data['job_title']) : null;
            $department = filled($data['department'] ?? null) ? trim((string) $data['department']) : null;
            $employeeCode = filled($data['employee_code'] ?? null) ? trim((string) $data['employee_code']) : null;
            $startedAt = filled($data['started_at'] ?? null) ? (string) $data['started_at'] : $locked->started_at?->toDateString();

            if ($locked->work_email !== $email && CompanyEmployee::forCompany($company->id)->whereKeyNot($locked->id)->where('work_email', $email)->exists()) {
                throw new BookingException('An employee in your roster already uses this work email.');
            }
            $locked->update([
                'employee_code' => $employeeCode,
                'department' => $department,
                'job_title' => $jobTitle,
                'work_email' => $email,
                'work_phone' => $phone,
                'started_at' => $startedAt,
            ]);

            if ($locked->canEditRosterIdentity()) {
                $participant->update([
                    'full_name' => $fullName,
                    'email' => $email,
                    'phone' => $phone,
                    'job_title' => $jobTitle,
                    'id_number' => $idNumber ?? $participant->id_number,
                ]);
            }

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'company_employee.updated',
                'subject_type' => CompanyEmployee::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_id' => $company->id,
                    'participant_id' => $participant->id,
                    'department' => $department,
                    'job_title' => $jobTitle,
                ],
            ]);

            return $locked->fresh(['participant']);
        }, 5);
    }

    /**
     * Remove (archive/offboard) an employee from the company's active roster.
     *
     * CRITICAL DATA PROTECTION:
     * - NEVER deletes the global `participants` record.
     * - NEVER deletes registrations, payments, certificates, PDFs, or audit logs.
     * - Prevents duplicate removal requests atomically with lockForUpdate.
     *
     * @throws BookingException
     */
    public static function removeEmployee(
        CompanyEmployee $employee,
        Company $company,
        User $actor,
        ?string $reason = null
    ): CompanyEmployee {
        if ($employee->company_id !== $company->id) {
            throw new BookingException('You are not authorized to remove an employee outside your company.');
        }

        return DB::transaction(function () use ($employee, $company, $actor, $reason): CompanyEmployee {
            self::authorizeRosterWrite($company, $actor);
            $locked = CompanyEmployee::with('participant')->forCompany($company->id)->lockForUpdate()->findOrFail($employee->id);

            if ($locked->isFormer()) {
                throw new BookingException('This employee has already been removed from your active employee list.');
            }

            $authorizedCertCount = CompanyCertificateAccessService::certificatesForEmployee($company, $locked)->count();
            $cleanReason = filled($reason) ? mb_substr(trim((string) $reason), 0, 500) : null;

            $locked->update([
                'status' => CompanyEmployeeStatus::Former,
                'ended_at' => now(),
                'removed_by_user_id' => $actor->id,
                'removal_reason' => $cleanReason,
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'company_employee.removed',
                'subject_type' => CompanyEmployee::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_id' => $company->id,
                    'participant_id' => $locked->participant_id,
                    'participant_name' => $locked->participant?->full_name,
                    'ended_at' => $locked->ended_at?->toIso8601String(),
                    'reason' => $cleanReason,
                    'authorized_certificates_at_removal' => $authorizedCertCount,
                    'historical_records_preserved' => true,
                ],
            ]);

            return $locked->fresh(['participant']);
        }, 5);
    }

    /**
     * Restore a previously removed (former) employee relationship back to active status.
     *
     * @throws BookingException
     */
    public static function restoreEmployee(CompanyEmployee $employee, User $actor, string $notes): CompanyEmployee
    {
        return DB::transaction(function () use ($employee, $actor, $notes): CompanyEmployee {
            $locked = CompanyEmployee::with('participant')->lockForUpdate()->findOrFail($employee->id);

            if (! $actor->can('companies.manage')) {
                $coordinator = CompanyCoordinator::activeForActor($actor, $locked->company_id);
                abort_unless($coordinator?->role->canManageCoordinators(), 403);
            }
            $notes = trim($notes);
            if ($notes === '' || mb_strlen($notes) > 500) {
                throw new BookingException('Give a reason for restoring this employee (up to 500 characters).');
            }

            if ($locked->isActive()) {
                return $locked;
            }

            $locked->update([
                'status' => CompanyEmployeeStatus::Active,
                'ended_at' => null,
                'restored_by_user_id' => $actor->id,
                'restored_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $actor->id,
                'event' => 'company_employee.restored',
                'subject_type' => CompanyEmployee::class,
                'subject_id' => $locked->id,
                'metadata' => [
                    'company_id' => $locked->company_id,
                    'participant_id' => $locked->participant_id,
                    'participant_name' => $locked->participant?->full_name,
                    'notes' => $notes,
                ],
            ]);

            return $locked->fresh(['participant']);
        }, 5);
    }

    /**
     * Bulk import employees from a validated CSV file (max 200 rows, max 2 MB).
     *
     * Expected header columns: full_name, email, phone, id_number, job_title, department, employee_code
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     *
     * @throws BookingException
     */
    public static function importCsv(Company $company, UploadedFile $file, User $actor): array
    {
        if (! $file->isValid() || $file->getSize() > 2 * 1024 * 1024) {
            throw new BookingException('Upload a valid CSV file up to 2 MB.');
        }

        $handle = @fopen($file->getRealPath(), 'rb');
        if ($handle === false) {
            throw new BookingException('Could not read the uploaded CSV file.');
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];

        try {
            $headerRow = fgetcsv($handle);
            if (! is_array($headerRow) || count($headerRow) < 2) {
                throw new BookingException('CSV file must include a header row with at least full_name and email columns.');
            }

            $headers = array_map(
                fn ($h): string => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h) ?? '')),
                $headerRow
            );

            $nameIndex = array_search('full_name', $headers, true);
            $emailIndex = array_search('email', $headers, true);
            if ($nameIndex === false || $emailIndex === false) {
                throw new BookingException('CSV header must contain "full_name" and "email" columns.');
            }

            $phoneIndex = array_search('phone', $headers, true);
            $idIndex = array_search('id_number', $headers, true);
            $titleIndex = array_search('job_title', $headers, true);
            $deptIndex = array_search('department', $headers, true);
            $codeIndex = array_search('employee_code', $headers, true);

            $rowNum = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if ($rowNum > 201) {
                    $errors[] = 'Maximum 200 employee rows per CSV import reached; remaining rows were not processed.';
                    break;
                }

                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $fullName = self::sanitizeCsvCell($row[$nameIndex] ?? '');
                $email = strtolower(self::sanitizeCsvCell($row[$emailIndex] ?? ''));

                if ($fullName === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped++;
                    $errors[] = "Row {$rowNum}: Invalid full name or email address.";

                    continue;
                }

                try {
                    self::addEmployee($company, [
                        'full_name' => $fullName,
                        'email' => $email,
                        'phone' => $phoneIndex !== false ? self::sanitizeCsvCell($row[$phoneIndex] ?? '') : null,
                        'id_number' => $idIndex !== false ? self::sanitizeCsvCell($row[$idIndex] ?? '') : null,
                        'job_title' => $titleIndex !== false ? self::sanitizeCsvCell($row[$titleIndex] ?? '') : null,
                        'department' => $deptIndex !== false ? self::sanitizeCsvCell($row[$deptIndex] ?? '') : null,
                        'employee_code' => $codeIndex !== false ? self::sanitizeCsvCell($row[$codeIndex] ?? '') : null,
                    ], $actor);
                    $imported++;
                } catch (BookingException $exception) {
                    $skipped++;
                    $errors[] = "Row {$rowNum} ({$email}): {$exception->getMessage()}";
                }
            }
        } finally {
            fclose($handle);
        }

        AuditLog::create([
            'user_id' => $actor->id,
            'event' => 'company_employee.csv_imported',
            'subject_type' => Company::class,
            'subject_id' => $company->id,
            'metadata' => [
                'imported' => $imported,
                'skipped' => $skipped,
                'error_count' => count($errors),
            ],
        ]);

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 20),
        ];
    }

    private static function authorizeRosterWrite(Company $company, User $actor): void
    {
        $coordinator = CompanyCoordinator::activeForActor($actor, $company->id);
        abort_unless($coordinator?->role->canManageEmployees(), 403);
    }

    private static function sanitizeCsvCell(mixed $value): string
    {
        $clean = trim((string) $value);
        // Strip leading CSV formula injection markers if present
        $clean = ltrim($clean, "=+\t\r");

        return trim($clean);
    }

    /**
     * Return authorized certificates available for an employee under this company.
     *
     * @return Collection<int, Certificate>
     */
    public static function authorizedCertificatesForEmployee(Company $company, CompanyEmployee $employee): Collection
    {
        return CompanyCertificateAccessService::certificatesForEmployee($company, $employee);
    }
}
