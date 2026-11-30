# Server Requirements — MIROS Training Portal

**Application:** MIROS Training Portal  
**Document Date:** 23 November 2026  
**Verified Baseline Stack:** Laravel `13.39.0` · PHP `8.5.13` · MySQL `8.4.13` · Filament `5.11.0` · Livewire `4.4.8` · Tailwind CSS `4.3.3` · Vite `8.3.5`

---

## 1. Supported Operating System

Select a long-term supported enterprise Linux distribution maintained by MIROS IT:

- **Recommended:** Ubuntu 24.04 LTS (`noble`) or Debian 12 (`bookworm`) or RHEL 9 / Rocky Linux 9
- **Init / Service Manager:** `systemd` (used by `deploy/systemd/miros-training-queue.service` and `miros-training-scheduler.timer`)
- **Host Clock:** NTP / `systemd-timesyncd` or `chrony` synchronized to UTC (application persists all timestamps in `UTC` and displays in `Asia/Kuala_Lumpur` MYT)

---

## 2. Compute, Memory & Storage Sizing

| Environment | vCPU | RAM | OS & Releases Disk | Database & Storage Disk | Notes |
| --- | --- | --- | --- | --- | --- |
| **Authorized Staging (Stage B)** | 2 vCPU | 4 GB | 20 GB SSD | 20 GB SSD | Runs Nginx, PHP 8.5-FPM, MySQL 8.4, queue worker, scheduler |
| **Production (Stage D — Initial)** | 2–4 vCPU | 4–8 GB | 30 GB SSD | 50+ GB SSD (expandable) | Supports concurrent training registration windows, PDF generation, and audit/backup growth |
| **Off-Server Backup Storage** | — | — | — | 100+ GB encrypted | Separate physical host or MIROS enterprise backup storage |

---

## 3. Verified Runtime & Package Versions

Confirmed directly on the release-candidate workspace (`23 November 2026`):

| Component | Verified Version | Production Requirement |
| --- | --- | --- |
| **PHP Runtime** | `8.5.13` (CLI + Zend OPcache) | PHP `8.5.x` (`php8.5-cli` + `php8.5-fpm`) |
| **Composer** | `2.11.1` | Build/CI server or release packaging host only (optional on web host if `vendor/` is pre-packaged) |
| **Node.js / npm** | Node `v26.13.1` / npm `12.2.3` | **Build-time only** (compile `public/build/` via Vite; Node is not required on the production runtime server) |
| **MySQL Server** | `8.4.13` (MySQL 8.4 LTS) | MySQL `8.4 LTS` (`utf8mb4` / `utf8mb4_unicode_ci`, InnoDB, strict mode) |
| **Web Server** | — (not on workstation) | Nginx 1.24+ (or MIROS-approved equivalent configured identically to `deploy/nginx/miros-training-portal.conf`) |
| **Poppler Utilities** | `/usr/bin/pdfinfo`, `/usr/bin/pdfdetach` | **Required on runtime host** (`poppler-utils` package) for `App\Rules\SafePdf` brochure inspection |
| **Encryption CLI (Backups)** | — | `age` or `gnupg` (`gpg`) for encrypted off-server backup bundles |

### Required PHP 8.5 Extensions

> **Important Deployment Note:** The default OS `/usr/bin/php` package often omits `pdo_mysql`, `intl`, `bcmath`, and `iconv` (observed on the development machine, where `./bin/php` loads `.runtime/php.d/extensions.ini`). Every extension below MUST be enabled for **both** PHP-FPM (`fpm/conf.d`) and PHP CLI (`cli/conf.d`):

- **Mandatory:** `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `intl`, `json`, `libxml`, `mbstring`, `mysqlnd`, `openssl`, `pcntl`, `pcre`, `PDO`, `pdo_mysql`, `posix`, `random`, `session`, `SimpleXML`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `Zend OPcache`, `zip`, `zlib`
- **Recommended:** `gd` or `imagick` (if future image transformations are added), `sodium` (if external secret tooling requires it)

Verification command on the target server:
```bash
php8.5 -m | grep -E '^(bcmath|ctype|curl|dom|fileinfo|iconv|intl|mbstring|openssl|pcntl|PDO|pdo_mysql|xml|Zend OPcache|zip)$'
```

---

## 4. Database Server Configuration (MySQL 8.4 LTS)

- **Character Set & Collation:** `utf8mb4` / `utf8mb4_unicode_ci`
- **Storage Engine:** `InnoDB` (required for `SELECT ... FOR UPDATE` seat-capacity and payment locking)
- **SQL Mode:** Strict transactional mode (`STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`, enforced by Laravel `strict => true`)
- **Timezone:** `+00:00` (UTC)
- **Security Hardening:**
  - `local_infile = OFF`
  - `mysqlx = OFF` (unless explicitly needed)
  - `bind-address = 127.0.0.1` (single host) or private VLAN IP with TLS required (`require_secure_transport = ON`) for dedicated DB servers
  - Separate least-privilege database accounts:
    - `miros_training_app`: `SELECT, INSERT, UPDATE, DELETE` on `miros_training_production.*` only (runtime web/queue/scheduler)
    - `miros_training_migrator`: `CREATE, ALTER, INDEX, REFERENCES, DROP, SELECT, INSERT, UPDATE, DELETE` used only during controlled maintenance/release migrations
    - `miros_training_backup`: `SELECT, LOCK TABLES, SHOW VIEW, TRIGGER, EVENT` for `mysqldump --single-transaction`

---

## 5. Network, Ports & Firewall Policy

| Direction | Port / Protocol | Source / Destination | Requirement |
| --- | --- | --- | --- |
| **Inbound** | `443/TCP` (HTTPS) | Authorized MIROS network (pilot) or approved public users (production) | Mandatory TLS 1.2 / 1.3; HSTS enforced |
| **Inbound** | `80/TCP` (HTTP) | Same as 443 | Permanent `301` redirect to HTTPS (and ACME challenge only if applicable) |
| **Inbound** | `22/TCP` (SSH) | MIROS IT admin bastion / VPN only | Key-based auth only; disable root password SSH login |
| **Blocked Inbound** | `3306/TCP`, `8000/TCP`, `9000/TCP` | External / untrusted networks | **Never** expose MySQL, `php artisan serve`, or PHP-FPM ports externally |
| **Outbound** | `587/TCP` or `465/TCP` | Approved MIROS SMTP relay only | Enabled only after SMTP authorization |
| **Outbound** | `443/TCP` | OS security repos; approved payment gateway API only if/when live payments are authorized | Restrict via egress firewall where organization policy requires |

---

## 6. Filesystem Layout & Permissions

Dedicated unprivileged application user: `miros-portal:miros-portal` (web server worker group: `www-data`).

```text
/var/www/miros-training-portal/
├── current -> releases/<release-id>        (symlink, updated atomically)
├── releases/
│   └── <release-id>/                       (0755 root/deploy, read-only to runtime except bootstrap/cache)
│       ├── bootstrap/cache/                (0775 miros-portal:miros-portal)
│       ├── public/                         (Nginx document root ONLY)
│       └── vendor/
└── shared/
    ├── .env                                (0640 root:miros-portal or 0600 miros-portal:miros-portal)
    └── storage/                            (0750 miros-portal:miros-portal)
        ├── app/
        │   ├── private/                    (0750 miros-portal:miros-portal — certificates, receipts, brochures)
        │   └── public/                     (0755 miros-portal:www-data — symlinked from current/public/storage)
        ├── framework/
        │   ├── cache/
        │   ├── sessions/
        │   └── views/
        └── logs/                           (0750 miros-portal:www-data — rotated daily via logrotate)
```

- **Never** grant `0777` permissions anywhere in the application tree.
- Ensure `/var/backups/miros-training-portal` is `0700` owned by the backup user, and MySQL `.cnf` credential files are `0600`.
