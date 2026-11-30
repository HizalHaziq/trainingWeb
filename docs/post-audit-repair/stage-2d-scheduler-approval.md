# Stage 2D Scheduler Operations Approval Plan (`Approval C — AUD-013`)

**Date:** 2026-11-13  
**Review Status:** **REVIEWED — PERSISTENT INSTALLATION NOT AUTHORIZED (`Approval C`)**  
**Host Verification:** Zero active `schedule:work`, `queue:work`, `supervisord`, user/system app crons, or systemd app timers running on `2026-11-13`.

---

## 1. Scheduled Commands & Data-Mutation Consequences ([routes/console.php](file:///home/hizal/trainingWeb/routes/console.php))

| Schedule | Command | Data Read / Mutated | Consequences if Enabled Prematurely |
|---|---|---|---|
| `* * * * *` | `reservations:expire` | Reads expired `seat_reservations` (`held`) & stale Stripe checkouts; updates holds -> `expired`, registrations -> `cancelled`, payments -> `cancelled`. | **CRITICAL BLOCKER ON RECOVERED DB:** On `company_training`, **blindly enabling `reservations:expire` before Approval E would immediately mutate `AUD-010` historical holds**, including **`4` `confirmed` bookings (`sr_id = 2, 17, 19, 21`)** whose legacy `expires_at` (`2026-10-30` / `2026-11-01`) was never cleared! **Prerequisite:** Must NEVER run against `company_training` until **Approval E** completes (or runs strictly against a clean UAT/production schema). |
| `*/5 * * * *` | `notifications:retry` | Reads up to `50` `notification_outbox` rows (`status='failed'`, `attempts < 3`); resends via configured `MAIL_MAILER`. | **BLOCKER ON EXTERNAL MAIL:** If `MAIL_MAILER=smtp` is misconfigured without recipient allowlisting, could attempt external retries on failed historical records. Safe once bound to UAT DB + **Approval B** allowlist. |
| `0 * * * *` | `media:cleanup --scan-orphans` | Scans configured storage disks and deletes unreferenced orphaned media. | **STORAGE RISK IF MISCONFIGURED:** Must verify `FILESYSTEM_DISK` / storage paths cleanly point to approved UAT/production disks (never cross-pointing staging vs prod storage!). |
| `0 2 * * *` | `payments:reconcile` | Queries non-final Stripe `test` checkouts and updates reconciliation/settlement status. | **TIMEZONE & KEY DEPENDENCY:** Runs at `02:00 UTC` (`10:00 MYT`); requires valid `STRIPE_SECRET` if Stripe attempts exist, else logs error and exits `1` (expected alert). |

*Queue Worker Note:* `0` `ShouldQueue` classes exist (`QUEUE_CONNECTION=database`, `jobs=0`). Do **NOT** install or run `queue:work` daemon until asynchronous queued jobs are explicitly added.

---

## 2. Host Architecture & Deployment Specifications (For Approved UAT / Production Host)

| Setting | Verified Specification |
|---|---|
| **PHP 8.5 Binary & Extensions** | Must execute via `/path/to/project/bin/php artisan schedule:run --no-interaction` (or PHP binary containing `pdo_mysql`, `intl`, `bcmath`, `iconv`), because bare `/usr/bin/php` on CachyOS hosts lacks project modules required by child spawned processes. |
| **Working Directory & Service User** | App root (`/var/www/trainingWeb` in prod, dedicated UAT directory for UAT) running under non-root least-privilege Linux user (`www-data` / `trainingweb`), directory permissions `0750`, `.env` `0600`, writable `storage/` and `bootstrap/cache/`. |
| **Supervision Mechanism** | **Preferred (`systemd`):** Paired `trainingweb-scheduler.service` (`Type=oneshot`, `TimeoutStartSec=55`, `NoNewPrivileges=true`) + `trainingweb-scheduler.timer` (`OnCalendar=*-*-* *:*:00`, `AccuracySec=1s`, `Persistent=false` to avoid burst catch-up runs).<br>**Alternative (`cron`):** `* * * * * cd /var/www/trainingWeb && /var/www/trainingWeb/bin/php artisan schedule:run >> /var/www/trainingWeb/storage/logs/scheduler.log 2>&1`. |
| **Timezone Alignment** | Document `config/app.php` `UTC` schedule offset (`02:00 UTC = 10:00 MYT`), or explicitly configure `.timezone(config('training.display_timezone'))` on `payments:reconcile` prior to launch. |
| **Overlap & Retry Controls** | All `4` tasks enforce `withoutOverlapping()`; `notifications:retry` adds `Cache::lock('notifications:retry', 600)` and caps `maxAttempts=3`. |
| **Logging, Heartbeat & Failure Alerting** | Append scheduler output to `storage/logs/scheduler.log` under daily rotation (`LOG_CHANNEL=daily`); attach `OnFailure=` alert service / Sentry / cron exit monitor; check heartbeat timestamp / `payments:reconcile` exit `1` alerts. |
| **Start / Stop / Restart / Rollback** | `systemctl start|stop|restart trainingweb-scheduler.timer`; immediate emergency halt via `systemctl stop trainingweb-scheduler.timer && systemctl disable trainingweb-scheduler.timer` (or commenting cron line). |
