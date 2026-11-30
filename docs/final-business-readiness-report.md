# Final Business Readiness Report — MIROS Company Training Registration & Management System

**Report Date:** 2026-11-30  
**Repository Path:** `/home/hizal/trainingWeb` *(actual checkout; `/home/hizal/Applications/trainingWeb` does not exist on this host)*  
**Core Business Question Answered:** *"Does my current website genuinely work according to our approved real-world individual and corporate training business workflow?"*

---

## A. Executive Summary

- **Overall Application Status:** **Core dual-customer business workflow is implemented, remediated (`10` confirmed defects fixed), and passes local automated, real-browser, multi-process concurrency, and financial reconciliation checks — but the system is NOT YET FULLY VERIFIED against all Section 30 acceptance gates.**
- **Current Git Branch & Commit:** Unborn branch `main` (`No commits yet on main`; existing uncommitted workspace preserved with targeted defect fixes and new audit reports).
- **Actual Development & Staging Status:**
  - **Development (`company_training`, `127.0.0.1:33060`):** `52` tables, `21` migrations (current). Protected read-only throughout audit (**0-byte pre/post checksum diff**). Local HTTP server (`127.0.0.1:8000`) is currently stopped.
  - **Staging (`company_training_staging`, `127.0.0.1:33060`):** `46` tables, `14` migrations (**7 migrations behind development**; missing dual-customer approval, invoice, and withdrawal tables). Protected read-only (**0-byte pre/post diff**). Staging HTTP (`8080`) and Local HTTPS (`8443`) services are offline.
- **Is the Approved Business Workflow Implemented?** **Substantially yes** for Individual self-registration, Verified Company Portal, 1–20 group limits, Mandatory Company Approval, Immutable Corporate Invoices, Local Signed Stripe Settlement/Idempotency/Mismatch Guards, Private Receipts, Staff-Approved Withdrawal without automatic refund, Finance-Only Refund Control, Concurrency Locking, Evaluation, and Certificates. **Gaps/Divergences:** Attendance Management was intentionally removed in a prior scope decision (2026-11-23), Employee Substitution is disabled behind a feature flag with no Company Portal UI, and post-approval corporate payment holds reuse the 15-minute individual hold timer.
- **Was the Approved Workflow Successfully Verified?** **Conditionally / Partially verified — NOT FULLY VERIFIED under Section 30 Gates.** `106` of `116` executed UAT scenarios passed in an isolated MySQL 8.4.13 audit sandbox (`609/609` PHPUnit, `25/25` Python, `0` `axe-core` WCAG 2.1 AA violations across 15 screens, `0` reconciliation discrepancies), **but** genuine external Stripe hosted test Checkout (`IND-11`, `PAY-EXT-01`) and live Stripe CLI webhook forwarding (`PAY-EXT-02`) remain `BLOCKED` by pending Phase 13 credential rotation, `composer audit` fails with `8` advisories (`BLK-02`), staging is `7` migrations behind (`BLK-04`), and Attendance (`TRN-02`) is absent by prior scope removal (`BLK-05`).
- **Ready for Company / Supervisor Demonstration?** **`CONDITIONAL PASS`** — ready for controlled local sandbox demonstration of the full workflow (using local test webhook settlement), provided external Stripe Checkout and retired Attendance scope are transparently disclosed.
- **Does Human UAT Remain Necessary?** **Yes — Mandatory.** Automated & agent browser testing does not substitute for human business acceptance by MIROS Registration Staff, Finance, and Corporate Pilot Users after `BLK-01`..`BLK-05` are cleared.
- **Is Public Deployment or Live Payment Authorised?** **NO — `NOT AUTHORISED`.**

---

## B. Test Execution Summary

### 1. Business UAT Scenario Execution Table (Reconciled — Strictly Separate from PHPUnit)

| Test category | Planned | Executed | Passed | Partial | Failed | Blocked | Not tested |
|---|---:|---:|---:|---:|---:|---:|---:|
| Public website | 14 | 14 | 14 | 0 | 0 | 0 | 0 |
| Individual customer | 14 | 14 | 12 | 1 | 0 | 1 | 0 |
| Company accounts | 10 | 10 | 10 | 0 | 0 | 0 | 0 |
| Company registration | 8 | 8 | 8 | 0 | 0 | 0 | 0 |
| Company approval | 7 | 7 | 7 | 0 | 0 | 0 | 0 |
| Invoices | 5 | 5 | 5 | 0 | 0 | 0 | 0 |
| Stripe payments | 14 | 14 | 12 | 0 | 0 | 2 | 0 |
| Capacity | 6 | 6 | 6 | 0 | 0 | 0 | 0 |
| Withdrawals/refunds | 10 | 10 | 10 | 0 | 0 | 0 | 0 |
| Participant replacements | 1 | 1 | 0 | 1 | 0 | 0 | 0 |
| Training operations | 13 | 12 | 11 | 0 | 1 | 0 | 1 |
| Administration | 1 | 1 | 1 | 0 | 0 | 0 | 0 |
| Security | 7 | 7 | 5 | 0 | 1 | 1 | 0 |
| Notifications | 5 | 5 | 4 | 0 | 0 | 1 | 0 |
| Responsive/accessibility | 2 | 2 | 1 | 1 | 0 | 0 | 0 |
| **TOTAL** | **117** | **116** | **106** | **3** | **2** | **5** | **1** |

**Reconciliation Proof:**
- `Passed (106) + Partial (3) + Failed (2) + Blocked (5) = 116 == Executed (116)`
- `Executed (116) + Not tested (1) = 117 == Planned (117)`
- **Partial (`3`):** `IND-03` (passwordless email sign-in link only), `REP-01` (substitution feature-flagged off without UI), `UX-THEME` (Company Portal fixed light mode; Public & Admin support dark mode).
- **Failed (`2`):** `TRN-02` (Attendance Management & QR check-in retired 2026-11-23; fails Section 30 Attendance gate until waived), `SEC-DEPS` (`composer audit` 8 advisories across 6 packages).
- **Blocked (`5`):** `IND-11` (Individual external Stripe hosted Checkout), `PAY-EXT-01` (Corporate external Stripe hosted Checkout), `PAY-EXT-02` (Live Stripe CLI webhook forwarding), `SEC-STG-SYNC` (Staging 7-migration lag & pending Phase 13 rotations), `NOTIF-EXT-SMTP` (Real external SMTP email delivery).
- **Not tested (`1`):** `OPS-16` (Waitlist partial group allocation — `N/A`, no policy defined; strictly all-or-nothing).

### 2. Automated Test Suite Counts (Reported Separately — Never Combined with UAT)

| Suite | Executed | Passed | Failed | Skipped | Assertions / Notes |
|---|---:|---:|---:|---:|---|
| PHPUnit 12 (`./bin/php vendor/bin/phpunit`) | 609 | 609 | 0 | 0 | `4,210` assertions (`65.39 s`; includes `+7` new audit regression tests) |
| Python Security / DR / Stripe Tooling (`unittest`) | 25 | 25 | 0 | 0 | `0.66 s` |
| Laravel Pint (`./bin/php vendor/bin/pint --test`) | 1 | 1 | 0 | 0 | `passed` |
| `axe-core` WCAG 2.1 AA (15 browser screens) | 15 | 15 | 0 | 0 | `354` rule passes, `0` violations |

---

## C. Business Requirements Compliance

| Requirement | Expected behaviour | Actual behaviour | Status | Evidence |
|---|---|---|---|---|
| Individual account | Supported | Passwordless one-time email sign-in & `/my-training` dashboard work; no password/reset UI by design | `PARTIAL` | `IND-01`..`IND-03`, `03-individual-dashboard.png` |
| Company account | Supported | Signup -> pending verification block -> verified portal login & coordinator RBAC enforced | `PASS` | `COM-01`, `COM-03`, `COM-07`..`COM-15`, `04-company-dashboard.png` |
| Verified Company Portal | Required for new corporate bookings | Legacy public company radio removed; crafted public `sponsorship=company` redirects to Company Portal | `PASS` | `PUB-08`..`PUB-10`, `02-public-wizard-step3.png` |
| Historical company bookings | Preserved | Historical records remain visible without forcing new approval; 0-byte diff on 98 protected DB tables | `PASS` | `COM-16`, `pre/post-audit-db-fingerprint.txt` |
| Group limit | Min 1, max 20 participants | 1, 5, 20 pass; 0 and 21 rejected in both UI and backend POST; insufficient seats create 0 partial rows | `PASS` | `GRP-01`..`GRP-15`, `05-company-21-blocked.png`, `06-company-20-ready.png` |
| Company approval | Mandatory before payment (no staff bypass) | Pre-approval payment & invoice return `403`; unauthorized Booking Officer approval returns `403`; staff bypass blocked | `PASS` | `APP-04`..`APP-17`, `07-company-approvals.png` |
| Invoice | Generated after approval, unique, immutable PDF | Unique `INV-*` with frozen snapshot & valid 2,175 B PDF generated on approval; none on rejection; `403` pre-approval | `PASS` | `INV-01`..`INV-13`, `08-company-billing-invoice.png` |
| Individual payment | Stripe (test mode) | Local payment/failure/expiry guards pass; genuine external hosted Checkout blocked by cleared `STRIPE_SECRET` | `BLOCKED` | `IND-11`, `IND-24`, `IND-25`, `BLK-01` |
| Company payment | Stripe only (test mode) | Stripe-only pathway enforced; local signed webhook settlement/idempotency/mismatch guards pass; external Checkout & CLI forwarding blocked | `BLOCKED` | `PAY-07`..`PAY-25`, `PAY-EXT-01`, `PAY-EXT-02`, `BLK-01` |
| Receipt | Generated after verified settlement | Private `0600` PDF receipts generated once per settled payment (`RCP-*`); `DEF-02` & `DEF-08` fixed | `PASS` | `IND-17`, `PAY-11`, `PAY-17`, `reconciliation-results.json` |
| Withdrawal | Staff-approved +1 seat release, no automatic Stripe refund | Seat held until staff approval (`23 -> 24`); original paid invoice & payment preserved; `0` automatic refunds; repeat approval blocked; withdrawn participant excluded from certs & completion reports | `PASS` | `WDR-01`..`WDR-18`, `CAP-10`, `DEF-06`, `DEF-08` |
| Refund | Finance decision only | `RegistrationStaff` blocked by `refunds.manage`; Finance Officer approved partial refund `RM 500.00`; over-refund blocked | `PASS` | `WDR-13`, `WDR-14`, `WDR-16` |
| Capacity | Accurate, zero overselling | Real OS multi-process MySQL 8.4.13 stress tests (`6 on 2`, `4x2 on 3`) and late-webhook expiry tests produced `0` oversells and `0` partial cohorts | `PASS` | `CAP-04`, `CAP-10`..`CAP-12`, `PAY-28` |
| Company data isolation | Enforced | Company B blocked (`403`/`404`) across Company A URLs; Individual B blocked (`302`); Company user blocked from `/admin` (`302`) | `PASS` | `COM-14`, `IND-21`, `SEC-CO-ADM` |
| Attendance & QR check-in | Working (per Section 30 gate) | Intentionally removed on 2026-11-23 (`/admin/attendance` = `404`); historical DB rows preserved | `FAILED` | `TRN-02`, `BLK-05` |
| Certificates & Evaluations | Eligibility enforced, unique numbers, masked verify, revocation | Ineligible blocked; evaluation & analytics pass; unique `CERT-2026-000003`/`000004`; revocation preserves PDF; public verify masks PII | `PASS` | `TRN-12`..`TRN-20` |
| Participant replacement | Controlled substitution | Feature-flagged `false` by default; no Company Portal UI or re-approval/staff review | `PARTIAL` | `REP-01`, `BLK-06` |
| Stripe test-mode safety | Test mode only, never live | `livemode=true` rejected (`400`), `STRIPE_LIVE_ENABLED=false`, listener guard blocks live mode & dev DB | `PASS` | `PAY-25`, `test_stripe_listener_guard.py` |

---

## D. Defects Discovered & Remediated

| Defect ID | Severity | Description | Root cause | Resolution | Retest | Status |
|---|---|---|---|---|---|---|
| `DEF-01` | **P0** | Residual compromised `STRIPE_SECRET` in 2 `.runtime/*/.env` files | Incomplete Phase 13 scratch cleanup | Cleared `STRIPE_SECRET` in both files; locked `0700`/`0600` | Full `.env*` scan (`0` matches) | **FIXED** |
| `DEF-02` | **P1** | Corporate Stripe return page linked to public `receipts.download` (`404`) | Missing `requiresCompanyApproval()` branch in `stripe-payment-status.blade.php` | Routed corporate bookings to `company.registrations.receipt` & `.payment` | PHPUnit (`609/609`) | **FIXED** |
| `DEF-03` | **P1** | Cross-route IP rate-limit collisions (`HTTP 429` after 2 sign-ins) | Missing 3rd-argument prefix on 10 throttled routes in `routes/web.php` | Added distinct unique prefixes to all 10 routes | `SEC-THROTTLE` (`PASS`) + PHPUnit | **FIXED** |
| `DEF-04` | **P2** | Session venue/schedule reschedule did not notify corporate contacts & participants | `UpdateTrainingSessionSchedule` omitted `venue_id` & notification dispatch; service only emailed primary address | Tracked `venue_id`, dispatched post-commit notifications, scoped corporate fan-out to billing + active participants | `OPS-04` (`delta=8`) + `Stage2cNotificationDeliveryTest` + PHPUnit | **FIXED** |
| `DEF-05` | **P2** | Payment failure did not dispatch customer failure notification | `StripePaymentService` omitted `NotificationService::sendPaymentFailed()` | Dispatched post-commit notification on transition to `Failed` | `NOTIF-PAYF` (`sent=true`) + PHPUnit | **FIXED** |
| `DEF-06` | **P2** | Company payment details misstated unit rate after withdrawal (`4 × RM 625`) | View divided preserved `total_cents` by post-withdrawal `seat_count` | Displayed stored cohort unit rate with active/withdrawn breakdown & clean buttons | `08-company-billing-invoice.png` + PHPUnit | **FIXED** |
| `DEF-07` | **P2** | Payment CSV exported `amount_cents` as `Paid Amount (MYR)` for unpaid/failed rows | `PaymentResource.php` line 558 defaulted non-settled rows to `amount_cents` | Exported `0.00` for non-settled statuses | PHPUnit (`609/609`) | **FIXED** |
| `DEF-08` | **P2** | Completion report included withdrawn participants; Receipt used live company name | Missing `whereNull('withdrawn_at')` in `ReportService`; `ReceiptService` read `$reg?->company?->name` | Filtered withdrawn participants; switched receipt to `$reg?->companyDisplayName()` | PHPUnit (`609/609`) | **FIXED** |
| `DEF-09` | **P2** | Serious WCAG 2.1 AA contrast failure on Company Coordinators page | `text-slate-400` on white in `coordinators.blade.php` | Changed to `text-slate-600` | `axe-core`: `0` violations across all `15` screens | **FIXED** |
| `DEF-10` | **P3** | Company topbar `<h1>` inflated; `bin/stripe-test-status` exited `141` (SIGPIPE) | Unlayered `base.css` `h1`; `head -n 1` under `pipefail` | Added `!text-base sm:!text-lg !leading-snug !max-w-none`; replaced `head -n 1` with `sed -n '1p'` | Screenshots + `stripe-test-status` exit `0` | **FIXED** |
| `BLK-01` | **P0** | External Stripe test Checkout & CLI webhook delivery blocked | Phase 13 cleared `STRIPE_SECRET`; Stripe CLI unauthenticated | Requires Stripe account owner revocation + fresh test keys | Blocked | **UNRESOLVED (BLOCKED)** |
| `BLK-02` | **P0** | 8 Composer security advisories across 6 packages | Unpatched vendor versions (dependency edits require approval) | Approve `composer update` & regression run | `composer audit` exit `1` | **UNRESOLVED (FAILED)** |
| `BLK-03` | **P0** | Staging `APP_KEY` & local DB password rotations pending | Awaiting owner maintenance window | Execute authorized rotation | Blocked | **UNRESOLVED (BLOCKED)** |
| `BLK-04` | **P1** | `company_training_staging` is 7 migrations behind dev; Staging (`8080`) & HTTPS (`8443`) offline | Staging not yet migrated to Phase 14 dual-customer schema | Backup -> migrate staging -> start services -> verify | Blocked | **UNRESOLVED (BLOCKED)** |
| `BLK-05` | **P1** | Attendance Management & QR check-in absent (`/admin/attendance` = `404`) | Intentional removal on 2026-11-23 conflicts with Section 30 gate | Formal business sign-off to waive Attendance or restore it | `TRN-02` (`404`) | **UNRESOLVED (SCOPE)** |

*(Additional P2 policy/design items `BLK-06`..`BLK-10` are catalogued in `docs/defect-register-and-remediation.md`.)*

---

## E. Individual Customer End-to-End Evidence

Full details in `docs/individual-customer-e2e-test-report.md`. Summary trace:
1. **Public Discovery (`PUB-01`..`PUB-15`):** Loaded homepage (`01-public-home-1366.png`), verified managed banner, Livewire catalogue search, draft hiding (`404`), session fee `RM 500.00`, seats `30`, and brochure PDF (`1,121 B`).
2. **Account & Registration (`IND-01`..`IND-23`):** Requested one-time sign-in link for `ind.a@audit.example.test`, authenticated to `/my-training` (`03-individual-dashboard.png`), verified Step 2 validation, Step 3 self-sponsored pathway (`02-public-wizard-step3.png`), created `REG-01M8N3JQKEZVZ886JMCAS8PPG6` (`RM 500.00`, 15m hold, Session #1 seats `30 -> 29`, `awaiting_payment`, `company_approval_required=false`).
3. **Stripe Payment, Failure & Expiry (`IND-11`, `IND-24`, `IND-25`):** External Stripe Checkout blocked gracefully (`BLK-01`); payment failure on `REG-01M8N3P2V6HTDD1WNHXD2QYYKX` kept booking `awaiting_payment` and triggered failure notice (`NOTIF-PAYF`); expired hold on `REG-01M8N3P2BV51WK44KZDRVZRRTF` released seat and late webhook flagged `resolution_required=true` without overselling.
4. **Receipt, Isolation, Evaluation & Certificate (`IND-17`, `IND-21`, `TRN-12`..`TRN-20`):** Downloaded private receipt `RCP-20261130-M4UUM` (`3,965 B` PDF), confirmed Individual B blocked (`302`), blocked ineligible cert issuance, submitted evaluation (`overall_rating=5`), recorded staff completion, and issued `CERT-2026-000003` (`10,397 B` PDF, masked public verify). Attendance (`TRN-02`) unavailable due to 2026-11-23 removal.

---

## F. Company Customer End-to-End Evidence

Full details in `docs/company-customer-e2e-test-report.md`, `docs/company-approval-invoice-payment-report.md`, and `docs/participant-withdrawal-refund-test-report.md`. Summary trace:
1. **Verification & RBAC (`COM-01`..`COM-16`):** New signup routed to `/company/register/pending`; pending & suspended logins blocked; Company A Primary Admin logged in (`04-company-dashboard.png`, `22` employees, historical booking `REG-HISTORICAL-AUDIT-001` visible); Coordinator, Approver, and Billing Contact permissions enforced (`403` on out-of-role routes).
2. **Group Sizes 1 / 5 / 20 / 21 / 0 / Over-Capacity (`GRP-01`..`GRP-15`):** Created 1-seat (`REG-01M8N3KC5MN5ATHXBKGJ23ATZ9`), 5-seat (`REG-01M8N3KDS61KCC6613R7RCQQTN`), and 20-seat (`REG-01M8N3KHNRKFNBR07CT7TPN1KM`, inspected in Filament `10-admin-reg20.png`) cohorts. 21st employee disabled UI submit + blocked crafted POST (`05-company-21-blocked.png`); 0 seats and 3-on-2 seats rejected with `0` partial records.
3. **Mandatory Approval & Invoice (`APP-04`..`APP-17`, `INV-01`..`INV-13`):** Payment & invoice blocked (`403`) before approval; Booking Officer blocked (`403`) from approving; Approver rejected 1-seat cohort with reason (0 invoice) and approved 5-seat cohort (`07-company-approvals.png`), generating immutable `INV-01M8N3KNA0ST5PGD4154GXWP98` (`RM 2,500.00`, valid `2,175 B` PDF, `08-company-billing-invoice.png`).
4. **Settlement, Withdrawal & Finance Refund Separation (`PAY-07`..`PAY-17`, `WDR-01`..`WDR-18`):** Local signed webhook settled `PAY-01M8N3P1Z4EYMT4C220Z2SRQCR`, marked invoice `paid`, confirmed booking, generated `RCP-20261130-E0KAD`, and notified billing + all 5 participants. Requesting 1 participant withdrawal held seat at `23` until staff approval -> released exact `+1` seat (`23 -> 24`, `seat_count=4`), preserved original `paid` invoice (`qty=5`, `RM 2,500.00`) & payment, triggered `0` automatic Stripe refunds, blocked `RegistrationStaff` from refunding, allowed Finance Officer to authorize partial refund `REF-01M8N3P2YN0EPVY9PEKZ1EHKW9` (`RM 500.00`), rejected over-refund, and blocked certificate issuance for the withdrawn participant.

---

## G. Stripe Payment Evidence

| Booking Ref | Invoice Ref | Amount | Currency | Test-Mode Confirmed | Payment Status | Webhook Verification | Receipt Status | Reconciliation Result |
|---|---|---:|:---:|:---:|---|---|---|---|
| `REG-01M8N3KDS61KCC6613R7RCQQTN` | `INV-01M8N3KNA0ST5PGD4154GXWP98` | RM 2,500.00 | `MYR` | Yes (`environment=test`) | `succeeded` (`PAY-01M8N3P1Z4EYMT4C220Z2SRQCR`) | Local signed HMAC `HTTP 200`; duplicate replay idempotent | `RCP-20261130-E0KAD` (`4,096 B` PDF on disk) | `matched` (`PASS`; subsequent RM 500.00 Finance refund) |
| `REG-01M8N3KHNRKFNBR07CT7TPN1KM` | `INV-01M8N3KPK4MR1T9045R2MXWMJD` | RM 8,000.00 *(tampered 100 USD)* | `MYR` vs `USD` | Yes (`environment=test`) | `succeeded` (`PAY-01M8N3P24MM565031N429AYMJC`, paid=`10000`) | Mismatch intercepted; booking kept `awaiting_payment`, invoice kept `issued` | None (`0` generated) | `mismatched` + `resolution_required=true` (`PASS`) |
| `REG-01M8N3P2BV51WK44KZDRVZRRTF` | N/A | RM 500.00 | `MYR` | Yes (`environment=test`) | `succeeded` (`PAY-01M8N3P2MAEM1V3EAVCNVSVMN8`) | Late post-expiry webhook flagged review without overselling | `RCP-20261130-MSXBS` (`3,956 B` PDF on disk) | `requires_resolution` + `resolution_required=true` (`PASS`) |
| `REG-01M8N3P2V6HTDD1WNHXD2QYYKX` | N/A | RM 500.00 | `MYR` | Yes (`environment=test`) | `failed` (`PAY-01M8N3P2WE674DBG5CWWP1QKR5`) | Failure kept booking `awaiting_payment` & sent failure notice | None | `unreconciled` (`PASS`) |
| `REG-01M8N3JQKEZVZ886JMCAS8PPG6` | N/A | RM 500.00 | `MYR` | Yes (`environment=test`) | `pending` (`PAY-01M8N3JQKKVK2PHBXMKQ1DZWBR`) | External Checkout `BLOCKED` (`STRIPE_SECRET` empty) | None | `unreconciled` (`BLOCKED`) |
| `REG-HISTORICAL-AUDIT-001` | N/A (historical) | RM 500.00 | `MYR` | Yes (`environment=test`) | `succeeded` (`PAY-HISTORICAL-AUDIT-001`) | Seeded historical baseline | `RCP-20261130-O3WH3` (`4,086 B` PDF on disk) | `matched` (`PASS`) |
| `REG-IND-ENDED-001` | N/A | RM 500.00 | `MYR` | Yes (`environment=test`) | `succeeded` (`PAY-IND-ENDED-001`) | Seeded settled baseline | `RCP-20261130-M4UUM` (`3,965 B` PDF on disk) | `matched` (`PASS`) |

*(All secrets, Stripe keys, and signing secrets redacted; `livemode=true` and bad-signature webhooks rejected with HTTP `400`.)*

---

## H. Database Integrity

- **Connectivity:** Recovered Oracle MySQL 8.4.13 on `127.0.0.1:33060` verified alive (`./bin/recovery-db status`: `mysqld is alive`).
- **Development & Staging Isolation:** Automated tests run exclusively against `company_training_testing` (`training_test` restricted grants); browser & concurrency audits ran against a separate socket-only MySQL 8.4.13 daemon (`company_training_audit_testing`, stopped cleanly after reconciliation).
- **Migration Status:** Development = `21` migrations (`52` tables); Staging = `14` migrations (`46` tables — **7 migrations behind**); Audit introduced **`0` new migrations**.
- **Capacity & Financial Reconciliation:** Across all `12` audit registrations, `2` invoices, `12` payments, `4` receipts, `1` refund, `2` certificates, `56` notifications, and `7` sessions: **`0` orphans, `0` duplicates, `0` oversold sessions, `0` discrepancies** (`.runtime/business-workflow-audit/reconciliation-results.json`).
- **Historical Record Preservation:** Pre-audit vs post-audit table-checksum diff across all `98` protected tables (`52` dev + `46` staging) = **0 bytes changed**.
- **DR Restore Drill:** Phase 11/12 SHA-256 checksums `OK`, `15/15` closed binlogs verified (`0` failures), Phase 12 staging dump restored into disposable scratch DB in `1,006 ms` (`46` tables) then dropped.

---

## I. Security & Permissions

- **Company Isolation:** Cross-company routes return `403`/`404` (`COM-14`); cross-individual routes return `302` (`IND-21`); Company users redirected (`302`) from `/admin` (`SEC-CO-ADM`).
- **Approval Enforcement:** Direct payment/invoice before approval (`403`) and unauthorized approval (`403`) blocked (`APP-12`, `APP-17`, `INV-02`).
- **Staff Permissions & Finance-Only Refunds:** 3 active staff roles verified (`SEC-RBAC`); `RegistrationStaff` blocked from refunds (`WDR-14`); Finance Officer authorized refunds and over-refund blocked (`WDR-13`, `WDR-16`).
- **Webhook Protection:** HMAC signature check (`400` on invalid), `livemode=true` rejection (`400`), replay idempotency, and amount/currency mismatch interception verified.
- **Trusted Proxies & HTTPS:** HTTPS proxy `https://127.0.0.1:8491` returned HTTP `200`, `0` mixed-content HTTP asset leaks, Filament HTTPS login succeeded (`SEC-HTTPS`).
- **Remaining Security Risks:** `BLK-01` (upstream Stripe key revocation & fresh key installation), `BLK-02` (8 Composer CVEs/advisories), `BLK-03` (staging `APP_KEY` & local DB password rotation), `BLK-08` (local unencrypted backups / no offsite DR).

---

## J. Files Changed

| File | Change | Reason | Related Defect |
|---|---|---|---|
| `routes/web.php` | Added distinct 3rd-argument prefixes to all 10 `throttle` middlewares | Eliminate cross-route IP rate-limit collisions | `DEF-03` |
| `app/Actions/UpdateTrainingSessionSchedule.php` | Tracked `venue_id` changes and dispatched post-commit schedule-change notifications | Ensure rescheduled sessions notify affected contacts & participants | `DEF-04` |
| `app/Services/NotificationService.php` | Scoped corporate reschedule fan-out to company billing email + active (non-withdrawn) participants | Notify corporate stakeholders without regressing self-sponsored notifications | `DEF-04` |
| `app/Services/Payment/StripePaymentService.php` | Dispatched `NotificationService::sendPaymentFailed()` after commit on `Failed` transition | Notify customers when Stripe payment fails | `DEF-05` |
| `app/Services/Payment/ReceiptService.php` | Replaced `$reg?->company?->name` with `$reg?->companyDisplayName()` | Preserve immutable booking company snapshot on receipts | `DEF-08` |
| `app/Services/ReportService.php` | Added `->whereNull('withdrawn_at')` to `getTrainingCompletionSummary()` | Exclude withdrawn participants from completion denominators | `DEF-08` |
| `app/Filament/Resources/Payments/PaymentResource.php` | Exported `0.00` for non-settled statuses under `Paid Amount (MYR)` | Fix inaccurate CSV financial exports | `DEF-07` |
| `resources/views/public/stripe-payment-status.blade.php` | Branched receipt & return links on `$registration->requiresCompanyApproval()` | Prevent `404` on corporate receipt downloads from Stripe return view | `DEF-02` |
| `resources/views/company/trainings/payment.blade.php` | Used stored cohort unit rate with active/withdrawn breakdown & styled download buttons | Prevent misleading unit rate after withdrawal (`4 × RM 625`) | `DEF-06` |
| `resources/views/company/account/coordinators.blade.php` | Upgraded `text-slate-400` to `text-slate-600` | Fix WCAG 2.1 AA color contrast violation | `DEF-09` |
| `resources/views/components/company-layout.blade.php` | Added `!text-base sm:!text-lg !leading-snug !max-w-none` on topbar `<h1>` | Prevent unlayered `base.css` header inflation | `DEF-10` |
| `bin/stripe-test-status` | Replaced `head -n 1` with `sed -n '1p'` | Eliminate SIGPIPE exit `141` under `pipefail` | `DEF-10` |
| `public/build/*` | Rebuilt Vite production assets (`npm run build`) | Compile updated Tailwind/Blade classes (`app-CyURfUwI.css`) | `DEF-06`, `DEF-09`, `DEF-10` |
| `tests/Feature/BusinessWorkflowAuditRegressionTest.php` | Added 7 PHPUnit feature regression tests (`40` assertions) | Prevent recurrence of `DEF-02`..`DEF-08` | `DEF-02`..`DEF-08` |
| `.runtime/main-stripe-validation-app/.env` & `.runtime/stripe-test-app/.env` | Cleared residual compromised `STRIPE_SECRET` & locked permissions (`0700`/`0600`) | Complete Phase 13 local secret containment | `DEF-01` |
| `docs/*.md` (16 new audit reports) | Published evidence-based verification suite (historical docs untouched) | Required audit deliverables (Section 28) | Audit Scope |

*(Zero database migration files were added or modified.)*

---

## K. Final Automated Test Results

- **PHPUnit 12 (`.runtime/business-workflow-audit/final-phpunit.log`):**
  `{"tool":"phpunit","result":"passed","tests":609,"passed":609,"assertions":4210,"duration_ms":65389}` (exit `0`)
- **Laravel Pint (`.runtime/business-workflow-audit/final-pint.log`):**
  `{"tool":"pint","result":"passed"}` (exit `0`)
- **Python Security/DR/Stripe Tooling (`.runtime/business-workflow-audit/final-python.log`):**
  `Ran 25 tests in 0.663s — OK` (exit `0`)
- **Stripe Test Status (`.runtime/business-workflow-audit/final-stripe-status.log`):**
  Exit `0` (`Stripe CLI 1.55.9`, `Authentication: Not authenticated`, `Stripe Mode: test (Live Enabled: false)`, `Secret Key: missing`)
- **Composer Audit (`.runtime/business-workflow-audit/baseline-composer-audit.log`):**
  Exit `1` (`Found 8 security vulnerability advisories affecting 6 packages`)
- **NPM Audit (`.runtime/business-workflow-audit/baseline-npm-audit.log`):**
  Exit `0` (`found 0 vulnerabilities`)
- **Audit Sandbox Runs:**
  - Phase A (`.runtime/business-workflow-audit/final-phase-a.log`): `67` checks (`63` PASS, `2` PARTIAL, `1` BLOCKED, `1` MISSING), `0` JS page errors, `0` `axe-core` violations across `15` screens.
  - Phase B (`.runtime/business-workflow-audit/final-phase-b.log`): `44` checks (`43` PASS, `1` PARTIAL).

---

## L. Remaining Issues

1. **Unresolved P0/P1 Operational Blockers:** `BLK-01` (fresh rotated Stripe test keys + authenticated Stripe CLI + `COMPANY_STRIPE_TEST_CHECKOUT=true`), `BLK-02` (8 Composer security advisories awaiting approved `composer update`), `BLK-03` (Phase 13 staging `APP_KEY` & local DB password rotation), `BLK-04` (`company_training_staging` 7 migrations behind dev; staging `8080` & HTTPS `8443` offline).
2. **Missing Scope / Gate Conflict:** `BLK-05` — Attendance Management & QR Check-in (`TRN-02`, Attendance Officer role) were intentionally removed on 2026-11-23; conflicts with Section 30 Gate *"Attendance and certificates work"* until formally waived or restored.
3. **Unverified External Workflows:** Genuine external Stripe hosted Checkout (`IND-11`, `PAY-EXT-01`), live Stripe CLI webhook delivery (`PAY-EXT-02`), and real external SMTP email delivery (`NOTIF-EXT-SMTP`).
4. **Required Business Decisions:** Corporate post-approval hold window (`BLK-07`, currently 15m), Employee Substitution scope & governance (`BLK-06`), passwordless individual sign-in (`IND-03`), Company Portal light-only mode (`UX-THEME`), and waitlist all-or-nothing policy (`OPS-16`).
5. **Infrastructure & Human Acceptance:** Encrypted offsite backup storage + full RTO/RPO drill (`BLK-08`); formal human UAT sign-off (`docs/business-uat-acceptance-checklist.md`).

---

## M. Readiness Verdict

| # | Readiness Dimension | Verdict | Evidence-Based Justification |
|---:|---|---|---|
| 1 | **Local development readiness** | **`CONDITIONAL PASS`** | All 10 code defects fixed; `609/609` PHPUnit, `25/25` Python, Pint, Vite build, `0` `axe-core` violations, and `0` reconciliation discrepancies pass. Conditional on installing rotated Stripe test keys (`BLK-01`) and patching 8 Composer advisories (`BLK-02`). |
| 2 | **Local staging readiness** | **`FAIL`** | `company_training_staging` is **7 migrations behind** development (46 vs 52 tables), staging HTTP (`8080`) & HTTPS (`8443`) are offline, `.env.staging` lacks Stripe secret/webhook secret, and Phase 13 `APP_KEY`/DB password rotations remain pending (`BLK-01`, `BLK-03`, `BLK-04`). |
| 3 | **Business workflow compliance** | **`CONDITIONAL PASS`** *(NOT FULLY VERIFIED per Section 30 Gates)* | Core individual & corporate flows, 1–20 group limits, mandatory approval, immutable invoices, local signed webhooks, receipts, concurrency locking, withdrawal/Finance separation, and certificates all verified (`106/116` passed). Cannot be declared fully verified under Section 30 until external Stripe test Checkout passes (`BLK-01`), Attendance gate scope is resolved (`BLK-05`), and P0/P1 blockers clear. |
| 4 | **Supervisor demonstration readiness** | **`CONDITIONAL PASS`** | Clean UI (`0` WCAG violations, responsive across 5 viewports), reliable local workflow, and verified sandbox evidence make it suitable for a **controlled local demo** with explicit disclosure that external Stripe Checkout is awaiting key rotation and Attendance was retired. |
| 5 | **Human UAT readiness** | **`CONDITIONAL PASS`** | Ready to enter formal human UAT **immediately after** staging is migrated (+7 migrations), staging/HTTPS services are started, fresh rotated Stripe test keys + CLI listener are active, and `BLK-02` Composer updates are applied. |
| 6 | **Production technical readiness** | **`FAIL`** | Blocked by `BLK-01` (unverified external Stripe Checkout), `BLK-02` (8 Composer CVEs), `BLK-03` (pending secret/key rotations), `BLK-04` (unverified staging), `BLK-08` (no external SMTP or encrypted offsite DR / RTO-RPO drill), and pending human UAT sign-off. |
| 7 | **Public deployment authorization** | **`NOT AUTHORISED`** | Public deployment is strictly prohibited by non-negotiable constraints and failed production/staging gates. |
| 8 | **Live payment authorization** | **`NOT AUTHORISED`** | Stripe live mode remains disabled (`STRIPE_LIVE_ENABLED=false`) and strictly prohibited until full staging test-mode E2E, security remediation, and formal executive authorization are complete. |
