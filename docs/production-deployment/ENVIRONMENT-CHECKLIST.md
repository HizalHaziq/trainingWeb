# Production Environment Configuration Checklist — MIROS Training Portal

**Application:** MIROS Training Portal  
**Template Reference:** [`.env.production.example`](../../.env.production.example)  
**Document Date:** 23 November 2026  
**Security Rule:** This document contains **zero real secrets, passwords, API keys, or production credentials**. Populate secrets exclusively on the authorized target server via MIROS IT's approved secret store or `0640`/`0600` `.env` file.

---

## 1. Core Application & Proxy Settings

| Variable | Required Production Value | Enforcement / Verification |
| --- | --- | --- |
| `APP_NAME` | `"MIROS Training Portal"` | Standardized MIROS branding across UI, emails, certificates, and PDFs |
| `APP_ENV` | `production` | Activates `DB::prohibitDestructiveCommands()`, production HSTS, fail-closed payment guards, and production config defaults |
| `APP_KEY` | Generated via `php artisan key:generate --show` | Must be unique per environment (never reuse local dev or staging keys). Store backup securely in MIROS IT vault (losing `APP_KEY` invalidates encrypted sessions and outbox verification links) |
| `APP_DEBUG` | `false` | **Mandatory.** Prevents stack trace, SQL query, and `.env` leakage |
| `APP_URL` | `https://<approved-miros-hostname>` | Must use `https://` and exact approved hostname (used for signed URLs, certificate QR verification URLs, and emails) |
| `SITE_DEMO_MODE` | `false` (public launch) or `true` (internal non-indexed pilot) | Controls `<meta name="robots" content="noindex, nofollow">`. Defaults to `false` in `APP_ENV=production` |
| `BCRYPT_ROUNDS` | `12` | Password hashing cost factor |
| `TRUSTED_PROXIES` | Explicit proxy IPs/CIDRs (e.g., `127.0.0.1,::1` or internal LB IP) | `TrustApprovedProxies` **fails closed** on `*`, `0.0.0.0/0`, `::/0`, or invalid CIDR |
| `CORS_ALLOWED_ORIGINS` | Blank (defaults to `APP_URL`) or explicit approved HTTPS origins | `config/cors.php` enforces `paths => []` and no wildcard `*` origins |

---

## 2. Database & Private Storage Settings

| Variable | Required Production Value | Notes |
| --- | --- | --- |
| `DB_CONNECTION` | `mysql` | InnoDB + strict mode + UTC (`+00:00`) enforced in `config/database.php` |
| `DB_HOST` | `127.0.0.1` or private DB host | Never connect over unencrypted public internet |
| `DB_PORT` | `3306` | Standard MySQL 8.4 LTS port |
| `DB_DATABASE` | Clean production schema (e.g., `miros_training_production`) | **Do NOT** point production at recovered `company_training` or `company_training_staging` |
| `DB_USERNAME` | Least-privilege app user (`miros_training_app`) | Runtime DML privileges only |
| `DB_PASSWORD` | Strong random 32+ character secret | Generated and stored in MIROS IT password manager |
| `MYSQL_ATTR_SSL_CA` | Path to CA cert bundle (for remote DB) or blank (local Unix socket/loopback) | Replaces legacy unused `DB_SSL_MODE` key in Laravel 13 `config/database.php` |
| `FILESYSTEM_DISK` | `local` | Maps to `storage/app/private` |
| `STORAGE_NAMESPACE` | Empty (`""`) in production; `staging` on isolated staging | Prevents filename collisions between environments |
| `PDFINFO_BINARY` | `/usr/bin/pdfinfo` | Must exist (`poppler-utils`) for `SafePdf` brochure validation |
| `PDFDETACH_BINARY` | `/usr/bin/pdfdetach` | Must exist (`poppler-utils`) for `SafePdf` brochure validation |

---

## 3. Session, Cache, Queue & Logging Settings

| Variable | Required Production Value | Notes |
| --- | --- | --- |
| `SESSION_DRIVER` | `database` | Enables immediate session revocation when Super Admin deactivates a staff account (`StaffAccountService::changeAccess`) |
| `SESSION_LIFETIME` | `120` | Minutes of idle timeout |
| `SESSION_ENCRYPT` | `true` | Also defaults to `true` in `config/session.php` when `APP_ENV=production` |
| `SESSION_SECURE_COOKIE` | `true` | Requires HTTPS; also defaults to `true` in `config/session.php` when `APP_ENV=production` |
| `SESSION_HTTP_ONLY` | `true` | Blocks client-side JS access to session cookies |
| `SESSION_SAME_SITE` | `lax` | CSRF defense while preserving top-level redirects |
| `CACHE_STORE` | `database` | Supports atomic `Cache::lock()` for outbox deduplication, checkout locks, and scheduler overlap protection |
| `QUEUE_CONNECTION` | `database` | Supervised by `deploy/systemd/miros-training-queue.service` |
| `LOG_CHANNEL` | `daily` | Daily rotating logs in `storage/logs/` |
| `LOG_LEVEL` | `warning` (or `notice`) | Avoids verbose `debug` logging in production |
| `LOG_DAILY_DAYS` | `30` | Align with MIROS IT log retention policy |

---

## 4. Email Delivery Settings (Laravel 13 Mailer)

> **Important Laravel 13 Configuration Fix:** `config/mail.php` uses `MAIL_SCHEME` (`smtp` for STARTTLS on port 587, `smtps` for implicit TLS on port 465), **not** the legacy `MAIL_ENCRYPTION` key.

| Variable | Initial Pre-Approval Value | Production Approved Value |
| --- | --- | --- |
| `MAIL_MAILER` | `log` | `smtp` (only after MIROS IT authorizes relay, sender domain, SPF/DKIM/DMARC) |
| `MAIL_SCHEME` | `smtp` | `smtp` (port 587 STARTTLS) or `smtps` (port 465 implicit TLS) |
| `MAIL_HOST` | Placeholder | Approved MIROS SMTP relay hostname |
| `MAIL_PORT` | `587` | `587` or `465` |
| `MAIL_USERNAME` | Placeholder | Authorized relay account |
| `MAIL_PASSWORD` | Placeholder | Stored securely in MIROS IT vault |
| `MAIL_FROM_ADDRESS` | Placeholder | Approved MIROS sender (e.g., `training-noreply@<approved-domain>`) |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` | `"MIROS Training Portal"` |

---

## 5. Payment & Financial Safety Controls

| Variable | Required Production Default (Pre-Finance Approval) | Enforcement Verified in Code |
| --- | --- | --- |
| `EXTERNAL_PAYMENTS_ENABLED` | `false` | Master kill switch checked by `PaymentService::isCheckoutAvailable()` |
| `PAYMENT_LIVE_ENABLED` | `false` | Checked by `PaymentService::isCheckoutAvailable()` and `BillplzGateway::__construct()` |
| `PAYMENT_MODE` | `disabled` | Prevents fallback to `'sandbox'` or `'simulated'` |
| `PAYMENT_STRICT_MODE` | `true` | Throws `RuntimeException` on unauthorized live gateway instantiation |
| `SIMULATED_PAYMENT_ENABLED` | `false` | Additionally **hard-blocked** in `APP_ENV=production` across `BookingService`, `SimulatePaymentCommand`, `RegistrationResource`, and `PaymentService` |
| `STRIPE_MODE` / `STRIPE_*` | `test` / **blank keys** | `StripeGateway` is TEST-only and **unconditionally blocked** in `APP_ENV=production` even if keys are populated. Never place test keys or the previously exposed Stripe key in production `.env` |
| `BILLPLZ_MODE` / `BILLPLZ_*` | `sandbox` / **blank keys** | Only activate `BILLPLZ_MODE=live` + `PAYMENT_LIVE_ENABLED=true` + `EXTERNAL_PAYMENTS_ENABLED=true` if MIROS Finance formally approves live Billplz FPX collection |
| `RECEIPT_COMPANY_*` | MIROS name + blank unverified fields | Populate official MIROS address, contact, registration/tax ID, and SST flags **only** from MIROS Finance written sign-off |

---

## 6. Registration Policy Parameters

| Variable | Default | Purpose |
| --- | --- | --- |
| `SEAT_HOLD_DURATION_MINUTES` | `15` | Self-sponsored awaiting-payment seat hold duration |
| `COMPANY_APPROVAL_HOLD_HOURS` | `48` | Company-sponsored awaiting-approval seat hold duration |
| `COMPANY_APPROVAL_EXPIRY_FROM` | Blank (clean DB) | Optional UTC ISO-8601 cutoff date if migrating historical unapproved company bookings |
| `MAX_GROUP_PARTICIPANTS` | `10` | Maximum participants per single group registration submission |
| `VERIFICATION_TOKEN_LIFETIME_MINUTES` | `30` | Expiry window for single-use email status/certificate access links |

---

## 7. Pre-Launch `.env` Verification Command

Run on the target server (prints pass/fail without echoing secret values):
```bash
grep -E '^(APP_ENV|APP_DEBUG|APP_URL|SESSION_SECURE_COOKIE|SESSION_ENCRYPT|EXTERNAL_PAYMENTS_ENABLED|PAYMENT_LIVE_ENABLED|PAYMENT_MODE|SIMULATED_PAYMENT_ENABLED|MAIL_MAILER|TRUSTED_PROXIES)=' /var/www/miros-training-portal/shared/.env
stat -c '%a %U:%G %n' /var/www/miros-training-portal/shared/.env
grep -c 'REPLACE_WITH_' /var/www/miros-training-portal/shared/.env || true
```
Expected: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, mode `600` or `640`, and `0` `REPLACE_WITH_` matches.
