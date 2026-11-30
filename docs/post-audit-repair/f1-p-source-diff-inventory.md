# Stage F1-P — Exact Source-Code Diff Inventory & Promotion Classification

**Document ID:** `F1-P / PART E (Sections 13–14)`  
**Scope:** Exhaustive SHA-256 comparison of `/home/hizal/trainingWeb` (Normal) vs `/home/hizal/trainingWeb/.runtime/f1-uat-app` (Isolated UAT), excluding `.git/`, `vendor/`, `node_modules/`, `.runtime/`, `storage/{app,framework,logs}/`, and `bootstrap/cache/`.  
**Machine-Readable Manifest:** [source-diff-manifest.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-p/source-diff-manifest.json)  
**Compliance:** Zero files merged, copied, or edited in either workspace during F1-P.

---

## 1. Whole-Tree SHA-256 Reconciliation Summary

| Metric | Count | Reconciliation Proof |
|---|---:|---|
| **Identical files (both trees)** | **468** | Includes identical `routes/*`, `app/Policies/*`, `app/Http/Controllers/*`, `app/Services/AttendanceService.php`, `app/Models/Training.php`, `config/*`, `public/build/assets/app-D4GxJqVu.js`, and all `14` base migrations. |
| **Modified files (present in both, SHA-256 differs)** | **23** | `7` core/test files + `1` generated Vite `public/build/manifest.json` + `15` UAT isolation/harness/env files. |
| **Common paths total** | **491** | `468 + 23 = 491`. |
| **UAT-only added files** | **13** | `8` core F1/migration/test files + `3` UAT isolation files + `2` compiled Vite CSS assets (`app-C7XqjWSb.css`, `theme-CDQnki2G.css`). |
| **Total UAT workspace tree scanned** | **504** | `491 + 13 = 504`. |
| **Host-only files** | **1,109** | `.agents` (`281`), `.claude` (`99`), `.codex` (`2`), `.grok` (`96`), `.hallmark` (`63`), `.impeccable` (`147`), `docs/` (`367`), `storage/backups_phase3|5` (`29`), superseded host Vite CSS (`2`), misc `.env*`/root meta (`23`). |
| **Total Normal workspace tree scanned** | **1,600** | `491 + 1,109 = 1,600`. |

> [!NOTE]
> Earlier summary [uat-resume-01-remaining-approvals.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-remaining-approvals.md#L47-L54) omitted `app/Enums/AssessmentStatus.php`, `app/Models/TrainingCompletionRecord.php`, `app/Filament/Resources/Trainings/TrainingResource.php`, `resources/views/filament/pages/assessment-history.blade.php`, the `public/build/` Vite rebuild outputs, and misnamed the migration file (`2026_11_13_000001_...` instead of `2026_11_13_001741_...`). The authoritative list is strictly the full SHA-256 diff table below.

---

## 2. Complete Diff Inventory Table (`23` Modified + `13` UAT-Only Added Files)

*(Hashes are 64-character SHA-256 digests; truncated display prefixes correspond 1:1 with full hashes in [source-diff-manifest.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-p/source-diff-manifest.json).)*

### A. Files to Promote (After Required Remediations & Rebuilding Target Assets)

| File | Normal version (`bytes` / `sha256[:12]`) | UAT version (`bytes` / `sha256[:12]`) | Change category | Dependencies | Promotion recommendation |
|---|---|---|---|---|---|
| [AssessmentStatus.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Enums/AssessmentStatus.php) | *(absent)* | `1,365` / `2862a800f348` | Required F1 functionality | PHP 8.5 backed enum (`not_required`, `pending`, `draft`, `submitted`, `approved`, `rejected`) | **PROMOTE** *(clean new domain enum)* |
| [AssessmentService.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php) | *(absent)* | `18,971` / `2fd1e7b4011a` | Required F1 functionality | `AssessmentStatus`, `TrainingCompletionRecord`, `CertificateEligibilityService`, `AuditLog` | **PROMOTE** *(subject to `F1-POLICY` ratification)* |
| [TrainingCompletionRecord.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Models/TrainingCompletionRecord.php) | `2,437` / `92b7d36665ff` | `4,085` / `8b6ab9ed1ff3` | Supporting model/schema change | `AssessmentStatus`, `2026_11_13_001741` schema columns & actor `users` FKs | **PROMOTE** *(requires F1 migration applied in lockstep)* |
| [CertificateEligibilityService.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php) | `17,935` / `36085776c7e5` | `20,689` / `254d7f6aa862` | Required security fix | `AssessmentService`, `CertificatePdfService`, `Training`, `Registration`, `NotificationService` | **PROMOTE AFTER RESIDUAL FIXES** *(removes `?? 60.00`, `Exempted` bypass, boolean bypass & wires `prepareTempPdf`/`afterCommit` `finalizeTempPdf`; fix `sendCertificateIssued` pre-commit timing & `revokeCertificate()` Gate/tx/overwrite)* |
| [CertificatePdfService.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php) | `16,407` / `e33be5354a2f` | `18,830` / `6e45de6d2d15` | Required PDF safety fix | `config/filesystems.php` (`'local'` disk) | **PROMOTE AFTER HARDENING** *(adds `.tmp/` staging; enforce `'throw' => true` / bool check on `put`/`move`/`delete`, add post-lock `exists()` check inside `finalizeTempPdf`, avoid `delete()` before `move()`)* |
| [TrainingResource.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Resources/Trainings/TrainingResource.php) | `11,730` / `d54761b888db` | `12,045` / `14e8f71036e1` | Required F1 functionality | `Training` model, `F1.4` policy decision | **PROMOTE** *(removes `->default(60.00)`, adds regex + `required` when assessed)* |
| [ManageTrainingCompletions.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Pages/ManageTrainingCompletions.php) | `8,876` / `f8f3bd214734` | `18,770` / `e05fbeb20140` | UI change | `AssessmentService`, Filament `Action`/`Schema`, `certificates.manage` Gate, `manage-completions.blade.php` | **PROMOTE** *(includes Defect 9 modal fix & F1.10 RBAC score hiding)* |
| [manage-completions.blade.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/resources/views/filament/pages/manage-completions.blade.php) | `21,652` / `df934c7a39fe` | `22,666` / `cc05913bad5c` | UI change | `assessment-management.blade.php`, Tailwind v4 build (`min-h-11`) | **PROMOTE** *(triggers Vite rebuild on target)* |
| [assessment-management.blade.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/resources/views/filament/pages/assessment-management.blade.php) | *(absent)* | `8,571` / `b1e85f3028cf` | UI change | `ManageTrainingCompletions` actions, Tailwind CSS | **PROMOTE** *(triggers Vite rebuild on target)* |
| [assessment-history.blade.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/resources/views/filament/pages/assessment-history.blade.php) | *(absent)* | `1,448` / `9b536a24b1b6` | UI change | `ManageTrainingCompletions::assessmentHistoryAction` | **PROMOTE** |
| [2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/database/migrations/2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php) | *(absent)* | `3,950` / `4f7db7b81e01` | Unresolved or risky change | `training_completion_records`, `users`, `audit_logs` | **PROMOTE ONLY AFTER REMEDIATION** *(hardcodes `33061` + `f1-uat`, defaults `assessment_status` to `'pending'` instead of `'not_required'`, switches actor FKs to `restrictOnDelete()` — see [f1-p-schema-migration-review.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-schema-migration-review.md))* |
| `public/build/manifest.json` + UAT CSS (`app-C7XqjWSb.css`, `theme-CDQnki2G.css`) | `557` / `fba2dfb1b739` (+host CSS `app-Bx-5RNnt.css`, `theme-BQCOjUWA.css`) | `557` / `1c212c03ef65` (`126,602` & `733,659` B) | UI change | `resources/css/*`, `resources/views/filament/pages/*.blade.php`, Node/Vite 8.3.5 | **REBUILD ON TARGET** *(run `npm run build` during promotion instead of copying compiled binary blobs verbatim)* |
| [CertificateAndEvaluationTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php) | `25,614` / `4e5a37136c55` | `28,723` / `3f323ece433b` | Test-only change | F1 services & PDF safety | **PROMOTE (TESTS)** |
| [F1AssessmentIntegrationTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentIntegrationTest.php) | *(absent)* | `21,928` / `88db0435aa36` | Test-only change | F1 services, Livewire/Filament | **PROMOTE (TESTS)** |
| [F1AssessmentPolicyBoundaryTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentPolicyBoundaryTest.php) | *(absent)* | `11,456` / `76d1b27e1516` | Test-only change | `AssessmentService`, `CertificateEligibilityService`, roles | **PROMOTE (TESTS)** |
| [F1AssessmentConcurrencyTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentConcurrencyTest.php) | *(absent)* | `8,612` / `5f7547d29773` | Unresolved or risky change *(Test-only)* | Hardcodes port `33061` ([L45](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentConcurrencyTest.php#L45)) & `UAT_JAIL_*` ([L76-78](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentConcurrencyTest.php#L76-L78)) | **PROMOTE (TESTS) ONLY AFTER TARGET ENV ADAPTATION** |

### B. Files That Must NEVER Be Promoted (`18` UAT-Only Isolation, Harness & Config Files)

| File | Normal (`bytes` / `sha256[:12]`) | UAT (`bytes` / `sha256[:12]`) | Change category | Dependencies | Promotion recommendation |
|---|---|---|---|---|---|
| `.env` | `2,169` / `e9f2a28158f5` | `1,189` / `326fe584e646` | Environment-specific configuration | UAT `APP_KEY`, `33061`, `8031` | **DO NOT PROMOTE** *(Forbidden secret/key overwrite)* |
| `.env.testing` | `1,374` / `39884ade0f22` | `1,200` / `baae23c5a407` | Environment-specific configuration | `company_training_testing` (`33061`) | **DO NOT PROMOTE** |
| `.phpunit.result.cache` | `94,994` / `4261421e2e6f` | `67,533` / `3966c59b8eb0` | UAT-only isolation code *(cache)* | PHPUnit local cache | **DO NOT PROMOTE** |
| `phpunit.xml` | `1,432` / `a380e6c0999e` | `1,379` / `17a152a514b0` | UAT-only isolation code | Switches bootstrap to `uat_phpunit_bootstrap.php` & strips `STORAGE_NAMESPACE="testing"` | **DO NOT PROMOTE** |
| `artisan` | `425` / `f91a517c0c5d` | `530` / `047d1a576af2` | UAT-only isolation code | Requires `bootstrap/uat_prebootstrap_guard.php` | **DO NOT PROMOTE** |
| `public/index.php` | `543` / `eba77cba3969` | `648` / `e64a3f2ab164` | UAT-only isolation code | Requires `bootstrap/uat_prebootstrap_guard.php` | **DO NOT PROMOTE** |
| `bootstrap/app.php` | `1,164` / `f5cce82c9976` | `1,261` / `6734474c3528` | UAT-only isolation code | Calls `UatPreBootstrapGuard::enforce()` | **DO NOT PROMOTE** |
| `bootstrap/providers.php` | `167` / `b6999bf8a4ae` | `254` / `da1ad1858b20` | UAT-only isolation code | Registers `UatIsolationServiceProvider` | **DO NOT PROMOTE** |
| `bootstrap/uat_phpunit_bootstrap.php` | *(absent)* | `171` / `0186322c4db4` | UAT-only isolation code | Loads `uat_prebootstrap_guard.php` | **DO NOT PROMOTE** |
| `bootstrap/uat_prebootstrap_guard.php` | *(absent)* | `27,673` / `0f8f9bffc7c5` | UAT-only isolation code | Hardcodes `/uat/app`, `33061`, `APP_KEY` hash blocklists | **DO NOT PROMOTE** |
| `app/Providers/UatIsolationServiceProvider.php` | *(absent)* | `3,640` / `947cb90bc402` | UAT-only isolation code | Requires `UAT_JAIL_ACTIVE` & port `33061` | **DO NOT PROMOTE** |
| `bin/configure-local.php` | `1,783` / `3e7efe695938` | `1,897` / `770f80f9bb02` | UAT-only isolation code | Exit-78 fail-closed stub | **DO NOT PROMOTE** |
| `bin/local-db` | `1,317` / `becea19acba3` | `1,418` / `c9050172b63f` | UAT-only isolation code | Exit-78 fail-closed stub | **DO NOT PROMOTE** |
| `bin/recovery-db` | `2,459` / `71f6e2eeafb2` | `2,563` / `871cf2010cdb` | UAT-only isolation code | Exit-78 fail-closed stub | **DO NOT PROMOTE** |
| `bin/run-pitr-drill.sh` | `169` / `7355f2b50a93` | `267` / `f66f18b8a9d6` | UAT-only isolation code | Exit-78 fail-closed stub | **DO NOT PROMOTE** |
| `bin/ship-mysql-binlogs.sh` | `168` / `dd80231212b1` | `270` / `ae4e23189876` | UAT-only isolation code | Exit-78 fail-closed stub | **DO NOT PROMOTE** |
| `PostAuditAdministrativeConcurrencyTest.php` | `5,971` / `cfd85f4c358a` | `6,294` / `551976b4bd51` | UAT-only isolation code *(harness)* | Rewrites child workers to `artisan tinker --execute` + `UAT_JAIL_*` | **DO NOT PROMOTE** *(Keep clean host concurrency runner)* |
| `RegistrationLifecycleAndConcurrencyTest.php` | `15,457` / `4b5939d74d13` | `16,058` / `53aec92082b4` | UAT-only isolation code *(harness)* | Rewrites child workers to `artisan tinker --execute` + `UAT_JAIL_*` | **DO NOT PROMOTE** *(Keep clean host concurrency runner)* |

---

## 3. Hardcoded UAT Assumptions Flagged for Integration Stage

1. **`2026_11_13_001741` Migration Runtime Lock ([L66-L75](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/database/migrations/2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php#L66-L75)):** Hardcodes `company_training_f1_uat`/`company_training_testing`, `(int) $connection->getConfig('port') !== 33061`, and `app()->environment(['f1-uat', 'testing'])`. Any attempt to copy this file directly to staging (`33062`/`33060`) immediately aborts with `RuntimeException`.
2. **`F1AssessmentConcurrencyTest.php` Worker Runner ([L45, L76-78](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentConcurrencyTest.php#L45)):** Refuses execution unless DB port is `33061` and injects `UAT_JAIL_*` environment variables when spawning child PHP subprocesses.
3. **Unchanged Routes & Policies Verified:** `routes/web.php`, `routes/console.php`, `app/Policies/TrainingPolicy.php`, `CertificateVerificationController.php`, and `ParticipantCertificateController.php` are byte-for-byte identical between Normal and UAT (all F1 security checks use `Gate::authorize('certificates.manage')` rather than new public endpoints).

---

## 4. Explicit Exclusion Register (Prohibited Non-Code & Infrastructure Artifacts)

The following UAT/sandbox artifacts are **strictly excluded** from any staging or host promotion:
- UAT `.env`, `.env.testing`, UAT `APP_KEY`, and `.runtime/f1-s/forbidden_app_key_hashes.json` secrets
- UAT user accounts (`admina@f1-uat.example.test`, `adminb@f1-uat.example.test`, `reg@f1-uat.example.test`, etc.) and synthetic trainees seeded by `.runtime/f1-uat/seed-browser.php`
- `.runtime/f1-uat/mysql/` disposable MySQL schemas, fixtures, and `qa/` helper scripts (`run_all_browser_journeys.py`, `run_server_and_script.sh`)
- `bootstrap/uat_prebootstrap_guard.php`, `bootstrap/uat_phpunit_bootstrap.php`, `app/Providers/UatIsolationServiceProvider.php`, and Bubblewrap launcher `.runtime/f1-s/bin/uat-jail` (`/uat/app`, `/uat/runtime` mount topology)
- `certificates/.tmp/` temporary PDFs, `.runtime/f1-uat-app/storage/logs/laravel.log`, `.phpunit.result.cache`, `bootstrap/cache/*`, and copied `vendor/` / `node_modules/` directories
- F1-S canary test scripts and synthetic overlays under `.runtime/f1-s/`
