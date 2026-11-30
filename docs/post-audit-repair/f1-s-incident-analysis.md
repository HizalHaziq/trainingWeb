# Stage F1-S Incident Analysis — 13 November 2026 F1 UAT Preservation Failures

**Date:** 2026-11-13  
**Legacy Incident Window:** `2026-11-13T00:16:58+00:00` to `2026-11-13T00:26:16+00:00` (`08:16:58` to `08:26:16` MYT)  
**Evidence Sources:** [preservation-legacy-final.json](file:///home/hizal/trainingWeb/.runtime/f1-uat/preservation-legacy-final.json), [source-storage-final.json](file:///home/hizal/trainingWeb/.runtime/f1-uat/source-storage-final.json), [log-discrepancy-metadata.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/log-discrepancy-metadata.json), and [cache-metadata.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/cache-metadata.json).

---

## 1. Confirmed vs Unconfirmed Discrepancies

Two integrity discrepancies occurred between the legacy Stage F1 baseline (`00:16:58 UTC`) and the legacy final check (`00:26:16 UTC`), causing `preservation-legacy-final.json` to report `"all_preserved": false`.

| Incident ID | Affected Resource | Before (`00:16:58 UTC`) | After (`00:26:16 UTC`) | Classification & Root Cause Verdict |
|---|---|---|---|---|
| **Incident B** | `/home/hizal/trainingWeb/storage/logs/laravel.log` | `2,494,980` bytes | `2,496,872` bytes (`+1,892` bytes, `13` lines) | **CONFIRMED CAUSE:** Unjailed `.runtime/f1-uat-app/artisan` invocation at `00:24:52 UTC` booted `HandleExceptions` before `UatIsolationServiceProvider::register()`. |
| **Incident A** | `company_training.cache` (MySQL port `33060`) | `count: 17`, `checksum: 2712338478` | `count: 17`, `checksum: 399073464` | **UNCONFIRMED (`ROOT CAUSE UNCONFIRMED — ORIGINAL PER-KEY BASELINE UNAVAILABLE`):** Pre-incident per-key values/expirations were not captured. Forensic provenance implicates background host-workspace `roster:project` (`CACHE_STORE=database`) activity at `00:23:41 UTC`. |

All other monitored original assets were already intact in both legacy checks (`46` tables in `company_training`, `46` tables in `company_training_staging`, `253` private storage files including `6` certificate PDFs, `10` public storage files, `.env` / `.env.staging`, `APP_KEY` hash, admin user digest, `14` migrations, and `12` Stage 2A proposals).

---

## 2. Architectural Failure Modes Behind the Incident

1. **Late Validation Inside Laravel Lifecycle:**  
   During Stage F1, isolation enforcement lived inside `App\Providers\UatIsolationServiceProvider::register()`, which executes during `RegisterProviders` (step 5/6 of Laravel `Kernel::$bootstrappers`). `LoadEnvironmentVariables`, `LoadConfiguration`, `HandleExceptions`, `RegisterFacades`, and `Log` binding had already initialized against the poisoned `LARAVEL_STORAGE_PATH=/home/hizal/trainingWeb/storage`, causing the guard's own refusal (`LogicException`) to be written into the host `storage/logs/laravel.log`.
2. **Shared Host Filesystem & Loopback Namespace:**  
   All F1 commands executed directly on the host as `uid=1000(hizal)` with direct kernel visibility into `/home/hizal/trainingWeb`, `.env*`, `storage/`, and `127.0.0.1:33060`. Any configuration slip or unjailed background worker operating in `/home/hizal/trainingWeb` could address host resources without an OS boundary.
3. **Host Environment Background Daemons (`boost:mcp` / Host `CACHE_STORE=database`):**  
   Four editor-spawned `/usr/bin/php artisan boost:mcp` processes (`PIDs 20455, 20836, 21505, 21618`, parent `PID 2854`, started at `08:15–08:16 MYT`) operate directly in `/home/hizal/trainingWeb`, whose `.env` uses `CACHE_STORE=database` pointing to `company_training.cache` on `127.0.0.1:33060`.
4. **Insufficient Baseline Granularity for Mutable System Cache:**  
   The legacy baseline recorded only row count and `CHECKSUM TABLE` for `company_training.cache`, preventing deterministic forensic attribution across individual keys when a row was updated in place.

---

## 3. Forensic Timeline Summary (UTC & MYT)

| Time (UTC) | Time (MYT) | Event Observed in Evidence / Logs / Metadata |
|---|---|---|
| `00:15–00:16` | `08:15–08:16` | Host editor started 4 `php artisan boost:mcp` processes (`PIDs 20455, 20836, 21505, 21618`) in `/home/hizal/trainingWeb`. |
| `00:16:10` | `08:16:10` | Host `boost:mcp:database-schema:mysql::1:0:0:0` written to `company_training.cache` (`TTL=20s`, `exp=00:16:30 UTC`). |
| `00:16:58` | `08:16:58` | Legacy baseline `baseline-legacy.json` captured (`cache`: `17` rows / `2712338478`; `laravel.log`: `2,494,980` bytes). |
| `00:21–00:24` | `08:21–08:24` | Isolated F1 migration rehearsal and initial PHPUnit logs created under `.runtime/f1-uat/`. |
| `00:23:41` | `08:23:41` | Cache row `company-training-cache-roster:project:v3:14f8ebc8d2c9a18bba7de4f9d8db7dd5` (`basePath="/home/hizal/trainingWeb/"`, `TTL=3600s`, `exp=01:23:41 UTC`) written to `company_training.cache`. |
| `00:24:52` | `08:24:52` | Unjailed `.runtime/f1-uat-app/artisan(16)` with poisoned `LARAVEL_STORAGE_PATH` triggered `UatIsolationServiceProvider` `LogicException`; Laravel `HandleExceptions` appended `1,892` bytes to `/home/hizal/trainingWeb/storage/logs/laravel.log`. |
| `00:26:16` | `08:26:16` | Legacy preservation check detected Incident A (`cache` checksum `399073464`) and Incident B (`laravel.log` size `2,496,872`); F1 browser testing halted (`0/8` journeys run). |
| `00:41:55` | `08:41:55` | Stage F1-S read-only baseline captured via raw `SET TRANSACTION READ ONLY` PDO + `hash_file` (`f1s-baseline.json`). |
| `00:58:20` | `08:58:20` | Stage F1-S final verification confirmed `0` subsequent byte/row/hash changes across all original resources. |
