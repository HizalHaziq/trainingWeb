# F1 UAT preservation report

Date: 13 November 2026 (MYT). Overall preservation: **FAILED**. Further write-based implementation and testing: **BLOCKED**. Recovered business records, original PDFs, credentials, application source and routes remain unchanged, but the original application cache table and log do not match the initial baseline.

The isolated HTTP server and MySQL server were stopped after detection. No original log, cache, account or business record was restored, truncated or silently repaired. See [final preservation evidence](evidence/f1-uat/preservation-final-summary.json) and [shutdown state](evidence/f1-uat/shutdown-state.json).

## Recorded differences

| Asset | Initial baseline | Final observation | Result |
|---|---|---|---|
| `company_training.cache` | 17 rows; MySQL table checksum `2712338478` | 17 rows; checksum `399073464` | **FAILED**: original cache contents changed |
| `storage/logs/laravel.log` | 2,494,980 bytes | 2,496,872 bytes | **FAILED**: 1,892 bytes appended |

The log append records one isolation refusal at **13 November 2026, 08:24:52 MYT** (`00:24:52 UTC`). A negative configuration test deliberately pointed `LARAVEL_STORAGE_PATH` at original storage. The UAT provider rejected the path, but Laravel's exception handler then logged the rejection through that misdirected logging configuration. This was an avoidable safety-test error. The provider ran too late to guarantee zero writes for this invalid configuration.

SHA-256 of the original 2,494,980-byte prefix still matches the initial complete-log hash. Existing log bytes were retained. The appended segment SHA-256 is `281479e70477359c267873fb1f569a7da67bf00114af8db3aeeba56f3c22321b`. The original log has not been copied into public evidence.

The cache difference is known at table-checksum level. The initial baseline did not retain per-key values, so the exact changed key/value cannot be reconstructed from that baseline. Normal Boost database-schema inspection uses `Cache::remember`; this is a possible cause, not a proven attribution. The cache was not repaired.

The published [negative-check evidence](evidence/f1-uat/isolation-negative-results.json) corrects the initial harness's misleading `refused_before_write` label. The business action was refused, but the invalid-storage case did write to the original log. Zero-write isolation therefore failed even though the business databases remained protected.

## Assets verified unchanged

| Asset | Actual evidence |
|---|---|
| Recovered development schema | 46 tables; all 45 tables other than `cache` retain initial row counts and MySQL checksums |
| Recovered staging schema | All 46 tables retain initial row counts and MySQL checksums |
| Registrations, participants, payments and certificates | No table differences in either recovered database |
| Historical held reservations | Development 9; staging 1; original reservation-table checksums unchanged |
| Original private storage | All 253 files unchanged, including six certificate PDFs |
| Original public storage | All 10 files unchanged |
| Source/storage fingerprint set | 1,477 files before and after; only original `storage/logs/laravel.log` differs |
| Normal source, configuration, routes and views | Unchanged |
| Original `.env`, `.env.staging`, `.env.testing`, APP_KEY and user/password digest | Unchanged |
| Active migrations and Stage 2A proposal | All 14 active migration files and prototype fingerprints unchanged |
| Stage 2A certificate versioning | No migration applied; version/current/supersession/request columns absent on both recovered certificate tables |

Initial Git status, source/storage SHA-256 fingerprints and both databases' table row counts/MySQL checksums were captured before making the copied application. Additional schema and canonical full-row SHA-256 snapshots were captured after the copy; those later snapshots match the final snapshots, but do not replace the earlier checksum evidence that detects the cache change. These timing and evidence limits prevent a claim of complete original-database preservation.

Private raw baselines remain under `.runtime/f1-uat/`. They contain fingerprints, not database dumps. Public evidence contains counts, digests, synthetic rehearsal outcomes and sanitized logs; it excludes environment secrets and original customer data.

## Established isolation and its limit

The application copy is `.runtime/f1-uat-app/`. Its dependencies are independent copies. It has separate sessions, cache, logs, private/public storage, receipt/PDF paths, a fresh APP_KEY, inert array mail and a synchronous local queue. No original business rows were imported into UAT.

The independent MySQL 8.4.13 server used port 33061 and its own `.runtime/f1-uat/mysql-data` directory. The application user had grants only on `company_training_f1_uat` and `company_training_testing` on that server. Both recovered schema names were inaccessible, and those credentials were also denied connection to the recovered server on port 33060. See [credential isolation evidence](evidence/f1-uat/safety-baseline.json).

This is application-path isolation under the same host OS account, not an OS security boundary. The account can access original paths, and the negative storage test exposed why a provider exception is insufficient to protect them. Resuming requires an explicit user decision and a reviewed guard that rejects invalid writable paths before Laravel can initialize logging. No such fix or further application test was attempted after the stop.

No persistent scheduler was installed; no scheduler process was observed. The host has no `crontab` binary. No external payment or mail provider was activated, no production deployment occurred, and no passwords or original APP_KEY were rotated. The isolated servers are stopped, with ports 8031 and 33061 closed.

Before the stop, Composer audit reported no advisories/abandoned packages, npm audit reported zero vulnerabilities, and the isolated Vite build succeeded. Existing unresolved public asset references emitted build warnings; browser verification was interrupted. These checks do not supersede the failed preservation gate.

Normal assessment activation remains **BLOCKED — FORMAL COMPANY F1 POLICY APPROVAL REQUIRED**. Promotion, deployment, certificate versioning and operational activation remain **NOT AUTHORIZED**.
