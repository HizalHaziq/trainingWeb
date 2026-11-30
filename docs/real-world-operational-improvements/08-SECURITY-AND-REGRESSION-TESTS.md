# 08 — Security, Concurrency, Browser & Regression Verification

**Date:** `2026-11-25` (`Asia/Kuala_Lumpur`)  
**Isolated Test Database:** `company_training_testing` (Unix socket `--skip-networking`, disposable storage path)  
**Isolated Browser Database:** `miros_ops_browser_20261125` (ephemeral HTTP port `18767`, dropped on exit)

---

## 1. Automated PHPUnit Suite Summary

All automated tests were executed against an isolated disposable MySQL 8.4 database (`company_training_testing`) with `MAIL_MAILER=array`, `PAYMENT_LIVE_ENABLED=false`, `COMPANY_STRIPE_TEST_CHECKOUT=false`, and `EXTERNAL_PAYMENTS_ENABLED=false`. Protected databases (`company_training` and `company_training_staging`) were never targeted by test runners.

| Stage | Test Files / Scope | Tests | Assertions | Failures / Errors | Result |
| :--- | :--- | ---: | ---: | ---: | :--- |
| **Pre-Improvement Baseline** (`baseline.xml`) | Pre-sprint suite (`Unit` + `Feature`) | `564` | `3,676` | `1` failure | Baseline captured |
| **Schedule Redesign Suite** | `tests/Feature/AdminScheduleRedesignTest.php` | `4` | `36` | `0` | Passed |
| **Final Full Suite** | Full `Unit` + `Feature` (`vendor/bin/phpunit`) | **`587`** | **`3,927`** | **`0` failures · `0` errors** | **100% PASS** |

---

## 2. Scenario A–P Regression Coverage Matrix

Every operational scenario from the production-hardening specification is backed by automated feature tests:

| Scenario | Operational Requirement Verified | Primary Test File(s) & Coverage | Status |
| :--- | :--- | :--- | :--- |
| **Scenario A** | Cross-company employee privacy: Company B adding an employee whose email/ID already exists under Company A does **not** leak Company A profile fields, trainings, or certificates; Company A retains sponsored records when employee is archived as `former`. | `tests/Feature/CompanyPortalTest.php` (`test_cross_company_employee_addition_does_not_link_or_expose_prior_company_records`, `test_end_to_end_company_portal_employee_certificate_and_removal_lifecycle`) | **PASS** |
| **Scenario B** | Self-funded vs company-sponsored separation: Individual self-paid registration and certificate remain invisible to employer's Company Portal history, employee detail, PDF download, and ZIP export; public verification shows `company_name` only for company-sponsored registrations. | `tests/Feature/CompanyPortalTest.php` (`test_self_sponsored_registrations_and_certificates_are_never_exposed_to_employer`) | **PASS** |
| **Scenario C** | Former employee archive & restoration authorization: Archived employee cannot be selected for new training; ordinary `Coordinator` cannot restore manually, via `addEmployee`, or via CSV re-import; `PrimaryCoordinator` or `companies.manage` staff can restore only with mandatory `reason` and audit log. | `tests/Feature/CompanyPortalTest.php` (`test_former_employee_restoration_requires_primary_or_staff_authority_and_reason`) | **PASS** |
| **Scenario D** | Corporate group registration pricing (`20 × RM 450.00 = RM 9,000.00`): Server-side calculation ignores tampered client totals, stores immutable fee snapshot on `Registration`, and renders `RM 9,000.00` on `/company/registrations/{reference}/payment` without exposing unapproved live gateways. | `tests/Feature/CompanyPortalTest.php` (`test_corporate_twenty_employee_booking_snapshots_rm9000_and_exposes_safe_payment_page`) | **PASS** |
| **Scenario E** | Corporate payment verification & Finance bank-transfer flagging: Finance can record observed bank-transfer evidence (`transfer_reference`, `transfer_amount`, `transfer_date`) via `Flag for Review` (`PaymentStatus::Flagged`) without confirming seats or generating fake receipts; verified Stripe TEST / Billplz callbacks settle idempotently. | `tests/Feature/PaymentSecurityAndWorkflowTest.php`, `tests/Feature/StripePaymentIntegrationTest.php` | **PASS** |
| **Scenario F** | Leaving coordinator revocation & primary succession: Suspending a coordinator, changing password, completing staff-assisted recovery, or executing `CompanyAccountService::transferPrimary()` rotates `accessRevision` and `remember_token`, immediately invalidating active sessions while preserving company data. | `tests/Feature/CompanyPortalTest.php` (`test_suspended_or_replaced_coordinator_loses_session_access_immediately`) | **PASS** |
| **Scenario G** | Session postponement follow-up workflow: Changing session dates/venue or marking `Postponed` when active bookings exist requires `status_note`, detects stale optimistic locks, logs `session.schedule_changed` with `affected_registration_ids`, surfaces in `WorkQueue`, and records staff follow-up completion (`session.schedule_follow_up_completed`). | `tests/Feature/AdminStabilityTest.php`, `tests/Feature/AdminScheduleRedesignTest.php` | **PASS** |
| **Scenario H** | Session cancellation with paid bookings: Cancelling a session with settled bookings automatically sets `resolution_required = true`, flags settled payments for MIROS Finance refund/credit review, blocks new bookings, and prevents certificate issuance. | `tests/Feature/AdminStabilityTest.php`, `tests/Feature/PaymentSecurityAndWorkflowTest.php` | **PASS** |
| **Scenario I** | Corporate employee substitution (policy-gated): Blocked cleanly when `TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION=false` (default); when enabled for testing, allows same-company active replacement before session start, rejects cross-company/former/duplicate/started/completed-certificate cases, and writes `registration.participant_substituted` audit metadata. | `tests/Feature/CompanyPortalTest.php` (`test_corporate_employee_substitution_respects_policy_gate_and_preserves_booking_integrity`) | **PASS** |
| **Scenario J** | Training completion without attendance: Attendance URLs return `404`; completion review requires `TrainingSession::allowsCompletionReview()`, preserves original completion reviewer metadata during certificate issuance, and locks/reopens review with audit logging. | `tests/Feature/PostAuditCompletionLifecycleTest.php` | **PASS** |
| **Scenario K** | Manual PDF certificate upload security: Rejects non-PDF, polyglot, JavaScript/Launch/EmbeddedFile/OpenAction PDFs (`SafePdf` + Poppler), fails closed when `MalwareScanService` has no configured scanner or detects malware, and stores verified uploads privately with SHA-256 hash. | `tests/Feature/ManualCertificateUploadTest.php` | **PASS** |
| **Scenario L** | Certificate revocation & expiry enforcement: Revoked certificates show `REVOKED` publicly and cannot be downloaded via Company Portal PDF/ZIP; expired certificates (`expires_at < today`) are excluded by `Certificate::scopeCurrentlyValid()`. | `tests/Feature/PostAuditCompletionLifecycleTest.php`, `tests/Feature/CompanyPortalTest.php` | **PASS** |
| **Scenario M** | Concurrent final-seat booking race: Two parallel booking requests competing for the final seat serialize via `TrainingSession::lockForUpdate()`; exactly one succeeds and the second fails cleanly with zero overbooking. | `tests/Feature/ConcurrencyAndSecurityHardeningTest.php` + isolated multi-process `races.log` | **PASS** |
| **Scenario N** | Duplicate payment webhook & reconciliation replay: Concurrent/repeated Stripe or Billplz settlement callbacks and `PaymentReconciliationService` polls converge via `PaymentService::recordVerifiedBill()` / `lockForUpdate()`, producing `1` confirmation and `1` receipt. | `tests/Feature/StripePaymentIntegrationTest.php`, `tests/Feature/PaymentSecurityAndWorkflowTest.php`, `races.log` | **PASS** |
| **Scenario O** | Direct URL / IDOR tenant isolation: Company A coordinator requesting Company B employee profile, edit form, removal/restoration endpoint, payment page, certificate PDF, or ZIP bundle receives `403`/`404` with zero data leakage. | `tests/Feature/CompanyPortalTest.php` | **PASS** |
| **Scenario P** | Role boundary enforcement: `FinanceStaff`, `TrainingAdministrator`, `ProgramCoordinator`, `Instructor`, and `Auditor` permissions are strictly enforced across Filament resources, actions, and `WorkQueue` panels; `CertificateViewer` cannot mutate employees or submit registrations. | `tests/Feature/StaffAdministrationTest.php`, `tests/Feature/AccessibleInterfaceTest.php`, `tests/Feature/CompanyPortalTest.php` | **PASS** |

---

## 3. Multi-Process Concurrency & Database Integrity Checks

Executed against isolated MySQL instances in `.runtime/operational-20261125-1Lxxsv/`:

1. **Multi-Process Row-Locking Races (`races.log`):**
   - `approve`: Two parallel staff approval processes against the same pending registration -> `PASS, booking awaiting_payment, confirmations 0, receipts 0`.
   - `cancel`: Parallel cancellation vs verified payment settlement -> `PASS, booking confirmed, confirmations 1, receipts 1` (serialized cleanly without split-brain state).
   - `replay`: Parallel duplicate payment webhook delivery -> `PASS, booking confirmed, confirmations 1, receipts 1` (zero duplicate receipts or outbox rows).
2. **Foreign-Key & Certificate File Hash Audit (`integrity.txt`):**
   - `restored_company_training`: `73` foreign-key columns inspected, **`0` orphan references**, `6` stored certificate PDFs verified (`0` missing, `0` hash mismatches).
   - `restored_company_training_staging`: `58` foreign-key columns inspected, **`0` orphan references**, `1` stored certificate PDF verified (`0` missing, `0` hash mismatches).

---

## 4. Real 4-Viewport Playwright Browser Verification

Executed via `verify_operational_improvements.mjs` using headless Chromium across `390×844`, `768×1024`, `1024×900`, and `1440×900` against isolated database `miros_ops_browser_20261125`:

- **Console Errors:** `0`
- **Uncaught Page Errors:** `0`
- **Horizontal Overflow Failures (`scrollWidth - innerWidth > 1px`):** `0` across all `40` surface-viewport checks

| Verified Surface | Route | `390px` | `768px` | `1024px` | `1440px` |
| :--- | :--- | :---: | :---: | :---: | :---: |
| Public Session Registration | `/trainings/{slug}/register/{session}` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| Public Certificate Verification | `/verify-certificate/{token}` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| Company Portal Dashboard | `/company/dashboard` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| Company Upcoming Registrations | `/company/registrations/upcoming` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| Corporate `RM 9,000.00` Payment Page | `/company/registrations/{ref}/payment` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| Company Active Employee Directory | `/company/employees` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| Company Former Employees & Restore | `/company/employees/former` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| Company Employee Certificates | `/company/certificates` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| MIROS Admin Dashboard (`WorkQueue`) | `/admin` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| MIROS Admin Training Completions | `/admin/completions?session={id}` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |

### Captured Visual Evidence (`docs/real-world-operational-improvements/screenshots/`)

- **Before baselines:** `before-company-payments-1440.png`, `before-company-payments-390.png`, `before-employee-removal-390.png`, `before-completion-1440.png`
- **After improvements:** `after-company-payments-1440.png`, `after-company-payments-390.png`, `after-payment-request-1440.png`, `after-payment-request-390.png`, `after-employee-removal-390.png`, `after-former-employees-1440.png`, `after-admin-workqueue-1440.png`, `after-completion-1440.png`, `verified-error-state-tracking-1440.png`
