# 12 — Final Implementation & Production Hardening Report

**Date:** `2026-11-25` (`Asia/Kuala_Lumpur`)  
**Serving Directory:** `/home/hizal/trainingWeb` (`http://127.0.0.1:8000`)  
**Synchronized Workspace:** `/run/media/hizal/3580ab09-4896-4a71-8c51-18b81d10ec1a/@home/hizal/trainingWeb`

---

## A. What Was Already Working

- **Public & Individual Training Workflow:** Published programme catalog, session capacity badges, single-screen individual registration with server-side fee calculation, hashed `RegistrationAccessCredential` tracking (`/registration/status`), Stripe TEST individual checkout, signed receipt downloads, and emailed `/my-certificates` magic links.
- **Company Self-Registration & Portal Core:** Single-form corporate onboarding with mandatory coordinator password creation, SSM format normalization (`CompanyRegistrationNumber`), MIROS staff company/coordinator verification, 3 portal roles (`PrimaryCoordinator`, `Coordinator`, `CertificateViewer`), optional TOTP MFA with recovery codes, employee roster + CSV import, and multi-employee session booking.
- **MIROS Filament 5 Administration:** 6 Spatie RBAC staff roles (`SuperAdministrator`, `TrainingAdministrator`, `FinanceStaff`, `ProgramCoordinator`, `Instructor`, `Auditor`), redesigned `TrainingSessionResource` (`List`, `Create`, `View`, `Edit`, `RegistrationsRelationManager`), retired Attendance (`404`), participant-level `ManageTrainingCompletions`, `CertificatePdfService` + `SafePdf` manual uploads, and `NotificationOutbox` audit logging.
- **Database Activation on Port 8000:** `company_training` (`127.0.0.1:33060`) had all `18/18` migrations active (`50` tables) with all historical MIROS records (`5` companies, `18` users, `25` registrations, `6` certificates) intact.

---

## B. What Was Improved

1. **Sprint A — Employee Identity, Cross-Company Privacy & Coordinator Revocation:**
   - Stopped automatic cross-company `Participant` linking during employee creation and CSV import (`CompanyEmployeeService`).
   - Scoped roster profile display, editing, and booking selection strictly to company-owned roster records (`CompanyEmployee::hasRosterProfile()` / `canEditRosterIdentity()`), and added a staff-only `Review possible match` action in `ParticipantResource`.
   - Enforced former-employee restoration authorization (`PrimaryCoordinator` or `companies.manage` staff + mandatory `reason`) across direct restore, manual add, and CSV import.
   - Added immediate coordinator session invalidation (`CompanyCoordinator::accessRevision()` + `AuthenticateCompanyCoordinator` + `remember_token` rotation) and atomic primary-coordinator succession (`CompanyAccountService::transferPrimary()`).
2. **Sprint B — Corporate Group Pricing, Payment Request Portal & Finance Controls:**
   - Added tenant-scoped corporate payment page (`GET /company/registrations/{reference}/payment`) displaying server-side cohort pricing (`20 × RM 450.00 = RM 9,000.00`), booking hold expiry, and safe Finance settlement guidance, plus opt-in non-production Stripe TEST checkout (`COMPANY_STRIPE_TEST_CHECKOUT=false` by default).
   - Enhanced Finance `Flag for Review` in `PaymentResource` to record observed bank-transfer evidence (`transfer_reference`, `transfer_amount`, `transfer_date`) without marking unverified money paid.
   - Unified Billplz webhook and scheduled reconciliation settlement into `PaymentService::recordVerifiedBill()` and added `Payment::scopeNeedsFinanceReview()`.
3. **Sprint C — Booking & Session Exception Workflows:**
   - Added `UpdateTrainingSessionSchedule` with row-level optimistic locking, mandatory `status_note` when active bookings exist, `session.schedule_changed` audit records with `affected_registration_ids`, automatic Finance flagging when sessions with paid bookings are cancelled, and staff `Record follow-up` (`completeFollowUp`).
   - Hardened `BookingService::approve()` to verify session bookability (`Open` and future `starts_at`) under row lock.
   - Added policy-gated corporate employee substitution (`CompanyPortalBookingService::substituteEmployee()`, disabled by default via `TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION=false`).
4. **Sprint D — Completion Review & Certificate Hardening:**
   - Guarded completion approval and lock/reopen actions via `TrainingSession::allowsCompletionReview()`, preserved original completion reviewer attribution during certificate issuance, and added confirmation prompts on individual/batch completion actions.
   - Hardened `MalwareScanService::scanFile()` to fail closed unless an approved scanner binary succeeds (`clean`), added `Certificate::scopeCurrentlyValid()` for date-aware `expires_at` filtering, made `CompanyCertificateAccessService::downloadZip()` fail atomically on missing or hash-mismatched PDFs, and restricted public `company_name` display to company-sponsored registrations.
5. **Sprint E — Notification Outbox & Role-Based Work Queues:**
   - Removed raw feedback tokens from `NotificationOutbox` payloads, updated `retryOutbox()` and `retryFailedNotifications()` to recover stale `pending` rows (`> 10` minutes), surfaced honest transport dispatch vs review counts, and enriched Filament `WorkQueue` with role-scoped schedule follow-ups, pending coordinator approvals, resolution-flagged bookings, and outbox alerts.

---

## C. Security Issues Fixed

- **Cross-company participant profile/status coupling:** Eliminated automatic reuse of global `Participant` records across unrelated companies during employee creation and CSV import (`CompanyEmployeeService`).
- **Unauthorized former-employee reactivation:** Blocked ordinary `Coordinator` accounts from silently reactivating `former` employees via manual re-entry or CSV import.
- **Post-suspension / post-recovery session persistence:** Enforced per-request `accessRevision()` verification and `remember_token` rotation in `AuthenticateCompanyCoordinator`, `CompanyAccountService`, and `CompanyAuthController`.
- **Fail-open malware scan fallback on manual PDF uploads:** Changed `MalwareScanService` from permissive `scanner_unavailable` pass-through to fail-closed rejection whenever no verified scanner binary is configured or returns non-clean status.
- **Self-sponsored employer disclosure on public verification:** Prevented `CertificateVerificationController` and `CertificatePdfService` from falling back to `participant->company` when `registration->company_id` is `null`.
- **Sensitive token persistence in outbox metadata:** Stripped raw `token` values from `feedback_invitation` payloads stored in `notification_outbox`.

---

## D. Business Workflows Improved

- **20-employee corporate booking & payment tracking:** Coordinators now see exact per-seat and cohort fee snapshots (`RM 9,000.00`), seat-hold deadlines, and payment status directly from Upcoming Trainings and `/company/registrations/{reference}/payment`.
- **Finance exception triage:** Finance staff have a dedicated `Needs Review` tab (`Payment::scopeNeedsFinanceReview()`) covering flagged payments, cancelled-session paid bookings, and observed bank-transfer references awaiting official verification.
- **Primary coordinator turnover:** MIROS staff can atomically promote or create a replacement `PrimaryCoordinator` while demoting/suspending a departing primary coordinator in one audited transaction (`Replace departing primary coordinator`).
- **Postponement & cancellation follow-up accountability:** Schedule changes affecting booked participants now appear on the Training Admin `WorkQueue` until staff contact affected bookings and record follow-up completion on `ViewTrainingSession`.
- **Responsive Former Employees management:** Coordinators and primary coordinators can inspect archived roster history, download authorized certificates, and submit audited restorations cleanly across `390px`–`1440px` viewports.

---

## E. Features Still Awaiting MIROS Approval

1. **Corporate Live Online Gateway vs Official Bank-Transfer / LO / Invoice Settlement:** Live payment processing remains disabled (`PAYMENT_LIVE_ENABLED=false`); manual bank-transfer settlement authority and official tax-invoice / receipt formats await MIROS Finance sign-off.
2. **Corporate Seat-Hold Expiry Anchor (`COMPANY_APPROVAL_EXPIRY_FROM`):** Configurable policy awaiting confirmation whether corporate holds expire relative to submission vs staff approval / invoice issuance.
3. **Corporate Employee Substitution Cutoff (`TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION`):** Implemented and tested behind `false` default pending MIROS Training Secretariat sign-off on substitution notice windows (e.g., 48h/72h before `starts_at`).
4. **Certificate Reissue / Correction Versioning (`replaces_certificate_id`):** Kept gated behind MIROS Training + Legal approval on whether corrected certificates retain or supersede `certificate_number`.
5. **Mandatory Staff MFA & SSO Policy:** Company coordinators already support TOTP MFA; mandatory MIROS staff MFA/SSO awaits MIROS IT governance sign-off.

---

## F. Database Changes

- **Zero new schema migrations were required** for Sprints A–E (`0` DDL changes on `company_training`). All operational improvements leverage existing columns (`company_employees.status`, `ended_at`, `removal_reason`, `registrations.resolution_required`, `payments.metadata`, `audit_logs.metadata`, `certificates.expires_at`, `file_sha256`, `malware_scan_status`).
- **Protected Main Database (`company_training` on `127.0.0.1:33060`):** Verified untouched throughout this engagement (`50` tables, `18/18` migrations, `5` companies, `18` users, `25` registrations, `6` certificates, `0` synthetic test rows).
- **Protected Staging Database (`company_training_staging` on `127.0.0.1:33060`):** Verified untouched (`46` tables, `14` migrations); the `4` pending `2026_11_23_*` migrations were rehearsed cleanly on isolated clone `ops_migration_testing` (`staging-rehearsal.log`).

---

## G. Testing

- **PHPUnit Full Suite:** **`587 / 587` passed (`3,927` assertions, `0` failures, `0` errors)** on isolated `company_training_testing` (up from `564` baseline tests / `3,676` assertions), covering all Scenarios `A` through `P`.
- **Multi-Process Concurrency Races:** `approve`, `cancel`, and webhook `replay` passed under real parallel MySQL row locks (`races.log`).
- **Playwright 4-Viewport Browser Verification:** **`40 / 40` surface-viewport checks passed** (`390px`, `768px`, `1024px`, `1440px`) with `HTTP 200`, `0` console errors, `0` page errors, and `0px` horizontal overflow (`verify_operational_improvements.mjs`).
- **Code Style & Frontend Build:** `vendor/bin/pint --format agent` passed cleanly; `npm run build` compiled production Vite bundles cleanly (`public/build/manifest.json`).

### Visual Before / After Evidence (`docs/real-world-operational-improvements/screenshots/`)

| Workflow Surface | Before Screenshot | After Screenshot(s) |
| :--- | :--- | :--- |
| Company Upcoming Bookings & Payment Entry (`1440px` / `390px`) | `before-company-payments-1440.png`, `before-company-payments-390.png` | `after-company-payments-1440.png`, `after-company-payments-390.png`, `after-payment-request-1440.png`, `after-payment-request-390.png` |
| Employee Removal Dialog & Former Employees (`390px` / `1440px`) | `before-employee-removal-390.png` | `after-employee-removal-390.png`, `after-former-employees-1440.png` |
| MIROS Admin Completions & Enriched `WorkQueue` (`1440px`) | `before-completion-1440.png` | `after-completion-1440.png`, `after-admin-workqueue-1440.png` |

---

## H. Production Status (Explicit Classification)

| Module / Capability | Explicit Status Label | Notes |
| :--- | :--- | :--- |
| Public Catalogue, Individual Registration & Hashed Tracking | **Ready for production only after configuration** | Requires production HTTPS VM, supervised queue/scheduler, and approved MIROS SMTP (`MAIL_MAILER=smtp`). |
| Company Self-Registration, Verification, RBAC, MFA & Coordinator Succession | **Ready for staging deployment** | Active on `company_training`; ready for UAT once `company_training_staging` applies the 4 rehearsed November migrations. |
| Employee Roster Privacy, Former-Employee Archiving & Audited Restoration | **Ready for internal MIROS testing** | Cross-company isolation and primary/staff restore controls verified end-to-end. |
| Corporate Group Pricing (`RM 9,000` cohort snapshot) & Finance Review Queue | **Ready for internal MIROS testing** | Safe payment status/request page and Finance flagging active; live settlement awaits Finance policy. |
| Corporate Stripe TEST Checkout (`COMPANY_STRIPE_TEST_CHECKOUT`) | **Implemented in development only** | Disabled by default (`false`); hard-blocked whenever `PAYMENT_LIVE_ENABLED=true` or `APP_ENV=production`. |
| Session Schedule Change Locks, Cancellation Flagging & Follow-Up Queue | **Ready for internal MIROS testing** | Optimistic concurrency, `WorkQueue` alerts, and `Record follow-up` verified. |
| Completion Review (`ManageTrainingCompletions`) & System PDF Certificates | **Ready for production only after configuration** | Requires production persistent private storage backup and SMTP for participant `/my-certificates` magic links. |
| Manual PDF Certificate Upload (`SafePdf` + `MalwareScanService`) | **Ready for production only after configuration** | Fails closed safely until ClamAV (`clamdscan`) is installed and set in `MALWARE_SCANNER_BINARY`. |
| Corporate Employee Substitution (`TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION`) | **Awaiting MIROS policy approval** | Implemented and tested behind `false` default pending MIROS cutoff rules. |
| Certificate Correction / Reissue Versioning & Official Tax Invoices / LO | **Intentionally deferred** | Deferred per governance boundary until MIROS Finance/Legal/Secretariat approve official rules. |

---

## I. Remaining Blockers (Ranked)

1. **[Critical — Production Infrastructure & SMTP]** Deploy onto a hardened Linux server (Nginx + PHP-FPM 8.5 + HTTPS + supervised `systemd` queue worker & 1-minute scheduler) and configure approved MIROS SMTP credentials (`MAIL_MAILER=smtp`).
2. **[High — MIROS Finance Settlement & Payment Instructions]** Obtain MIROS Finance approval on corporate settlement channels (official bank-transfer verification workflow vs live FPX/Stripe gateway), receipt/invoice templates, and seat-hold expiry timing.
3. **[High — Staging Migration Cutover & ClamAV Daemon]** Run the 4 rehearsed `2026_11_23_*` migrations on `company_training_staging` under approved change control, and install `clamav-daemon` (`MALWARE_SCANNER_BINARY`) if manual PDF certificate uploads will be enabled.
4. **[Medium — Operational Policy Sign-Offs]** Confirm MIROS Training Secretariat policy on employee substitution cutoffs (`TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION`) and certificate correction/reissue numbering.
5. **[Low — Framework Patch Update]** Schedule a controlled Composer patch update from `laravel/framework` `13.39.0` to `>= 13.40.0` (`CVE-2026-128083`, unused `Concurrency` component).

---

## J. Recommended Next Action

Conduct a structured **MIROS Secretariat + Finance internal UAT walkthrough** on staging (after applying the 4 rehearsed `2026_11_23_*` migrations to `company_training_staging` and configuring staging SMTP + ClamAV), using [10-MIROS-POLICY-DECISIONS-REQUIRED.md](./10-MIROS-POLICY-DECISIONS-REQUIRED.md) to sign off corporate bank-transfer settlement authority, hold expiry timing, and employee substitution cutoff rules before production cutover.

---

## Appendix — Changed & Added File Manifest

- **Actions (`1` added):** `app/Actions/UpdateTrainingSessionSchedule.php`
- **Filament Admin (`11` updated):** `app/Filament/Pages/ManageTrainingCompletions.php`, `app/Filament/Resources/Companies/RelationManagers/{CoordinatorsRelationManager,EmployeesRelationManager}.php`, `app/Filament/Resources/Participants/ParticipantResource.php`, `app/Filament/Resources/Payments/{PaymentResource.php,Pages/ListPayments.php}`, `app/Filament/Resources/Trainings/RelationManagers/SessionsRelationManager.php`, `app/Filament/Resources/TrainingSessions/{TrainingSessionResource.php,Pages/EditTrainingSession.php,Pages/ViewTrainingSession.php}`, `app/Filament/Widgets/WorkQueue.php`
- **Controllers & Middleware (`8` updated):** `app/Http/Controllers/CertificateVerificationController.php`, `app/Http/Controllers/CompanyPortal/{CompanyAccountController,CompanyAuthController,CompanyCertificateController,CompanyDashboardController,CompanyEmployeeController,CompanyTrainingController}.php`, `app/Http/Middleware/AuthenticateCompanyCoordinator.php`
- **Models (`6` updated):** `app/Models/{AuditLog,Certificate,CompanyCoordinator,CompanyEmployee,Payment,TrainingSession}.php`
- **Services (`12` updated):** `app/Services/{BookingService,CertificateEligibilityService,CertificatePdfService,CompanyAccountService,CompanyCertificateAccessService,CompanyEmployeeService,CompanyPortalBookingService,MalwareScanService,NotificationService}.php`, `app/Services/Payment/{PaymentReconciliationService,PaymentService,PaymentWebhookService}.php`
- **Configuration & Routes (`3` updated):** `config/payment.php`, `config/training.php`, `routes/web.php`
- **Blade Views (`10` updated/added):** `resources/views/company/employees/{edit,former,index,show}.blade.php`, `resources/views/company/trainings/{history,payment,register,upcoming}.blade.php`, `resources/views/filament/pages/manage-completions.blade.php`, `resources/views/filament/widgets/work-queue.blade.php`
- **Tests (`9` updated/added):** `tests/Feature/{AdminScheduleRedesignTest,AdminStabilityTest,CompanyPortalTest,ManualCertificateUploadTest,PaymentSecurityAndWorkflowTest,PhaseEightAuditTest,PostAuditCompletionLifecycleTest,Stage2cNotificationDeliveryTest,StripePaymentIntegrationTest}.php`
- **Documentation (`12` added):** `docs/real-world-operational-improvements/01-CURRENT-STATE-AND-GAP-ANALYSIS.md` through `12-FINAL-IMPLEMENTATION-REPORT.md` + `screenshots/`
