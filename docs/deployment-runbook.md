# Production Deployment Runbook & Operational Procedures
**Project:** Company Training Registration & Management System  
**Target Architecture:** Nginx / Caddy → PHP 8.4+ FPM → MySQL 8.4 → Supervisor (Queue & Scheduler)  
**Document Version:** 1.0.0 (Phase 8 Production Readiness)  
**Date:** 29 October 2026  

---

## 1. Architectural Overview

```text
       Internet (Public / Corporate Users)
                      │
              [HTTPS Port 443]
                      ▼
         Nginx / Caddy Reverse Proxy
       (TLS Termination, CSP, HSTS, Static Assets)
                      │
         [FastCGI / Unix Domain Socket]
                      ▼
             PHP-FPM (PHP 8.4+)
      Laravel 13 Application Kernel
                      │
       ┌──────────────┼──────────────┐
       ▼              ▼              ▼
   MySQL 8.4    Private Storage   Supervisor
 (Transactional  (/storage/app)  (Queues & Cron)
   Database)     (Certificates)
```

---

## 2. Infrastructure Prerequisites

- **Operating System:** Ubuntu 24.04 LTS or Debian 12
- **PHP Version:** PHP 8.3 or PHP 8.5 with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `intl`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `session`, `tokenizer`, `xml`, `zip`
- **Database:** MySQL 8.0+ or MySQL 8.4 LTS
- **Web Server:** Nginx 1.24+ or Caddy 2.8+
- **Process Supervisor:** `systemd` or `supervisord`
- **Node.js:** Node.js v20+ & npm for asset compilation during release pipeline

---

## 3. Step-by-Step Deployment Procedure

### Step 1: Clone Repository & Set Base Permissions
```bash
cd /var/www
git clone git@github.com:company/trainingWeb.git company-training
cd company-training

# Set safe file ownership and permissions
sudo chown -R www-data:www-data .
sudo find . -type f -exec chmod 644 {} \;
sudo find . -type d -exec chmod 755 {} \;
sudo chmod -R 775 storage bootstrap/cache
```

### Step 2: Configure Production Environment
```bash
# Copy sanitized production template
cp .env.production.example .env

# Edit .env with production credentials (DO NOT LEAVE PLACEHOLDERS)
nano .env

# Generate application encryption key
php artisan key:generate --force
```

### Step 3: Install Backend Dependencies
```bash
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
```

### Step 4: Build Production Frontend Assets
```bash
npm ci
npm run build
```

### Step 5: Database Migrations
```bash
# Execute transactional migrations safely
php artisan migrate --force
```

### Step 6: Create Storage Symbolic Links & Private Folders
```bash
php artisan storage:link
mkdir -p storage/app/certificates storage/app/receipts
sudo chown -R www-data:www-data storage/app
```

### Step 7: Cache Configurations & Warm Application
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan filament:cache-components
```

### Step 8: Verify System Health
```bash
curl -I https://training.company.com/up
# Expect: HTTP/2 200 OK
```

---

## 4. Background Services (Systemd / Supervisor)

### Laravel Queue Worker Configuration
File: `/etc/systemd/system/company-training-worker.service`
```ini
[Unit]
Description=Company Training Queue Worker
After=network.target mysql.service

[Service]
User=www-data
Group=www-data
Restart=always
ExecStart=/usr/bin/php /var/www/company-training/artisan queue:work --sleep=3 --tries=3 --max-time=3600
RestartSec=5s

[Install]
WantedBy=multi-user.target
```

Enable and start:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now company-training-worker
```

### Scheduled Task Cron (Scheduler)
Add to `crontab -u www-data -e`:
```cron
* * * * * cd /var/www/company-training && php artisan schedule:run >> /dev/null 2>&1
```

---

## 5. Rollback Procedure

In the event of a deployment failure or unexpected exception during release:

```bash
# 1. Engage maintenance mode
php artisan down --secret="rollback-authorized"

# 2. Check out prior stable Git tag or commit
git checkout v1.0.0-stable

# 3. Roll back migrations if applicable
php artisan migrate:rollback --step=1 --force

# 4. Re-install vendor libraries & rebuild assets
composer install --no-dev --optimize-autoloader
npm run build

# 5. Clear and refresh cache
php artisan optimize:clear
php artisan optimize

# 6. Bring application back online
php artisan up
```

