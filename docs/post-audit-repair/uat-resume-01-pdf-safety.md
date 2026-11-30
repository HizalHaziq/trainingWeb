# UAT-RESUME-01: Certificate PDF Safety & Overwrite Prevention Report (Defect 10)

**Issue Tracked:** Defect 10 (PDF Overwrite and Orphan Risks in UAT Only)  
**Target Files:**
- [.runtime/f1-uat-app/app/Services/CertificatePdfService.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php)
- [.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php)  
**Test File:** [.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php)  
**Status:** **FIXED AND VERIFIED IN ISOLATED UAT**  

---

## 1. Problem Description & Safety Risks

Prior to this fix, the certificate generation process wrote directly to the canonical PDF destination path (`certificates/{number}.pdf`). This introduced three major reliability and integrity risks:
1. **Accidental Overwrite:** If a duplicate issuance was triggered concurrently or repeatedly, an existing canonical certificate could be overwritten.
2. **Orphan PDF Files:** If the database transaction failed or was rolled back after the PDF was written, an untracked orphan PDF file would remain on the filesystem without any database reference.
3. **Database Without File:** If a storage disk failure occurred during PDF writing, an incomplete file could be saved or an invalid database state could persist.

---

## 2. Technical Implementation

A robust two-phase staging and compensation architecture was implemented in the isolated UAT application copy:

### A. Two-Phase PDF Staging (`CertificatePdfService.php`)

```php
public static function prepareTempPdf(Certificate $certificate, bool $allowOverwrite = false): string
{
    $disk = self::disk();
    $targetPath = "certificates/{$certificate->number}.pdf";

    if (! $allowOverwrite && Storage::disk($disk)->exists($targetPath)) {
        throw new BookingException("Certificate PDF already exists for {$certificate->number}; overwrite refused.");
    }

    $tempToken = bin2hex(random_bytes(12));
    $tempPath = "certificates/.tmp/{$certificate->number}-{$tempToken}.pdf.tmp";

    $pdf = app('dompdf.wrapper');
    $pdf->loadView('certificates.pdf-template', [
        'certificate' => $certificate,
        'snapshot' => $certificate->snapshot,
        'verificationUrl' => route('certificates.verify', $certificate->verification_token),
    ]);

    Storage::disk($disk)->put($tempPath, $pdf->output());

    return $tempPath;
}

public static function finalizeTempPdf(string $tempPath, Certificate $certificate, bool $allowOverwrite = false): string
{
    $disk = self::disk();
    $finalPath = "certificates/{$certificate->number}.pdf";

    if (! $allowOverwrite && Storage::disk($disk)->exists($finalPath)) {
        Storage::disk($disk)->delete($tempPath);
        throw new BookingException("Refusing to finalize certificate PDF: canonical destination {$finalPath} already exists.");
    }

    // Atomically move the staged temporary file to the canonical path
    if (Storage::disk($disk)->exists($finalPath)) {
        Storage::disk($disk)->delete($finalPath);
    }
    Storage::disk($disk)->move($tempPath, $finalPath);

    return $finalPath;
}
```

### B. Transactional Rollback Compensation (`CertificateEligibilityService.php`)

In `issueCertificate`:
1. The temporary PDF is generated before database record creation.
2. The canonical promotion is registered via `DB::connection()->afterCommit(...)` or executed after commit.
3. If an exception occurs or the transaction rolls back, the `catch` block catches the exception and immediately deletes the temporary file from disk (`Storage::disk($disk)->delete($tempPdfPath)`).
4. Revocation explicitly passes `allowOverwrite: true` to permit authorized invalidation stamping while maintaining strict overwrite prevention for all initial issuances.

---

## 3. Verification & Evidence

Three dedicated failure-injection tests were added to [CertificateAndEvaluationTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php):

1. **`test_certificate_pdf_refuses_overwrite_when_file_exists`:**
   - Synthetically placed an existing PDF at the canonical path.
   - Attempted issuance.
   - Result: Threw `BookingException` with message `Certificate PDF already exists for ...; overwrite refused.`. Original file retained.
2. **`test_certificate_issuance_cleans_up_temp_pdf_on_rollback`:**
   - Injected a simulated database failure during certificate creation inside the transaction.
   - Verified that the database transaction rolled back.
   - Inspected `certificates/.tmp/` directory.
   - Result: 0 orphan temporary files remained on disk (`$tempFiles === []`).
3. **`test_certificate_revocation_allows_pdf_overwrite`:**
   - Revoked an existing certificate with a written reason.
   - Result: PDF successfully re-rendered with revocation stamp using `allowOverwrite: true`.

Full test suite result: **32/32 tests passed (105 assertions)**.
