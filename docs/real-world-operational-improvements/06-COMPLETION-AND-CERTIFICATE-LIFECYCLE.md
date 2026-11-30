# 06 — Training Completion Review & Certificate Lifecycle

---

## 1. Attendance Retirement Preserved & Completion Review Hardened

- **Attendance Remains Retired:** No attendance check-in, QR attendance scanning, or `/admin/attendance` routes were restored (`/admin/attendance` continues returning `404 Not Found`).
- **Session Eligibility Gate (`TrainingSession::allowsCompletionReview()`):**
  - Completion approval (`CertificateEligibilityService::approveCompletion()`) and session completion finalization (`ManageTrainingCompletions::lockCompletions()`) now require `$session->allowsCompletionReview()`, which verifies `$session->ends_at->isPast()` **and** excludes `Draft`, `Cancelled`, and `Postponed` sessions.
  - Neither registration, payment, nor session date passing ever auto-approves completion.
- **Practical & Safe Completion Review Surface (`/admin/completions`):**
  - Displays participant name, email, **sponsoring company snapshot** (shown only when `registration.sponsorship === 'company'`, avoiding leaking current employer names onto self-sponsored bookings), registration status, financial clearance, assessment/feedback criteria, completion status, and certificate actions.
  - Added explicit staff confirmation dialogs (`wire:confirm`) on individual **Confirm completion**, **Batch Issue Eligible Certificates**, and **Finalize & Lock** actions.
  - `lockCompletions()` and `reopenCompletions()` execute inside row-locked transactions (`TrainingSession::lockForUpdate()`) and write `completion.session_finalized` / `completion.session_reopened` (with mandatory `reason`) to `audit_logs`.
  - Issuing a system or manual certificate (`issueCertificate` / `issueManualCertificate`) no longer overwrites the original completion reviewer's `approved_by`, `approved_at`, or `Exempted` status (`PostAuditCompletionLifecycleTest`).

---

## 2. Standardized Issuance Across Method A (Generated) & Method B (Manual Upload)

Both certificate methods enforce identical pre-issuance gates under `DB::transaction` and row locks (`CertificateEligibilityService::evaluate()`):
1. Concluded eligible session (`allowsCompletionReview()` and `Completed`/`Closed`/finalized).
2. `Confirmed` or `Completed` registration.
3. Explicit participant-level `Completed` or approved `Exempted` completion decision.
4. Financial clearance, assessment pass (where enabled), and course evaluation submission (where required).
5. `certificates.manage` staff authorization and absence of an existing certificate on `registration_participant_id`.

### Hardening of Method B — Manual PDF Uploads
- **Schema Integrity Gate:** `issueManualCertificate()` requires `Certificate::supportsSourceMetadataSchema()` so provenance (`source_type`, `uploaded_by`, `file_sha256`, `malware_scan_status`) is never silently dropped.
- **Static PDF Validation (`SafePdf`):** Enforces genuine `%PDF-` signature, MIME, `1–100` pages, max `5 MB`, and Poppler `pdfinfo`/`pdfdetach` checks; rejects encrypted PDFs, JavaScript/OpenAction, AcroForm/XFA, embedded files, and launch actions.
- **Fail-Closed Malware Scanning (`MalwareScanService::scanFile`):**
  - Previously, uploads proceeded with `scanner_unavailable` when no antivirus binary was configured.
  - Now `MalwareScanService::scanFile()` **fails securely** (`BookingException: Manual issuance requires an approved malware scanner. Contact MIROS IT.`) unless `training.malware_scanner_binary` is configured and returns exit code `0` (`clean`).
- **Private Storage & Integrity Verification:** Stored exclusively on private disk (`storage/app/private/certificates/...`), never under `public/`; `CertificatePdfService::download()` verifies SHA-256 against `$certificate->file_sha256 ?? $snapshot['pdf_sha256']` before streaming.
- **Date-Aware Company Validity & Atomic ZIP Downloads:**
  - Added `Certificate::scopeCurrentlyValid()` (`status = valid`, `revoked_at IS NULL`, and `expires_at IS NULL OR expires_at >= now()`) across dashboard counts, directory badges, certificate filters, and `Download All Valid`.
  - `CompanyCertificateAccessService::downloadZip()` aborts cleanly if any authorized PDF is missing or fails SHA-256 verification rather than silently producing an incomplete archive.

---

## 3. Controlled Certificate Correction & Reissue Proposal (Deferred Behind Policy Gate)

Per instruction, the deferred certificate-versioning schema was **not** activated without MIROS authorization, and overwriting an existing certificate remains blocked (`PostAuditCertificateVersioningTest`). Recommended controlled correction workflow for MIROS sign-off:

1. **Staff Correction Request & Reason:** Training Administrator submits a correction request on the existing `Certificate` selecting category (`participant_name`, `session_dates`, `training_title`, `id_number`) and mandatory supporting evidence notes.
2. **Authorized Review:** Second reviewer (`SuperAdministrator` or designated Certificate Approver) approves the correction request.
3. **Old Certificate Status:** Existing certificate transitions to `revoked` (or a dedicated `superseded` status if approved) with `revocation_reason = 'Superseded by corrected certificate ...'`; original PDF bytes and SHA-256 remain immutable on private storage.
4. **Replacement Document & Numbering:** Requires dropping the single-row unique index on `certificates.registration_participant_id` in favor of a partial/active constraint or version sequence (`CERT-2026-000123-R1` or next sequential `CERT-YYYY-NNNNNN` linked via `previous_certificate_id`).
5. **Public Verification & Company Access:** `/verify-certificate/{oldToken}` displays `Revoked / Replaced` without exposing PII, while `/verify-certificate/{newToken}` validates the active replacement; Company Portal `currentlyValid()` automatically serves the active replacement while preserving audit lineage.
