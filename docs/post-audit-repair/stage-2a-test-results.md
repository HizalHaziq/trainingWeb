# Stage 2A — Test & Verification Results

All Stage 2A write-based tests, migrations, concurrency drills, and browser verifications were executed exclusively against the isolated disposable database `company_training_stage2a_testing` (restricted MySQL user `training_stage2a`@`127.0.0.1`) and isolated storage paths under `.runtime/stage-2a/`.

## 1. Automated Test Summary

| Suite / Check | Scope & Configuration | Result | Assertions / Checks |
| :--- | :--- | :--- | :--- |
| **Standard PHPUnit Regression** | `.runtime/stage-2a/phpunit-standard-isolated.xml` (435 Stage 1 & Phase tests, `LARAVEL_STORAGE_PATH` isolated) | **435 / 435 Passed** | 2,147 assertions (`36,697 ms`) |
| **Stage 2A Isolated Prototypes** | `.runtime/stage-2a/phpunit-stage2a.xml` against `company_training_stage2a_testing` | **11 / 11 Passed** | 107 assertions (`1,109 ms`) |
| **Multi-Process Concurrency Race** | `.runtime/stage-2a/run-concurrency-test.php` (two parallel PHP processes racing `reissue()` via `SELECT ... FOR UPDATE`) | **Passed** | Worker 0 succeeded (`v2`); Worker 1 cleanly rejected; `v1` PDF SHA256 unchanged |
| **Playwright Browser E2E** | `.runtime/stage-2a/browser-verify.py` on isolated `http://127.0.0.1:8012` (`1440×900` + `390×844`) | **19 / 19 Passed** | 0 console errors, 0 page errors, 0 HTTP 5xx |
| **Composer Security Audit** | `./bin/composer audit --format=json` | **Passed** | 0 advisories |
| **npm Security Audit** | `npm audit --json` | **Passed** | 0 vulnerabilities |
| **Vite Asset Build** | `npm run build -- --outDir /home/hizal/trainingWeb/.runtime/stage-2a/build --emptyOutDir` | **Passed** | 5 modules transformed (`890 ms`) |
| **Laravel Pint Formatting** | `./bin/php vendor/bin/pint --format agent docs/post-audit-repair/evidence/stage-2a-proposals/` | **Passed** | Proposal files formatted cleanly |

---

## 2. Detailed Case Coverage

### Part A — Assessment Management (`Stage2aAssessmentPrototypeTest`: 7 / 7 Passed)

1. Non-assessment training (`has_assessment = false`) completes via `syncCompletionRecord` and issues `v1` certificate without disruption.
2. Assessment-required training with `passing_score = null` explicitly refuses silent `60.00%` fallback and blocks certificate issuance (`BookingException`).
3. Draft score (`88.50%`) stores `assessment_status = submitted` while keeping `assessment_passed = false` and `is_eligible_for_certificate = false` until explicitly reviewed & approved; public verification payload excludes `assessment_score`.
4. Approved failing score (`62.00% < 75.00%`) sets `FailedAssessment` and blocks issuance; supervised reassessment (`82.00%`) unlocks `Completed` and `is_eligible_for_certificate = true`; attempt 3 beyond `max_attempts = 2` is rejected.
5. Boundary and malformed score rejection verified across `-0.01`, `100.01`, `'abc'`, `''`, `null`, `true`, and `75.123`.
6. Score amendments require descriptive reason (≥ 5 chars) and record immutable `assessment.amended` audit logs with `previous_score` and `new_score`; dual-control toggle (`allow_self_approval = false`) blocks submitter self-approval while permitting independent reviewer approval.
7. Authorization boundaries reject `FinanceStaff` and `RegistrationStaff` with `AuthorizationException`; locked completions (`is_locked = true`) and non-assessment sessions reject score edits.

### Part B — Certificate Versioning (`Stage2aCertificateVersioningPrototypeTest`: 4 / 4 Passed)

1. Three-version chain (`v1 -> v2 -> v3`) preserves independent certificate numbers, tokens, snapshots, and PDFs (`v1` SHA256 unchanged on disk), transitions prior records strictly to `Superseded` (leaving `revoked_at` and `revocation_reason` `NULL`), exposes replacement links on public verification, revokes `v3` without altering `v1`/`v2` `Superseded` status, rejects revoking `Superseded` rows, rejects bypassing `Revoked` certs, writes immutable audit logs, and verifies migration `down()` refuses rollback once version history exists.
2. Enforces `certificates.manage` Gate on both `reissue()` and `revoke()`, validates reason length (≥ 5 chars), handles idempotent retry via `reissue_request_id` UUID without creating duplicate versions, rejects cross-participant UUID replay, and rejects stale `expected_current_certificate_id` conflicts.
3. Enforces model-level self-link guard (`previous_certificate_id = id` throws `BookingException`).
4. Enforces storage-engine `UNIQUE (current_attendee_id)` (no duplicate active current rows) and `UNIQUE (previous_certificate_id)` (no branched chains).

---

## 3. Browser E2E Verification (`19 / 19` Passed)

Verified via Chromium Playwright against isolated `http://127.0.0.1:8012`:

- Unauthenticated `/stage2a-prototype/completions` blocked and redirected to `/admin/login`.
- SuperAdministrator authentication succeeded cleanly via Livewire `/admin/login`.
- Standard non-assessment trainee showed `Eligible for Certificate` and issued `v1` directly in UI.
- Assessment-required trainee showed `Certificate Blocked`; failing draft (`55.00%`) + approval set `FAILED` and blocked issuance; reassessment (`84.00%`) + approval unlocked `Eligible` and issued `v1`.
- Reissue `v1 -> v2` updated version chain history cleanly; `v1` verification rendered amber `Superseded Certificate` banner with link to `v2` (and explicitly noted *not revoked*), hidden raw score (`84.00` absent) and NRIC (`940812` absent).
- Revoking `v2` rendered red `Certificate Officially Revoked` on `v2` while `v1` remained `Superseded Certificate`.
- Mobile verification viewport (`390×844`) had zero horizontal overflow.

Evidence screenshots stored in [docs/post-audit-repair/evidence/stage-2a-screenshots/](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-screenshots/).

---

## 4. Original Environment & Storage Preservation Check

- **Storage (`storage/app/private` — 253 files, `storage/app/public` — 10 files)**: 100% SHA256 match against pre-Stage-2A baseline (`storage_preserved = true`), including all 6 original recovered certificate PDFs (`CERT-2026-000001.pdf` through `CERT-2026-000006.pdf`). *(Note: an early run of root `phpunit.xml` wrote 5 synthetic test receipt PDFs into `storage/app/private/receipts/`; those test artifacts were removed cleanly and subsequent isolated regression runs used `.runtime/stage-2a/phpunit-standard-isolated.xml`.)*
- **Staging Database (`company_training_staging`)**: `46 / 46` tables checksum-matched baseline.
- **Original Database (`company_training`)**: `45 / 46` business/domain tables checksum-matched baseline (`trainings`, `training_sessions`, `registrations`, `certificates`, `training_completion_records`, `payments`, `audit_logs`, `users`, etc.); only transient `company_training.sessions` incremented by 1 unauthenticated session entry (`count 18 -> 19` at `14:45:08`).
