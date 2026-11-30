# Deployment Architecture — MIROS Training Portal

**Application:** MIROS Training Portal  
**Official Project Title:** Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS)  
**Document Date:** 23 November 2026  
**Deployment Status:** Architecture Prepared — **Not Yet Provisioned or Deployed** (awaiting MIROS IT hosting authorization)

---

## 1. Hosting Environment Discovery Result

Inspection of the current development workstation (`/home/hizal/trainingWeb`) confirmed that **no MIROS staging server, production virtual machine, approved cloud account, official hostname, SSH deployment target, or CI/CD pipeline has been provisioned yet**:

- Local CLI/server inventory check: no `cloud` (Laravel Cloud) CLI, `nginx`, `php-fpm`, `supervisorctl`, `docker`, `~/.ssh/config`, or `.github/workflows` deployment definitions exist on this machine.
- Local services running today (`127.0.0.1:8000` PHP development server, `127.0.0.1:33060` recovered MySQL 8.4, and isolated QA sandbox `.runtime/next-sprint/`) are workstation-only development/verification environments and **must never** be exposed to the internet or relied on for organizational operations.

Accordingly, this document defines a centrally hosted, maintainable production architecture that removes all dependency on the developer's laptop and aligns with Laravel 13, PHP 8.5, Filament 5, Livewire 4, and MySQL 8.4 LTS.

---

## 2. Recommended Primary Architecture (MIROS-Managed Linux VM / Internal Server)

A single-origin, centrally hosted Linux application server (or split web + managed MySQL server within MIROS's data center or MIROS-approved cloud tenancy) provides full administrative control, straightforward handover to MIROS IT engineers, and zero vendor lock-in.

```mermaid
flowchart LR
    Users["Participants & Authorized MIROS Staff\n(Desktop / Mobile Browsers)"]
    TLS["MIROS Firewall / Load Balancer\n(Optional) or Nginx TLS 1.2/1.3\nPort 443 HTTPS"]
    Nginx["Nginx Reverse Proxy & Static Server\nDocument Root: current/public ONLY\nVersioned Template: deploy/nginx/miros-training-portal.conf"]
    FPM["PHP 8.5-FPM Pool (miros-portal)\nLaravel 13 + Filament 5 + Livewire 4\nUnix Socket /run/php/miros-training-portal.sock"]
    Queue["Systemd Queue Worker\nmiros-training-queue.service\n(database queue driver)"]
    Sched["Systemd Scheduler Timer\nmiros-training-scheduler.timer\n(1-min schedule:run)"]
    DB[("MySQL 8.4 LTS\nPrivate Interface / Unix Socket\nClean Production Schema")]
    Storage[("Shared Local Storage\nshared/storage/app/private (certs, receipts, brochures)\nshared/storage/app/public (catalogue media)")]
    SMTP["MIROS-Approved SMTP Relay\n(TLS 587/465, SPF/DKIM/DMARC)\nDisabled until authorized"]
    Backup["Encrypted Off-Server Backup Vault\nDaily MySQL Dump + Storage Archive\nSHA-256 + age/GPG"]

    Users -->|HTTPS 443| TLS
    TLS -->|HTTPS / FastCGI| Nginx
    Nginx -->|Unix Socket| FPM
    FPM -->|TCP 3306 Private / TLS| DB
    FPM --> Storage
    Queue --> DB
    Queue --> Storage
    Sched --> DB
    FPM -.->|When approved| SMTP
    Queue -.->|When approved| SMTP
    DB -->|backup-portal.sh| Backup
    Storage -->|backup-portal.sh| Backup
```

### Core Architectural Properties

1. **Single Official Portal (`/` + `/admin`):** Public training catalogue, participant registration, secure email-verified status/certificate lookup, and QR certificate verification live alongside the staff Filament 5 admin panel at `/admin` on one MIROS-approved HTTPS origin.
2. **Strict Document-Root Isolation:** Nginx serves only `/var/www/miros-training-portal/current/public`. `.env`, `.git`, `storage/`, `vendor/`, `bootstrap/`, and `artisan` reside outside web-accessible paths and are additionally denied in Nginx config.
3. **Immutable Atomic Releases:** Releases unpack into `/var/www/miros-training-portal/releases/<release-id>` and symlink `shared/.env` and `shared/storage`. Activation flips `/var/www/miros-training-portal/current` atomically, reloads PHP 8.5-FPM OPcache, and restarts queue workers via `php artisan queue:restart`.
4. **Private Document Protection:** Generated PDF certificates (`storage/app/private/certificates/`), payment receipts (`storage/app/private/receipts/`), and uploaded PDF brochures (`storage/app/private/trainings/brochures/`) are never placed under `public/`. All downloads flow through authenticated/verified Laravel controllers with `Cache-Control: private, no-store` and `X-Content-Type-Options: nosniff`.
5. **Atomic Certificate PDF Publishing Requirement:** `CertificatePdfService::storePdf()` verifies that the `local` disk uses `LocalFilesystemAdapter` and performs atomic hard-link publication (`link()` + `fsync()`) to guarantee existing certificate files can never be overwritten. If MIROS scales horizontally to multiple web servers in the future, `shared/storage/app/private` must use a POSIX filesystem supporting atomic hard-links or be refactored to an object-storage conditional-put design before multi-node deployment.
6. **Zero-Trust Reverse Proxy Handling:** `TrustApprovedProxies` replaces Laravel's default `TrustProxies` middleware and rejects wildcards (`*`, `0.0.0.0/0`, `::/0`), accepting `X-Forwarded-For` and `X-Forwarded-Proto` only from explicit IP/CIDR entries configured in `TRUSTED_PROXIES`.
7. **Database Network Isolation:** MySQL 8.4 binds strictly to `127.0.0.1` (single-host topology) or a private VLAN interface with TLS (`MYSQL_ATTR_SSL_CA`) and firewall rules permitting access only from the application host and approved DBA bastion.

---

## 3. Environment Separation Model

MIROS must maintain strict isolation across three distinct environments:

| Layer | Local Development (Existing Workstation) | Authorized Staging (Stage B — Pending) | Production (Stage D — Pending) |
| --- | --- | --- | --- |
| **Purpose** | Engineering & regression testing | Release validation, UAT, backup/restore drills, isolated Stripe TEST E2E | Live MIROS training administration & participant services |
| **Hostname** | `127.0.0.1:8000` (non-public) | MIROS-approved internal/restricted staging URL (HTTPS) | Official MIROS-approved HTTPS hostname |
| **Database** | Recovered `company_training` & `company_training_staging` (protected) + disposable QA schemas | Dedicated `miros_training_staging` database | Dedicated clean `miros_training_production` database |
| **Storage** | Local dev storage (protected) | Dedicated staging storage (`STORAGE_NAMESPACE=staging` or separate disk/VM) | Dedicated clean production storage |
| **`APP_KEY` & Credentials** | Local-only | Unique staging secrets | Unique production secrets |
| **Payments** | Disabled by default (`EXTERNAL_PAYMENTS_ENABLED=false`) | Rotated Stripe TEST keys only (isolated receiver) | **Disabled** (`EXTERNAL_PAYMENTS_ENABLED=false`, `PAYMENT_LIVE_ENABLED=false`) until MIROS Finance authorizes live gateway |
| **Outbound Email** | `MAIL_MAILER=log` / `array` | Approved test sandbox / internal test trap | Approved MIROS SMTP relay once authorized |
| **F1 / Certificate Versioning** | Gated patch (`COMBINED-REHEARSAL.patch`) | Separate opt-in UAT only if requested | **Excluded** until explicit schema & policy sign-off |

---

## 4. Alternative Managed Platform Option (Laravel Cloud)

If MIROS IT prefers managed cloud infrastructure over operating a self-managed Linux VM, Laravel Cloud is compatible with Laravel 13 / PHP 8.5 / Filament 5 subject to MIROS procurement, data-residency, and security clearance:

- **Advantages:** Managed TLS, automated PHP 8.5 runtime patching, managed MySQL, managed queue workers and scheduler, zero-downtime deployments.
- **Technical Prerequisites Before Selecting Managed Cloud:**
  1. Confirm MIROS data-residency and Malaysian government/agency hosting compliance permits external cloud regions.
  2. Verify Poppler utilities (`pdfinfo`, `pdfdetach`) are available in the runtime container for `SafePdf` brochure validation.
  3. Confirm persistent private POSIX storage (or refactor `CertificatePdfService::storePdf()` for conditional-write object storage) because ephemeral container disks cannot store permanent certificates/receipts.
- **Action:** No cloud project, billing account, or domain has been created. MIROS IT must decide between internal VM hosting (recommended default) and managed cloud in [MIROS-IT-APPROVAL-REQUEST.md](MIROS-IT-APPROVAL-REQUEST.md).

---

## 5. Related Deployment Artifacts

- [SERVER-REQUIREMENTS.md](SERVER-REQUIREMENTS.md) — Exact OS, PHP 8.5 extension, MySQL 8.4, Poppler, firewall, and filesystem requirements
- [ENVIRONMENT-CHECKLIST.md](ENVIRONMENT-CHECKLIST.md) — Key-by-key production `.env` specification
- [DEPLOYMENT-RUNBOOK.md](DEPLOYMENT-RUNBOOK.md) — Step-by-step server provisioning and atomic release procedures
- Versioned server templates in [`deploy/`](../../deploy/) (`nginx/`, `php-fpm/`, `systemd/`, `logrotate/`, `scripts/`)
