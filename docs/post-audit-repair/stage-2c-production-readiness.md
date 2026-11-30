# Stage 2C Production Readiness & Company Content Checklist (`AUD-015`)

**Date:** 2026-11-13  
**Issue:** `AUD-015 — Real-company content and production-readiness assessment`  
**Overall Verdict:** **DEMONSTRATION READY — NOT READY FOR COMPANY PRODUCTION LAUNCH**

---

## 1. Security, Database, Payment, Email, Operations & Website Audit

### Security

- **Application Code & Supply Chain:** `composer audit` = `0` advisories; `npm audit` = `0` vulnerabilities across `142` packages; Playwright XSS/CSRF/privilege/cookie boundary checks pass (`457` PHPUnit tests passing; unsigned webhook returns HTTP `400`; anonymous registration confirmation/payment links redirect cleanly).
- **Local `.env` vs Hardened Production Template ([.env.production.example](file:///home/hizal/trainingWeb/.env.production.example)):**
  - **`.env` (Local Dev — UNSAFE FOR PRODUCTION):** `APP_DEBUG=true`, `APP_URL=http://127.0.0.1:8000`, `SESSION_SECURE_COOKIE=false`, `MAIL_MAILER=log`, `LOG_DAILY` not enabled (`laravel.log` = `2,491,224` bytes containing **`2` plaintext `/registration/status/verify?token=` magic links**).
  - **`.env.production.example`:** Properly enforces `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `LOG_CHANNEL=daily`, `MAIL_MAILER=smtp`, `PAYMENT_LIVE_ENABLED=false`, `SITE_DEMO_MODE=false`.
  - **Pre-launch Requirement:** Never copy `storage/logs/laravel.log` or `.env` to production; rotate any credentials and clear debug logs cleanly before staging/production UAT.

### Database & Backups

- **Migrations:** `14` active migration files intact; Stage 2A schema migrations remain unapplied (`PROTOTYPED — AWAITING BUSINESS/SCHEMA APPROVAL`).
- **Freshness & Recovery (`AUD-014`):** Latest old-computer MySQL data directory unverified (`BLOCKED`, **Approval D**). Automated production backup scheduling + restore drill not yet active on target host.
- **Historical Data (`AUD-010`):** `9` held rows in `company_training` (including `4` `confirmed` bookings with `held` reservations) require **Approval E** or clean production database initialization (fresh DB without demo rows) prior to company use.

### Payments, Email & Operations

- **Stripe (`AUD-011`):** Local SDK, HMAC verification, idempotency, receipts, and test-vs-live report segregation verified (`LOCALLY VERIFIED ONLY`); genuine hosted checkout **BLOCKED** pending company Stripe account & keys (**Approval A**). Legacy `Billplz` fallback remains in config (`default => env('PAYMENT_PROVIDER') ?: env('PAYMENT_GATEWAY', 'billplz')`).
- **Email (`AUD-012`):** All `14` notification types & retry recovery repaired and locally verified (`LOCAL VERIFIED`); external SMTP/provider inbox receipt **BLOCKED** (**Approval B**).
- **Scheduler (`AUD-013`):** Rehearsed in isolation (`LOCALLY VERIFIED ONLY`); no host cron/systemd service running yet (**Approval C**); production cron/systemd must use `./bin/php` (matching compiled PHP 8.5 extensions) and align `UTC` vs `Asia/Kuala_Lumpur`.

---

## 2. Company Content & Legal Replacement Checklist (`AUD-015` — Requires Approval G)

Read-only inspection of `company_training` and views confirms the following demonstration placeholders remain active and **must not be replaced without verified company/legal approval**:

| Area | Current Fictional / Placeholder Content Observed | Required Approved Replacement |
|---|---|---|
| **Site Identity (`site_settings` — 6 keys)** | `"Company Training (Fictional)"`, `"training@example.test"`, `"+60 3-5555 0199"`, `"Example office, Shah Alam, Selangor (fictional)"`, demo about/footer descriptions | Official company trading name, verified support email, verified phone, verified street address, approved brand summary |
| **Legal Notices ([information.blade.php](file:///home/hizal/trainingWeb/resources/views/public/information.blade.php))** | Explicit demonstration privacy notice & placeholder terms of use | Legal-approved Privacy Policy (PDPA compliance for Malaysian participant NRIC/contact/attendance data) and Terms & Conditions |
| **Official Receipt Identity ([.env.production.example](file:///home/hizal/trainingWeb/.env.production.example))** | `"Certified Training & Safety Academy Sdn. Bhd."`, `"202401000000 (1234567-X)"`, Petaling Jaya example address, `TAX_SST_*` defaults | Verified SSM registration number, registered business address, SST registration status/number/rate (`TAX_SST_*`), finance email |
| **Training Catalogue & Schedules** | `9` trainings (`7` published, `2` draft including `"Phase 3 browser example (fictional)"`), `17` sessions (`13` open on `2026-11-16..2026-12-17`, `2` scheduled, `1` draft, `1` completed), `3` instructors, `4` venues, `2` banners, `SITE_DEMO_MODE=true` in `.env` | Purge or archive fictional demo courses/registrations/participants/certificates, populate approved trainings, fees, venues, instructors, and set `SITE_DEMO_MODE=false` |
| **Unconfirmed Scope (`INV-002`)** | No HRD Corp claim/grant module, no sponsorship upload workflow, no formal pro-forma invoice generator | Confirm deferral or approve separate Stage 3 specification outside current launch scope |
