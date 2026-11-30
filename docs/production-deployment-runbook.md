# Production Deployment Runbook & DevOps Operations Guide

**Project:** Company Training Registration & Management System  
**Framework Version:** PHP 8.5 / Laravel 13  
**Target Environment:** Linux Cloud VPS (Ubuntu 24.04 LTS / Debian 12)  
**Database Engine:** MySQL 8.4 LTS  
**Document Classification:** Engineering Deployment Protocol & Operational Standard  

---

## 1. Pre-Deployment Readiness & Safeguards

> **MANDATORY NOTICE:** This runbook describes the procedure for deploying the application to an approved production host once company leadership provides authorization. Do NOT execute live production deployments without formal supervisor sign-off.

```
================================================================================
                      DEPLOYMENT SAFETY DIRECTIVES
================================================================================
 1. NEVER execute `migrate:fresh` or `db:wipe` on a production database.
 2. Always capture a full pre-deployment database backup before migrating.
 3. Ensure `APP_DEBUG=false` in the production `.env`.
 4. Run database migrations using `php artisan migrate --force`.
 5. Maintain an automated zero-downtime rollback path.
================================================================================
```

---

## 2. Server Prerequisites & System Provisioning

### 2.1 Operating System & Base Packages (Ubuntu 24.04 LTS)
```bash
# Update system repositories
sudo apt-get update && sudo apt-get upgrade -y

# Install essential build and networking utilities
sudo apt-get install -y curl git unzip zip software-properties-common ufw supervisor certbot python3-certbot-nginx

# Configure UFW firewall
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow ssh
sudo ufw allow http
sudo ufw allow https
sudo ufw enable
```

### 2.2 PHP 8.5 Runtime & Extensions
```bash
# Add Ondřej Surý PHP PPA
sudo add-apt-repository ppa:ondrej/php -y
sudo apt-get update

# Install PHP 8.5 FPM and required extensions
sudo apt-get install -y php8.5-fpm php8.5-cli php8.5-mysql php8.5-mbstring \
  php8.5-xml php8.5-bcmath php8.5-curl php8.5-zip php8.5-intl php8.5-gd \
  php8.5-redis php8.5-opcache

# Install Composer globally
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### 2.3 Production MySQL 8.4 LTS Installation
```bash
# Install MySQL Server
sudo apt-get install -y mysql-server

# Secure installation
sudo mysql_secure_installation

# Create production database and isolated application user
sudo mysql -u root -p <<EOF
CREATE DATABASE company_training_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'company_training_user'@'127.0.0.1' IDENTIFIED BY 'STRONG_RANDOMLY_GENERATED_PASSWORD';
GRANT ALL PRIVILEGES ON company_training_prod.* TO 'company_training_user'@'127.0.0.1';
FLUSH PRIVILEGES;
EOF
```

---

## 3. Web Server & SSL Configuration (Nginx)

Create `/etc/nginx/sites-available/training.company.com`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name training.company.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name training.company.com;
    root /var/www/trainingWeb/public;

    # SSL Certificates (Managed via Certbot)
    ssl_certificate /etc/letsencrypt/live/training.company.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/training.company.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    index index.php index.html;
    charset utf-8;
    client_max_body_size 25M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 60;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable site and request SSL certificate:
```bash
sudo ln -s /etc/nginx/sites-available/training.company.com /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
sudo certbot --nginx -d training.company.com
```

---

## 4. Codebase Deployment Workflow

```bash
# 1. Clone repository to /var/www/trainingWeb
cd /var/www
git clone git@github.com:company/trainingWeb.git trainingWeb
cd /var/www/trainingWeb

# 2. Configure production .env from sanitized template
cp .env.production.example .env
chmod 600 .env
chown www-data:www-data .env
# Edit .env with production passwords, database credentials, and SMTP details

# 3. Install production PHP dependencies (Optimized)
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

# 4. Generate Application Key (if not already populated)
php artisan key:generate --force

# 5. Build production frontend assets
npm ci
npm run build
rm -rf node_modules

# 6. Set correct directory ownership and permissions
sudo chown -R www-data:www-data /var/www/trainingWeb
sudo chmod -R 755 /var/www/trainingWeb
sudo chmod -R 775 /var/www/trainingWeb/storage /var/www/trainingWeb/bootstrap/cache

# 7. Create storage symbolic link
php artisan storage:link

# 8. Run database migrations safely
php artisan migrate --force

# 9. Warm up production configuration and route caches
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

---

## 5. Background Queue Workers & Scheduler Setup

### 5.1 Queue Worker Daemon (Supervisor)
Create `/etc/supervisor/conf.d/training-worker.conf`:

```ini
[program:training-worker]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php8.5 /var/www/trainingWeb/artisan queue:work database --sleep=3 --tries=3 --max-time=3600 --timeout=90
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/trainingWeb/storage/logs/worker.log
stopwaitsecs=3600
```

Start workers:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start training-worker:*
```

### 5.2 Cron Task Scheduler
Add the Laravel schedule worker to `crontab -e -u www-data`:

```cron
* * * * * cd /var/www/trainingWeb && /usr/bin/php8.5 artisan schedule:run >> /dev/null 2>&1
```

---

## 6. Post-Deployment Verification & Smoke Testing Checklist

Immediately following deployment, execute these smoke test checks:

| Step | Verification Task | Expected Result |
| :---: | :--- | :--- |
| 1 | Visit `https://training.company.com` | Homepage renders with TLS 1.3 certificate; status HTTP 200. |
| 2 | Check HTTP to HTTPS redirect | Navigating to `http://` redirects cleanly to `https://`. |
| 3 | Access `/admin/login` | Administrative login form renders; CSRF token present. |
| 4 | Log in as Super Administrator | Admin dashboard renders with KPI widgets. |
| 5 | Verify Queue Daemon | Run `sudo supervisorctl status`; workers display status `RUNNING`. |
| 6 | Verify Scheduler Output | Check `storage/logs/laravel.log`; reservations expire on schedule without error. |
| 7 | Check Stripe Webhook Delivery | Trigger a test webhook ping in Stripe Dashboard; verify HTTP 200 response. |
| 8 | Test Outbound Email | Trigger test password reset; verify delivery to inbox. |

---

## 7. Rollback Protocol

If a critical failure occurs during deployment:

```bash
# 1. Put application into maintenance mode
php artisan down --message="System update in progress."

# 2. Check out previous stable release tag
git checkout tags/v1.0.0-stable

# 3. Reinstall dependencies
composer install --no-dev --optimize-autoloader

# 4. Rollback last migration batch (ONLY if migration caused failure and is non-destructive)
# php artisan migrate:rollback --step=1 --force

# 5. Clear and rebuild caches
php artisan optimize:clear
php artisan optimize

# 6. Restart queue workers
sudo supervisorctl restart all

# 7. Bring application back online
php artisan up
```

