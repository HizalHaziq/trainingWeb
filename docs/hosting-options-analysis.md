# Hosting Architecture Assessment & Infrastructure Analysis

**Project:** Company Training Registration & Management System  
**Framework & Platform Stack:** PHP 8.5 / Laravel 13, MySQL 8.4 LTS, Livewire 4, Filament 5, Tailwind CSS v4, Stripe PHP SDK v22  
**Evaluation Date:** October 31, 2026  
**Document Classification:** Pre-Launch Engineering & DevOps Architecture Review  

---

## 1. Executive Summary

This assessment evaluates realistic, production-grade hosting architectures for deploying the Company Training Registration & Management System. 

The application has specific architectural requirements:
- **PHP 8.3+ / PHP 8.5** runtime environment with required extensions (`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, `intl`).
- **MySQL 8.4 LTS** relational database with transactional integrity and ACID guarantees.
- **Persistent Long-Running Queue Worker** (`php artisan queue:work --daemon`) for processing async notification dispatches and payment webhooks.
- **Continuous Cron Scheduler** (`php artisan schedule:run` every minute) for releasing atomic seat holds, executing payment reconciliations, and retrying notifications.
- **Stripe Webhook Reachability** over public HTTPS with TLS 1.3.
- **Persistent Local / Object Storage** for storing PDF receipts, digital certificates, and trainer headshots.
- **Transactional Outbound SMTP / API Mail** delivery.

```
================================================================================
                    HOSTING EVALUATION AT A GLANCE
================================================================================
 Option 1: Managed Laravel Cloud / PaaS (Laravel Cloud / Forge)  -> HIGHLY RECOMMENDED
 Option 2: Dedicated Cloud VPS (Hetzner / DigitalOcean / Linode) -> RECOMMENDED ALTERNATIVE
 Option 3: Containerized Cloud PaaS (AWS ECS / Cloud Run)        -> VIABLE (Higher Complexity)
 Option 4: Traditional Shared Hosting (cPanel / DirectAdmin)     -> NOT RECOMMENDED / DEFICIENT
================================================================================
```

---

## 2. Comparative Analysis of Hosting Options

### Option 1: Managed Laravel Platform (Laravel Cloud / Laravel Forge + Cloud VPS)
*Managed provisioning designed specifically for Laravel 13 ecosystems.*

| Architectural Attribute | Capability Assessment |
| :--- | :--- |
| **PHP & Extension Support** | Native, official support for PHP 8.3, 8.4, and 8.5 with instant switching and optimal OPCache settings. |
| **Database Management** | Managed MySQL 8.4 or automated single-node MySQL with automated snapshots. |
| **Queue Workers** | Native daemon manager; auto-restarts failed workers; integrated monitoring for failed jobs. |
| **Task Scheduler** | 1-click cron scheduler setup; zero risk of overlapping or orphaned cron tasks. |
| **Stripe Webhooks & SSL** | Automated Let's Encrypt SSL certificate provisioning and renewal; public static IP. |
| **Maintenance Workload** | Low. Security updates, firewall management, and PHP upgrades are streamlined. |
| **Estimated Monthly Cost** | **Estimated USD \$20 – \$45 / month** (~RM 90 – RM 200 / month) including server compute and management tier. |
| **Pros** | Purpose-built for Laravel; zero-downtime deployment support; automated backup hooks; native Filament 5 compatibility. |
| **Cons** | Requires external cloud subscription (e.g., Laravel Cloud or Forge + VPS provider). |

---

### Option 2: Dedicated Linux Cloud VPS (Ubuntu 24.04 LTS / Debian 12 on Hetzner / DigitalOcean)
*Self-managed virtual private server configured with custom Nginx, PHP-FPM, and MySQL.*

| Architectural Attribute | Capability Assessment |
| :--- | :--- |
| **PHP & Extension Support** | Full root control; compile or install PHP 8.3/8.5 via Ondřej Surý PPA with custom `php.ini`. |
| **Database Management** | Local MySQL 8.4 LTS server or managed cloud DB; requires manual automated backup scripting. |
| **Queue Workers** | Managed via standard Linux `systemd` services or `supervisor` daemon. |
| **Task Scheduler** | Configured via system crontab (`crontab -e -u www-data`). |
| **Stripe Webhooks & SSL** | Free automated SSL via `certbot` (Let's Encrypt); static IPv4/IPv6 included. |
| **Maintenance Workload** | Moderate to High. Company DevOps must manage OS security patches, firewall (`ufw`), and monitoring. |
| **Estimated Monthly Cost** | **Estimated USD \$10 – \$25 / month** (~RM 45 – RM 110 / month) for 2 vCPU, 4GB RAM, 50GB NVMe storage. |
| **Pros** | Maximum flexibility, predictable flat monthly pricing, full root access, excellent performance per dollar. |
| **Cons** | Requires experienced Linux sysadmin for ongoing security hardening and disaster recovery. |

---

### Option 3: Containerized Hosting (Docker / Podman on Managed Cloud Run or AWS ECS)
*Packaging application and background workers into immutable OCI container images.*

| Architectural Attribute | Capability Assessment |
| :--- | :--- |
| **PHP & Extension Support** | Completely controlled via Dockerfile; exact parity between development and production containers. |
| **Database Management** | Requires external managed database (e.g. AWS RDS MySQL or DigitalOcean Managed DB). |
| **Queue Workers** | Separate container service running `queue:work` continuously. |
| **Task Scheduler** | Cloud Scheduler triggering cron tasks or dedicated cron sidecar container. |
| **Stripe Webhooks & SSL** | Handled natively by cloud load balancer / ingress. |
| **Maintenance Workload** | High initial engineering investment; low ongoing OS maintenance. |
| **Estimated Monthly Cost** | **Estimated USD \$50 – \$120 / month** (~RM 220 – RM 540 / month) including managed database and compute. |
| **Pros** | Immutable infrastructure, horizontal scalability, zero environmental drift. |
| **Cons** | Significantly higher cost; more moving parts; requires container registry (ECR/GCR) and CI/CD pipelines. |

---

### Option 4: Traditional Shared Web Hosting (cPanel / DirectAdmin)
*Inexpensive generic multi-tenant shared hosting.*

| Architectural Attribute | Capability Assessment |
| :--- | :--- |
| **PHP & Extension Support** | Often restricted to older PHP releases; custom extensions may be disabled or memory-throttled. |
| **Database Management** | Shared MySQL instance; potential noisy-neighbor slowdowns; lack of root tuning parameters. |
| **Queue Workers** | **DEFICIENT / UNSUPPORTED.** Shared hosting kills background long-running daemon processes (`queue:work`). |
| **Task Scheduler** | Often limited to 15-minute intervals; unreliable for 1-minute seat reservation expiration locks. |
| **Stripe Webhooks & SSL** | Often behind shared proxy IPs; potential webhook delivery delays. |
| **Maintenance Workload** | Low control; high troubleshooting friction when background services fail. |
| **Estimated Monthly Cost** | **Estimated USD \$5 – \$12 / month** (~RM 25 – RM 55 / month). |
| **Verdict** | **STRICTLY DISQUALIFIED.** This application relies on atomic seat reservation expiry (`reservations:expire` every 60s) and continuous queue workers. Shared hosting will cause silent payment and registration failures. |

---

## 3. Infrastructure Sizing & Resource Specifications

Based on expected traffic for corporate training cohorts (estimated 500 – 5,000 active trainees per month):

| Resource Component | Minimum Specification | Recommended Specification |
| :--- | :--- | :--- |
| **Compute (CPU)** | 2 vCPU cores (x86_64 or ARM64) | 2 to 4 vCPU cores |
| **System Memory (RAM)** | 2 GB RAM (with 2GB swap) | 4 GB RAM |
| **Storage (Disk)** | 25 GB NVMe SSD | 50 GB NVMe SSD |
| **Database Engine** | MySQL 8.4 LTS | MySQL 8.4 LTS (Dedicated buffer pool: 2GB) |
| **PHP Memory Limit** | 256 MB per worker | 512 MB per worker (supports PDF generation) |
| **Max Execution Time** | 60 seconds | 60 seconds (Web), 300 seconds (CLI Queues) |
| **Network Bandwidth** | 1 TB / month | 2 TB / month |
| **Outbound Email** | Standard SMTP (Port 587 TLS) | Dedicated Mailgun / Postmark / Amazon SES account |

---

## 4. Architectural Recommendation for Company Management

### Primary Recommendation: Cloud VPS Managed via Laravel Forge (or Laravel Cloud)
For this application, the optimal balance between cost efficiency, enterprise reliability, security, and developer ergonomics is:
1. **Compute Provider:** A dedicated Linux Cloud VPS (e.g., Hetzner Cloud or DigitalOcean Droplet, 4GB RAM, 2 vCPU) hosted in the Asia-Pacific / Singapore region (providing < 15ms latency to Malaysian users).
2. **Server Management:** Managed deployment via **Laravel Forge** or **Laravel Cloud**.
   - Ensures automated Let's Encrypt SSL issuance.
   - Automatically maintains `systemd` daemon watchers for `php artisan queue:work`.
   - Manages the 1-minute cron scheduler without manual cron editing.
   - Provides 1-click zero-downtime deployment pipelines.
3. **Database:** Single-node MySQL 8.4 LTS hosted on the same private network, with automated nightly encrypted dumps pushed to Cloudflare R2 / AWS S3.
4. **Estimated Total Cost:** **~USD \$25 – \$35 / month** (~RM 110 – RM 155 / month).

---

## 5. Next Steps for Infrastructure Procurement

When company management authorizes hosting setup:
1. Obtain approval for cloud infrastructure budget (~RM 150/month).
2. Select preferred cloud region (Singapore / AP-Southeast recommended for Malaysian compliance).
3. Register corporate domain DNS records (e.g., `training.company.com`).
4. Provision the recommended Cloud VPS instance following [`docs/production-deployment-runbook.md`](file:///home/hizal/Applications/trainingWeb/docs/production-deployment-runbook.md).

