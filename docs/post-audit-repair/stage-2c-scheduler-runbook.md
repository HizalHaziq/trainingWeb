# Stage 2C Operational Scheduler Plan & Runbook (`AUD-013`)

**Date:** 2026-11-13  
**Current Host Deployment Status:** **DESIGNED & REHEARSED ONLY — NOT INSTALLED ON HOST (REQUIRES APPROVAL C)**

---

## 1. Environment-Specific PHP Binary Requirement

This workstation uses project wrapper [bin/php](file:///home/hizal/trainingWeb/bin/php) to supply compiled PHP 8.5 extensions (`pdo_mysql`, `intl`, `bcmath`, `iconv`). Because Laravel's scheduler spawns child commands via PHP's binary path, always execute `schedule:run` using the extension-complete PHP binary so child processes inherit matching extensions and environment variables.

---

## 2. Recommended Supervision Configuration (Upon Approval C / Production Cutover)

### Option A — Systemd Timer + Oneshot Service (Recommended for CachyOS / Arch Linux & RHEL/Debian Servers)

Two user/system units (`/etc/systemd/system/trainingweb-scheduler.service` and `.timer`):

```ini
# /etc/systemd/system/trainingweb-scheduler.service
[Unit]
Description=Company Training Laravel Scheduler Run
After=network-online.target mysql.service

[Service]
Type=oneshot
User=www-data
Group=www-data
WorkingDirectory=/var/www/trainingWeb
ExecStart=/var/www/trainingWeb/bin/php artisan schedule:run --no-interaction
StandardOutput=append:/var/www/trainingWeb/storage/logs/scheduler.log
StandardError=append:/var/www/trainingWeb/storage/logs/scheduler.log
TimeoutStartSec=55
NoNewPrivileges=true
```

```ini
# /etc/systemd/system/trainingweb-scheduler.timer
[Unit]
Description=Trigger Company Training Scheduler Every Minute

[Timer]
OnCalendar=*-*-* *:*:00
AccuracySec=1s
Persistent=false

[Install]
WantedBy=timers.target
```

*Note:* Keep `Persistent=false` so missed runs after server maintenance do not replay multiple queued triggers simultaneously.

### Option B — Standard Production Crontab (Alternative)

```cron
* * * * * cd /var/www/trainingWeb && /var/www/trainingWeb/bin/php artisan schedule:run >> /var/www/trainingWeb/storage/logs/scheduler.log 2>&1
```

### Queue Worker Guidance

- **Current State:** **Do NOT run `queue:work` unnecessarily** while zero `ShouldQueue` jobs exist (`0` queued jobs in codebase).
- **Future State:** If async mail or PDF generation is introduced via `ShouldQueue`, add a dedicated `trainingweb-worker.service` (`Restart=always`, `php artisan queue:work --sleep=3 --tries=3 --max-time=3600`).

---

## 3. Overlap, Heartbeat, Failure Detection & Safety Guards

1. **Overlap Prevention:** All `4` scheduled commands already specify `withoutOverlapping()`. In addition, `notifications:retry` enforces a `600`-second `Cache::lock('notifications:retry', 600)` inside [RetryFailedNotifications.php](file:///home/hizal/trainingWeb/app/Console/Commands/RetryFailedNotifications.php).
2. **Timezone Handling:** [config/app.php](file:///home/hizal/trainingWeb/config/app.php) defaults to `UTC`. `payments:reconcile` (`0 2 * * *`) currently fires at `02:00 UTC` (`10:00 MYT`). Align schedule expectations in ops runbooks or explicitly set `->timezone(config('training.display_timezone'))` prior to production cutover.
3. **Health Checks & Failure Alerting:**
   - Monitor exit codes of `schedule:run` via systemd `OnFailure=` alert hook / Sentry / external Uptime monitor.
   - Verify non-zero exit code monitoring for `payments:reconcile` (`1` when provider connectivity fails) and `failed_jobs` count.
   - Rotate `storage/logs/scheduler.log` and switch `.env` `LOG_CHANNEL=daily` (`LOG_DAILY_DAYS=30`) per [.env.production.example](file:///home/hizal/trainingWeb/.env.production.example).
4. **Workspace Safety Guard Before Enabling Locally:** Never enable an unattended local host timer/cron while `DB_DATABASE=company_training` still holds the **`9` unapproved historical `AUD-010` held rows**, because `reservations:expire` runs every minute and would immediately expire `8` of those `9` rows without **Approval E**.

---

## 4. Rollback / Emergency Stop Procedure

- **Systemd:** `sudo systemctl stop trainingweb-scheduler.timer && sudo systemctl disable trainingweb-scheduler.timer`
- **Cron:** Comment out the single crontab line via `crontab -e`.
- **Single-command pause:** `php artisan down` or temporary maintenance gate while investigating failed reconciliation/notification jobs.
