# STAGE F1-R — TARGETED PDF INTEGRITY & ASSESSMENT MIGRATION SAFETY REMEDIATION

## Company Training Registration & Management System
### Executive Verification Report & Technical Governance Summary

- **Assessment Phase:** Stage F1-R (Targeted PDF Integrity & Assessment Migration Safety Remediation)
- **Environment:** Bubblewrap Sandbox (`uat-jail`), Isolated MySQL 8.4.13 (`127.0.0.1:33061`), Isolated PHP Web Server (`127.0.0.1:8031`)
- **Host System Directory:** `/home/hizal/trainingWeb` (Masked read-only, 100% preserved)
- **Isolated UAT Directory:** `/home/hizal/trainingWeb/.runtime/f1-uat-app`
- **Audit Date:** 13 November 2026
- **Test Results:** 527 tests, 2,854 assertions, 0 failures, 0 errors
- **Browser UAT Verdict:** **`F1 ISOLATED UAT VERIFIED`** (8 of 8 user journeys passed)
- **Host Preservation Verdict:** **`ALL PRESERVED (8 of 8 checkpoints verified)`**
- **Overall Stage F1-R Verdict:** **`F1-R VERIFIED IN ISOLATED UAT`**

---

## 1. Executive Summary

Stage F1-R successfully resolved all five targeted defects identified during the read-only Stage F1-P review:
1. **F1-R-01 (Storage False Returns):** Replaced silent unverified writes with explicit return checking, exception wrapping, immediate byte count and cryptographic SHA-256 validation, and isolated temporary file cleanup.
2. **F1-R-02 (Race-Safe No-Overwrite Finalization):** Replaced non-atomic `exists()` + `move()` checks with genuine POSIX `link(2)` + `unlink()` system calls on the same filesystem mount, eliminating TOCTOU race conditions and guaranteeing byte-for-byte preservation of pre-existing canonical files.
3. **F1-R-03 (Notification Ordering):** Enforced that certificate issuance notifications are dispatched strictly after database commit, after verified canonical PDF durability on disk, and with transactional deduplication to prevent phantom or duplicate emails.
4. **F1-R-04 (Safe Non-Destructive Revocation):** Implemented server-side Gate authorization, input validation on revocation reasons, coordinated row-locked transactions, append-only audit logging with SHA-256 checksums, byte-for-byte preservation of the original issued PDF at `certificates/{number}.pdf`, and separate derived artifact generation at `certificates/revoked/{number}-revoked.pdf`.
5. **F1-R-05 (Assessment Migration Safety):** Updated the UAT migration default for `assessment_status` to `'not_required'`, performed a targeted backfill strictly for assessed courses, preserved historical non-assessed records and legacy scores, strengthened fail-closed isolation guards, and rehearsed both foreign-key retention options (`restrictOnDelete` vs `nullOnDelete`) in separate disposable schemas while explicitly preserving company decision authority for **F1.10**.

All implementation and verification activities were strictly confined to the disposable Bubblewrap UAT container. Host MySQL databases (`company_training`, `company_training_staging`), storage files, logs, and configuration files were preserved with zero modifications across all eight sequential verification checkpoints.

---

## 2. 20-Row Final Acceptance Matrix (Section 37)

| Row # | Target Defect / Requirement | Verification Standard | Observed Technical Evidence | Verdict |
| :---: | :--- | :--- | :--- | :---: |
| **01** | **F1-R-01: False-Return Detection** | Explicitly check `put() === true` and wrap Flysystem operations | `CertificatePdfService` detects `false` return; throws `BookingException`; rolls back cleanly | **PASS** |
| **02** | **F1-R-01: Byte & Hash Verification** | Read back staged file and compare byte count and SHA-256 | Immediate post-write check detects partial writes, truncated streams, and disk-full errors | **PASS** |
| **03** | **F1-R-01: Isolated Temp Cleanup** | Cleanup unlinks strictly the current attempt's temporary file | Unrelated files in `certificates/` and `.tmp/` remain 100% untouched | **PASS** |
| **04** | **F1-R-02: POSIX Atomic Link** | Atomic `link(2)` guarantees no overwrite on local filesystem | Destination cannot be overwritten; `link()` fails with `EEXIST` when target exists | **PASS** |
| **05** | **F1-R-02: Same-Mount Verification** | Refuse cross-filesystem promotion prior to hard linking | Device IDs checked via `stat()['dev']`; cross-filesystem moves rejected | **PASS** |
| **06** | **F1-R-02: Canonical File Preservation** | Pre-existing destination file preserved byte-for-byte on collision | Pre-existing sentinel file SHA-256 unchanged; issuance throws `"overwrite refused"` | **PASS** |
| **07** | **F1-R-03: Notification Ordering** | Outbox eligibility requires durable commit & verified PDF on disk | Timeline hook proves outbox = 0 before commit and before finalize; created only after disk verification | **PASS** |
| **08** | **F1-R-03: Outbox Deduplication** | Idempotent retry prevents duplicate outbox entries | Repeated `sendCertificateIssued()` calls produce exactly 1 outbox record | **PASS** |
| **09** | **F1-R-04: Server-Side Authorization** | Enforce `Gate::authorize('certificates.manage')` on revocation | Non-administrative users rejected with `AuthorizationException` (403) | **PASS** |
| **10** | **F1-R-04: Revocation Reason Validation** | Require meaningful reason (min 5 alphanumeric chars, max 1000) | Empty, whitespace, or short reasons (`"no"`) rejected with `BookingException` | **PASS** |
| **11** | **F1-R-04: Original PDF Byte Preservation** | Canonical `certificates/{number}.pdf` never modified or overwritten | Canonical file SHA-256 is 100% identical before and after revocation | **PASS** |
| **12** | **F1-R-04: Separate Derived Revoked PDF** | Stamped artifact written to `certificates/revoked/{number}-revoked.pdf` | Derived file generated at separate path; contains `"REVOKED"` watermark | **PASS** |
| **13** | **F1-R-04: Append-Only Audit Logging** | Record `certificate.revoked` with actor, reason, and SHA-256 checksums | Exactly 1 immutable `AuditLog` row created with full pre/post metadata | **PASS** |
| **14** | **F1-R-04: Reissue Refusal Post-Revocation** | Reissuance on revoked certificate remains strictly blocked | Reissue throws versioning notice; original and derived files preserved | **PASS** |
| **15** | **F1-R-05: Legacy-Safe Default** | Column default for `assessment_status` set to `'not_required'` | Historical non-assessed completions stay `'not_required'` upon migration | **PASS** |
| **16** | **F1-R-05: Targeted Backfill** | Transition only assessed courses (`has_assessment = 1`) to `'pending'` | Non-assessed rows unaffected; zero threshold invention; zero legacy boolean approvals | **PASS** |
| **17** | **F1-R-05: F1.10 FK Retention Rehearsal** | Rehearse `restrictOnDelete` vs `nullOnDelete` in disposable schemas | Both tested on port 33061; documented as pending company policy decision | **PASS** |
| **18** | **Part G: 11-Step Lifecycle Modeling** | Observable intermediate state (`pending_pdf_finalization`, `file_path=null`) | Unfinalized certificates fail `isValid()` and block verification/download | **PASS** |
| **19** | **Part G: Deterministic Crash Recovery** | `recoverInterruptedIssuance()` reconciles state after process kill | Verified under real `SIGKILL`; reconciles PDF and outbox without changing identity | **PASS** |
| **20** | **Part H: Baseline Preservation** | Zero modifications to host databases, storage, cache, or logs | 8 of 8 sequential preservation checkpoints verified with `all_preserved: true` | **PASS** |

---

## 3. Answers to the 20 Specific Acceptance Questions (Section 38)

### Q1: Storage Failure Handling
**Does `CertificatePdfService` explicitly check the return value of every `Storage::disk('local')` operation, and what happens when `put()`, `delete()`, or `exists()` returns `false` or throws?**  
Yes. All storage operations are checked for strict boolean `=== true` and wrapped in defensive `try/catch` blocks. If `put()` returns `false` or throws, the current attempt's temporary file is cleaned up and a `BookingException` is raised, rolling back the MySQL transaction before any database commit or notification can occur. If `delete()` fails during cleanup, a sanitized warning is logged without exposing server paths. If `exists()` throws, it fails closed with a `BookingException`.

### Q2: Partial and Corrupt Writes
**How does the system detect and reject partial or corrupted temporary PDF writes before finalization?**  
Immediately after `put() === true`, `prepareTempPdf()` reads back the staged file from disk, asserts that it starts with `%PDF-1.4\n` and contains `%%EOF`, confirms that its byte count matches `strlen($pdfData)`, and confirms that its SHA-256 hash matches `hash('sha256', $pdfData)`. Any discrepancy unlinks the temporary file and aborts the operation.

### Q3: Destination Directory Writability
**How does the system verify destination directory existence and writability, and what error is produced if a directory is read-only?**  
`assertWritableLocalDirectory()` checks that the destination directory exists, verifies that it resides strictly within `/uat/app/storage/`, and checks `is_writable()`. If read-only or unwritable, a `BookingException` is thrown (`"Destination directory for ... is read-only or not writable"`) prior to write initiation.

### Q4: Isolated Temporary File Cleanup
**How does the cleanup mechanism ensure that only temporary files belonging to the current attempt are deleted on failure?**  
Temporary paths are constructed with a cryptographically random token (`certificates/.tmp/{number}-{token}.pdf.tmp`). The cleanup helper `cleanupTempFile(?string $tempPath, string $number)` asserts that the target path begins with `certificates/.tmp/` and ends with `.pdf.tmp` before unlinking, ensuring that concurrent attempts or existing files are never touched.

### Q5: POSIX Atomic No-Overwrite Promotion
**What exact mechanism is used to promote temporary PDFs to canonical paths, and why is it race-safe on local POSIX storage?**  
The system uses native POSIX `link($tempAbsPath, $canonicalAbsPath)` followed by `unlink($tempAbsPath)`. On POSIX systems, `link(2)` is an atomic kernel system call that creates a hard link pointing to the inode and fails immediately with `EEXIST` if the canonical destination already exists. Because the kernel guarantees that `link()` never replaces an existing directory entry, TOCTOU overwrite races are impossible.

### Q6: Cross-Filesystem Mount Refusal
**How does the finalization logic verify that temporary and canonical paths reside on the same filesystem mount before hard linking?**  
`finalizeTempPdf()` calls `stat()` on both the temporary directory and canonical destination directory and compares `stat()['dev']`. If the device IDs differ, promotion refuses cross-filesystem linking and throws a `BookingException`.

### Q7: Collision Refusal
**What happens when a file already exists at the canonical path, and how is its byte-for-byte integrity verified?**  
If `link()` fails and the canonical file exists, the temporary file is deleted and a `BookingException` (`"Certificate PDF file already exists at ...; overwrite refused."`) is thrown. The existing file is never modified; test assertions verified that its SHA-256 hash remains 100% identical.

### Q8: Notification Ordering
**What are the exact preconditions that must be satisfied before `NotificationService::sendCertificateIssued()` is eligible to execute?**  
Five preconditions must be satisfied: (1) the Certificate database row is durably committed, (2) `issuance_state` is marked `'finalized'`, (3) `file_path` is populated, (4) the canonical PDF exists and is verified on disk, and (5) no prior `certificate_issued` outbox record exists for this certificate.

### Q9: Outbox Idempotency
**How does `NotificationService` prevent duplicate outbox entries under concurrent requests or retries?**  
`sendCertificateIssued()` and `sendCertificateRevoked()` execute within an isolated database transaction, lock the certificate row via `lockForUpdate()`, and query `NotificationOutbox` for an existing matching record. If found in `sent` status, it returns the existing row; if found in `failed` status, it triggers a retry without inserting duplicate rows.

### Q10: Authorization Enforcement on Revocation
**How is server-side authorization enforced on certificate revocation, and which roles are permitted?**  
`CertificateEligibilityService::revokeCertificate()` executes `Gate::forUser($actor)->authorize('certificates.manage')`. Only users with the `SuperAdministrator` role possess this permission. Unauthorized users receive an immediate `AuthorizationException` (HTTP 403).

### Q11: Revocation Reason Validation
**What validation rules are applied to the revocation reason, and what happens when an invalid reason is supplied?**  
`normalizeRevocationReason()` trims whitespace and requires that the string contain at least 5 alphanumeric characters and at most 1,000 characters. Blank strings, whitespace, and short phrases (`"no"`) are rejected with a `BookingException`.

### Q12: Original PDF Byte Preservation on Revocation
**Where is the revocation-stamped artifact written, and how is the original issued PDF preserved?**  
The original issued PDF at `certificates/{number}.pdf` is strictly preserved byte-for-byte; `$certificate->file_path` continues to point to it. The revocation-stamped document is written to a distinct derived path: `certificates/revoked/{number}-revoked.pdf`. SHA-256 checks before and after revocation confirm zero alteration of the original PDF.

### Q13: Append-Only Revocation Audit
**What exact data is recorded in `AuditLog` when a certificate is revoked?**  
An append-only record is inserted with `event = 'certificate.revoked'`, `user_id = $actor->id`, `subject_type = Certificate::class`, and metadata containing `certificate_number`, `reason`, `revoked_by`, `original_pdf_path`, `original_pdf_sha256`, and `derived_revoked_pdf_path`.

### Q14: Reissue Refusal Post-Revocation
**What happens when an administrator attempts to reissue a revoked certificate?**  
The request is refused by the F2/F3 boundary: `BookingException("Certificate versioning requires an approved schema change. The existing certificate has been preserved.")`. Both the original issued PDF and derived revocation PDF remain intact.

### Q15: Migration Default for Assessment Status
**Why was the migration default changed to `'not_required'`, and how does it protect historical data?**  
Assigning a default of `'pending'` incorrectly marked historical non-assessed training completions as awaiting assessment upon migration. The default of `'not_required'` ensures that all historical non-assessed completions retain their non-assessed status, while newly created completions for assessed courses are explicitly set to `'pending'`.

### Q16: Migration Rehearsal Across Disposable Schemas
**What were the results of the migration rehearsal across the three disposable schemas on port 33061?**  
All 16 rehearsal criteria passed across `company_training_f1_rehearsal`, `company_training_f1_fk_restrict`, and `company_training_f1_fk_setnull`. Legacy fields were preserved, missing thresholds were not backfilled, legacy booleans were not approved, and safe rollback was verified.

### Q17: Foreign-Key Retention Policy Decision Status
**What is the status of the F1.10 foreign-key retention policy decision?**  
**Pending Formal Company Approval.** `restrictOnDelete()` is implemented as a conservative UAT working assumption, while `nullOnDelete()` was rehearsed and verified in `company_training_f1_fk_setnull`. Neither policy is unilaterally declared approved.

### Q18: 11-Step Lifecycle and Interrupted State
**How does the system represent a certificate whose process was terminated after database commit but before PDF finalization?**  
The certificate is committed with `file_path = null` and `issuance_state = 'pending_pdf_finalization'`. In this state, `Certificate::isValid()` returns `false`, public QR verification returns 404, file download is blocked, and zero notifications are sent.

### Q19: Deterministic Recovery Verification
**How did the system perform during real `SIGKILL` termination between commit and finalization?**  
The child process was terminated with signal 9. The interrupted certificate remained observable in the database with `file_path = null` and 0 notifications. Executing `recoverInterruptedIssuance()` reconciled the canonical PDF, updated `file_path`, marked `issuance_state = 'finalized'`, and dispatched the missing notification outbox record once without changing certificate number or token.

### Q20: Host Baseline Preservation
**Were any host databases, files, caches, or logs modified during Stage F1-R?**  
**Zero host modifications occurred.** All 8 sequential fingerprint comparisons confirmed `all_preserved: true`. Host MySQL databases on port 33060, storage files, cache tables, and `storage/logs/laravel.log` (2,496,872 bytes) remained 100% identical to the pre-audit baseline.

---

## 4. Final Stage Verdict

Based on complete automated test coverage, 8 passed browser journeys, 10 passed multi-process concurrency scenarios, 12 passed failure boundaries, full PHPUnit suite success (527 tests, 2,854 assertions, 0 failures), and 8 verified preservation checks:

### **VERDICT: `F1-R VERIFIED IN ISOLATED UAT`**

---

## 5. Report Index & Cross-References

- [F1-R Storage Failure Handling](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-storage-failure-handling.md)
- [F1-R PDF Finalization Design](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-pdf-finalization-design.md)
- [F1-R Notification Ordering](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-notification-ordering.md)
- [F1-R Revocation Safety](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-revocation-safety.md)
- [F1-R Assessment Migration Review](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-assessment-migration-review.md)
- [F1-R Crash Recovery Results](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-crash-recovery-results.md)
- [F1-R Failure-Injection Results](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-failure-injection-results.md)
- [F1-R Concurrency Results](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-concurrency-results.md)
- [F1-R Filament Browser Results](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-filament-browser-results.md)
- [F1-R Regression Results](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-regression-results.md)
- [F1-R Preservation Report](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-preservation-report.md)
- [F1-R Remaining Approvals](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-r-remaining-approvals.md)
