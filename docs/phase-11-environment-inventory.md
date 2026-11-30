# Phase 11 — Environment & Workstation Inventory

**Project:** Company Training Registration & Management System  
**Host Operating System:** CachyOS (Arch Linux-based x86_64, Linux kernel 6.x)  
**Host Hostname / User:** `hizal`  
**Execution Timestamp:** 2026-10-31T16:54:30+08:00  
**Phase:** Phase 11 — Staging Preparation & Security Remediation  

---

## 1. Executive Summary

This inventory documents the exact technical environment, framework versions, database services, and runtime tools powering the Company Training Registration & Management System on CachyOS.

All runtime components were verified via live shell queries against active local processes and container infrastructure.

---

## 2. Platform & Toolchain Specifications

| Component | Verified Version | Verification Command | Notes / Build Info |
| :--- | :--- | :--- | :--- |
| **PHP** | `8.5.12 (cli)` | `php -v` | NTS build (Oct 21 2026), Zend OPcache v8.5.12 active |
| **Composer** | `2.10.3` | `composer -V` | Built 2026-08-27, running on PHP 8.5.12 |
| **Laravel Framework** | `13.39.0` | `./bin/php artisan --version` | Framework major v13 LTS line |
| **Filament Admin** | `5.11.0` | `composer show "filament/*"` | Full suite: actions, forms, tables, widgets, infolists, notifications |
| **Livewire** | `v4.4.8` | `composer show livewire/livewire` | Full-stack reactive Blade components |
| **Node.js** | `v22.23.3` | `node -v` | Current Active LTS release |
| **Vite** | `8.3.5` | `npx vite --version` | Client bundler (Linux x64, node v22.23.3) |
| **MySQL (Engine)** | `8.4.13` | `mysql --version` | MySQL Community Server - GPL (MySQL 8.4 LTS) |
| **Container Engine** | Podman `6.1.4` | `podman --version` | Rootless container runtime managing `trainingweb-mysql` |
| **Stripe CLI** | `1.55.3` | `stripe --version` | Secure local webhook listening & forwarding |
| **Version Control** | Git (`main` branch) | `git status` | Clean working tree; untracked project files preserved |

---

## 3. Active Process & Infrastructure Topography

At the time of this inventory, the following active services were verified running on the local host:

```
[Container / Podman Engine: 140549c8e72b]
  └─ mysqld (8.4.13 LTS) -> Listening on 127.0.0.1:33060 (Host Port) / 3306 (Internal)
      ├─ Database: company_training
      └─ Status: Operational (Connections [1] OK via artisan db:monitor)

[PHP Development Web Server: PID 4903]
  └─ /usr/bin/php artisan serve --host=127.0.0.1 --port=8000
      └─ Status: Operational (HTTP 200 OK)

[Stripe CLI Webhook Daemon: PID 4945]
  └─ stripe listen --all-snapshot --forward-to 127.0.0.1:8000/payments/stripe/webhook
      └─ Status: Forwarding active signed test events

[PHP Boost MCP / Agent Server: PID 4410]
  └─ /usr/bin/php artisan boost:mcp
```

---

## 4. Current Application Configuration Baseline

| Parameter | Current Value | Configuration Key | Notes |
| :--- | :--- | :--- | :--- |
| **Environment** | `local` | `app.env` | Local development mode |
| **Debug Mode** | `true` | `app.debug` | Enabled locally (Must be `false` in staging/production) |
| **App URL** | `http://127.0.0.1:8000` | `app.url` | Localhost primary development port |
| **Database Host** | `127.0.0.1:33060` | `database.connections.mysql.port` | Routed to Podman container `trainingweb-mysql` |
| **Active DB Name** | `company_training` | `database.connections.mysql.database` | Primary application database |
| **Queue Connection** | `database` | `queue.default` | Backed by `jobs` and `failed_jobs` tables |
| **Cache Store** | `database` | `cache.default` | Backed by `cache` table |
| **Session Driver** | `database` | `session.driver` | Backed by `sessions` table |
| **Filesystem Disk** | `local` | `filesystems.default` | Local storage disk (`storage/app/private`) |
| **Payment Gateway** | `stripe` | `payments.default` | Stripe Test Mode (`PAYMENT_LIVE_ENABLED=false`) |

---

## 5. Active Task Scheduler Schedules

Live verification via `php artisan schedule:list`:
1. `* * * * * php artisan reservations:expire` — Every minute (Cleans unconfirmed seat holds).
2. `*/5 * * * * php artisan notifications:retry` — Every 5 minutes (Retries pending transactional emails).
3. `0 * * * * php artisan media:cleanup --scan-orphans` — Hourly (Cleans orphaned temporary files).
4. `0 2 * * * php artisan payments:reconcile` — Daily at 02:00 AM (Reconciles gateway transactions).

---

## 6. Discrepancy & Gap Analysis (vs. Phase 10)

- **PHP / Node / MySQL Alignment:** Exactly matches Phase 10 verified architecture.
- **Vulnerability Identified in Phase 10:** `symfony/mime` (installed `v7.4.19`, reported vulnerable to CVE-2026-45070; addressed in Stage C).
- **Staging Isolation:** Development environment currently operates on `127.0.0.1:8000` and `company_training` DB. Stage D will construct the isolated staging environment on `http://127.0.0.1:8080` with dedicated staging DB `company_training_staging`.

