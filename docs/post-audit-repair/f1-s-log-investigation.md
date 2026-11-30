# Stage F1-S Log Investigation — Incident B (`storage/logs/laravel.log`)

**Subject:** Complete root-cause analysis and non-destructive verification of the `+1,892`-byte append to `/home/hizal/trainingWeb/storage/logs/laravel.log`.  
**Data Handling:** Original `storage/logs/laravel.log` (`2,496,872` bytes) was **NOT** truncated, edited, rotated, or restored. Prefix integrity (`0..2,494,979`) and delta bytes (`2,494,980..2,496,871`) were verified strictly read-only.

---

## 1. Byte-Level Verification Metrics

Measured in [log-discrepancy-metadata.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/log-discrepancy-metadata.json) and verified identically in [preservation-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/preservation-summary.json):

| Metric | Value | Meaning |
|---|---:|---|
| Legacy Pre-Incident Size (`00:16:58 UTC`) | `2,494,980` bytes | Baseline historical log length prior to F1 UAT. |
| Post-Incident & Current Stage F1-S Size | `2,496,872` bytes | Strictly identical across legacy final (`00:26:16 UTC`), F1-S baseline (`00:41:55 UTC`), and F1-S final (`00:58:20 UTC`). |
| Appended Delta Size | `1,892` bytes (`13` lines) | Single append-only error record; no overwrite or truncation. |
| Original Prefix SHA-256 (`0..2,494,979`) | `59545f4a29c7bb2e063ae035255c769ccdc22a6a02accffc4aabfb4ff0cd353c` | Historical log content remained 100% byte-for-byte intact. |
| Appended Delta SHA-256 (`1,892` bytes) | `281479e70477359c267873fb1f569a7da67bf00114af8db3aeeba56f3c22321b` | Matches [source-storage-final.json](file:///home/hizal/trainingWeb/.runtime/f1-uat/source-storage-final.json) exact digest. |
| Full File SHA-256 (`2,496,872` bytes) | `614be1e2d259d9380272bed3c680547f6b0273c4ea82fc2932da51056d4aa19e` | Verified unchanged before and after all 20 Stage F1-S negative tests. |

---

## 2. Confirmed Root Cause Trace

1. **Trigger Event:**  
   During F1 negative/isolation verification on `2026-11-13 00:24:52 UTC` (`08:24:52 MYT`), `.runtime/f1-uat-app/artisan` was executed with poisoned `LARAVEL_STORAGE_PATH=/home/hizal/trainingWeb/storage` (and `APP_ENV=f1-uat`) to confirm `UatIsolationServiceProvider` would refuse an unsafe storage path.
2. **Why Refusal Still Modified Original `laravel.log`:**  
   Laravel `Console\Kernel::$bootstrappers` runs in strict order:
   1. `LoadEnvironmentVariables` (reads `LARAVEL_STORAGE_PATH`)
   2. `LoadConfiguration` (evaluates `config/logging.php` -> `storage_path('logs/laravel.log')`, resolving to `/home/hizal/trainingWeb/storage/logs/laravel.log`!)
   3. `HandleExceptions` (binds Laravel global exception handler + `Log` facade to that resolved path)
   4. `RegisterFacades`
   5. `SetRequestForConsole`
   6. `RegisterProviders` -> **`App\Providers\UatIsolationServiceProvider::register()`**
3. **Observed Incident Entry Structure (Sanitized):**  
   - **Timestamp & Channel:** `[2026-11-13 00:24:52] f1-uat.ERROR`  
   - **Exception:** `LogicException` — `"F1 UAT isolation refused: writable path is outside isolated storage."`  
   - **Stack Trace (`#0..#9`):** Entered via `.runtime/f1-uat-app/artisan(16) -> Application->handleCommand() -> Console\Kernel->handle() -> RegisterProviders -> UatIsolationServiceProvider->register()`.  
   - **Mechanism:** `UatIsolationServiceProvider` successfully blocked continuation by throwing `LogicException`, **but** `HandleExceptions` caught the uncaught exception and logged it through the already-configured `single` log channel pointing at `/home/hizal/trainingWeb/storage/logs/laravel.log`.

---

## 3. Why Stage F1-S Prevents Recurrence

Stage F1-S shifts all environment, storage, path, symlink, traversal, channel, database, credential, and jail checks **ahead of `vendor/autoload.php`**, `Dotenv`, `LoadConfiguration`, `config/logging.php`, `HandleExceptions`, and `RegisterProviders`:

- `UatPreBootstrapGuard::enforce()` executes on lines 3–4 of `public/index.php`, lines 4–5 of `artisan`, lines 5–6 of `bootstrap/uat_phpunit_bootstrap.php` (PHPUnit), and lines 3–4 of `bootstrap/app.php`.
- Even inside a writable canary storage setup (`NEG-01`..`NEG-16`, `NEG-18`), pre-bootstrap refusals, unhandled pre-bootstrap exceptions, and fatal shutdown errors terminate via `exit(78)` (`HTTP 503` on web SAPI) with stderr-only sanitized diagnostics and **`0` bytes** appended to `laravel.log`.
- Furthermore, even if all PHP checks were bypassed, unprivileged `bwrap` makes `/home/hizal/trainingWeb` non-existent (`ENOENT`) and masked by an empty `0555` directory, preventing host filesystem writes at the Linux kernel VFS layer.
