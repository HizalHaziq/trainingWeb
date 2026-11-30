# Business Workflow Verification Report — MIROS Company Training Registration & Management System

**Audit Date:** 2026-11-30  
**Repository Path:** `/home/hizal/trainingWeb` *(note: `/home/hizal/Applications/trainingWeb` does not exist on this host; `/home/hizal/trainingWeb` is the active checkout)*  
**Git State:** Unborn branch `main` (`No commits yet on main`; existing working tree preserved untouched except scoped defect fixes and new audit reports)  
**Technology Stack Verified:** PHP 8.5.4, Laravel 13.x, Livewire 4.x, Filament 5.x, MySQL 8.4.13, Tailwind CSS 4.x, Vite 7.x, PHPUnit 12.x, Playwright/Chromium + `axe-core`

---

## 1. Purpose and Verification Scope

This report records the independent, evidence-based verification of the MIROS Training Portal against the approved real-world dual-customer (Individual + Corporate) training business workflow. No prior AI implementation summary was accepted on trust; every claim was verified through direct code inspection, automated test execution, real Chromium browser interaction, real multi-process MySQL 8.4.13 concurrency stress tests, signed Stripe webhook verification, isolated database financial reconciliation, and pre/post cryptographic table-checksum comparisons on protected databases.

## 2. Environment and Data-Protection Controls

| Environment / Database | Host / Endpoint | Tables | Migrations | Latest Migration | Audit Treatment |
|---|---|---:|---:|---|---|
| Development (`company_training`) | `127.0.0.1:33060` | 52 | 21 | `2026_11_30_004214_add_withdrawal_to_registration_participants` | **Read-only checksummed** (0-byte pre/post diff) |
| Staging (`company_training_staging`) | `127.0.0.1:33060` | 46 | 14 | `2026_10_29_072138_add_stripe_test_identifiers_to_payment_infrastructure` | **Read-only checksummed** (0-byte pre/post diff; **7 migrations behind dev**) |
| Automated Testing (`company_training_testing`) | `127.0.0.1:33060` (`training_test` user) | 52 | 21 | Current | PHPUnit isolated `RefreshDatabase` target (restricted grants) |
| Isolated Audit Sandbox (`company_training_audit_testing`) | Private Unix socket `.runtime/business-workflow-audit/mysql/mysql.sock` | 52 | 21 | Current | Disposable MySQL 8.4.13 server running on `127.0.0.1:8191` & HTTPS proxy `https://127.0.0.1:8491`; stopped after reconciliation |
| Scratch DR Restore (`company_training_scratch_dr_testing`) | Private Unix socket | 46 | 14 | Phase 12 backup | Restored & verified in 1,006 ms (588 statements), then dropped cleanly |

**Database Protection Proof:**
- Pre-audit fingerprint: `.runtime/business-workflow-audit/pre-audit-db-fingerprint.txt`
- Post-audit fingerprint: `.runtime/business-workflow-audit/post-audit-db-fingerprint.txt`
- `diff -u` result across all **98 tables** (52 development + 46 staging) and **35 migration rows**: **0 bytes changed (100% intact)**.
- Main development HTTP server (`127.0.0.1:8000`), Staging (`127.0.0.1:8080`), and Local HTTPS (`127.0.0.1:8443`) were observed offline at audit start and were not altered against live/protected databases.

## 3. Verification Methodology

Verification was executed in six sequential stages:

1. **Read-Only Architecture & Codebase Audit:** Inspected all 135 routes, 39 models, 33 services, 21 policies, 20 controllers, 2 Livewire components, Filament 5 resources/pages/widgets, and 21 migrations.
2. **Baseline Automated Verification:** Executed PHPUnit (`602/602`), Python security/DR/Stripe tooling tests (`25/25`), Laravel Pint (`passed`), Vite production build (`passed`), Composer validate (`valid`), `composer audit` (`8 advisories` — FAIL), `npm audit` (`0 vulnerabilities`), and secret scan (`PASS`).
3. **Backup & DR Rehearsal:** Verified Phase 11 & Phase 12 SHA-256 manifests (`OK`), verified all 15/15 closed MySQL binlog segments against `manifest.json` (`0 failures`), and restored the Phase 12 staging dump into a disposable scratch database (`1,006 ms`, 46 tables).
4. **Full Real-Browser E2E & Multi-Process Concurrency Execution (Isolated Audit Sandbox):** Seeded 13 controlled fictional personas (Company A with 22 employees, Company B with 3 employees, 3 trainings including 1 draft and managed brochure PDF, 5 initial sessions, historical company booking, ended individual booking) and executed:
   - **Phase A (67 real-browser Playwright checks):** Public catalogue, Individual self-registration & passwordless dashboard, Company signup/verification/suspended login, Coordinator/Approver/Billing RBAC, Group sizes `1`, `5`, `20`, `21` (rejected), `0` (rejected), insufficient seats (`3` on `2` rejected without partial booking), Mandatory Company Approval & rejection, Invoice PDF generation, Cross-tenant isolation (Company B vs Company A, Individual B vs Individual A), 18 Filament Admin routes, 3 Staff RBAC roles, HTTPS proxy asset/cookie check, 5 responsive viewports (`375x812` to `1920x1080`), `axe-core` WCAG 2.1 AA across 15 screens, and Light/Dark/System theme persistence.
   - **Phase B (44 backend, webhook, concurrency, withdrawal & lifecycle checks):** 6-process OS concurrency on a 2-seat session, 4-process 2-seat corporate concurrency on a 3-seat session, signed Stripe webhook verification, invalid-signature rejection, `livemode=true` rejection, duplicate replay idempotency, USD/amount mismatch protection, expired hold release, late post-expiry webhook protection, payment-failure notification, withdrawal request -> staff approval -> exact +1 seat release without auto Stripe refund, Finance-only refund control & over-refund block, certificate eligibility/issuance/revocation, course evaluation & analytics, waitlist join/offer, session rescheduling & customer notification, and outbox deduplication/retry.
5. **Defect Remediation & Targeted Regression Tests:** Fixed **10 confirmed defects (`DEF-01`..`DEF-10`)** safely within scope, added 7 PHPUnit regression tests in `tests/Feature/BusinessWorkflowAuditRegressionTest.php`, rebuilt Vite assets, verified Pint, and re-ran the entire Phase A, Phase B, PHPUnit (`609/609`), and Python (`25/25`) suites.
6. **Financial & Database Reconciliation:** Audited all 12 registrations, 2 company invoices, 12 payments, 4 receipts (all PDFs verified on disk), 1 approved refund, 1 processed webhook event, 2 certificates, 56 sent notifications, and 7 training sessions with **0 orphans, 0 duplicates, 0 oversold sessions, and 0 discrepancies**.

## 4. High-Level Findings

### What Works End-to-End (Verified with Evidence)
- **Dual-customer intake separation:** Public wizard supports self-sponsored individuals and redirects corporate sponsors to the verified Company Portal; legacy public company radio is removed (`PUB-08`..`PUB-10`).
- **Company group limit (1–20):** Enforced in both Alpine/Blade UI and backend `CompanyRegistrationService` (`GRP-01`..`GRP-07`, `GRP-14`, `GRP-15`).
- **Mandatory company approval & immutable invoice generation:** Unauthorized users cannot approve; payment and invoice downloads before approval return HTTP `403`; approval transitions to `awaiting_payment` and issues a unique immutable `INV-*` PDF (`APP-04`..`APP-17`, `INV-01`..`INV-13`).
- **Local signed Stripe webhook settlement, idempotency & mismatch safeguards:** Atomic settlement marks payment `succeeded`, invoice `paid`, registration `confirmed`, generates a private receipt PDF, sends billing + participant notices, blocks replays and amount/currency/live-mode tampering (`PAY-07`..`PAY-28`).
- **Real OS multi-process capacity locking:** `SELECT ... FOR UPDATE` prevents overselling and partial group bookings (`CAP-11`, `CAP-12`).
- **Withdrawal & Finance separation:** Seat releases (`+1`) only upon staff approval; original invoice and payment remain preserved; zero automatic Stripe refunds occur; refunds require `refunds.manage` (Finance Officer / Super Admin) and reject over-refunds (`WDR-01`..`WDR-18`).
- **Cross-company & cross-individual isolation:** Strict tenant scoping returns `403`/`404`/`302` on all unauthorized URLs (`COM-14`, `IND-21`, `SEC-CO-ADM`, `SEC-RBAC`).
- **Accessibility & responsiveness:** Zero horizontal overflow across 5 viewports and **0 `axe-core` WCAG 2.1 AA violations across all 15 audited screens** after `DEF-09` remediation.

### Key Blockers & Gaps Preventing Full "PASS"
1. **External Stripe Test-Mode Checkout & Live CLI Webhook Forwarding (`BLK-01`, P0):** Blocked because `.env` and `.env.staging` have `STRIPE_SECRET=<EMPTY>` and Stripe CLI is unauthenticated following Phase 13 secret containment. Genuine external hosted Checkout cannot be executed until the Stripe account owner revokes the legacy key and installs fresh replacement test keys.
2. **8 Composer Security Advisories (`BLK-02`, P0):** `composer audit` fails across 6 packages (`laravel/framework`, `league/csv`, `symfony/html-sanitizer`, `symfony/http-kernel`, `symfony/mailer`, `symfony/routing`). Dependency upgrades require explicit approval.
3. **Staging Lag & Offline Services (`BLK-04`, P1):** `company_training_staging` is **7 migrations behind** development (missing dual-customer approval, invoice, and withdrawal tables); staging (`8080`) and HTTPS (`8443`) services are offline; Phase 13 staging `APP_KEY` and DB password rotations remain pending owner authorization (`BLK-03`).
4. **Attendance Management Retired by Prior Scope Decision (`BLK-05`, P1):** Attendance & QR check-in were intentionally removed on 2026-11-23 (`docs/attendance-removal/ATTENDANCE-REMOVAL-REPORT.md`); `/admin/attendance` returns `404` while historical tables remain preserved. This conflicts with Section 30 acceptance gate *"Attendance and certificates work"* until business leadership formally waives Attendance from the gate or approves restoration.
5. **Policy-Gated / Partial Workflows:** Employee substitution (`REP-01`) is feature-flagged off by default with no Company Portal UI; Company Portal has no dark-mode switcher (`UX-THEME`); Individual accounts are passwordless email-link only (`IND-03`); corporate post-approval hold window currently reuses the 15-minute `seat_hold_duration_minutes` (`BLK-07`); local email uses `array`/`log` rather than real SMTP (`BLK-08`).

## 5. Summary Answer

**Does the current website genuinely work according to our approved real-world individual and corporate training business workflow?**

- **Core local application workflow:** **Substantially implemented and verified (106 of 116 executed UAT checks passed; 609/609 PHPUnit tests and 25/25 Python tests passing; 0 reconciliation discrepancies; 10 defects fixed and retested).**
- **Overall business workflow acceptance (Section 30 Gates):** **NOT FULLY VERIFIED / CONDITIONAL PASS** because genuine external Stripe test-mode Checkout and live Stripe CLI webhook forwarding remain blocked by pending credential rotation, Attendance Management was removed in an earlier scope decision, staging is 7 migrations behind development, and 8 Composer security advisories require approved patching.

See `docs/final-business-readiness-report.md` for the complete consolidated report, reconciled tables, and all 8 individual readiness verdicts.
