# Release-Candidate Acceptance Test Results — MIROS Training Portal

**Application:** MIROS Training Portal  
**Release Candidate ID:** `rc-20261123-995a1c1de165`  
**Execution Date:** 23 November 2026  
**Execution Environment:** Isolated network-unshared sandbox (`.runtime/next-sprint/qa-shell` + socket-only MySQL `8.4.13` + disposable schemas + `MAIL_MAILER=array`/`log`). Zero tests touched `company_training` or `company_training_staging`.

---

## 1. Fresh Release-Candidate Verification Matrix (23 November 2026)

| Verification Suite | Scope Covered | Result | Exact Metrics |
| --- | --- | --- | --- |
| **New Production Hardening Suite** (`ProductionReadinessHardeningTest`) | Production fail-closed blocking of Stripe TEST, simulated payments (`BookingService`, `payment:simulate`, Filament action), `PAYMENT_LIVE_ENABLED` enforcement for Billplz, production HSTS + `no-store` on participant PII pages, restrictive `config/cors.php`, `/up` health check, dynamic `/information/privacy` mail notice | **PASS** | **5 tests, 41 assertions**, 0 failures (`8.008s`) |
| **Full Main PHPUnit Suite** (`tests/Unit` + `tests/Feature`, JUnit XML saved to `.runtime/production-readiness/phpunit-junit.xml`) | All core public portal flows, Filament admin resources, RBAC & session revision revocation, concurrent seat booking & capacity locking, duplicate submission idempotency, reservation expiry, attendance & QR check-in, completion & initial certificate issuance/verification/revocation, payment security/webhooks/reconciliation/refunds, outbox retries, SafePdf/media cleanup, reports & CSV neutralization | **PASS** | **517 tests, 2,857 assertions**, 0 failures, 0 errors, 0 skipped (`45.621s`) |
| **Python Security, Recovery & Stripe Guard Suite** (`tests/test_*.py`) | Secret scanner (`audit-report-secrets`), browser credential hygiene, MySQL binlog archive integrity, Stripe CLI guard rails (live-mode block, compromised-key fingerprint block, dev DB protection) | **PASS** | **23 tests**, 0 failures (`0.601s`) |
| **Clean Production Migration & Seed Rehearsal** (`rc_clean_prod_rehearsal`, `APP_ENV=production`) | 14 migrations in exact order + `RolePermissionSeeder` + destructive command prohibition (`migrate:fresh` refused) + simulated payment CLI refusal (`payment:simulate` refused) | **PASS** | **14 migrations, 46 tables, 58 FKs, 5 roles, 31 permissions, 0 demo rows** |
| **Laravel 13 & Filament 5 Optimization + Cached HTTP Smoke** | `php artisan optimize` (`config`, `events`, `routes`, `views`, `blade-icons`, `filament`) + `php artisan filament:optimize` + live HTTP assertions under trusted proxy HTTPS | **PASS** | **11/11 HTTP & security-header assertions passed** (`/up`, `/`, `/trainings`, `/registration/status`, `/my-certificates`, `/information/privacy`, `/information/terms`, `/admin` 302, `/admin/login`, `/.env` 404, `POST /payments/stripe/webhook` 400) |
| **Production Frontend Asset Build** (`npm run build`) | Vite `8.3.5` + Tailwind CSS `4.3.3` production manifest & minified assets | **PASS** | Built in `1.14s` (`manifest.json`, `app-*.css`, `theme-*.css`, `app-*.js`) |
| **Recovered DB Backup & Isolated Restore Rehearsal** | Consistent logical dumps of `company_training` + `company_training_staging` restored into isolated schemas and verified table-by-table with `CHECKSUM TABLE ... EXTENDED` | **PASS** | `company_training`: **46/46 checksum matches**; `company_training_staging`: **46/46 checksum matches** |
| **Deploy & Backup Automation Validation** | `bash -n` across all 4 `deploy/scripts/*.sh` + live E2E execution of `backup-portal.sh` and `verify-restore.sh` against disposable schema | **PASS** | **4/4 syntax PASS**; E2E backup + restore verify **PASS** (`46 tables, 58 FKs, 14 migrations`) |
| **Code Style, Secret Scan & Gated Patch Check** | `vendor/bin/pint --dirty --format agent`, `./bin/audit-report-secrets`, `git apply --check docs/next-sprint/COMBINED-REHEARSAL.patch` | **PASS** | Pint: **PASS**; Secret scan: **PASS**; Gated patch compatibility: **PASS** |
| **Dependency Security Audit** | `npm audit --omit=dev`, `npm audit`, `composer audit --format=plain` | **PASS (npm) / 1 LOW (Composer)** | npm: **0 vulns**; Composer: **1 LOW** (`laravel/framework` `13.39.0` — `CVE-2026-128083`, unused `Concurrency` driver; upgrade to `>=13.40.0` queued for Stage D approval) |

---

## 2. Core Functional Coverage Mapping (Section 8)

| Domain | Verified Capabilities in Automated Acceptance Suite |
| --- | --- |
| **Public Portal** | Homepage & navigation, training catalogue search/category/delivery/sort filters, session schedule rendering (MYT multi-day support), programme details & private PDF brochure download, individual & group registration, company-sponsored registration, confirmation page, email-verified status lookup & certificate portfolio, QR certificate verification (`/verify-certificate/{token}`). |
| **Administration** | Staff login with dual rate limiting & password-reset enumeration resistance, Super Admin staff account provisioning/role updates/deactivation with immediate session revision revocation, 5-role RBAC enforcement (Participant blocked from `/admin`), training/session/venue/instructor/banner management, registration approval/rejection/cancellation with stale-status protection, attendance & QR check-in + printable roster, training completion locking/reopening, initial certificate issuance/revocation, financial management/refunds/reconciliation, operational reports & formula-safe CSV export, audit history viewer. |
| **Reliability & Failure Modes** | Concurrent seat reservations (`SELECT ... FOR UPDATE`), full-session overbooking prevention, duplicate submission idempotency (locked Livewire retry key), payment failures & overcapacity post-expiry handling, automatic reservation expiry (`reservations:expire`), session timeouts & invalidated staff sessions, camera-error fallback guidance in QR scanner UI, notification outbox retry with deduplication & error redaction (`notifications:retry`), storage integrity checks (`CertificatePdfService` SHA-256 + atomic link), and database backup/restore verification. |

---

## 3. Historical Browser & Accessibility Baseline (Reference Only)

No CSS, visual layout, or interactive UI JavaScript was modified during Stage A production hardening (only a conditional text string on `/information/privacy` tested in PHPUnit). The latest full headless Chromium + `axe-core` browser acceptance campaign on these exact UI templates was executed earlier on **23 November 2026** (`docs/next-sprint/NEXT-SPRINT-RESULTS.md`):
- **35/35 browser & accessibility test groups passed** (desktop + mobile 390px viewports, light/dark themes, keyboard navigation, axe-core checks, QR scanner UI states, Filament admin workflows).
- **Note:** Because those 35 Chromium browser checks were executed during the preceding Next Sprint turn rather than re-run after Stage A backend hardening, they are recorded here transparently as historical baseline evidence; a fresh browser & physical-device UAT run is scheduled as a mandatory gate in **Stage B (Authorized Staging)**.

---

## 4. Explicit Verification Boundaries (What Could Not Be Tested Locally)

Honest accounting of checks that **cannot** be completed without MIROS-authorized Stage B/D infrastructure:

1. **No Live Production / Staging Host Smoke Test:** No MIROS staging or production server is provisioned yet; Stage E post-deployment checks have not been executed against a real hosted HTTPS server.
2. **No External SMTP Inbox Delivery:** All tests ran with `MAIL_MAILER=array`/`log`; genuine SMTP TLS handshake, SPF/DKIM/DMARC alignment, and inbox delivery must be verified on Stage B once MIROS IT authorizes an SMTP relay.
3. **No Live Hosted Stripe Checkout / Webhook / Refund Network Call:** All Stripe tests used `StripeTestCase` mocked SDK & locally signed webhook payloads. Genuine end-to-end Stripe TEST checkout/webhook/refund verification requires freshly rotated TEST credentials on an authorized isolated staging receiver (never reusing the previously exposed key).
4. **No Physical Mobile Camera QR Scan Test:** Browser QR UI states and camera-error handling were verified in Chromium, but live physical smartphone camera scanning over HTTPS must be signed off during Stage B UAT.
5. **No Load/Stress Benchmark on Production Hardware:** Concurrency locking is verified functionally; real-world load testing should be run against the provisioned Stage B VM specs.
