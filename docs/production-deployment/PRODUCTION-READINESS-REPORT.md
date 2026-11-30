# Production Readiness Report — MIROS Training Portal

**Application:** MIROS Training Portal  
**Official Project Title:** Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS)  
**Release Candidate ID:** `rc-20261123-995a1c1de165`  
**Manifest SHA-256 (437 release files):** `995a1c1de165bccab9743690c2cd23f781591bf6c53b355e92e13e5475d1f937`  
**Assessment Date:** 23 November 2026  
**Overall Verdict:** **STAGE A COMPLETE (Release Candidate Hardened & Verified Locally) — STAGES B–E BLOCKED ON MIROS IT INFRASTRUCTURE & FORMAL LAUNCH APPROVAL**

---

## 1. Executive Summary

The **MIROS Training Portal** application codebase has been inspected, hardened for production safety, packaged with repeatable Linux/Nginx/PHP 8.5-FPM/MySQL 8.4/systemd templates and automation scripts, and freshly verified end-to-end in an isolated sandbox without touching either protected historical database (`company_training` or `company_training_staging`).

**Key Release-Candidate Outcome:**
- **Application Readiness (Stage A):** **READY FOR AUTHORIZED STAGING DEPLOYMENT (Stage B).** All 517 PHPUnit tests (2,857 assertions), 23 Python security/recovery guard tests, isolated clean-production migrations (14 migrations / 46 tables / 58 foreign keys), Laravel 13 + Filament 5 optimization caches (`optimize` + `filament:optimize`), cached production HTTP/header smoke checks (11/11), Vite production build, and isolated database backup/restore rehearsals (`46/46` extended checksum matches on both recovered databases) **passed on 23 November 2026**.
- **Production Launch Readiness (Stages B–E):** **NOT YET DEPLOYED / NO-GO FOR PUBLIC PRODUCTION LAUNCH** until MIROS IT provisions authorized hosting/domain/TLS/database/backup infrastructure, approves operating policies (payment mode, SMTP relay, official receipt identity, historical data disposition, RPO/RTO), and authorizes the `laravel/framework` `>= 13.40.0` patch for low-severity advisory `CVE-2026-128083`.

---

## 2. Verified Runtime & Dependency Baseline

| Component | Verified Version | Status |
| --- | --- | --- |
| PHP | `8.5.13` (CLI + Zend OPcache) | Verified (`./bin/php -v`) |
| Laravel Framework | `13.39.0` | Verified — **1 LOW advisory** (`CVE-2026-128083`, unused `Concurrency` driver; upgrade to `>=13.40.0` recommended before Stage D) |
| Filament | `5.11.0` | Verified |
| Livewire | `4.4.8` | Verified |
| Tailwind CSS / Vite | `4.3.3` / `8.3.5` | Verified (`npm run build` passed in 1.14s) |
| MySQL | `8.4.13` | Verified (recovered server & isolated QA server) |
| Spatie Laravel Permission | `8.3.2` | Verified |
| Stripe PHP SDK | `22.0.1` | Verified (TEST-only; hard-blocked in `APP_ENV=production`) |
| npm Audit (`--omit=dev` & full) | `0 vulnerabilities` | Clean |
| Secret Hygiene (`bin/audit-report-secrets`) | `PASS` | Clean |
| Poppler PDF Tools (`pdfinfo`, `pdfdetach`) | Installed (`/usr/bin/`) | Required on target Linux server for `SafePdf` |

---

## 3. Release-Blocking & Production-Safety Defects Fixed in Stage A

Six concrete production-safety defects discovered during source inspection were remediated and covered by new regression tests in [`tests/Feature/ProductionReadinessHardeningTest.php`](../../tests/Feature/ProductionReadinessHardeningTest.php):

1. **Unconditional Production Block on Simulated Payments:** `BookingService::simulatePayment()`, `SimulatePaymentCommand` (`payment:simulate`), Filament `RegistrationResource` (`simulate_payment` action), and `PaymentService::isCheckoutAvailable('simulated'|'fake')` now refuse execution in `APP_ENV=production`.
2. **Unconditional Production Block on Stripe TEST:** `StripeGateway::isConfigured()` now returns `false` and `StripeGateway::verifiedEvent()` refuses webhook processing in `APP_ENV=production` so Stripe TEST can never be presented as a live payment method.
3. **`PAYMENT_LIVE_ENABLED` Code Enforcement:** `PaymentService::isCheckoutAvailable('billplz')` and `BillplzGateway::__construct()` now require `PAYMENT_LIVE_ENABLED=true` (in addition to `APP_ENV=production` and `BILLPLZ_MODE=live`) before live payment processing is permitted.
4. **Fail-Secure Production Config Defaults:** `config/session.php` (`encrypt`, `secure`), `config/training.php` (`demo_site`, `payment_mode`), and `config/payment.php` (`mode`, `simulated.enabled`) now default safely when `APP_ENV=production`.
5. **Participant PII Cache Protection & Restrictive CORS:** `SecurityHeaders` now enforces `Cache-Control: no-store, private` on registration confirmation, status lookup, payment checkout, certificate portfolio, and feedback routes; explicit [`config/cors.php`](../../config/cors.php) removes Laravel's default wildcard CORS exposure.
6. **MIROS Production `.env` Template & Dynamic Mail Copy:** [`.env.production.example`](../../.env.production.example) updated to MIROS branding (all legacy fake company details purged) with Laravel 13 `MAIL_SCHEME` and `MYSQL_ATTR_SSL_CA` keys; `/information/privacy` now adapts mail-delivery copy to `config('mail.default')`.

---

## 4. Fresh Release-Candidate Verification Summary

Full evidence is documented in [ACCEPTANCE-TEST-RESULTS.md](ACCEPTANCE-TEST-RESULTS.md):

- **PHPUnit Full Suite (Isolated Socket-Only MySQL 8.4):** **517 passed / 0 failed / 2,857 assertions** (`45.621s`).
- **Python Recovery, Secret Scanner & Stripe Guard Suite:** **23 passed / 0 failed** (`0.601s`).
- **Clean Production Migration & Role/Permission Seeding Rehearsal:** **14 migrations, 46 tables, 58 FKs, 5 roles, 31 permissions, 0 demo records**; `migrate:fresh` and `payment:simulate` confirmed prohibited in `APP_ENV=production`.
- **Production Optimization & Cached HTTP Smoke Rehearsal:** `php artisan optimize` + `php artisan filament:optimize` succeeded cleanly; **11/11** HTTP & security-header assertions passed against cached production app.
- **Recovered DB Backup & Isolated Restore Rehearsal:** Both `company_training` and `company_training_staging` backed up with SHA-256 manifests and restored into isolated schemas with **46/46 extended table checksum matches each**.
- **Deploy/Backup Automation Scripts:** All 4 scripts in `deploy/scripts/` passed `bash -n`; `backup-portal.sh` + `verify-restore.sh` verified end-to-end against an isolated disposable schema (`tables=46, foreign_keys=58, migrations=14`).
- **Browser / Accessibility Evidence (Historical Baseline — Next Sprint, 23 Nov 2026):** 35 browser/axe verification checks passed on the same UI templates (no CSS/layout changes were made in Stage A).

---

## 5. Gated Features & Explicit Boundaries

- **Advanced F1 Assessment Workflow & Certificate Versioning/Reissue:** Remain **strictly gated and NOT applied** to the main application or recovered databases. Verified `git apply --check docs/next-sprint/COMBINED-REHEARSAL.patch` still passes cleanly with zero conflict (`PASS`). Existing initial certificate issuance, QR verification, revocation, and atomic PDF publication remain active and tested.
- **Online Payment Workflows (Paid Registrations):** Remain **blocked for real monetary collection** until MIROS Finance authorizes a live payment gateway, merchant account, settlement procedures, and official receipt identity (see [ENVIRONMENT-CHECKLIST.md](ENVIRONMENT-CHECKLIST.md)). In the current safe production configuration (`EXTERNAL_PAYMENTS_ENABLED=false`), paid registrations clearly display that online payment is unavailable without auto-confirming unpaid bookings or issuing misleading receipts.
- **Automated Emails & Scheduled Maintenance:** Depend on MIROS IT approving SMTP relay credentials and enabling the versioned systemd queue/scheduler services on the target host (see [OPERATIONS-AND-MONITORING.md](OPERATIONS-AND-MONITORING.md)).

---

## 6. Release Blockers Preventing Stage B / Stage D Today

| # | Blocker | Owner | Required Action |
| --- | --- | --- | --- |
| 1 | No MIROS staging or production server/VM provisioned | MIROS IT Infrastructure | Provision Stage B staging host & Stage D production host ([SERVER-REQUIREMENTS.md](SERVER-REQUIREMENTS.md)) |
| 2 | No approved official hostname / DNS / TLS certificate | MIROS IT Network & Security | Assign hostname, DNS record, and TLS 1.2/1.3 certificate |
| 3 | Git repository has unborn `main` branch (no remote origin / release tag) | MIROS IT / Repo Owner | Initialize controlled MIROS Git remote and tag `rc-20261123-995a1c1de165` |
| 4 | Low-severity `laravel/framework` advisory (`CVE-2026-128083`) | MIROS IT / Change Approval | Authorize `composer update laravel/framework` to `>=13.40.0` before Stage D |
| 5 | Unapproved payment operating mode, official receipt identity & SMTP relay | MIROS Finance, System Owner & IT | Approve decisions in [MIROS-IT-APPROVAL-REQUEST.md](MIROS-IT-APPROVAL-REQUEST.md) |
| 6 | Unapproved historical data migration vs clean production DB decision | MIROS System Owner | Confirm clean production DB initialization (recommended) |
| 7 | Physical mobile camera QR check-in UAT & off-server backup vault not yet executed on real staging HTTPS host | MIROS Training Ops & IT | Complete during Stage B staging acceptance |
