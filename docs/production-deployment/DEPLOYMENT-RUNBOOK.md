# Production Deployment Runbook — MIROS Training Portal

**Application:** MIROS Training Portal  
**Target Architecture:** Ubuntu 24.04 LTS / Debian 12 + Nginx + PHP 8.5-FPM + MySQL 8.4 LTS + systemd  
**Versioned Templates:** [`deploy/`](../../deploy/)  
**Document Date:** 23 November 2026

> **MANDATORY PRE-CONDITION:** Execute this runbook **only** on a MIROS-authorized staging (Stage B) or production (Stage D) server after completing the prerequisite gates in [RELEASE-CHECKLIST.md](RELEASE-CHECKLIST.md). **Never** run destructive database commands (`migrate:fresh`, `migrate:reset`, `db:wipe`) on staging or production, and **never** target the recovered local databases (`company_training`, `company_training_staging`).

---

## 1. Initial One-Time Server Provisioning (MIROS IT Engineer)

### 1.1 System Packages & Dedicated Unprivileged User

```bash
# 1. Create dedicated unprivileged runtime user (no login shell)
sudo useradd --system --create-home --home-dir /var/www/miros-training-portal \
  --shell /usr/sbin/nologin miros-portal
sudo usermod -aG miros-portal www-data

# 2. Install required runtime packages (Ubuntu 24.04 example with Ondrej PHP 8.5 repo & MySQL 8.4 LTS)
sudo apt-get update
sudo apt-get install -y \
  nginx poppler-utils curl git unzip tar gzip logrotate age \
  php8.5-fpm php8.5-cli php8.5-mysql php8.5-intl php8.5-bcmath \
  php8.5-mbstring php8.5-xml php8.5-curl php8.5-zip php8.5-opcache

# 3. Verify PHP 8.5 runtime, extensions, and Poppler PDF utilities
php8.5 -v
php8.5 -m | grep -E '^(bcmath|ctype|curl|dom|fileinfo|iconv|intl|mbstring|openssl|pcntl|PDO|pdo_mysql|xml|Zend OPcache|zip)$'
command -v pdfinfo pdfdetach
```

### 1.2 Directory Layout & Permissions

```bash
BASE=/var/www/miros-training-portal
sudo mkdir -p "$BASE"/{releases,shared/storage/app/private,shared/storage/app/public,shared/storage/framework/{cache,sessions,views},shared/storage/logs,acme-webroot}
sudo chown -R miros-portal:miros-portal "$BASE"
sudo chmod 0750 "$BASE/shared" "$BASE/shared/storage" "$BASE/shared/storage/app/private" "$BASE/shared/storage/logs"
sudo chmod 0755 "$BASE/releases" "$BASE/shared/storage/app/public"
sudo mkdir -p /var/backups/miros-training-portal
sudo chmod 0700 /var/backups/miros-training-portal
```

### 1.3 MySQL 8.4 LTS Database & Least-Privilege Accounts

Create a **clean** database and separate application, migration, and backup accounts (replace all `REPLACE_WITH_*` passwords with strong 32+ character generated secrets stored in MIROS IT's vault):

```sql
CREATE DATABASE miros_training_production
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Runtime application user (DML only)
CREATE USER 'miros_training_app'@'127.0.0.1'
  IDENTIFIED BY 'REPLACE_WITH_STRONG_APP_DB_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE
  ON miros_training_production.*
  TO 'miros_training_app'@'127.0.0.1';

-- Controlled release migration user (DDL + DML)
CREATE USER 'miros_training_migrator'@'127.0.0.1'
  IDENTIFIED BY 'REPLACE_WITH_STRONG_MIGRATOR_DB_PASSWORD';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP
  ON miros_training_production.*
  TO 'miros_training_migrator'@'127.0.0.1';

-- Read-only logical backup user
CREATE USER 'miros_training_backup'@'127.0.0.1'
  IDENTIFIED BY 'REPLACE_WITH_STRONG_BACKUP_DB_PASSWORD';
GRANT SELECT, LOCK TABLES, SHOW VIEW, TRIGGER, EVENT
  ON miros_training_production.*
  TO 'miros_training_backup'@'127.0.0.1';

FLUSH PRIVILEGES;
```

Create an owner-only MySQL client configuration for automated backups at `/etc/miros-training-portal/backup-mysql.cnf` (`chmod 0600`):
```ini
[client]
host=127.0.0.1
port=3306
user=miros_training_backup
password=REPLACE_WITH_STRONG_BACKUP_DB_PASSWORD
```

### 1.4 Production `.env` File Setup

```bash
# Copy hardened template from the release artifact
sudo cp /path/to/release/.env.production.example /var/www/miros-training-portal/shared/.env
sudo chown root:miros-portal /var/www/miros-training-portal/shared/.env
sudo chmod 0640 /var/www/miros-training-portal/shared/.env

# Edit with MIROS-approved values (hostname, DB creds, TRUSTED_PROXIES, SMTP if approved)
# Keep EXTERNAL_PAYMENTS_ENABLED=false, PAYMENT_LIVE_ENABLED=false, SIMULATED_PAYMENT_ENABLED=false
sudo nano /var/www/miros-training-portal/shared/.env

# Generate a brand-new unique APP_KEY and paste into shared/.env
php8.5 -r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;'
```

### 1.5 Install Nginx, PHP 8.5-FPM, Systemd & Logrotate Templates

```bash
# PHP-FPM pool & OPcache hardening
sudo cp deploy/php-fpm/miros-training-portal.conf /etc/php/8.5/fpm/pool.d/miros-training-portal.conf
sudo cp deploy/php-fpm/99-miros-opcache.ini /etc/php/8.5/fpm/conf.d/99-miros-opcache.ini
sudo php-fpm8.5 -t
sudo systemctl restart php8.5-fpm

# Nginx virtual host (replace REPLACE_WITH_APPROVED_MIROS_HOSTNAME and TLS cert paths first!)
sudo cp deploy/nginx/miros-training-portal.conf /etc/nginx/sites-available/miros-training-portal.conf
sudo nano /etc/nginx/sites-available/miros-training-portal.conf
sudo ln -sfn /etc/nginx/sites-available/miros-training-portal.conf /etc/nginx/sites-enabled/miros-training-portal.conf
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t
sudo systemctl reload nginx

# Logrotate
sudo cp deploy/logrotate/miros-training-portal /etc/logrotate.d/miros-training-portal

# Systemd units for queue worker & 1-minute scheduler
# (Install now; enable ONLY after Stage D launch authorization!)
sudo cp deploy/systemd/miros-training-queue.service /etc/systemd/system/
sudo cp deploy/systemd/miros-training-scheduler.service /etc/systemd/system/
sudo cp deploy/systemd/miros-training-scheduler.timer /etc/systemd/system/
sudo systemctl daemon-reload
```

---

## 2. Building an Immutable Release Artifact (Build Host / CI)

Build assets cleanly outside production so Node.js/npm and dev packages never touch the production server:

```bash
# On approved build host from clean tagged release checkout:
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
npm ci
npm run build
test -f public/build/manifest.json

# Package immutable tarball (excluding .env, .git, .runtime, node_modules, storage contents, tests)
RELEASE_ID="miros-portal-$(date -u +%Y%m%dT%H%M%SZ)"
tar --exclude='.git' --exclude='.env' --exclude='.env.*' --exclude='.runtime' \
    --exclude='node_modules' --exclude='storage' --exclude='tests' \
    -czf "${RELEASE_ID}.tar.gz" .
sha256sum "${RELEASE_ID}.tar.gz" > "${RELEASE_ID}.tar.gz.sha256"
```

---

## 3. Executing a Controlled Release Deployment

### 3.1 Pre-Release Backup (Mandatory Before Any Upgrade)

```bash
sudo /var/www/miros-training-portal/current/deploy/scripts/backup-portal.sh \
  --mysql-defaults /etc/miros-training-portal/backup-mysql.cnf \
  --database miros_training_production \
  --storage-dir /var/www/miros-training-portal/shared/storage/app \
  --backup-root /var/backups/miros-training-portal \
  --encrypt-tool age \
  --recipient REPLACE_WITH_MIROS_BACKUP_AGE_PUBKEY
```

### 3.2 Unpack & Activate Release Atomically

```bash
RELEASE_ID="miros-portal-YYYYMMDDTHHMMSSZ"
RELEASE_DIR="/var/www/miros-training-portal/releases/${RELEASE_ID}"

# 1. Verify artifact checksum
sha256sum -c "${RELEASE_ID}.tar.gz.sha256"

# 2. Unpack into new release directory
sudo mkdir -p "$RELEASE_DIR"
sudo tar -xzf "${RELEASE_ID}.tar.gz" -C "$RELEASE_DIR"
sudo chown -R miros-portal:miros-portal "$RELEASE_DIR"

# 3. Run atomic deployment script
# Note: For initial clean setup or schema updates, temporarily run migrations with migrator credentials
# or grant migration privileges for the release window, then drop DDL grants afterward.
sudo -u miros-portal "$RELEASE_DIR/deploy/scripts/deploy-release.sh" \
  --base-dir /var/www/miros-training-portal \
  --release-dir "$RELEASE_DIR" \
  --php-bin /usr/bin/php8.5 \
  --health-url https://127.0.0.1/up \
  --health-host REPLACE_WITH_APPROVED_MIROS_HOSTNAME \
  --skip-composer \
  --confirm-approved
```

### 3.3 Initial Clean Database Seeding & First Super Administrator (First Launch Only)

Run **only once** on a brand-new empty production database:

```bash
cd /var/www/miros-training-portal/current

# Seed ONLY the 5 official roles and 31 permissions (ZERO demo users, ZERO demo courses!)
sudo -u miros-portal php8.5 artisan db:seed --class=RolePermissionSeeder --force --no-interaction

# Provision the first verified MIROS Super Administrator interactively (hidden password prompt)
# NEVER use --local-admin in staging or production!
sudo -u miros-portal php8.5 artisan app:create-staff
```

### 3.4 Enable Background Services (Only After Explicit Launch Authorization)

```bash
sudo systemctl enable --now miros-training-queue.service
sudo systemctl enable --now miros-training-scheduler.timer

# Confirm healthy service status
sudo systemctl status miros-training-queue.service --no-pager
sudo systemctl list-timers miros-training-scheduler.timer --no-pager
```

---

## 4. Post-Deployment Non-Destructive Smoke Verification (Stage E)

Execute immediately after activation against the real HTTPS origin:

```bash
HOST="REPLACE_WITH_APPROVED_MIROS_HOSTNAME"

# 1. Health endpoint & HTTPS redirect
curl -fsSI "http://${HOST}/" | grep -iE '^(HTTP/|location: https://)'
curl -fsSI "https://${HOST}/up" | grep -iE '^HTTP/.*200'

# 2. Security headers (HSTS, nosniff, SAMEORIGIN, no X-Powered-By)
curl -fsSI "https://${HOST}/" | grep -iE '^(strict-transport-security|x-content-type-options|x-frame-options|referrer-policy|x-powered-by):'

# 3. Secret / dotfile denial (must return 404 or 403)
curl -s -o /dev/null -w '/.env -> %{http_code}\n' "https://${HOST}/.env"
curl -s -o /dev/null -w '/.git/HEAD -> %{http_code}\n' "https://${HOST}/.git/HEAD"

# 4. Private no-store headers on admin & participant routes
curl -fsSI "https://${HOST}/admin/login" | grep -i '^cache-control:'
curl -fsSI "https://${HOST}/registration/status" | grep -i '^cache-control:'

# 5. Unauthenticated /admin redirects to /admin/login
curl -s -o /dev/null -w '/admin -> %{http_code} %{redirect_url}\n' "https://${HOST}/admin"
```

Then complete the manual Stage E functional sign-off in [RELEASE-CHECKLIST.md](RELEASE-CHECKLIST.md) (staff login, RBAC verification, training catalogue, registration + seat lock, approved payment workflow, attendance/QR, certificate verification, reports, scheduler/queue, and backup monitoring).
