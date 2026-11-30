# Stage F1-P — PDF Staging, Atomicity, Commit Ordering & Failure Recovery Review

**Document ID:** `F1-P / PART D (Sections 10–12)`  
**Scope:** Detailed read-only code and test review of PDF generation, two-phase temporary staging, `DB::afterCommit()` finalization, exception compensation, revocation overwrites, and storage configuration across normal and isolated UAT codebases.  
**Governance Note:** A filesystem rename is atomic **only within one POSIX filesystem**, and **a MySQL transaction and filesystem write never form a single ACID transaction**. This report explicitly classifies every failure window and documents concrete residual defects found in UAT code.

---

## 1. Normal Application vs Isolated UAT Diff & Documentation Discrepancies

### A. Code Changes Actually Present in `.runtime/f1-uat-app`
| Component | Normal Codebase (`/home/hizal/trainingWeb`) | Isolated UAT Codebase (`.runtime/f1-uat-app`) |
|---|---|---|
| **PDF Engine** | Pure-PHP native `%PDF-1.4` builder (`CertificatePdfService::packagePdf()`, [normal L217-L229](file:///home/hizal/trainingWeb/app/Services/CertificatePdfService.php#L217-L229)). | Still uses the same pure-PHP `%PDF-1.4` builder ([CertificatePdfService.php:319-370](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L319-L370)). |
| **Write Target in `generateAndSave()`** | Directly calls `Storage::disk('local')->put($path, $pdfData)` (unconditional silent overwrite of canonical file). | Splits into `prepareTempPdf()` ([L221-L236](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L221-L236)) and `finalizeTempPdf()` ([L241-L262](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L241-L262)), checking `! $allowOverwrite && Storage::disk('local')->exists($canonicalPath)` first. |
| **Temporary Staging Path** | None. | `certificates/.tmp/{$certificate->number}-` . `bin2hex(random_bytes(8))` . `.pdf.tmp` (16 hex chars / 64-bit random suffix). |
| **Commit Ordering in `issueCertificate()`** | Wraps DB lock & `Certificate::create()`, calls `CertificatePdfService::generateAndSave($certificate)` directly inside transaction **before commit**, then `NotificationService::sendCertificateIssued($certificate)` inside transaction. | Locks `TrainingSession` -> `Training` -> `Registration` -> `RegistrationParticipant` (`FOR UPDATE`), creates `Certificate`, runs `prepareTempPdf($certificate)` pre-commit, registers `DB::connection()->afterCommit(fn () => finalizeTempPdf(...))` ([L383-L385](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L383-L385)), and deletes `$tempPdfPath` in outer `catch (\Throwable)` ([L402-L408](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L402-L408)). |
| **Notification Dispatch** | Inside `DB::transaction` before commit ([normal L360+](file:///home/hizal/trainingWeb/app/Services/CertificateEligibilityService.php#L360)). | Still executes `NotificationService::sendCertificateIssued($certificate)` inside `DB::transaction` at [L398](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L398) **before commit and before `finalizeTempPdf()`**. |
| **Revocation (`revokeCertificate()`)** | Updates status outside a DB transaction (`L394+`), overwrites PDF directly via `generateAndSave()`, no `Gate::authorize` inside service. | Still lacks `DB::transaction`, lacks `Gate::forUser($actor)->authorize('certificates.manage')`, mutates DB `Revoked` before PDF regeneration, and explicitly passes `allowOverwrite: true` ([L414-L429](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L414-L429)). |
| **Verification Token Preservation** | UUID v4 generated once on `Certificate` creation; untouched by `generateAndSave` or `revokeCertificate`. | Unchanged; verification tokens preserved across PDF regeneration/revocation. |

### B. Documentation Inaccuracy Found in Prior UAT Report
Review of [uat-resume-01-pdf-safety.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-pdf-safety.md#L27-L69) revealed inaccurate illustrative code snippets that **do not match the actual UAT source code**:
- That report printed `random_bytes(12)`, `app('dompdf.wrapper')`, `loadView('certificates.pdf-template')`, `self::disk()`, and a post-lock `exists($finalPath)` check inside `finalizeTempPdf()`.
- **Actual UAT code** uses `random_bytes(8)` ([L231](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L231)), native pure-PHP `packagePdf()` (Dompdf is not installed in `composer.json`), hardcoded `'local'` disk, and **omits** the `if (! $allowOverwrite && exists($canonicalPath))` guard inside `finalizeTempPdf()` ([L241-L262](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L241-L262))!

### C. Critical Underlying Storage Config Defect Found (`'throw' => false`)
In [config/filesystems.php:40-68](file:///home/hizal/trainingWeb/config/filesystems.php#L40-L68), **all three disks** (`local`, `public`, `s3`) configure **`'throw' => false, 'report' => false`**. Flysystem therefore returns boolean **`false`** on I/O write/move/delete failures instead of throwing an exception! Yet neither `prepareTempPdf()` (`put(...)`) nor `finalizeTempPdf()` (`move(...)` / `delete(...)`) checks the boolean return value! Failures on disk-full, readonly directory, or permission denial can go **silently unthrown** while Laravel treats `issueCertificate()` as succeeded.

---

## 2. Failure Window Analysis (All 15 Required Windows)

### Window 1: PDF rendering fails before temporary file creation
- **Status:** **SUPPORTED BY SOURCE REVIEW**
- **Existing implementation behavior:** `prepareTempPdf()` calls `self::generatePdf($certificate)` ([L229](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L229)) before touching disk (`put` on L233). Exception bubbles out of `DB::transaction()`.
- **Database result:** Full transaction rollback; no `Certificate` row or completion update persisted.
- **Filesystem result:** No `.tmp` or canonical PDF written.
- **Recovery behavior:** Clean automatic abort; safe to retry after fixing template/data issue.
- **Risks:** Overwrite: Low/None | Orphan file: None | Missing valid PDF: None (no DB cert) | Duplicate issuance: None.
- **Available test evidence:** In-transaction rollback path generally exercised, though rendering exception itself was not specifically fault-injected.
- **Unverified assumptions:** Assumes `generatePdf()` throws rather than returns corrupt/empty bytes.
- **Recommended mitigation:** Assert non-empty `%PDF-` header and minimum byte length inside `prepareTempPdf()` before calling `put()`.

### Window 2: Temporary PDF is partially written
- **Status:** **REQUIRES DESIGN CHANGE** *(and **NOT VERIFIED** under `'throw' => false` / disk-full simulation)*
- **Existing implementation behavior:** Calls `Storage::disk('local')->put($tempPath, $pdfData)` ([L233](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L233)) without checking boolean `false` return (`'throw' => false` in `config/filesystems.php:44`) and without atomic write-via-stream / `fsync` or verifying written byte size.
- **Database result:** If `put()` returns `false` silently, `DB::transaction()` commits `Certificate` pointing to a corrupt/missing file; only an explicit PHP `\Throwable` rolls DB back.
- **Filesystem result:** Truncated `.pdf.tmp` file (if OS crashes mid-stream) or missing `.tmp` file (if disk-full returns `false`). Note: orphan `.tmp` survives an OS kill (`SIGKILL`).
- **Recovery behavior:** Needs manual cleanup on crash; silent `false` triggers missing PDF on commit unless `download()` lazily regenerates via [L301-L303](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L301-L303).
- **Risks:** Overwrite: Low | Orphan file: Medium on OS crash / truncated `.tmp` | Missing valid PDF: **High on silent `put() === false`** | Duplicate issuance: Low.
- **Available test evidence:** None for disk-full / `put() === false` / `SIGKILL`.
- **Unverified assumptions:** Code assumes `put()` writes complete bytes atomically or throws.
- **Recommended mitigation:** Explicitly assert `$written === true` and verify file size `=== strlen($pdfData)` before returning `$tempPath`; use `'throw' => true` on private storage writes or an explicit `Storage` failure exception.

### Window 3: Temporary file is created but promotion (`move`) fails
- **Status:** **REQUIRES DESIGN CHANGE** *(and **NOT VERIFIED** under disk failure / `'throw' => false`)*
- **Existing implementation behavior:** `finalizeTempPdf()` runs inside `DB::connection()->afterCommit()` ([L383-L385](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L383-L385)). It calls `Storage::disk('local')->move($tempPath, $canonicalPath)` inside `try/catch (\Throwable)` ([L249-L255](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L249-L255)). Again, if `'throw' => false` returns `false`, NO exception is thrown, `afterCommit` silently returns, and `$tempPath` stays orphaned while `$canonicalPath` is missing! Even if `move()` *does* throw, catch deletes `$tempPath` and rethrows *after* DB has already committed `Certificate` (`status = valid`, `file_path` set).
- **Database result:** **Committed `Certificate` row persists** (`status = valid`, `file_path = "certificates/{number}.pdf"`) even though promotion failed!
- **Filesystem result:** Canonical PDF is **missing**. `$tempPath` is deleted if an exception was thrown, or **orphaned in `.tmp/`** if `move()` silently returned `false`.
- **Recovery behavior:** Next user click on `CertificatePdfService::download()` ([L301-L303](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L301-L303)) notices `!exists($path)` and silently re-runs `generateAndSave()` on the fly — *outside* transaction, though guarded by `Certificate` snapshot. Email attachment / direct admin checks lack valid PDF until downloaded.
- **Risks:** Overwrite: Low | Orphan file: **High (`move() === false`)** | Missing valid PDF: **High** | Duplicate issuance: Blocked by unique DB row, though issuance appears half-failed.
- **Available test evidence:** No fault-injection test simulates `move()` failure inside `afterCommit`.
- **Unverified assumptions:** Code assumes `move()` either succeeds completely or throws `\Throwable`.
- **Recommended mitigation:** Check boolean return of `move()`, avoid deleting `$tempPath` without logging alert/telemetry + queuing bounded recovery job, and store durable PDF state (`pdf_status = pending|finalized`).

### Window 4: Final path already exists before staging or promotion
- **Status:** **PARTIALLY VERIFIED BY TEST (`prepareTempPdf` check)** + **REQUIRES DESIGN CHANGE (`finalizeTempPdf` check gap)**
- **Existing implementation behavior:** `prepareTempPdf()` checks `if (! $allowOverwrite && exists($canonicalPath))` at [L225-L227](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L225-L227). **However, `finalizeTempPdf()` ([L241-L262](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L241-L262)) does NOT re-check `! $allowOverwrite && exists($canonicalPath)` right before `move()`!** Even though [uat-resume-01-pdf-safety.md:57-60](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-pdf-safety.md#L57-L60) mistakenly claimed that check existed, it is **absent** in real UAT code. Local POSIX `rename()` (used by Flysystem local `move()`) **silently overwrites** an existing target file if an external process or TOCTOU race created `$canonicalPath` between `prepareTempPdf()` and `afterCommit`!
- **Database result:** DB commits when caught at `finalizeTempPdf()` (too late), or rolls back cleanly only if caught during `prepareTempPdf()`.
- **Filesystem result:** Caught at `prepareTempPdf()`: existing canonical file preserved (**verified by test**). External file dropped *between* `prepareTempPdf()` and `afterCommit`: **silently overwritten by `move()`!**
- **Recovery behavior:** Caught early = safe abort. Late race = silent overwrite unless mitigated.
- **Risks:** Overwrite: **High under TOCTOU race or `move()` fallback** | Orphan file: Low | Missing valid PDF: Low | Duplicate issuance: Blocked by DB unique keys.
- **Available test evidence:** **VERIFIED BY TEST** at entry (`test_certificate_pdf_refuses_overwrite_when_file_exists` in [CertificateAndEvaluationTest.php:592-605](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php#L592-L605)). TOCTOU window between `prepareTempPdf` and `finalizeTempPdf` is **NOT VERIFIED**.
- **Unverified assumptions:** `afterCommit` assumes no external process or `download()` created `$canonicalPath` in the interim.
- **Recommended mitigation:** Re-check `! $allowOverwrite && exists($canonicalPath)` inside `finalizeTempPdf()`, and on local POSIX use `link()` + `unlink()` (non-overwriting `renameat2 RENAME_NOREPLACE` equivalent) instead of overwriting `rename()` when `allowOverwrite === false`.

### Window 5: Database transaction rolls back before commit
- **Status:** **VERIFIED BY TEST** *(with `SIGKILL` residual caveat)*
- **Existing implementation behavior:** Outer `try/catch (\Throwable $e)` in `issueCertificate()` ([L402-L408](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L402-L408)) checks `if ($tempPdfPath && Storage::disk('local')->exists($tempPdfPath))` and deletes `$tempPdfPath`; Laravel suppresses queued `afterCommit` callbacks on rollback.
- **Database result:** Clean rollback; zero `Certificate` row persisted.
- **Filesystem result:** `$tempPdfPath` deleted; canonical directory untouched.
- **Recovery behavior:** Automatic cleanup during normal PHP exception unwinding. *(Caveat: if `CertificatePdfService::generateAndSave()` is ever called standalone inside an outer transaction where caller lacks catch cleanup, `afterCommit` does not run and `.tmp` leaks unless caller cleans up.)*
- **Risks:** Overwrite: None | Orphan file: **Verified 0 in caught exception test** / Medium on OOM/`SIGKILL` or standalone `generateAndSave()` rollback | Missing valid PDF: None | Duplicate issuance: None.
- **Available test evidence:** **VERIFIED BY TEST** (`test_certificate_issuance_cleans_up_temp_pdf_on_rollback`, [CertificateAndEvaluationTest.php:607-631](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php#L607-L631)).
- **Unverified assumptions:** Assumes PHP process completes `catch` block rather than fatal exit / OOM / `SIGKILL`.
- **Recommended mitigation:** Ensure `generateAndSave()` itself registers transaction rollback cleanup or age-based `.tmp` reaper rules (see Window 9).

### Window 6: Database commit succeeds but PDF finalization fails
- **Status:** **REQUIRES DESIGN CHANGE** *(and **NOT VERIFIED**)*
- **Existing implementation behavior:** Identical root problem to Window 3: DB `COMMIT` happens *before* Laravel runs `afterCommit` callbacks (`finalizeTempPdf`). MySQL cannot roll back after commit. Note: **another bug in UAT `CertificateEligibilityService`**: `NotificationService::sendCertificateIssued($certificate)` ran at [L398](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L398) *before* commit, meaning an email/outbox row referencing `$certificate` exists in DB even if `finalizeTempPdf()` fails right after commit!
- **Database result:** `Certificate` row committed (`status = valid`, `file_path` points to non-existent file), plus `notification_outbox` queued.
- **Filesystem result:** Missing canonical PDF (`certificates/{number}.pdf` absent).
- **Recovery behavior:** User download triggers lazy `generateAndSave()` ([L301-L303](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L301-L303)); no automated health check detects committed DB rows with missing files.
- **Risks:** Overwrite: Low | Orphan file: Medium | Missing valid PDF: **High** | Duplicate issuance: Low.
- **Available test evidence:** **NOT VERIFIED** (no fault injection inside `afterCommit`).
- **Unverified assumptions:** `afterCommit` failure leaves DB/mail out of sync with disk.
- **Recommended mitigation:** Track `pdf_finalized_at` (pending vs finalized state), dispatch notifications **only after** `finalizeTempPdf()` succeeds, and alert/reconcile rows lacking a finalized file.

### Window 7: Application crashes (`SIGKILL`/OOM/power loss) after commit but before finalization
- **Status:** **NOT VERIFIED / REQUIRES DESIGN CHANGE**
- **Existing implementation behavior:** DB commit completes cleanly; PHP terminates before `afterCommit` runs `finalizeTempPdf()`.
- **Database result:** Committed `Certificate` row and committed `notification_outbox` row (possibly sending a signed download email before PDF exists!).
- **Filesystem result:** Orphan `.pdf.tmp` remains permanently in `certificates/.tmp/`; canonical PDF absent.
- **Recovery behavior:** No scheduled orphan reaper or post-commit reconciliation exists; lazy regeneration occurs only if participant requests download.
- **Risks:** Overwrite: None | Orphan file: **High (`certificates/.tmp/`)** | Missing valid PDF: **High** | Duplicate issuance: None.
- **Available test evidence:** **NOT VERIFIED** (inherently un-unit-tested in-process crash window).
- **Unverified assumptions:** Assumes PHP process stays alive between `COMMIT` and `afterCommit` callback completion.
- **Recommended mitigation:** Queue idempotent post-commit verification/reconciliation job and add scheduled `.tmp` expiry cleanup (e.g., delete orphaned `.tmp` > 24h after confirming DB status).

### Window 8: Final PDF exists on disk but database status has not synchronized
- **Status:** **REQUIRES DESIGN CHANGE** *(and **SUPPORTED BY SOURCE REVIEW** for rollback suppression)*
- **Existing implementation behavior:** In `issueCertificate()`, `afterCommit` runs `finalizeTempPdf()` *after* DB transaction commits, so a canonical PDF normally cannot appear prior to DB commit—*except* via two mechanisms: (a) Calling `generateAndSave()` standalone (`allowOverwrite: false`, no outer transaction) writes the canonical PDF to disk while `$certificate->updateQuietly(['file_path' => $canonicalPath])` inside `finalizeTempPdf()` ([L257-L259](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L257-L259)) executes **after** `move()`; if the DB connection drops between `move()` (L249) and `updateQuietly()` (L257), the canonical PDF exists on disk while `certificates.file_path` remains `NULL`! (b) Calling `download()` on a revoked/dirty state or partial failure leaves disk ahead of `file_path` or `Revoked` update (Window 15).
- **Database result:** Either `certificates.file_path` is `NULL` (standalone `generateAndSave` L287 path) or in rollback-after-buggy-call case, no DB row exists for the file on disk.
- **Filesystem result:** Canonical `certificates/{number}.pdf` exists on disk.
- **Recovery behavior:** Because `CertificateNumberService` uses monotonic/unique numbering and `prepareTempPdf` refuses overwriting existing canonical paths, retrying with the same number hits `overwrite refused` error! Manual reconciliation required.
- **Risks:** Overwrite: Blocked by pre-check, blocks retry | Orphan file: **High** | Missing valid PDF: Low | Duplicate issuance: Low.
- **Available test evidence:** Source analysis only (**SUPPORTED BY SOURCE REVIEW**).
- **Unverified assumptions:** Assumes DB update after `move()` cannot fail after `move()` succeeds.
- **Recommended mitigation:** Set `file_path` strictly inside the main DB transaction (never lazily after `move()`), and reconcile canonical files vs DB rows periodically via integrity audit command.

### Window 9: Retried issuance encounters an existing temporary file
- **Status:** **SUPPORTED BY SOURCE REVIEW**
- **Existing implementation behavior:** `prepareTempPdf()` creates `$tempPath = "certificates/.tmp/{$certificate->number}-" . bin2hex(random_bytes(8)) . ".pdf.tmp"` ([L231](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L231)).
- **Database result:** New/retried transaction assigns fresh random suffix (`64`-bit randomness), avoiding collision with stale `.tmp` files left by an earlier failed/crashed attempt.
- **Filesystem result:** New retry writes its own `.tmp` and promotes cleanly; old crashed `.tmp` remains orphaned on disk in `certificates/.tmp/`.
- **Recovery behavior:** Issuance succeeds unblocked, **but old `.tmp` orphan is never cleaned up automatically**.
- **Risks:** Overwrite: None (random suffix) | Orphan file: **High (accumulating old `.tmp` orphans)** | Missing valid PDF: None | Duplicate issuance: Blocked by unique DB checks.
- **Available test evidence:** Random suffix behavior observed in source review; concurrent/stale `.tmp` accumulation not specifically tested.
- **Unverified assumptions:** Relies on `certificates/.tmp/` directory remaining unbounded and writable without automated cleanup.
- **Recommended mitigation:** Implement safe age-bounded `.tmp` orphan reaper (only delete `.tmp` older than safe grace window after verifying canonical/DB state).

### Window 10: Retried issuance encounters an existing final PDF
- **Status:** **VERIFIED BY TEST** *(with `number` exhaustion / reuse caveat)*
- **Existing implementation behavior:** Two guards protect against overwriting an existing final PDF: (a) `issueCertificate()` checks `Certificate::where('registration_participant_id', $regPart->id)->exists()` ([L323-L325](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L323-L325)) and `evaluate()` checks `duplicate_check`; (b) `prepareTempPdf()` checks `if (! $allowOverwrite && Storage::disk('local')->exists($canonicalPath))` ([L225-L227](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L225-L227)).
- **Database result:** Transaction throws `BookingException` and rolls back cleanly without creating duplicate DB rows.
- **Filesystem result:** Existing canonical PDF remains **100% preserved**. *(Caveat from Window 4: relies on check happening in `prepareTempPdf`; `finalizeTempPdf` lacks re-check!)*
- **Recovery behavior:** Retry is safely rejected; requires operator inspection if a canonical PDF exists without a DB row (orphan from earlier crash or bad restore).
- **Risks:** Overwrite: Low (`prepareTempPdf` blocks) / Medium if TOCTOU between `prepareTempPdf` and `finalizeTempPdf` | Orphan file: Low | Missing valid PDF: Low | Duplicate issuance: Blocked.
- **Available test evidence:** **VERIFIED BY TEST** (`test_certificate_pdf_refuses_overwrite_when_file_exists` in [CertificateAndEvaluationTest.php:592-605](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php#L592-L605)).
- **Unverified assumptions:** Assumes `CertificateNumberService::generateNextNumber()` does not wrap or reuse numbers if a prior transaction aborted or manual rows exist. *(Note: let's check how `CertificateNumberService` generates numbers — max sequence on `certificates` table.)*
- **Recommended mitigation:** Keep pre-check AND add post-lock check inside `finalizeTempPdf()` plus `renameat2`/`link+unlink` non-overwrite semantics.

### Window 11: Two concurrent requests issue the same certificate
- **Status:** **SUPPORTED BY SOURCE REVIEW** *(partial PHPUnit serialization tests exist, exact concurrent `issueCertificate()` PDF race NOT verified with two real OS workers)*
- **Existing implementation behavior:** `issueCertificate()` locks `TrainingSession` -> `Training` -> `Registration` -> `RegistrationParticipant` via `lockForUpdate()` ([L309-L317](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L309-L317)), backed by MySQL `UNIQUE KEY certificates_registration_participant_id_unique` and `UNIQUE KEY certificates_number_unique` on `certificates`.
- **Database result:** Worker 1 commits `Certificate` row; Worker 2 unblocks after commit and hits `Certificate::where(...)->exists()` ([L323](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L323)) and rolls back.
- **Filesystem result:** Worker 1 generates and promotes `certificates/{number}.pdf`; Worker 2 never generates a PDF. *(Residual race condition gap: if Worker 1 finishes `COMMIT` and immediately schedules `afterCommit` `finalizeTempPdf()`, **before** `finalizeTempPdf()` moves `.tmp` to canonical, Worker 2 is already safe on DB `registration_participant_id` check — UNLESS two different participants raced on `CertificateNumberService::generateNextNumber()` without an exclusive sequence lock! Wait: both workers read `certificates` lock on single participant, NOT table-wide next number! Check if `CertificateNumberService` uses DB lock or `MAX()+1`: if `CertificateNumberService` reads without locking the sequence, `UNIQUE (number)` catches DB collision, **but** what if Worker A and Worker B generated the same `$certNumber`, created `.tmp` or one committed `Certificate` BEFORE `CertificateNumberService` lock? Actually `Certificate::create()` runs at L363 BEFORE `prepareTempPdf()` at L380, so MySQL `UNIQUE (number)` fails Worker B at L363 BEFORE Worker B ever calls `prepareTempPdf()`! Still, dual-worker OS test of `issueCertificate()` was NOT executed.)*
- **Recovery behavior:** Winner succeeds; loser fails cleanly without orphan `.tmp` or duplicate cert.
- **Risks:** Overwrite: Low | Orphan file: Low | Missing valid PDF: Low | Duplicate issuance: Blocked at InnoDB `lockForUpdate()` + `UNIQUE` constraint.
- **Available test evidence:** Assessment concurrency tested (`F1AssessmentConcurrencyTest`), **but dual-process concurrent `issueCertificate()` race is NOT VERIFIED by test**.
- **Unverified assumptions:** Relies on MySQL InnoDB locking + `Certificate::create()` preceding `prepareTempPdf()`.
- **Recommended mitigation:** Add a dual-worker OS concurrency test specifically calling `CertificateEligibilityService::issueCertificate()` concurrently before `F1-STAGING-ACCEPT`.

### Window 12: A file is promoted (`finalizeTempPdf` succeeds) but the process exits before recording final DB success
- **Status:** **REQUIRES DESIGN CHANGE** *(and **SUPPORTED BY SOURCE REVIEW**)*
- **Existing implementation behavior:** In the `issueCertificate()` path, `file_path` is already set at `Certificate::create()` (`L376`), **however** `finalizeTempPdf()` runs `afterCommit` and calls `$certificate->updateQuietly(['file_path' => $canonicalPath])` *again* ([L257-L259](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L257-L259)). In `generateAndSave()` standalone calls (`revokeCertificate()` or lazy `download()` regeneration), `move()` executes **before** `$certificate->updateQuietly()` (`L257` inside `finalizeTempPdf()` when `transactionLevel() === 0`). If the DB connection dies or PHP crashes between L249 (`move`) and L257 (`updateQuietly`), the file is promoted on disk while `certificates.file_path` wasn't updated!
- **Database result:** For `issueCertificate()`, `Certificate` already committed prior to `move()`; for standalone `generateAndSave()`, `file_path` update could be lost. Also if any future `pdf_finalized_at` column is added without atomic update, crash leaves state ambiguous.
- **Filesystem result:** Canonical PDF exists on disk.
- **Recovery behavior:** `issueCertificate()` DB/file actually match (`file_path` was pre-populated), except standalone callers (`download()` on missing path) lose `file_path` persistence if crash hits mid-way.
- **Risks:** Overwrite: Low | Orphan file: Low | Missing valid PDF: Low | Duplicate issuance: Low.
- **Available test evidence:** **NOT VERIFIED**.
- **Unverified assumptions:** Assumes DB connection remains healthy inside `afterCommit` callback for `updateQuietly()`.
- **Recommended mitigation:** Remove redundant `updateQuietly()` inside `finalizeTempPdf()` for `issueCertificate()`, or record a durable two-step `pdf_status` reconciled against filesystem existence.

### Window 13: Notification processing fails after successful issuance
- **Status:** **SUPPORTED BY SOURCE REVIEW** *(with **commit-ordering bug** noted)*
- **Existing implementation behavior:** `NotificationService::sendCertificateIssued($certificate)` runs inside `DB::transaction` at [L398](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L398) **before DB commit and before `finalizeTempPdf()`**. Internally, `NotificationService::dispatch()` persists a `notification_outbox` row and catches transport `\Throwable` to mark the outbox row `failed` (so SMTP transport failures do *not* throw out of `issueCertificate()`). **However**, if *creating* the `NotificationOutbox` row itself throws (which is how `test_certificate_issuance_cleans_up_temp_pdf_on_rollback` injected its fault!), the entire certificate issuance aborts! Conversely, if SMTP/mailer succeeds inside transaction (`MAIL_MAILER=smtp` synchronously in future!) *before* commit, a participant could receive an email **or** `notification_outbox` shows `sent` even if DB subsequently fails to commit or `finalizeTempPdf()` fails!
- **Database result:** Transport failure = `Certificate` commits + `notification_outbox.status = 'failed'`. Outbox DB write throw = `Certificate` rolls back.
- **Filesystem result:** Transport failure = PDF promoted (`afterCommit`). Outbox write throw = `.tmp` cleaned up, no canonical PDF.
- **Recovery behavior:** Retry via `notifications:retry` command (fixed for `certificate_issued` in Stage 2C). **Timing hazard:** Sending notification inside `DB::transaction` before `finalizeTempPdf()` creates a window where an email download URL could arrive before PDF promotion finishes or even for a rolled-back certificate if real synchronous SMTP is used!
- **Risks:** Overwrite: None | Orphan file: None | Missing valid PDF: None for transport catch / Premature email before PDF finalization | Duplicate issuance: None.
- **Available test evidence:** Pre-commit outbox fault rollback **VERIFIED BY TEST** (`CertificateAndEvaluationTest.php:607-631`); post-commit transport catch tested in Stage 2C mail suite. **Synchronous mail pre-commit hazard NOT resolved.**
- **Unverified assumptions:** Relies on `NotificationService` not rethrowing mail transport exceptions and mail being queued/afterCommit.
- **Recommended mitigation:** **REQUIRES DESIGN CHANGE** — move `NotificationService::sendCertificateIssued($certificate)` completely **after** DB commit and **after** `finalizeTempPdf()` succeeds (or queue strictly `afterCommit`).

### Window 14: Object storage (S3) or cross-filesystem moves behave differently from local POSIX `rename()`
- **Status:** **REQUIRES DESIGN CHANGE** *(and **NOT VERIFIED**)*
- **Existing implementation behavior:** Hardcodes `Storage::disk('local')` (`filesystems.php:40-46`). If `local` were pointed to NFS/CIFS or switched to `s3` ([filesystems.php:57-68](file:///home/hizal/trainingWeb/config/filesystems.php#L57-L68)), S3 has **no atomic `rename`/`move`**: Flysystem `move()` executes `copy` + `delete` (non-atomic, billed twice, leaves orphan `.tmp` if `delete` fails after `copy`, and `'throw' => false` suppresses partial errors!). Also cross-filesystem local mounts (if `.tmp` and `certificates/` ever resided on different mounts) turn POSIX `rename()` into non-atomic `copy` + `unlink`!
- **Database result:** DB commits; post-commit S3/cross-FS move can silently partially fail under `'throw' => false`.
- **Filesystem / Object Store result:** Partial copy overwrite or leftover `.tmp` blob on remote storage.
- **Recovery behavior:** Undefined on `'throw' => false` S3/remote drivers.
- **Risks:** Overwrite: **High** (copy+delete overwrites) | Orphan file: **High** | Missing valid PDF: Medium | Duplicate issuance: Low.
- **Available test evidence:** **NOT VERIFIED** (tested solely on local container filesystem).
- **Unverified assumptions:** Implicitly requires `certificates/` and `certificates/.tmp/` to stay on the same local POSIX filesystem mount.
- **Recommended mitigation:** Enforce explicit co-located local POSIX mount check, assert `'throw' => true` on certificate disk operations, and never deploy on S3/cross-filesystem without object-key versioning (`certificates/{number}-{version-or-uuid}.pdf`) eliminating in-place `move`/overwrite altogether.

### Window 15: Old certificate PDF paths are processed during revocation (`revokeCertificate()`)
- **Status:** **REQUIRES DESIGN CHANGE** *(though basic test passes in **VERIFIED BY TEST**)*
- **Existing implementation behavior:** Look at `CertificateEligibilityService::revokeCertificate()` ([L414-L429](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L414-L429)):
  1. **No `Gate::forUser($actor)->authorize('certificates.manage')`** check inside the service!
  2. **No `DB::transaction()`** wrapping the update + PDF write + audit/notification!
  3. **Destructively overwrites historical PDF:** Passes `allowOverwrite: true` to `generateAndSave($certificate, allowOverwrite: true)`, which **deletes** the original valid historical PDF ([CertificatePdfService.php:246-247](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificatePdfService.php#L246-L247)) and moves the newly stamped `.tmp` into its path (`L249`)!
  4. If `delete($canonicalPath)` succeeds at `L247` and `move()` at `L249` fails or returns `false` (disk full), **BOTH the historical original PDF AND the revoked PDF are permanently lost** while DB says `status = revoked`!
- **Database result:** `$certificate->status = 'revoked'` persisted immediately (outside transaction).
- **Filesystem result:** **Original PDF permanently destroyed** and replaced in-place by stamped file (or **deleted completely with no replacement** if crash/error occurs between `L247` and `L249`)!
- **Recovery behavior:** Historical original PDF cannot be recovered except from external backups; crashed mid-revoke leaves `status = revoked` with no PDF on disk.
- **Risks:** **Overwrite: INTENTIONAL DESTRUCTIVE OVERWRITE (100%)** | Orphan file: Medium | **Missing valid PDF: HIGH if crash between `delete` (`L247`) and `move` (`L249`)** | Duplicate issuance: Low.
- **Available test evidence:** `test_certificate_revocation_allows_pdf_overwrite` ([CertificateAndEvaluationTest.php:633-648](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php#L633-L648)) proves it replaces the file on happy path, **NOT verifying crash between `delete` and `move`**.
- **Unverified assumptions:** Assumes `delete()` + `move()` always succeeds together and assumes overwriting historical PDF bytes is acceptable evidence retention.
- **Recommended mitigation:** Align with Stage 2D recommendation ([stage-2d-certificate-migration-review.md#L24](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2d-certificate-migration-review.md#L24)): wrap `revokeCertificate()` in `Gate` + `DB::transaction()`, write any revoked/stamped artifact to a **new non-overwriting path** (`certificates/revoked/{number}.pdf` or update `file_path`) rather than deleting historical original bytes, or at minimum use atomic POSIX `rename()` directly on Linux without pre-calling `unlink()` (`L247`) so there is never a zero-file gap!

---

## 3. Section 12 — Residual PDF Risk Recommendations for Future Promotion

Before or during `F1-HOST` / `F1-PRODUCTION` (and coordinated with `F2`/`F3`), evaluate implementing these hardening controls (none applied during F1-P):

| Controls Recommended (Section 12) | Priority | Assessment & Why Needed |
|---|---|---|
| **1. Exclusive / no-overwrite finalization** | **Critical (Pre-Staging/Pre-Host)** | Add `! $allowOverwrite && exists($canonicalPath)` re-check inside `finalizeTempPdf()` AND use non-overwriting file move / `rename` without pre-delete (`L247` gap). |
| **2. Checked Storage exceptions (`'throw' => true` or explicit bool check)** | **Critical (Pre-Staging/Pre-Host)** | [filesystems.php:44](file:///home/hizal/trainingWeb/config/filesystems.php#L44) sets `'throw' => false`; verify `put()`, `move()`, and `delete()` return `true` and throw `BookingException` on failure. |
| **3. Fix `revokeCertificate()` atomicity & preserve original bytes** | **High (Coordinate with F2/F3)** | Add `Gate::authorize` + `DB::transaction`, eliminate the `delete`-before-`move` zero-file window (`L247`), and ideally archive/preserve original PDFs rather than overwriting them. |
| **4. Move `sendCertificateIssued()` strictly post-commit & post-PDF** | **High (Pre-Staging/Pre-Host)** | Dispatch confirmation emails only *after* DB commits and `finalizeTempPdf()` completes successfully so signed download emails cannot race ahead of file creation or rolled-back transactions. |
| **5. Collision-resistant final paths** | **High (Under F2/F3 / Object Storage)** | Current `certificates/{number}.pdf` works for single-issue local FS, **provided** `CertificateNumberService` stays strictly monotonic. Under F2/F3 reissue or future S3 adoption, include version/UUID suffix (`certificates/{number}-v{version}.pdf`). |
| **6. Durable pending/finalized PDF state** | **Medium (Pre-Production `G3`)** | Track `pdf_status` (`pending` / `finalized` / `failed`) and timestamp on `certificates` so post-commit failures (Window 3/6/7) never stay invisible. |
| **7. Post-commit recovery & idempotent retry** | **Medium (Pre-Production `G3`)** | Add idempotent repair command/job that regenerates missing PDFs only when DB `status = valid` and canonical file is absent, never overwriting an existing valid PDF. |
| **8. Temporary-file expiration rules** | **Medium (Pre-Production `G3`)** | Safely purge `certificates/.tmp/*.pdf.tmp` older than e.g. 24 hours *after* verifying the corresponding `Certificate` is either finalized or non-existent. |
| **9. Explicit DB-to-filesystem integrity checks & safe alerts** | **Medium (Staging & Prod Ops)** | Scheduled read-only check verifying `COUNT(certificates) == COUNT(certificates/*.pdf)`, zero missing canonical files, SHA-256 verification on historical PDFs, and operator alerts on mismatch. |
| **10. Independent PDF backup verification** | **Critical (Pre-Staging Exec & Prod)** | Capture `storage/app/private/certificates/*.pdf` (and namespaced roots) SHA-256 checksums before every migration and verify off-disk tarball restoration alongside MySQL dumps ([f1-p-backup-restoration-readiness.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-backup-restoration-readiness.md)). |
