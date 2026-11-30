# Rollback Plan — MIROS Training Portal

**Application:** MIROS Training Portal  
**Companion Script:** [`deploy/scripts/rollback-release.sh`](../../deploy/scripts/rollback-release.sh)  
**Document Date:** 23 November 2026

---

## 1. Rollback Principles & Safety Rules

1. **Application rollback is atomic and non-destructive:** Because releases are stored in immutable sibling directories (`/var/www/miros-training-portal/releases/<release-id>`), reverting application code requires switching one symlink (`current`), rebuilding Laravel/Filament caches, reloading PHP 8.5-FPM, and restarting queue workers.
2. **NEVER run `php artisan migrate:rollback` blindly after production writes have occurred:** Dropping columns or tables destroys newly created registrations, attendance records, certificates, or financial audit rows.
3. **Preserve forensic evidence before rolling back:** Capture the failing release ID, `storage/logs/laravel-*.log`, `journalctl -u miros-training-queue -u php8.5-fpm`, and Nginx error logs before switching back.
4. **Retain at least the last 3–5 verified release directories** in `/var/www/miros-training-portal/releases/` so rollback is immediately available without rebuilding.

---

## 2. Decision Matrix: Which Rollback Path to Use

| Scenario | Recommended Action |
| --- | --- |
| **Application bug, broken UI/assets, 500 error, or bad cache; no schema change (or additive-only schema change compatible with prior code)** | Execute **Path A: Application Symlink Rollback** (downtime < 5 seconds; zero data loss). |
| **Schema migration failed mid-upgrade BEFORE traffic resumed (no new user writes)** | Execute **Path A** + **Path B: Full Pre-Deployment Database Restore** from the verified pre-release backup. |
| **Schema defect discovered AFTER live participant/staff writes have already occurred** | Put portal in maintenance mode (`php artisan down`), take an immediate forensic DB backup, evaluate **forward-fix patch** first. Only restore pre-release DB backup with explicit MIROS System Owner approval of data-loss window. |
| **Compromised credentials or accidental payment/SMTP misconfiguration** | Immediately disable affected flag in `shared/.env` (`EXTERNAL_PAYMENTS_ENABLED=false`, `PAYMENT_LIVE_ENABLED=false`, `MAIL_MAILER=log`), run `php artisan config:cache`, reload PHP-FPM, restart queue worker, and revoke/rotate the compromised credential. |

---

## 3. Path A — Fast Application Release Rollback

```bash
# 1. Identify current and previous release directories
ls -lt /var/www/miros-training-portal/releases/
readlink -f /var/www/miros-training-portal/current

# 2. Pause scheduler timer briefly to avoid mid-switch cron overlap
sudo systemctl stop miros-training-scheduler.timer || true

# 3. Execute atomic rollback script targeting the previous verified release
PREVIOUS_RELEASE="/var/www/miros-training-portal/releases/REPLACE_WITH_PREVIOUS_RELEASE_ID"
sudo -u miros-portal /var/www/miros-training-portal/current/deploy/scripts/rollback-release.sh \
  --base-dir /var/www/miros-training-portal \
  --target-release "$PREVIOUS_RELEASE" \
  --php-bin /usr/bin/php8.5 \
  --confirm-rollback

# 4. Restart scheduler timer if authorized
sudo systemctl start miros-training-scheduler.timer || true
```

---

## 4. Path B — Verified Database & Storage Rollback (Disaster / Pre-Traffic Failed Migration)

> **Warning:** Only execute Path B with explicit approval from the MIROS IT Lead and System Owner. Always take a safety snapshot of the current database state before overwriting it.

```bash
# 1. Enable maintenance mode and stop background workers so no writes occur during restore
cd /var/www/miros-training-portal/current
sudo -u miros-portal php8.5 artisan down --retry=60 --no-interaction
sudo systemctl stop miros-training-queue.service miros-training-scheduler.timer || true

# 2. Capture a forensic dump of the current state before restoring
sudo /var/www/miros-training-portal/current/deploy/scripts/backup-portal.sh \
  --mysql-defaults /etc/miros-training-portal/backup-mysql.cnf \
  --database miros_training_production \
  --storage-dir /var/www/miros-training-portal/shared/storage/app \
  --backup-root /var/backups/miros-training-portal/pre-rollback-forensic

# 3. Decrypt (if age/gpg encrypted) and verify SHA-256 of the pre-release backup
BACKUP_DIR="/var/backups/miros-training-portal/REPLACE_WITH_PRE_RELEASE_STAMP"
(cd "$BACKUP_DIR" && sha256sum -c SHA256SUMS)

# 4. Restore SQL into production database using migrator/DBA credentials (never pass password on CLI)
gzip -dc "$BACKUP_DIR/miros_training_production.sql.gz" \
  | mysql --defaults-extra-file=/etc/miros-training-portal/dba-restore.cnf miros_training_production

# 5. If private storage files were also altered, restore storage archive (only if required)
# tar -xzf "$BACKUP_DIR/storage-app.tar.gz" -C /var/www/miros-training-portal/shared/storage/app

# 6. Roll back application symlink (Path A), verify, then bring application back online
sudo -u miros-portal php8.5 artisan optimize:clear --no-interaction
sudo -u miros-portal php8.5 artisan optimize --no-interaction
sudo -u miros-portal php8.5 artisan filament:optimize --no-interaction
sudo systemctl reload php8.5-fpm
sudo systemctl start miros-training-queue.service miros-training-scheduler.timer || true
sudo -u miros-portal php8.5 artisan up --no-interaction
```

---

## 5. Post-Rollback Verification Checklist

Confirm every check passes before closing the rollback incident:

- [ ] `readlink -f /var/www/miros-training-portal/current` points to the expected previous release ID.
- [ ] `GET https://<approved-host>/up` returns `HTTP 200`.
- [ ] Homepage (`/`), `/trainings`, `/registration/status`, and `/admin/login` render without 500 errors or missing Vite CSS/JS assets.
- [ ] `storage/logs/laravel-*.log` and `journalctl -u php8.5-fpm` show no recurring fatal exceptions.
- [ ] Staff sign-in and dashboard widgets load cleanly.
- [ ] `php artisan queue:failed` is inspected and any failed jobs are reviewed before retrying.
- [ ] Rollback timestamp, previous/rolled-back release IDs, root cause, and follow-up remediation ticket are recorded in the MIROS IT change log.
