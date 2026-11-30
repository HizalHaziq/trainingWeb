# Operations, Background Services & Monitoring Guide — MIROS Training Portal

**Application:** MIROS Training Portal  
**Document Date:** 23 November 2026  
**Audience:** MIROS IT Operations & System Administrators (designed for independent operation without developer dependency)

> **Service Activation Policy:** Do **not** activate external SMTP or persistent systemd scheduler/queue units until MIROS IT explicitly approves deployment on the target staging or production server.

---

## 1. Scheduled Tasks (`routes/console.php`)

All four scheduled tasks include `->withoutOverlapping()` protection and are invoked via `php artisan schedule:run --no-interaction` every minute by [`deploy/systemd/miros-training-scheduler.timer`](../../deploy/systemd/miros-training-scheduler.timer):

| Schedule (UTC) | Artisan Command | Purpose & Concurrency Protection | Impact If Disabled |
| --- | --- | --- | --- |
| Every minute (`* * * * *`) | `reservations:expire` | Releases expired held seats (`BookingService::expireHeldReservations()`) and expires/reconciles stale hosted checkouts (`StripeCheckoutService::expireStaleSessions()`). Uses `lockForUpdate()` per registration/session. | **High:** Unpaid or unapproved registrations hold seats indefinitely, blocking other participants from booking full sessions. |
| Every 5 minutes (`*/5 * * * *`) | `notifications:retry` | Retries `failed` rows in `notification_outbox` up to `maxAttempts=3` (`limit=50`), protected by `Cache::lock('notifications:retry', 600)` and per-outbox lock (`outbox:retry:<id>`). | **Medium–High:** Transient SMTP failures are never retried automatically; participants miss confirmation/certificate emails unless staff manually resend. |
| Hourly (`0 * * * *`) | `media:cleanup --scan-orphans` | Retries safe deletion of unreferenced uploaded media older than 24 hours after re-checking database references. | **Low:** Orphaned banner/training image uploads accumulate gradually on disk. |
| Daily at 02:00 UTC (`0 2 * * *`) | `payments:reconcile` | Reconciles pending/settled gateway records against provider APIs, flags mismatches/overcapacity, detects duplicate bill IDs, and logs summary to `audit_logs`. Returns non-zero exit code if provider checks fail. | **High (when online payments enabled):** Missed payment webhooks are not automatically reconciled without manual staff action (`Check Gateway`). |

---

## 2. Outbound Email & Queue Supervision

### 2.1 Notification Outbox Architecture (`App\Services\NotificationService`)

- Every transactional email (registration received/confirmed/rejected/cancelled, payment instructions/receipt/failed/refund/resolution, status verification link, certificate issued/revoked, feedback invitation, session cancellation/postponement) writes an audited row to `notification_outbox` with SHA-256 deduplication key (`_delivery_key`) and `Cache::lock('outbox:dispatch:...')`.
- Status-lookup verification URLs are encrypted at rest (`Crypt::encryptString()`) inside the outbox payload and refuse retries after their expiry timestamp (`VERIFICATION_TOKEN_LIFETIME_MINUTES`, default 30 min).
- Failed SMTP deliveries redact raw transport exception details before saving `error_message` and log `{outbox_id, exception_type}` to Laravel logs.

### 2.2 Workflows That Cannot Operate Reliably Without Active SMTP & Scheduler

Until MIROS IT enables **approved SMTP (`MAIL_MAILER=smtp`)** and **systemd scheduler/queue services**, the following operational workflows are degraded or blocked:

1. **Participant Registration Status Lookup (`/registration/status`):** Participants cannot receive single-use email access links in their inbox (UI accurately discloses that automated email delivery is unavailable).
2. **Participant Certificate Portfolio Lookup (`/my-certificates`):** Participants cannot receive email access links to download certificates self-service (staff can still verify via QR `/verify-certificate/{token}` or download/deliver from Filament Admin).
3. **Staff Password Reset (`/admin/password-reset/request`):** Staff cannot self-recover forgotten passwords via email; a Super Administrator must intervene.
4. **Automated Registration, Payment, Certificate & Feedback Emails:** Confirmation emails, rejection notices, pending payment reminders, certificate issuance alerts, and course evaluation links remain logged locally rather than delivered.
5. **Automatic Seat-Hold Release:** Without `miros-training-scheduler.timer` running `reservations:expire`, expired 15-minute payment holds and 48-hour company-approval holds will not automatically release seats.

### 2.3 Queue Worker Supervision

- Managed by [`deploy/systemd/miros-training-queue.service`](../../deploy/systemd/miros-training-queue.service):
  - `php artisan queue:work database --sleep=3 --tries=3 --backoff=30 --max-time=3600 --timeout=90 --no-interaction`
  - Auto-restarts on exit (`Restart=always`, `RestartSec=5`), cleanly exits after 1 hour (`--max-time=3600`) to prevent memory drift, and honors `php artisan queue:restart` on every deployment.

---

## 3. Health Checks, Monitoring & Alerting Thresholds

Configure MIROS IT's existing monitoring stack (e.g., Zabbix, Nagios, Prometheus/Alertmanager, Uptime Kuma, or cloud monitoring) against the following signals:

| Signal | Check Method | Recommended Alert Threshold |
| --- | --- | --- |
| **Application Liveness** | `HTTPS GET https://<approved-host>/up` every 60s | Alert on HTTP != `200`, latency > 3s, or 2 consecutive failures |
| **TLS Certificate Expiry** | External/internal TLS expiry probe on port 443 | Warning at **30 days**, Critical at **14 days** before expiry |
| **PHP-FPM / Nginx / Queue / Timer** | `systemctl is-active php8.5-fpm nginx mysql miros-training-queue miros-training-scheduler.timer` | Immediate Critical alert if any required unit is inactive/failed |
| **Application Errors** | Log monitor on `storage/logs/laravel-*.log` & `php8.5-fpm-miros-error.log` | Alert on any `CRITICAL`/`EMERGENCY` or > 5 `ERROR` entries in 5 minutes |
| **Queue Failures & Backlog** | SQL/CLI check: `SELECT COUNT(*) FROM failed_jobs` and `jobs` age | Alert on any new `failed_jobs` row or unprocessed `jobs` older than 10 minutes |
| **Notification Outbox Failures** | `SELECT COUNT(*) FROM notification_outbox WHERE status = 'failed' AND attempts >= 3` | Warning when permanent delivery failures occur |
| **Payment Resolution Queue** | `SELECT COUNT(*) FROM registrations WHERE resolution_required = 1` or `payments.reconciliation_status IN ('mismatched','flagged','requires_resolution')` | Immediate Finance alert whenever online payments are enabled |
| **Disk Space & Inodes** | `df -h` / `df -i` on `/`, `/var/www`, `/var/lib/mysql`, `/var/backups` | Warning at **75%**, Critical at **85%** |
| **Backup Freshness** | Age & SHA-256 verification status of latest off-server backup | Critical if no verified backup within **26 hours** |

---

## 4. Log Rotation & Retention

- Application daily logs (`LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=30`) plus [`deploy/logrotate/miros-training-portal`](../../deploy/logrotate/miros-training-portal) rotate and compress both Laravel logs and Nginx access/error logs for 30 days.
- Adjust retention period to match MIROS IT security log retention policy (and ship logs to MIROS centralized syslog/SIEM if available).

---

## 5. Recovery Objectives & Support SLA

> **Organizational Approval Required:** Recovery Point Objective (**RPO**) and Recovery Time Objective (**RTO**) must **not** be assumed unilaterally. MIROS System Owner and IT Operations must formally approve target RPO/RTO values in [MIROS-IT-APPROVAL-REQUEST.md](MIROS-IT-APPROVAL-REQUEST.md):
> - **Baseline capability of daily encrypted dumps (`backup-portal.sh`):** supports ~24-hour RPO (or lower if MIROS IT enables MySQL binary-log shipping / PITR on the production database server) and < 1–2 hour technical restore RTO once hardware is available.

---

## 6. Routine Operational Runbook & Incident Triage

### Daily / Weekly Operator Checks

```bash
# Service health
systemctl status nginx php8.5-fpm mysql miros-training-queue miros-training-scheduler.timer --no-pager

# Queue and scheduler inspection
cd /var/www/miros-training-portal/current
sudo -u miros-portal php8.5 artisan queue:failed
sudo -u miros-portal php8.5 artisan schedule:list

# Recent Laravel errors
tail -n 100 /var/www/miros-training-portal/shared/storage/logs/laravel-$(date +%Y-%m-%d).log
```

### Incident Response Quick Reference

| Severity | Example | Immediate Action |
| --- | --- | --- |
| **P1 — Critical** | Portal down (`/up` failing), database unreachable, suspected credential/security breach | Notify MIROS IT Lead & System Owner immediately; if security/payment breach, disable external payments/SMTP or run `php artisan down`, preserve logs, rotate secrets, follow [ROLLBACK-PLAN.md](ROLLBACK-PLAN.md). |
| **P2 — High** | Queue worker stopped, scheduler failing, SMTP relay rejecting mail, payment reconciliation mismatch | Check `journalctl -u miros-training-queue` / `miros-training-scheduler`, inspect `failed_jobs` and `notification_outbox`, check `payments` flagged for resolution in Filament Admin. |
| **P3 — Normal** | Single brochure upload rejected (`SafePdf`), individual participant lookup inquiry | Verify uploaded PDF has no forms/scripts/encryption (`pdfinfo`); staff can assist participants via Filament `Registrations` / `Certificates`. |
