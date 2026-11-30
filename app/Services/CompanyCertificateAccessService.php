<?php

namespace App\Services;

use App\Exceptions\BookingException;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\CompanyEmployee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class CompanyCertificateAccessService
{
    /**
     * Base query for certificates strictly authorized for a company.
     *
     * Authorization invariant:
     * A company may ONLY view/download certificates arising from company-sponsored
     * registrations (`registrations.company_id = $company->id` AND `sponsorship = 'company'`).
     * Managing an employee NEVER grants access to certificates earned with other employers
     * or via self-sponsored registrations.
     */
    public static function authorizedCertificatesQuery(Company $company): Builder
    {
        return Certificate::query()
            ->whereHas('registrationParticipant.registration', function (Builder $query) use ($company): void {
                $query->where('company_id', $company->id)
                    ->where('sponsorship', 'company');
            });
    }

    /**
     * Verify whether a specific certificate belongs to a company's legitimately sponsored registrations.
     */
    public static function companyCanAccessCertificate(Company $company, Certificate $certificate): bool
    {
        $certificate->loadMissing('registrationParticipant.registration');
        $registration = $certificate->registrationParticipant?->registration;

        return $registration !== null
            && (int) $registration->company_id === (int) $company->id
            && $registration->sponsorship === 'company';
    }

    /**
     * Return all authorized certificates for a specific company employee (strictly company-sponsored).
     *
     * @return Collection<int, Certificate>
     */
    public static function certificatesForEmployee(Company $company, CompanyEmployee $employee, bool $onlyValid = false): Collection
    {
        if ((int) $employee->company_id !== (int) $company->id) {
            return new Collection;
        }

        return self::authorizedCertificatesQuery($company)
            ->where('participant_id', $employee->participant_id)
            ->when($onlyValid, fn (Builder $q) => $q->currentlyValid())
            ->with(['training', 'session', 'participant', 'registrationParticipant.registration'])
            ->orderByDesc('issued_at')
            ->get();
    }

    /**
     * Download a single authorized certificate PDF for a company coordinator.
     *
     * @throws BookingException
     */
    public static function downloadSingle(CompanyCoordinator $coordinator, Certificate $certificate): StreamedResponse
    {
        $coordinator = CompanyCoordinator::with(['company', 'user'])->findOrFail($coordinator->id);

        if (! $coordinator->hasActivePortalAccess() || ! $coordinator->role->canDownloadCertificates()) {
            abort(403, 'You are not authorized to download certificates.');
        }

        if (! self::companyCanAccessCertificate($coordinator->company, $certificate)) {
            AuditLog::create([
                'user_id' => $coordinator->user_id,
                'event' => 'company_portal.certificate_download_denied',
                'subject_type' => Certificate::class,
                'subject_id' => $certificate->id,
                'metadata' => [
                    'company_id' => $coordinator->company_id,
                    'certificate_number' => $certificate->number,
                ],
            ]);

            abort(403, 'This certificate is not authorized for your company account.');
        }

        if ($certificate->isRevoked()) {
            throw new BookingException("Certificate {$certificate->number} has been revoked and cannot be downloaded as an active credential.");
        }

        AuditLog::create([
            'user_id' => $coordinator->user_id,
            'event' => 'company_portal.certificate_downloaded',
            'subject_type' => Certificate::class,
            'subject_id' => $certificate->id,
            'metadata' => [
                'company_id' => $coordinator->company_id,
                'certificate_number' => $certificate->number,
                'participant_id' => $certificate->participant_id,
                'source_type' => $certificate->resolvedSourceType()->value,
            ],
        ]);

        return CertificatePdfService::download($certificate);
    }

    /**
     * Generate and stream a ZIP bundle of selected authorized certificates with automatic temp-file cleanup.
     *
     * Re-verifies tenant ownership of EVERY requested certificate ID server-side.
     * If ANY requested ID does not belong to this company, aborts 403.
     *
     * @param  list<int>  $certificateIds
     *
     * @throws BookingException
     */
    public static function downloadZip(
        CompanyCoordinator $coordinator,
        array $certificateIds,
        string $archiveLabel = 'certificates'
    ): BinaryFileResponse {
        $coordinator = CompanyCoordinator::with(['company', 'user'])->findOrFail($coordinator->id);

        if (! $coordinator->hasActivePortalAccess() || ! $coordinator->role->canDownloadCertificates()) {
            abort(403, 'You are not authorized to download certificates.');
        }

        $cleanIds = array_values(array_unique(array_filter(
            array_map(fn ($id): int => (int) $id, $certificateIds),
            fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            throw new BookingException('Select at least one certificate to download.');
        }

        if (count($cleanIds) > 100) {
            throw new BookingException('You can bundle up to 100 certificates per ZIP download.');
        }

        $requested = Certificate::query()
            ->whereIn('id', $cleanIds)
            ->with(['participant', 'training', 'registrationParticipant.registration'])
            ->get();

        if ($requested->count() !== count($cleanIds)) {
            abort(403, 'One or more requested certificates could not be authorized for your company.');
        }

        foreach ($requested as $cert) {
            if (! self::companyCanAccessCertificate($coordinator->company, $cert)) {
                AuditLog::create([
                    'user_id' => $coordinator->user_id,
                    'event' => 'company_portal.certificates_zip_denied',
                    'subject_type' => Company::class,
                    'subject_id' => $coordinator->company_id,
                    'metadata' => [
                        'denied_certificate_id' => $cert->id,
                        'requested_ids' => $cleanIds,
                    ],
                ]);

                abort(403, 'One or more selected certificates are not authorized for your company.');
            }
        }

        $eligible = $requested->filter(fn (Certificate $cert): bool => ! $cert->isRevoked())->values();
        if ($eligible->isEmpty()) {
            throw new BookingException('None of the selected certificates are eligible for download (revoked certificates are excluded).');
        }

        if (! class_exists(ZipArchive::class)) {
            throw new BookingException('ZIP archive support is unavailable on this server.');
        }

        $disk = Storage::disk('local');
        $tmpDir = $disk->path('tmp/zip-exports');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0750, true);
        }

        $zipFilename = $tmpDir.'/'.bin2hex(random_bytes(16)).'.zip';
        $zip = new ZipArchive;
        if ($zip->open($zipFilename, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new BookingException('Could not initialize certificate ZIP archive.');
        }

        $includedNumbers = [];
        try {
            foreach ($eligible as $cert) {
                $path = $cert->file_path;
                if (! $path || ! $disk->exists($path)) {
                    throw new BookingException('An authorized PDF is missing. Contact MIROS before downloading this bundle.');
                }
                $fullPath = $disk->path($path);
                $expectedSha = $cert->file_sha256 ?? ($cert->snapshot['pdf_sha256'] ?? null);
                if ($expectedSha !== null && hash_file('sha256', $fullPath) !== $expectedSha) {
                    throw new BookingException('A PDF failed its integrity check. Contact MIROS before downloading this bundle.');
                }
                $safeName = Str::slug((string) ($cert->snapshot['participant_name'] ?? 'employee'));
                $safeNumber = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $cert->number) ?: 'cert';
                if (! $zip->addFile($fullPath, "{$safeName}-{$safeNumber}-{$cert->id}.pdf")) {
                    throw new BookingException('The certificate bundle could not be prepared.');
                }
                $includedNumbers[] = $cert->number;
            }
            if (! $zip->close()) {
                throw new BookingException('The certificate bundle could not be saved.');
            }
        } catch (\Throwable $error) {
            unset($zip);
            @unlink($zipFilename);
            throw $error;
        }
        foreach ($eligible as $cert) {
            $cert->recordDownload();
        }
        $added = count($includedNumbers);

        AuditLog::create([
            'user_id' => $coordinator->user_id,
            'event' => 'company_portal.certificates_zip_downloaded',
            'subject_type' => Company::class,
            'subject_id' => $coordinator->company_id,
            'metadata' => [
                'company_id' => $coordinator->company_id,
                'count' => $added,
                'certificate_numbers' => $includedNumbers,
            ],
        ]);

        $downloadName = Str::slug($coordinator->company->name.'-'.$archiveLabel).'-'.now()->format('Ymd-His').'.zip';

        return response()->download($zipFilename, $downloadName, [
            'Content-Type' => 'application/zip',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }
}
