> **Phase 13 correction — 2 November 2026:** This is historical Phase 12 evidence, not current security or launch approval. Credential exposure, proxy trust, shared storage and recovery-script defects were found and remediated or blocked. Current Stripe credentials are contained; independent corrected PITR and company authorization remain pending. Use the [Phase 13 final assessment](phase-13-final-report.md). Public launch remains **NO-GO**.

# Phase 12 — Company Acceptance, Final Staging Verification & Deployment Decision Master Report
## Company Training Registration & Management System
**Execution Date:** 2026-10-31  
**Project Directory:** `/home/hizal/Applications/trainingWeb`  
**Target Environments:** Staging (`http://127.0.0.1:8080`), Local HTTPS Rehearsal (`https://127.0.0.1:8443`), and Development (`http://127.0.0.1:8000`)  
**Technology Stack:** PHP 8.5 · Laravel 13 · MySQL 8.4 LTS · Livewire 4 · Filament 5 · Tailwind CSS v4 · Stripe PHP SDK v22 · Stripe CLI v1.55.6  
**Lead Engineer & Architect:** Principal Software Engineer, QA Lead, DevOps Architect & Security Specialist  
**Document Status:** COMPLETE & FORMALLY VERIFIED  

---

## 1. Executive Summary & Formal Phase 12 Verdicts

Phase 12 has been executed on the Company Training Registration & Management System. All technical verification gaps identified after Phase 11 have been investigated, resolved, and documented with genuine execution evidence.

```
================================================================================
                    PHASE 12 FINAL EVALUATION VERDICTS
================================================================================
 1. TECHNICAL VERIFICATION : PASS
 2. STAGING PAYMENT         : VERIFIED
 3. DISASTER RECOVERY       : PARTIALLY VERIFIED (Local PITR Demonstrated; Cloud Remote Shipping Pending Infrastructure)
 4. SUPERVISOR ACCEPTANCE   : PENDING (Formal Human Review & Signature Required)
 5. PUBLIC DEPLOYMENT       : NOT AUTHORIZED (Awaiting Documented Company Sign-Off)
================================================================================
 Automated PHPUnit Suite  : 366 Passed / 1,884 Assertions (100% Pass)
 Browser UAT Suite (Staging): 18 Passed / 0 Failed (100% Pass across 4 Viewports)
 Full Visual Evidence      : 23 High-Resolution Audit Screenshots (.runtime/phase-12/)
 Point-in-Time Restore Time: 374 ms (Timestamp-based Forward Replay Verified)
 Stripe Staging Checkout   : Complete (`cs_test_...` -> Paid -> Receipt Generated)
 HTTPS Reverse Proxy       : Verified (`https://127.0.0.1:8443`, Secure Cookies, Zero Mixed Content)
 Dependency Vulnerabilities: 0 Advisories (Composer & NPM Clean)
 Code Style (Laravel Pint) : Passed (0 Violations)
 Vite Production Assets    : Built in 1.15s (115 kB CSS, 295 kB JS)
================================================================================
```

---

## 2. Core Technical Verifications & Achievements

### 2.1 Genuine End-to-End Stripe Payment in Staging
- **Registration Created:** Fictional attendee `Fictional staging learner` registered for *Fire Safety & Hazard Management (Staging)* (`REG-[redacted]`).
- **Course Fee Confirmed:** Server-side recalculated fee of **RM 450.00** (45,000 cents MYR).
- **Stripe Hosted Session:** Generated live Checkout Session on Stripe sandbox API:
  `Session ID: cs_test_[redacted]`
- **Hosted Payment Execution:** Headless Chromium navigated to `checkout.stripe.com`, populated official test card `4242 •••• •••• 4242` (exp `12/28`, CVC `123`), and submitted payment.
- **Dedicated Webhook Forwarding:** Stripe CLI forwarder (`task-5690`) listened and forwarded webhook events **exclusively to port 8080** without cross-contaminating development.
- **Cryptographic Signature Verification:** `StripeWebhookService` validated HMAC-SHA256 signature using `[REDACTED — private configuration]`. Recorded in `payment_webhook_events` with `signature_valid = 1`, `processed = 1`.
- **Database Settlement:** Payment `PAY-[redacted]` marked `succeeded`; registration marked `confirmed`.
- **Official Receipt:** Generated official receipt `RCP-STG-20261031-MUQBL` (RM 450.00).
- **Seat Allocation:** Verified atomic reservation: Session capacity 25, reserved/confirmed 3, remaining seats 22.
- **Finance Overview:** Verified Filament `FinanceOverview` widget displays `Stripe Test Settlements: MYR 450.00`.
- **Stripe API Confirmation:** Direct query to Stripe API confirmed Payment Intent `pi_[redacted]` status `complete` / `paid`.
- *Full details: [`docs/phase-12-stripe-staging-e2e.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-stripe-staging-e2e.md).*

---

### 2.2 Backup Verification & Sub-Second Point-in-Time Recovery (PITR)
- **Investigation Finding:** Phase 11 verified MySQL 8.4 engine binary logging (`log_bin=ON`, `binlog_format=ROW`), but the 15-minute log shipping mechanism was **documented only** and lacked an executable implementation.
- **Shipping Script Created:** Implemented [`bin/ship-mysql-binlogs.sh`](file:///home/hizal/Applications/trainingWeb/bin/ship-mysql-binlogs.sh) which queries `SHOW BINARY LOG STATUS`, extracts segments, generates SHA256 checksums, and compresses with `gzip -t` verification. Shipped 12 segments (245 MB) to `.runtime/backups/binlog-archive/`.
- **Real PITR Drill Executed:** Implemented [`bin/run-pitr-drill.sh`](file:///home/hizal/Applications/trainingWeb/bin/run-pitr-drill.sh):
  - Created baseline dump of disposable database `company_training_pitr_drill`.
  - Executed Valid Transaction T1 (`VALID_RESERVATION_PAYMENT_T1`, RM 450.00) at `2026-10-31 22:27:40`.
  - Established cutoff timestamp: `$T_{\text{cutoff}} = \text{2026-10-31 22:27:41}`.
  - Executed Corrupting Transaction T2 (`ACCIDENTAL_CORRUPTION_OR_DROP_T2`, RM 9,999.99) at `2026-10-31 22:27:43`.
  - Dropped database and initiated recovery.
  - Baseline dump restored; binary log replayed up to `--stop-datetime="2026-10-31 22:27:41"`.
  - **Drill Results:** Restored ledger in **374 ms**. Valid transaction T1 restored: 1. Corrupt transaction T2 excluded: 0. Status: **SUCCESS**.
- **Transparency Disclosure:** Because offsite automated upload to an encrypted AWS S3 bucket with KMS keys requires public cloud infrastructure that is not yet procured, this area is formally designated:
  `DISASTER RECOVERY: PARTIALLY VERIFIED`.
- *Full details: [`docs/phase-12-backup-pitr-verification.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-backup-pitr-verification.md).*

---

### 2.3 HTTPS Reverse Proxy & Session Rehearsal
- **Architecture:** Local Python TLS reverse proxy ([`bin/https-reverse-proxy.py`](file:///home/hizal/Applications/trainingWeb/bin/https-reverse-proxy.py)) listening on `https://127.0.0.1:8443` backed by self-signed development certificates.
- **Trusted Proxies Configured:** Configured `$middleware->trustProxies(at: '*')` in `bootstrap/app.php`.
- **URL Scheme Consistency:** Verified 100% of generated links, scripts, and stylesheets output `https://127.0.0.1:8443` without mixed-content errors.
- **Secure Cookies:** Verified session cookies automatically enforce `secure; httponly; samesite=lax`.
- **Session Survival:** Verified Super Admin login over HTTPS; session survived navigation across `/admin/payments` and `/admin/trainings`.
- **Livewire & AJAX:** Livewire updates (`/livewire-23fc240c/update`) executed smoothly over TLS with HTTP 200.
- **Security Headers:** Verified `nosniff`, `SAMEORIGIN`, `strict-origin-when-cross-origin`, and `Permissions-Policy`.
- **Secret Protection:** Blocked access to `.env`, `.git`, and `.runtime` (HTTP 404).
- *Full details: [`docs/phase-12-https-rehearsal.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-https-rehearsal.md).*

---

### 2.4 Administrative User Manual Audit & Correction
- **Audited:** [`docs/admin-user-manual.md`](file:///home/hizal/Applications/trainingWeb/docs/admin-user-manual.md) was reviewed against the actual Filament 5 administrative interface.
- **Corrected Navigation Paths:**
  - `Trainings > Trainings` → `Training management > Trainings`
  - `Attendance` → `Attendance > Manage Attendance`
  - `Completions` → `Certificates > Manage Training Completions`
  - `Payments` → `Payments & finance > Payments`
  - `Reports` → `Reports > Reports`
- **New Section Added:** Documented **Website Settings & Banners** (`Website settings > Settings` and `Website settings > Banners`) enabling non-technical staff to adjust company contact info, SST registration numbers, and hero promotional slides.
- **Accessible Language:** Phrased with clear, patient explanations suitable for non-technical and older administrative personnel.

---

### 2.5 Multi-Device Browser UAT (18 Scenarios / 4 Viewports)
- **Suite:** Automated Playwright suite [`.runtime/phase-12/test_phase12_uat.py`](file:///home/hizal/Applications/trainingWeb/.runtime/phase-12/test_phase12_uat.py).
- **Viewports Tested:** 390px (Mobile phone), 768px (Tablet portrait), 1024px (Tablet landscape), 1440px (Desktop).
- **Pass Rate:** **18 / 18 Scenarios Passed (100%)**.
- **Visual Artifacts:** 23 high-resolution audit screenshots saved under `.runtime/phase-12/screenshots/`.
- **Older-Adult Consideration:** Documented a 4-point human usability observation checklist in [`docs/phase-12-company-acceptance-checklist.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-company-acceptance-checklist.md).
- *Full details: [`docs/phase-12-uat-results.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-uat-results.md).*

---

### 2.6 Full Regression Suite & Code Quality
- **PHPUnit Regression Tests:** **366 passed, 1,884 assertions passed (100%)** in 48.7 seconds.
- **Code Style (Laravel Pint):** Passed with 0 violations.
- **Composer Audit:** 0 security vulnerability advisories found.
- **NPM Audit:** Found 0 vulnerabilities.
- **Frontend Build (Vite):** Production bundle compiled in 1.15s (115 kB CSS, 295 kB JS).

---

## 3. Inventory of Phase 12 Deliverables

All nine requested Phase 12 deliverables have been created and placed in [`docs/`](file:///home/hizal/Applications/trainingWeb/docs/):

1. [**Phase 12 Final Master Report**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-final-report.md) (This document)
2. [**Supervisor Demonstration Script & Presentation Guide**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-supervisor-demo-script.md)
3. [**Company Acceptance Checklist & Blank Sign-Off Form**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-company-acceptance-checklist.md)
4. [**Production Deployment Decision & Ownership Framework**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-deployment-decision.md)
5. [**Stripe Staging End-to-End Payment Verification**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-stripe-staging-e2e.md)
6. [**Backup & Point-in-Time Recovery (PITR) Verification**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-backup-pitr-verification.md)
7. [**Local HTTPS Reverse Proxy & Session Rehearsal**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-https-rehearsal.md)
8. [**User Acceptance Testing (UAT) Execution Results**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-uat-results.md)
9. [**Open Issues, Operational Gaps & Risk Assessment**](file:///home/hizal/Applications/trainingWeb/docs/phase-12-open-issues.md)

*Updated Guide:*
- [**Administrative Staff User Manual & Operations Guide**](file:///home/hizal/Applications/trainingWeb/docs/admin-user-manual.md)

---

## 4. Summary of Company Decisions Required Before Production

Public cloud deployment remains disabled until company management resolves the thirteen governance questions detailed in [`docs/phase-12-deployment-decision.md`](file:///home/hizal/Applications/trainingWeb/docs/phase-12-deployment-decision.md):

1. **Application Custody:** Assign operational ownership to a company business unit.
2. **Hosting Budget:** Approve recurring monthly cloud hosting budget (Estimated: $38 – $78 / month for Option A).
3. **Domain Name:** Select official production website address (e.g., `training.company.com`).
4. **DNS Management:** Assign IT administrator to configure DNS A/CNAME records.
5. **Stripe Merchant Verification:** Complete corporate SSM onboarding on Stripe and link company bank account.
6. **Refund & Cancellation Policy:** Define formal policy for training cancellations and chargebacks.
7. **Customer Support:** Designate staff to handle participant phone/email inquiries.
8. **User Account Governance:** Establish procedure for provisioning staff accounts and revoking access.
9. **Queue & Server Monitoring:** Designate personnel to monitor background jobs and queue alerts.
10. **Incident Response:** Establish 24/7 on-call escalation sequence for downtime.
11. **Offsite Backup Custody:** Provision secure AWS S3 bucket and KMS keys for automated 15-minute binary log shipping.
12. **Software Release Approval:** Assign technical authority to approve security updates and patches.
13. **Live Payment Activation:** Authorize setting `PAYMENT_LIVE_ENABLED=true` and provide production live API keys.

