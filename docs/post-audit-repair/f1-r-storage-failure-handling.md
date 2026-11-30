# F1-R Storage Failure Handling Specification & Verification

## Executive Summary

Stage F1-P identified a critical storage failure resilience defect (**F1-R-01**) in the certificate generation subsystem. The application's filesystem configuration (`config/filesystems.php`) configures `'throw' => false` on the `'local'` disk, matching Laravel defaults where underlying Flysystem errors return boolean `false` rather than throwing exceptions. Under this configuration, silent write failures, disk-full truncation, read-only destination directories, or permission denials would allow an unwritten or partially written certificate file to be treated as successfully issued.

In Stage F1-R, `CertificatePdfService` was refactored in the disposable Bubblewrap UAT environment to enforce complete fail-closed storage safety across all temporary staging, directory verification, payload validation, and cleanup operations.

---

## Technical Defect Analysis (Pre-Remediation)

Prior to F1-R:
1. `prepareTempPdf()` called `Storage::disk('local')->put($tempPath, $pdfData)` without evaluating the returned boolean value. If `put()` returned `false` due to disk quota or permission refusal, execution continued silently.
2. Temporary writes were never verified on disk for byte count or cryptographic SHA-256 integrity, allowing truncated files (e.g. from partial disk writes) to be promoted.
3. Temporary directory cleanup operated without isolating attempt ownership, risking cleanup interference or leaking raw exception traces.
4. Destination directories were not asserted to be writable prior to initiating rendering or staging, causing delayed mid-transaction or post-commit failures.

---

## Remediation Implementation (`CertificatePdfService`)

The following safety mechanisms were engineered directly into `/uat/app/app/Services/CertificatePdfService.php`:

### 1. Pre-Write Destination & Directory Verification
Before generating or staging any PDF payload, `CertificatePdfService` asserts the validity and writability of both the canonical destination directory and the temporary directory:
```php
self::assertWritableLocalDirectory(dirname($canonicalPath));
self::assertWritableLocalDirectory($tempDir);
```
`assertWritableLocalDirectory()` resolves the physical storage path, verifies that it resides strictly within `/uat/app/storage/`, confirms that parent directories are writable, and ensures directory creation with mode `0775`. If the directory is read-only or cannot be created, a `BookingException` is thrown before any file or database mutation occurs.

### 2. Payload Structure Validation
Before writing to disk, `CertificatePdfService::assertValidPdfPayload($pdfData)` validates:
- The data is a non-empty string with at least 256 bytes.
- The stream starts with standard PDF 1.4 header: `%PDF-1.4\n`.
- The stream contains the end-of-file trailer: `%%EOF`.

### 3. Explicit Return Checking & Exception Wrapping
All `Storage::disk('local')` calls are wrapped in defensive `try/catch` blocks and explicitly assert strict boolean truth:
```php
try {
    $putResult = Storage::disk('local')->put($tempPath, $pdfData);
} catch (Throwable $e) {
    self::cleanupTempFile($tempPath, $number);
    throw new BookingException("Storage operation threw exception while writing temporary certificate PDF {$tempPath}: ".$e->getMessage(), 0, $e);
}

if ($putResult !== true) {
    self::cleanupTempFile($tempPath, $number);
    throw new BookingException("Storage operation returned false while writing temporary certificate PDF {$tempPath}.");
}
```

### 4. Immediate Post-Write Integrity & Truncation Detection
Immediately after `put() === true`, the written file is read back and verified:
- File existence confirmed via `Storage::disk('local')->exists($tempPath) === true`.
- Stored byte count strictly equals `strlen($pdfData)`.
- Stored SHA-256 hash strictly equals `hash('sha256', $pdfData)`.
If a discrepancy is detected (e.g. simulated disk-full truncation or byte corruption), the temporary file is removed and a `BookingException` is thrown.

### 5. Attempt-Isolated Temporary Cleanup
Temporary files are staged in `certificates/.tmp/` with cryptographically random attempt tokens:
`certificates/.tmp/{certNumber}-{token}.pdf.tmp`.
The cleanup helper `cleanupTempFile(?string $tempPath, string $certificateNumber)` verifies that `$tempPath` begins with `certificates/.tmp/` and ends with `.pdf.tmp` before unlinking, ensuring that cleanup of a failed attempt never touches unrelated certificates or concurrent staging files.

---

## Automated Verification Evidence

The 11 mandatory storage failure modes were tested in isolated UAT via `F1RRemediationSafetyTest.php` and `f1r_crash_and_failure_matrix.php`:

| Failure Mode | Injected Condition | Observed Behavior | Verdict |
| :--- | :--- | :--- | :--- |
| **`put()` returns `false`** | Mocked `Storage::disk('local')->put()` returns `false` | Throws `BookingException`; zero DB rows; zero outbox rows; unrelated files preserved | **PASS** |
| **`put()` throws exception** | Staging disk throws `\RuntimeException` | Caught, temp cleaned, transaction rolled back | **PASS** |
| **Partial / truncated write** | File written with only partial bytes | Integrity check detects byte/hash mismatch; throws `BookingException`; cleaned up | **PASS** |
| **Read-only destination** | `certificates/` directory set to `0555` | Pre-write check / link detects unwritable directory; rolls back cleanly | **PASS** |
| **Missing temp before finalization** | Temp file deleted prior to promotion | Finalization refuses missing temp; certificate marked `pdf_finalization_failed` | **PASS** |
| **Render exception** | Injected exception in PDF vector QR generator | Transaction rolled back; zero DB rows; zero temporary files left on disk | **PASS** |
| **Storage existence failure** | Underlying adapter returns error on `exists()` | Wrapped in `BookingException`; fail-closed behavior | **PASS** |
| **Unrelated file preservation** | Existing files present in `certificates/` and `.tmp/` | Cleanup helper unlinks strictly the current attempt's path | **PASS** |
| **Disk-full simulation** | Partial stream write truncated before EOF | `assertValidPdfPayload` detects missing `%%EOF` and throws `BookingException` | **PASS** |
| **Permission failure on temp dir** | Temporary directory set to `0555` | `assertWritableLocalDirectory` rejects directory before write | **PASS** |
| **Temporary cleanup error** | `delete()` fails during cleanup | Handled gracefully via sanitized log warning without leaking internal server paths | **PASS** |

Technical evidence artifact: [docs/post-audit-repair/evidence/f1-r/crash-and-failure-injection-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/crash-and-failure-injection-results.json).
