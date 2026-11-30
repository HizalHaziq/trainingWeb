# 11 — Production Operations, Security Audit & Deployment Readiness

---

## 1. Infrastructure & Operational Readiness Review

Reviewed against `docs/production-deployment/` (`DEPLOYMENT-ARCHITECTURE.md`, `DEPLOYMENT-RUNBOOK.md`, `SERVER-REQUIREMENTS.md`, `OPERATIONS-AND-MONITORING.md`, `SECURITY-REVIEW.md`) and `deploy/systemd/`:

| Component | Current Workstation State (`127.0.0.1:8000`) | Target Production Requirement | Readiness |
| :--- | :--- | :--- | :--- |
| **Web Server & TLS** | Single-process `php artisan serve` over HTTP (`127.0.0.1:8000`) | Nginx + PHP-FPM 8.5 behind HTTPS with HSTS, `TrustApprovedProxies`, and `SESSION_SECURE_COOKIE=true` | Runbook ready; requires MIROS VM & TLS cert |
| **Database** | Local MySQL 8.4.13 (`127.0.0.1:33060`), `company_training` (`50` tables) | Managed/hardened MySQL 8.4 with least-privilege app credentials, TLS/private subnet, automated daily dumps + binlog PITR | Backup/restore verified in isolation; requires prod DB provisioning |
| **Private Certificate Storage** | `storage/app/private` outside `public/`; SHA-256 verified on download | Dedicated persistent volume (`0750` permissions), daily encrypted off-host backup synchronized with MySQL dump | Verified in isolated DR rehearsal |
| **Malware Scanning** | Poppler (`pdfinfo`, `pdfdetach`) installed; `MALWARE_SCANNER_BINARY` unset (manual upload fails closed) | ClamAV daemon (`clamdscan`) with fresh signature updates (`freshclam`) configured in `MALWARE_SCANNER_BINARY` | Code fails closed safely; requires ClamAV on server |
| **Mail Delivery** | `MAIL_MAILER=array` (no external customer emails sent) | Approved MIROS SMTP/relay (`MAIL_MAILER=smtp`), SPF/DKIM/DMARC, verified `MAIL_FROM_ADDRESS` | Outbox + retry ready; requires MIROS SMTP credentials |
| **Scheduler & Queue Workers** | `QUEUE_CONNECTION=sync`; no active host cron/systemd timer running | Supervised `systemd` queue worker (`QUEUE_CONNECTION=database`) + 1-minute scheduler running `reservations:expire`, `notifications:retry`, `media:cleanup`, and `payments:reconcile` | `deploy/systemd` units prepared; requires activation on server |
| **Payment Gateway** | Stripe TEST configured (`PAYMENT_LIVE_ENABLED=false`, `COMPANY_STRIPE_TEST_CHECKOUT=false`) | Keep live payments disabled until Finance approves gateway, live credentials, signed webhook endpoint, and reconciliation SOP | Safeguards verified |

---

## 2. Security & Dependency Advisory Audit

### Application Security Controls Verified
- **Authentication & Guards:** Strict guard separation (`web` for MIROS staff with `RequireCurrentStaffAccess` revision check; `company` for corporate coordinators with `AuthenticateCompanyCoordinator` + `accessRevision` session invalidation + `remember_token` rotation).
- **Passwords & MFA:** `Password::defaults()` (`min:12`, mixed case, numbers, symbols, bcrypt 72-byte/null-byte guard), hashed storage, encrypted TOTP secrets, hashed single-use recovery codes.
- **CSRF, Headers & Rate Limiting:** Web CSRF active on all state-changing browser routes; `SecurityHeaders` enforces `X-Content-Type-Options: nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Cache-Control: no-store, private` on sensitive surfaces; IP and account/reference rate limiters protect login, company registration, recovery, and tracking.
- **Uploads & Downloads:** `SafePdf` + Poppler + mandatory `MalwareScanService` on manual certificate PDFs; CSV formula-injection sanitization (`sanitizeCsvCell`) and 2 MB / 200-row caps on roster imports; private storage + SHA-256 verification on certificate PDFs and atomic ZIP bundles.
- **Debug & Secrets:** `APP_DEBUG=false` verified; `.env` excluded from public webroot; outbox error messages redacted; feedback tokens omitted from outbox payload.

### Dependency Vulnerability Scan (`composer audit` & `npm audit`)
- **`npm audit` (`npm-audit.json`):** **`0` vulnerabilities** across all frontend build dependencies.
- **`composer audit` (`composer-audit.json`):**
  - `1` **low-severity** advisory reported on `laravel/framework` (`13.39.0`, `CVE-2026-128083` / `GHSA-63hm-g96r-2m2q`: *Task Output Injection - Concurrency Process*, fixed in `13.40.0`).
  - **Impact assessment:** This application does **not** invoke `Illuminate\Support\Facades\Concurrency`. Consistent with operational rules, framework dependencies were not blindly upgraded without network/approval; schedule a controlled patch update to `laravel/framework >= 13.40.0` during staging preparation.

---

## 3. Ranked Remaining Blockers Before Real Organizational Launch

1. **[Critical — Infrastructure & Mail]** Provision MIROS production/staging Linux VM (Nginx, PHP-FPM 8.5, HTTPS, supervised scheduler + queue worker) and configure approved MIROS SMTP credentials (`MAIL_MAILER=smtp`) so `/my-certificates` links, staff resets, and booking/payment notifications reach real inboxes.
2. **[High — Finance Governance]** Obtain MIROS Finance sign-off on corporate payment instructions, manual bank-transfer settlement authority, sponsored hold expiry (`COMPANY_APPROVAL_EXPIRY_FROM`), and official financial document templates before onboarding fee-paying companies in production.
3. **[High — Staging Schema Alignment & ClamAV]** Apply the 4 rehearsed November migrations to `company_training_staging` under change control, and install/configure ClamAV (`MALWARE_SCANNER_BINARY=/usr/bin/clamdscan`) if MIROS intends to use manual PDF certificate uploads.
4. **[Medium — Policy Sign-Offs]** Finalize MIROS policy decisions on employee substitution cutoffs (`TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION`), certificate correction/reissue numbering, and staff MFA enforcement.
5. **[Low — Patch Maintenance]** Update `laravel/framework` from `13.39.0` to `>= 13.40.0` in a controlled maintenance window to clear `CVE-2026-128083`.
