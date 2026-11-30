# Stage F1-P — Non-Production Staging Promotion Plan (Documentation Only)

**Document ID:** `F1-P / PART H (Sections 20 & 21)`  
**Governance Guardrail:** **THIS DOCUMENT PROPOSES A FUTURE NON-PRODUCTION TARGET AND SEQUENCE ONLY.** No target exists or is authorized merely because it is specified here. `company_training_staging` on `127.0.0.1:33060` is **recovered company data** and MUST remain protected — it is **NOT** used as a disposable promotion scratchpad.

---

## 1. Section 20 — Proposed Dedicated Isolated Non-Production Target Specification

Instead of mutating `company_training_staging` on port `33060` or reusing the temporary UAT Bubblewrap copy (`.runtime/f1-uat-app`), a clean, dedicated staging-rehearsal environment is proposed below under **Approval `F1-STAGING-EXEC`**:

| Attribute | Proposed Value / Technical Specification | Why Chosen / Protection Guarantee |
|---|---|---|
| **1. Environment Name** | `f1-staging` (`APP_ENV=staging`) — Schema: **`company_training_f1_staging`** | Explicitly distinct from `company_training`, `company_training_staging`, and `company_training_f1_uat`; zero ambiguity across `.env`, migrations, and logs. |
| **2. Database Instance** | Dedicated isolated MySQL `8.4.13` daemon bound exclusively to `127.0.0.1:33062` with dedicated datadir `.runtime/f1-staging/mysql/data` and socket `.runtime/f1-staging/mysql/mysql.sock` (no access to `33060` or `33061`). | Eliminates port/credential/metadata collision with recovered host MySQL (`33060`), ensuring DDL locks or failures can never touch `company_training` or `company_training_staging`. |
| **3. Approved Database Credentials** | Dedicated least-privilege MySQL user `f1_staging_app@127.0.0.1` granted privileges **exclusively** on `company_training_f1_staging.*` (and `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES` — no `SUPER`, no `PROCESS`/`SHOW DATABASES` outside schema, zero grants on `company_training*`). | Enforces storage-engine-level isolation even if PHP/Artisan misconfigures a connection; preserves MySQL 8.4 non-`SUPER` parity. |
| **4. Application Working Tree** | Fresh clean copy of `/home/hizal/trainingWeb` provisioned at `/home/hizal/trainingWeb/.runtime/f1-staging/app` (excluding `.env*`, `storage/logs`, host `storage/app/private` real certificates, `.git`, and all UAT-only isolation/Bubblewrap files). | Separates runtime code, OPcache, `vendor/`, compiled `public/build/`, and `bootstrap/cache/` completely from normal `/home/hizal/trainingWeb`. |
| **5. Storage Roots** | `STORAGE_NAMESPACE=f1_staging` under `/home/hizal/trainingWeb/.runtime/f1-staging/app/storage/app/f1_staging/{private,public}` (with `.gitignore` markers and synthetic `.tmp` isolation). Real production PDFs in `/home/hizal/trainingWeb/storage/app/private` remain read-only/unmounted. | Guarantees staged certificate PDF writes/revokes never touch the `6` production or `1` staging historical certificates. |
| **6. `APP_KEY` Handling** | Freshly generated random staging-only `base64:` `APP_KEY` stored solely in `.runtime/f1-staging/app/.env` (`0600`), verified distinct via SHA-256 comparison against host `.env` and `.env.staging` keys. | Prevents cross-environment session/signed-URL replay and protects host encryption key confidentiality. |
| **7. Cache / Session Separation** | Dedicated database cache/session tables inside `company_training_f1_staging` (not `33060`), plus unique `CACHE_PREFIX=f1_staging_cache_` and `SESSION_COOKIE=training_f1_staging_session`. | Guarantees Filament login cookies and `roster:`/`boost` cache entries cannot affect `company_training.cache`. |
| **8. Backup Location** | Confidential root-owned/operator-`0700` backup store outside web storage: `/home/hizal/trainingWeb/.runtime/f1-staging/backups/<YYYYMMDD-HHMMSS>/` (`0600` files + `SHA256SUMS`), capturing clean pre-migration baseline of both protected `33060` DBs AND the initialized `33062` staging snapshot. | Keeps backups completely unreachable via HTTP/web roots and verifiable prior to DDL execution. |
| **9. Logging** | Dedicated `LOG_CHANNEL=single` writing exclusively to `/home/hizal/trainingWeb/.runtime/f1-staging/app/storage/logs/laravel.log` (`LOG_LEVEL=info`), monitored independently of `/home/hizal/trainingWeb/storage/logs/laravel.log`. | Zero log contamination into normal host `2,496,872`-byte `laravel.log`. |
| **10. Restricted Network Rules** | Sandbox/loopback binding only (`127.0.0.1:8032` web server, `127.0.0.1:33062` MySQL, isolated network namespace or explicit host firewall deny from LAN/WAN); **`MAIL_MAILER=array`** (unless separate `Approval B` mail sandbox granted), **`STRIPE_SECRET=` blank/mock** (unless `Approval A` granted), persistent cron/systemd **disabled**. | Zero external internet egress, zero unintended emails, zero payment calls, and zero unauthorized web exposure. |
| **11. Test Data Requirements** | Seeded *either* (a) from a sanitized/anonymized clone of `company_training` imported strictly into `company_training_f1_staging` (with participant emails rewritten to `@f1-staging.invalid` / synthetic certificates copied into isolated `f1_staging/private` for compatibility testing) *plus* fictional assessed training programmes, **never** connecting live emails or mixing real PII outward. | Proves historical schema compatibility against realistic structure & synthetic non-assessed rows without risking participant privacy or original files. |
| **12. Rollback Approach** | Pre-migration `mysqldump` + storage checksum baseline inside `backups/<ts>/` -> maintenance mode (`php artisan down`) -> pre-history `down()` permitted only *before* any workflow history exists -> once assessment history exists, disable assessment writes (`certificates.manage` pause / maintenance lock) + forward hotfix or full `33062` staging snapshot restore. Recovered `33060` remains completely untouched. | Respects MySQL implicit DDL commits and `2026_11_13_001741`'s intentional refusal to destroy audit history on `down()`. |

---

## 2. Section 21 — Seven-Stage Staging Promotion Sequence (Documentation Only)

> [!IMPORTANT]
> **EXECUTION OF THIS SEQUENCE REQUIRES BOTH `F1-POLICY` AND `F1-STAGING-PLAN` AND AN EXPLICIT `F1-STAGING-EXEC` APPROVAL.** No step below was executed in F1-P.

### Stage 1 — Readiness
1. Verify formal written ratification of **all ten policy areas (`F1.1`–`F1.10`)** and explicit passing-score model (`Approval F1-POLICY`), plus sign-off of this staging plan (`Approval F1-STAGING-PLAN`) and explicit execution authorization naming `company_training_f1_staging` (`Approval F1-STAGING-EXEC`).
2. Confirm preparation of required pre-promotion code remediations (outside F1-P):
   - Parameterized F1 migration (`default('not_required')`, approved target check instead of hardcoded `33061`, confirmed FK `RESTRICT`/`SET NULL` rule).
   - PDF safety hardening (`'throw' => true` / bool check on `put`/`move`/`delete`, `finalizeTempPdf()` post-lock exists check, `revokeCertificate()` transaction/Gate/no-blank-gap fix, post-commit `sendCertificateIssued()` ordering).
   - Target environment adaptation of `F1AssessmentConcurrencyTest.php` (remove hardcoded `port !== 33061` and `UAT_JAIL_*` assumptions).
3. Complete Steps 1–14 of [f1-p-backup-restoration-readiness.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-backup-restoration-readiness.md#2-section-19--proposed-15-step-backup--restoration-runbook), including verified fresh SHA-256 backup + scratch restore drill of recovered `33060` schemas & `storage/app/private/certificates/*.pdf` prior to provisioning.

### Stage 2 — Baseline Capture
1. Provision clean staging directory `.runtime/f1-staging/app` and MySQL `33062` (`company_training_f1_staging`).
2. Populate initial baseline dataset (14 base migrations + sanitized structural clone/synthetic seed).
3. Capture pre-promotion staging baseline: `SHOW CREATE TABLE training_completion_records`, `migrations` rows, staging row counts, SHA-256 hashes of all staging files, `APP_KEY` fingerprint, and pre-change `f1s_fingerprint` baseline of protected host `33060` (`company_training` & `company_training_staging`) + `laravel.log`.

### Stage 3 — Controlled Migration (`F1` Schema Only)
1. Enable maintenance mode on staging target (`php artisan down`).
2. Verify `.env` targets `127.0.0.1:33062` / `company_training_f1_staging` (`APP_ENV=staging`) and check `php artisan migrate:status` shows exact `14` base migrations.
3. Apply **only** the remediated F1 assessment migration via `./bin/php artisan migrate --force` (**exclude F2/F3 `2026_11_12_150101` certificate-versioning DDL**).
4. Inspect `SHOW CREATE TABLE training_completion_records` and run read-only verification query confirming all pre-existing non-assessed completion rows show `assessment_status = 'not_required'`, `assessment_attempt = 0`, `assessment_revision = 0`, and zero fabricated actor IDs or `60%`/`75%` passing scores.

### Stage 4 — Coordinated Code Integration
1. Promote **strictly** the approved F1 application/test diffs listed in Section 2A of [f1-p-source-diff-inventory.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-source-diff-inventory.md#a-files-to-promote-after-required-remediations--rebuilding-target-assets) into `.runtime/f1-staging/app`:
   - `AssessmentStatus.php`, `AssessmentService.php`, `TrainingCompletionRecord.php`, hardened `CertificateEligibilityService.php`, hardened `CertificatePdfService.php`, `TrainingResource.php`, `ManageTrainingCompletions.php`, `manage-completions.blade.php`, `assessment-management.blade.php`, `assessment-history.blade.php`, and adapted F1/Certificate tests.
   - Verify **zero** UAT-only files (`.env`, `UatPreBootstrapGuard`, `UatIsolationServiceProvider`, `phpunit.xml`, `artisan`/`public/index.php` shims, `UAT_JAIL_*` harness patches) were copied.
2. Execute `npm run build` inside `.runtime/f1-staging/app` to compile fresh Vite CSS/JS bundles matching updated Blade templates.
3. Clear *staging-only* caches (`config:clear`, `view:clear`, `filament:clear-cached-components`) and bring staging out of maintenance mode (`php artisan up`) bound only to `127.0.0.1:8032`.

### Stage 5 — Validation
1. **Quality & Dependency Checks:** Verify `vendor/bin/pint --test` (or `--format agent`), fresh `composer audit` & `npm audit` (on network-capable check outside isolated sandbox, if permitted), and Vite asset loading.
2. **Automated PHPUnit & Concurrency:** Execute full PHPUnit regression against isolated staging testing schema on `33062` (including adapted multi-process `F1AssessmentConcurrencyTest`, `CertificateAndEvaluationTest` overwrite/rollback tests, plus newly recommended disk-failure / post-commit / dual-worker issuance / `revokeCertificate` tests).
3. **End-to-End Two-Admin Browser UAT (`8` Journeys):** Run independent browser contexts verifying draft/submit/two-person approve, failing score block, self-approval block, missing threshold block, audited amendment + history log, non-assessed legacy compatibility, role authorization (`403` / hidden scores), public `/verify-certificate/{token}` redaction, and `390px`/`1440px` accessibility.
4. **PDF Safety & Storage Integrity:** Confirm staging `certificates/` and `certificates/.tmp/` hold zero orphaned files after rollback drills and zero silent writes outside `STORAGE_NAMESPACE=f1_staging`.
5. **Host Preservation Comparison:** Re-run read-only fingerprint comparison proving recovered host `33060` (`company_training`, `company_training_staging`), `storage/app/private/`, `.env*`, and `laravel.log` remain **100% unchanged** (`all_preserved: true`).

### Stage 6 — Failure Handling
1. If any Stage 3–5 check fails:
   - Immediately put staging in maintenance mode / revoke active assessment UI capability so no further assessment mutations occur.
   - Preserve `.runtime/f1-staging/app/storage/logs/laravel.log`, MySQL error logs, test logs, and filesystem state for root-cause inspection (never flush logs blindly).
   - Execute only an explicitly authorized recovery path: `down()` **only** if zero assessment history rows/audit logs exist; otherwise restore `company_training_f1_staging` from Stage 2 baseline dump + storage archive, fix defect in isolated review, and re-run from Stage 1.

### Stage 7 — Acceptance (`F1-STAGING-ACCEPT`) & Strict Host/Production Boundary
1. Compile complete Staging Rehearsal Evidence Dossier (logs, JUnit XML, screenshots, `SHOW CREATE TABLE`, host preservation proof).
2. Present dossier for joint technical and business sign-off under **Approval `F1-STAGING-ACCEPT`**.
3. **Hard Stop Boundary:** Obtaining `F1-STAGING-ACCEPT` **does NOT authorize** touching `/home/hizal/trainingWeb`, `company_training`, `company_training_staging`, or production deployment. Any future host work requires separate `Approval F1-HOST` (plus `D`/`E` recovery resolution if targeting recovered DBs); live cutover requires `Approval F1-PRODUCTION` / `G3` plus `F2`/`F3`, `A`–`C`, `G1`–`G2`.
