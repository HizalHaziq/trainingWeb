# Stage F1-P Executive Report — Assessment Policy Ratification & Staging Promotion Readiness Review

**Project:** Company Training Registration & Management System  
**Normal Application Directory:** `/home/hizal/trainingWeb`  
**Isolated UAT Reference Copy:** `/home/hizal/trainingWeb/.runtime/f1-uat-app` (Bubblewrap `uat-jail`)  
**Review Mode:** **READ-ONLY TECHNICAL & GOVERNANCE REVIEW ONLY**  
**Stage Verdict:** **STAGE F1-P — REVIEW COMPLETED / APPROVALS PENDING**

> [!IMPORTANT]
> Stage F1-P confirms that provisional assessment functionality was demonstrated in an isolated Bubblewrap sandbox, clarifies critical documentation discrepancies (`75%` fixture threshold, `6` vs `245` certificate PDF counts, drifted approval IDs, and test/PDF reporting gaps), identifies specific migration and PDF hardening fixes required prior to staging, and protects recovered databases (`company_training` and `company_training_staging`) 100% unmodified. **F1 assessment management remains INACTIVE in the normal application, NOT approved for production, and NO host/staging code or database was altered.**

---

## Deliverables Index

- [1. Passing-Score Decision (`75.00%` Investigation)](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-passing-score-decision.md)
- [2. Ten-Area Assessment Policy Ratification (`F1.1`–`F1.10`)](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-assessment-policy-ratification.md)
- [3. Canonical Approval Register Reconciliation](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-approval-register-reconciliation.md)
- [4. Certificate PDF Inventory & Discrepancy Reconciliation](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-certificate-pdf-inventory.md) (+ [certificate-pdf-inventory-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-p/certificate-pdf-inventory-summary.json))
- [5. PDF Staging, Atomicity & Failure Recovery Review](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-pdf-atomicity-review.md)
- [6. Exact Source-Code Diff Inventory](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-source-diff-inventory.md) (+ [source-diff-manifest.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-p/source-diff-manifest.json))
- [7. Schema Migration Review (`2026_11_13_001741` vs Stage 2A & Active DB)](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-schema-migration-review.md)
- [8. Historical Data Compatibility Review](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-historical-data-compatibility.md)
- [9. Backup & Restoration Readiness + 15-Step Runbook](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-backup-restoration-readiness.md)
- [10. Non-Production Staging Promotion Plan (`company_training_f1_staging`)](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-staging-promotion-plan.md)
- [11. Separate Owner/Company Approval Package (`F1-POLICY` through `F1-PRODUCTION`)](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-staging-approval-package.md)
- [12. Go/No-Go Readiness Checklist (13-Row Matrix)](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-go-no-go-checklist.md)
- [13. Remaining Independent Approval Requests (`F2, F3, D, E, A, B, C, G1–G3`)](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-remaining-approval-requests.md)

---

## Section 26 Mandatory Review Questions (1–20)

### 1. Was F1 isolated UAT successfully verified?
**Yes — strictly within the disposable Bubblewrap-isolated UAT sandbox (`uat-jail` / MySQL `33061`) against provisional requirements, with residual pre-staging findings.** Feature logic, two-person separation, Filament validation modal rendering (Defect 9), pre-commit/rollback temp-PDF safety tests (Defect 10), RBAC controls, mobile accessibility, MySQL concurrency locking, and bit-for-bit host preservation (`all_preserved: true`) were all demonstrated in isolation. However, isolated UAT verification does **not** prove production readiness or grant promotion approval.

### 2. Does the existing evidence support the reported 517/517 tests and 8/8 browser journeys?
**Yes for the headline totals, with four documented evidence-integrity caveats:**
- **Totals verified:** Raw PHPUnit execution output inside `uat-jail` confirms `OK (517 tests, 2741 assertions)` in `00:41.462`, and [browser-journeys-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/browser-journeys-results.json) + `11` PNG screenshots confirm `8/8` browser journeys, `5` touch targets (`height: 44`), and `0` axe critical/serious violations.
- **Caveats uncovered in F1-P:**
  1. [uat-resume-01-regression-results.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-regression-results.md#L41-L51) misstated per-file suite breakdown counts (`F1AssessmentIntegrationTest` has `21` test methods in source vs `43` printed; `F1AssessmentPolicyBoundaryTest` has `9` vs `13` printed) and listed non-existent grouped filenames (`AttendanceAndCompletionTest.php`, `AdminAuthorizationTest.php`, `PaymentFlowTest.php`).
  2. Browser journeys executed prior to final Pint formatting / concurrency test edits (no runtime logic changed, though exact sequencing order should be kept clean in staging with exported JUnit XML logs).
  3. Because `uat-jail` isolates network access (`--unshare-net`), `.runtime/f1-uat/composer-audit.json` (`84 B`) reflected pre-sandbox state rather than a live online Packagist check (though lockfile already showed patched dependencies).
  4. [uat-resume-01-pdf-safety.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-pdf-safety.md#L27-L69) printed inaccurate code snippets (`dompdf.wrapper`, `random_bytes(12)`, extra `finalizeTempPdf` check) that differ from real UAT source ([CertificatePdfService.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L221-L262)).

### 3. Was 75% merely a UAT score threshold or approved company policy?
**Strictly a fictional UAT fixture score (`seed-browser.php`, `run_all_browser_journeys.py`, and test helper defaults), NOT an approved company policy and NOT a code default.** Recovered databases have `0/12` assessed courses (`passing_score = NULL`), UAT service/form code removed the normal codebase's silent `60.00%` fallback completely, and UAT boundary tests actively verified varying per-programme marks (`75%`, `80%`, `90%`, `70%`, `null` blocked). Misleading phrasing in two UAT-RESUME-01 summary docs (`"75% passing score"` / `"70.00% vs 75.00%"`) was erroneous shorthand. *(See [f1-p-passing-score-decision.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-passing-score-decision.md).)*

### 4. What exact passing-score decision must the company make?
Management must formally select under **Approval `F1-POLICY`** between:
- **Option A (Recommended — matches UAT):** Explicit per-programme `passing_score` (`0.00`–`100.00`, 2 decimals) mandatory whenever `has_assessment = true`, zero global/default fallback (`60%` or `75%`), blocking scoring and certification when missing, and zero backfill of existing courses.
- **Option B (Alternative):** Explicitly ratify a documented company-standard UI benchmark in writing (protecting course exceptions, requiring a minor UI adjustment only if wanted).

### 5. Are all ten F1 business policy areas ready for sign-off?
**Yes, prepared for owner decision — none is yet approved.** Areas `F1.1`–`F1.4` and `F1.6`–`F1.9` match the UAT implementation directly. `F1.5` highlights separating administrative `Rejected` returns from `Approved — Failed` assessment outcomes (and fixing the migration `'pending'` default). **`F1.10` additionally requires explicit company choices** on legal/audit **retention period (`N` years)** and **actor foreign-key deletion behavior** (`ON DELETE RESTRICT` + staff deactivation vs `ON DELETE SET NULL`). *(See [f1-p-assessment-policy-ratification.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-assessment-policy-ratification.md).)*

### 6. Which approval identifiers were inconsistent, and how were they reconciled?
Later UAT reports drifted from Stage 2D IDs by introducing `F1-Host` (blending policy, staging, and host), reusing `Approval D` for *Historical Held Reservations* (Stage 2D `D` means *Old-Computer Database Recovery*, while `E` means *Historical Reservations*), and renaming external integrations `E1/E2/E3` with live-payment references (Stage 2D uses `A` Stripe TEST, `B` email sandbox, `C` scheduler, `G3` production deploy). All canonical Stage 2D meanings (`F1, F2, F3, D, E, A, B, C, G1, G2, G3`) were restored and `F1` was cleanly partitioned into **`F1-POLICY`**, **`F1-STAGING-PLAN`**, **`F1-STAGING-EXEC`**, **`F1-STAGING-ACCEPT`**, **`F1-HOST`**, and **`F1-PRODUCTION`**. *(See [f1-p-approval-register-reconciliation.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-approval-register-reconciliation.md).)*

### 7. Why did certificate PDF counts differ between previous reports?
**They counted completely different populations:**
- **`6`** = Actual production certificate PDFs in `storage/app/private/certificates/*.pdf`, matching **6/6 rows** in `company_training.certificates` (`0` missing, `0` unlinked).
- **`245`** = **All `.pdf` files across every subdirectory under `storage/app/private/` combined**: `6` certificates + `237` receipts (`receipts/*.pdf`) + `1` training brochure (`trainings/*.pdf`) + `1` Livewire temp upload PDF (`livewire-tmp/`). `.runtime/f1-s/f1s_fingerprint.php` stored this all-private-PDF scan under `$certPdfs`/`certificate_pdf_count`, causing `uat-resume-01-preservation-report.md` to mislabel all `245` PDFs as certificates.
- **`253`** = Total files of *all extensions* inside `storage/app/private/` (`245` PDFs + `1` `.webp` + `6` `.json` + `1` `.gitignore`).
- Separately verified: `1` staging certificate PDF in `storage/app/staging/private/certificates/*.pdf` (`STORAGE_NAMESPACE=staging` -> `1/1` `company_training_staging.certificates`) plus `1 + 1` pre-Phase-8 orphaned legacy PDFs untouched in `storage/app/public/certificates/` and `storage/app/staging/public/certificates/` (`10,494 B`, `a5756de31c51`). *(See [f1-p-certificate-pdf-inventory.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-certificate-pdf-inventory.md).)*

### 8. What PDF write/commit failure windows remain?
Across the **15 analyzed windows**, `prepareTempPdf()` pre-write collision block and transactional rollback `.tmp` cleanup (`catch`) are test-verified, **while critical failure windows remain unverified or require design fixes** ([f1-p-pdf-atomicity-review.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-pdf-atomicity-review.md)):
1. **`config/filesystems.php` sets `'throw' => false`:** Disk-full/permission errors on `put()`, `move()`, and `delete()` return boolean `false` silently without throwing.
2. **`finalizeTempPdf()` omits post-lock `exists()` check:** Under `allowOverwrite: false`, POSIX `rename()`/`move()` silently overwrites if a target appeared between `prepareTempPdf()` and `afterCommit`.
3. **Commit/post-commit crash windows (Windows 3, 6, 7):** Failure inside `afterCommit` leaves committed `Certificate` rows with missing canonical PDFs and leaked `.tmp` files; no durable pending/finalized state or automated orphan reaper exists.
4. **Pre-commit email hazard (Window 13):** `NotificationService::sendCertificateIssued()` executes inside `DB::transaction` *before* commit and *before* `finalizeTempPdf()`.
5. **`revokeCertificate()` destructive gap (Window 15):** Runs outside DB transaction and `Gate::authorize()`, deletes the historical canonical PDF *before* calling `move()`, risking permanent total PDF loss on mid-step failure and destroying original valid bytes.
6. **Untested concurrency/driver paths (Windows 11, 14):** Dual-worker simultaneous `issueCertificate()` and non-POSIX/S3 move behavior remain untested.

### 9. Is the staged-PDF mechanism sufficient for future staging, or are further changes recommended?
**Further pre-staging hardening changes ARE recommended** (before `F1-STAGING-ACCEPT`, and critically before `F1-HOST`/`F1-PRODUCTION`): enforce `'throw' => true` / explicit boolean assertions on storage I/O, add post-lock non-overwrite checks + atomic promotion without pre-deleting canonical files, move `sendCertificateIssued()` cleanly post-commit/post-PDF, fix `revokeCertificate()` transaction & authorization gaps, add a dual-worker issuance concurrency test + orphan `.tmp` reconciliation, and preserve durable PDF completion verification. *(See Section 12 of [f1-p-pdf-atomicity-review.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-pdf-atomicity-review.md).)*

### 10. Which files must be promoted from UAT?
Only the **11 F1 domain/UI/test sources** (+ **1 remediated migration** + **1 target-adapted concurrency test**, regenerating **`public/build/*`** via `npm run build` on target):
- `app/Enums/AssessmentStatus.php`, `app/Services/AssessmentService.php`, `app/Models/TrainingCompletionRecord.php`, `app/Services/CertificateEligibilityService.php` *(with residual fixes)*, `app/Services/CertificatePdfService.php` *(with hardening)*, `app/Filament/Resources/Trainings/TrainingResource.php`, `app/Filament/Pages/ManageTrainingCompletions.php`, `resources/views/filament/pages/{manage-completions,assessment-management,assessment-history}.blade.php` *(rebuild Vite assets on target)*, remediated F1 migration derived from `2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php`, plus tests `CertificateAndEvaluationTest.php`, `F1AssessmentIntegrationTest.php`, `F1AssessmentPolicyBoundaryTest.php`, and env-adapted `F1AssessmentConcurrencyTest.php`. *(Full table + hashes in [f1-p-source-diff-inventory.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-source-diff-inventory.md).)*

### 11. Which UAT files must never be promoted?
All **18 UAT-only isolation, harness, and config files** plus sandbox data must NEVER be promoted: `.env`, `.env.testing`, `.phpunit.result.cache`, `phpunit.xml`, `artisan`, `public/index.php`, `bootstrap/app.php`, `bootstrap/providers.php`, `bootstrap/uat_phpunit_bootstrap.php`, `bootstrap/uat_prebootstrap_guard.php`, `app/Providers/UatIsolationServiceProvider.php`, the `5` exit-78 `bin/*` guard stubs, `UAT_JAIL_*` edits in `PostAuditAdministrativeConcurrencyTest.php` and `RegistrationLifecycleAndConcurrencyTest.php`, Bubblewrap `.runtime/f1-s/` / `.runtime/f1-uat/` scripts, UAT `APP_KEY`/users/schemas, logs, `vendor/`/`node_modules/` copies, and `.tmp` files.

### 12. What exact F1 schema changes are proposed?
On `training_completion_records` (`12` columns, `4` actor FKs -> `users(id)`, `1` index `completion_session_assessment_status_index`):
- `assessment_status` (`varchar(32)` — **must remediate default from `'pending'` to `'not_required'`**), `assessment_attempt` (`tinyint unsigned default 0`), `assessment_revision` (`int unsigned default 0`), `assessment_passing_score` (`decimal(5,2) null`), `assessment_{entered,submitted,reviewed,approved}_by` (`bigint unsigned null` FKs), and `assessment_{entered,submitted,reviewed,approved}_at` (`timestamp null`).
- Requires parameterizing `assertIsolatedRuntime()` away from port `33061` and ratifying FK delete behavior (`restrictOnDelete()` vs `nullOnDelete()` under `F1.10`). *(See [f1-p-schema-migration-review.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-schema-migration-review.md).)*

### 13. Are existing historical completion records compatible?
**Yes after fixing the migration default, with zero assessed conflicts today:** `company_training` (`6` completed rows) and `company_training_staging` (`1` completed row) both belong solely to non-assessed courses (`0/12` `has_assessment = 1`, `0` scores, all `approved_by/at` populated). Initializing existing rows with `'pending'` (as current UAT DDL does) would conflict semantically with finalized non-assessed records; setting default **`'not_required'`** resolves this cleanly without modifying historical rows or fabricating actors. *(See [f1-p-historical-data-compatibility.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-historical-data-compatibility.md).)*

### 14. Are legacy `assessment_passed` flags treated safely?
**Yes:** Currently `0` recovered rows have `assessment_passed = 1`, and UAT `CertificateEligibilityService::evaluate()` + `AssessmentService::hasApprovedPassingAssessment()` strictly reject `assessment_passed = 1` or `Exempted` status unless backed by `assessment_status = 'approved'`, `assessment_attempt = 1`, matching `assessment_passing_score`, and distinct non-null entrant/submitter/approver FKs. No legacy boolean is auto-promoted and zero missing marks are backfilled with `60%` or `75%`.

### 15. What backup evidence is available?
- **Nov 10 (`09:03`):** `.runtime/post-migration-stabilization/backups/` has `8/8` `SHA256SUMS` passing (`company_training.sql`, `company_training_staging.sql`, `storage.tar.gz`, source, env, lockfiles), **but is 3 days stale**, predates Nov 12 certificate `id=2` file mtime (`12:15:12 MYT`), and includes a **`0`-byte `old-mysql-volume.tar`**.
- **Nov 12 (`11:39`):** `.runtime/post-audit-stage-1/backups/` has newer SQL dumps (`597K` / `182K`), **but lacks `SHA256SUMS` and lacks `storage.tar.gz`**, and still predates Nov 12 `12:15` certificate activity.
- **Binlogs:** `.runtime/backups/binlog-archive/` stops Oct 31 / Nov 2 (`9c0de974...`); live `33060` writes local binlogs (`binlog.000001..000005` through Nov 13 `08:23:41`) with continuous off-host shipping inactive. *(See [f1-p-backup-restoration-readiness.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-backup-restoration-readiness.md).)*

### 16. Has backup restoration actually been demonstrated, or is it still required?
**Still required for current state.** Historical PITR tests ran on Oct 31 old-container snapshots, not the current Nov 10 / Nov 12 / Nov 13 state (`company_training` + `company_training_staging` + certificate PDFs). A fresh synchronized SQL + PDF backup with verified `SHA256SUMS` and a complete scratch-database + PDF-hash restoration drill (Steps 1–14 of our runbook) is a mandatory blocker before `F1-STAGING-EXEC`.

### 17. What is the recommended isolated staging target?
A newly provisioned dedicated environment **`f1-staging`** targeting MySQL `127.0.0.1:33062` / schema **`company_training_f1_staging`**, least-privilege user `f1_staging_app@127.0.0.1`, clean code copy under `.runtime/f1-staging/app`, isolated `STORAGE_NAMESPACE=f1_staging`, dedicated `APP_KEY`, `CACHE_PREFIX`/`SESSION_COOKIE`, isolated log/backup dirs, loopback bind `127.0.0.1:8032`, `MAIL_MAILER=array`, disabled cron/Stripe, and sanitized/synthetic data — **explicitly keeping recovered `company_training_staging` untouched**. *(See [f1-p-staging-promotion-plan.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-staging-promotion-plan.md).)*

### 18. What approvals must be granted before staging execution?
**Three separate sequential approvals** ([f1-p-staging-approval-package.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-staging-approval-package.md)):
1. **`F1-POLICY`** (ratification of `F1.1`–`F1.10`, passing-score Option A/B, and actor FK/retention decisions).
2. **`F1-STAGING-PLAN`** (sign-off on proposed `company_training_f1_staging` architecture, remediations, and 7-stage plan).
3. **`F1-STAGING-EXEC`** (explicit execution authorization naming `company_training_f1_staging` after fresh backup + scratch restore drill verification).
*(Subsequent progression still requires **`F1-STAGING-ACCEPT`**, independent **`F1-HOST`**, and independent **`F1-PRODUCTION`** + gates **`F2, F3, D, E, A, B, C, G1, G2, G3`**.)*

### 19. Were either recovered database, application source, cache or original log modified during F1-P?
**No — zero modifications (`all_preserved: true`).** Only read-only filesystem/SHA-256 inspection and `SET TRANSACTION READ ONLY` PDO queries ran; `.runtime/f1-s/f1s_fingerprint.php compare` confirmed `0` changes across `company_training` (`46` tables), `company_training_staging` (`46` tables), `17` cache rows, `storage/app/{private,public}`, `.env*`, `671` tracked code/report files, `14` active migrations, and `2,496,872`-byte `laravel.log`. Only the requested Stage F1-P review reports and sanitized JSON manifests under `docs/post-audit-repair/` were created.

### 20. Were any application tests, migrations, deployments or external connections executed?
**No.** Zero PHPUnit suites, zero Playwright browsers, zero migrations, zero seeders, zero backups/restores, zero Artisan/Boost cache commands, zero Stripe/SMTP external calls, zero schedulers, and zero deployments were executed during Stage F1-P.

---

## Final Verdict

**STAGE F1-P — REVIEW COMPLETED / APPROVALS PENDING**
