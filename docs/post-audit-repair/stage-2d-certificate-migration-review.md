# Stage 2D Certificate Versioning & Migration Safety Review (`Approvals F2 & F3 — AUD-007`)

**Date:** 2026-11-13  
**Review Status:** **REVIEWED — SCHEMA APPROVAL (`F2`) AND RUNTIME ACTIVATION (`F3`) PENDING**  
**Active Application State:** Safe Stage 1 refusal gate remains enabled ([CertificateEligibilityService.php](file:///home/hizal/trainingWeb/app/Services/CertificateEligibilityService.php#L306-L308)); all `14` active migrations unchanged; `0` versioning columns applied.

---

## 1. Approval Boundary Separation (`F1` vs `F2` vs `F3`)

Per Stage 2D governance:
- **F2 (Schema Approval):** Authorizes backing up and applying the DDL changes on a named non-production schema first (`company_training_staging` / disposable UAT schema), **not** production immediately and **not** enabling reissue in UI/runtime.
- **F3 (Runtime Activation Approval):** Independently authorizes integrating version-aware Eloquent scopes, `Superseded` verification views, participant portal badges, and staff reissue actions **after F2 passes smoke & preservation verification**.
- **Important Cross-Dependency Discovered in Review:** Isolated prototype [Stage2aCertificateVersioningService.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aCertificateVersioningService.php#L166-L176) currently calls `Stage2aAssessmentService::evaluateEligibility()` and `Stage2aAssessmentService::syncCompletionRecord()`, which read the **F1** `assessment_status` column added by `2026_11_12_150102`. Therefore, if **F2/F3** is approved **before F1**, the integrated production `CertificateVersioningService` MUST be decoupled to call active `CertificateEligibilityService::evaluate()` / `syncCompletionRecord()` rather than assuming F1 columns exist.

---

## 2. Verification of the 15 Versioning Safety Guarantees (Section 9)

| # | Safety Guarantee | Verification Result | Technical Basis / Residual Caveat Found |
|---|---|---|---|
| 1 | No historical certificate number overwritten | **PASS** | `reissue()` creates a new row with `CertificateNumberService::generateNextNumber()`; `current` row `number` untouched; `UNIQUE (number)` enforced. |
| 2 | No historical verification token lost | **PASS** | Original UUID v4 `verification_token` untouched; `v(N+1)` receives fresh `(string) Str::uuid()`; `UNIQUE (verification_token)` enforced. |
| 3 | Original PDFs remain unchanged | **PASS** | `generateIndependentPdfOrRollback()` throws `BookingException` if path equals previous PDF (`certificates/{$certificate->number}.pdf`), deletes partial new PDF if DB rolls back. **Integration caveat:** Active `CertificateEligibilityService::revokeCertificate()` (`line 394`) still overwrites the PDF with a stamp on revocation — align with Stage 2A non-overwriting `revoke()` before F3 activation. |
| 4 | Each version has a unique identity | **PASS** | Separate primary `id`, unique `number`, unique `verification_token`, incremented `version`. |
| 5 | Version chains contain no self-links | **PASS (Application-Level)** | `Stage2aCertificate::booted()` saving hook rejects `previous_certificate_id === id` or `superseded_by_certificate_id === id`. (MySQL `CHECK` cannot reference FK columns under `SET NULL` `SQLSTATE 3823`.) |
| 6 | Version chains contain no cycles | **PASS (Workflow-Level / Caveat Noted)** | Monotonic `id`/`version`, `UNIQUE (previous_certificate_id)`, `UNIQUE (superseded_by_certificate_id)`, and `reissue()` only targeting `is_current = true` prevent normal cycles. Add ancestor-walk guard inside `Certificate::saving` upon F3 integration to block synthetic SQL/admin multi-hop loops. |
| 7 | At most one current version per lineage | **PASS (Engine-Level)** | MySQL 8.4 `STORED` generated column `current_attendee_id = CASE WHEN is_current = 1 THEN registration_participant_id ELSE NULL END` + `UNIQUE (current_attendee_id)` guarantees storage-engine exclusivity. |
| 8 | Superseded and revoked statuses distinct | **PASS** | `Stage2aCertificateStatus::Superseded` + `superseded_at` / `superseded_by` / `superseded_by_certificate_id` cleanly separated from `Revoked` / `revoked_at` / `revocation_reason`; `certificates.status` confirmed `VARCHAR(32)` in `company_training`. |
| 9 | Expired credentials represented cleanly | **PASS (Policy Decision Needed)** | `effectiveStatus()` returns `'expired'` when `status = valid` and `expires_at < now()`. **Business question for F3:** Confirm whether an expired current cert may be reissued directly (`reissue()` currently allows it!) or requires fresh course attendance/recertification. |
| 10 | Public verification identifies historical status accurately | **PASS** | `publicVerificationPayload()` clearly displays `Valid`, `Superseded` (explicitly noting *not revoked* + successor link), `Revoked` (official reason), and `Expired`, preserving privacy masking. |
| 11 | Unauthorized staff cannot reissue | **PASS** | Enforces `Gate::forUser($actor)->authorize('certificates.manage')` (`SuperAdministrator` & `TrainingAdministrator` only). |
| 12 | Concurrent reissue attempts serialized | **PASS** | Deadlock-safe lock order (`TrainingSession FOR UPDATE` -> `RegistrationParticipant FOR UPDATE` -> attendee `certificates ORDER BY id FOR UPDATE`) + `expectedCurrentCertificateId` stale check + `is_current` check. |
| 13 | Duplicate requests are idempotent | **PASS** | `UNIQUE (reissue_request_id)` returns matched `(previous, current)` only when bound to same `registration_participant_id`; cross-participant UUID reuse throws `BookingException`. |
| 14 | Reissue does not bypass attendance/assessment eligibility | **PASS** | `reissue()` re-evaluates eligibility (or assessment pass) before creating successor row. |
| 15 | All historical relationships remain traceable | **PASS** | Doubly-linked (`previous_certificate_id` <-> `superseded_by_certificate_id`) + append-only `AuditLog` (`certificate.issued`, `certificate.reissued`, `certificate.revoked`) + immutable `snapshot` JSON. |

---

## 3. Schema Migration Package & MySQL 8.4 Execution Plan

### Artifacts & Target Codebase Files

- **Migration File (Isolated):** [2026_11_12_150101_stage2a_prepare_certificate_version_history.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150101_stage2a_prepare_certificate_version_history.php) *(currently allowlisted to disposable test DBs only — refuses `company_training` and `company_training_staging` until F2 approval edits allowlist cleanly)*.
- **Target Codebase Integration Files (F3):** `App\Enums\CertificateStatus` (add `Superseded`), `App\Models\Certificate` / `RegistrationParticipant` / `TrainingCompletionRecord` (default `is_current = true` relation vs `certificates()` history), `App\Services\CertificateEligibilityService` / new `CertificateVersioningService`, `App\Http\Controllers\CertificateVerificationController` + [verify.blade.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/views/verify.blade.php), `App\Http\Controllers\ParticipantCertificateController`, and Filament `CertificateResource` / `ViewCertificate`.

### Existing Recovered Baseline & Compatibility Verified (`company_training`)

- **Current Counts:** `6` rows in `certificates`, `6` distinct `registration_participant_id` values (`0` duplicates), `0` non-null `previous_certificate_id` links, `status` column is `varchar(32) NOT NULL DEFAULT 'valid'`.
- **Privilege Compatibility (`training_app`@`127.0.0.1`):** Holds `ALL PRIVILEGES ON company_training.*` and `company_training_staging.*` **without global `SUPER`**. Stage 2A migration avoids SQL triggers (`SQLSTATE 1419`) and FK-column `CHECK` constraints (`SQLSTATE 3823`), confirming full MySQL 8.4 compatibility under existing least-privilege grants.
- **Locking & Transaction Behavior:** MySQL DDL statements (`ALTER TABLE`, `CREATE INDEX`, `DROP INDEX`) cause **implicit commits** (cannot be atomically rolled back by an outer DB transaction on failure). Maintenance mode (`php artisan down`) + short metadata lock (`< 1s` on `6` rows, minimal downtime) is required during migration.

### Step-by-Step Deployment Sequence & Rollback Limitations

1. **Pre-Flight SQL Validation (Read-Only):** Verify zero duplicate `registration_participant_id` rows (`COUNT(*) = 6`, `COUNT(DISTINCT) = 6`) and record SHA-256 checksums of `storage/app/private/certificates/*.pdf`.
2. **Verified Mandatory Backup:** Execute `mysqldump --single-transaction` on target DB (`company_training_staging` first, later `company_training`), compute `SHA-256`, and verify test restore on a scratch DB before DDL.
3. **Maintenance Window & DDL Order:** Apply F2 migration (`version`, `is_current`, `current_attendee_id`, `reissue_request_id`, `superseded_*`, composite index `certificates_attendee_history_index` **before** dropping `certificates_registration_participant_id_unique`, `UNIQUE` chain constraints, `CHECK (version >= 1)`). Backfill deterministically leaves all `6` rows as `version=1, is_current=1` without touching PDFs or tokens.
4. **Post-F2 Rehearsal Verification:** Confirm `SHOW CREATE TABLE certificates` matches expected constraints, verify all `6` existing `/verify-certificate/{token}` routes still pass, and confirm original PDF SHA-256 hashes match `100%`.
5. **F3 Deployment (Separate Approval):** Deploy coordinated F3 runtime code and execute reissue/revocation/concurrency/idempotency smoke tests on staging prior to UAT.

> [!CAUTION]
> **POINT-OF-NO-RETURN & ROLLBACK LIMITATION:**  
> Pre-history rollback (`down()`) works cleanly **only before any certificate is reissued** (`version = 1`, `previous_certificate_id IS NULL`, zero multi-version attendees). Once any reissue creates `v2+` or historical links, **`down()` throws a `RuntimeException` and refuses rollback** because dropping multi-version uniqueness cannot reconstruct destroyed history without losing audit integrity. **Recovery past that point MUST use a controlled forward hotfix or restore from the verified pre-migration SQL + PDF backup snapshot.**
