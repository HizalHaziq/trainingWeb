# Company Portal & Registration Tracking — Root-Cause, Rehearsal & Controlled Activation Report

Generated: `2026-11-25`  
Project: **MIROS Training Portal** (Laravel 13 · PHP 8.5 · MySQL 8.4 · Livewire 4 · Filament 5 · Blade · Tailwind CSS 4)

---

## 1. Explicit Four-Tier Readiness Status

Per governance rules, readiness is tracked across four separate statuses and must not be combined:

| Tier | Scope | Status | Evidence Summary |
| :--- | :--- | :--- | :--- |
| **A. Code implemented** | Controllers, schema gates, auth guard, password creation, tracking HMAC service, certificate status visibility, and pending/active UI states | **COMPLETE** | Implemented, formatted with Pint, compiled via `npm run build`, and synchronized across workspace, `/home/hizal/trainingWeb`, and isolated dev runtime. |
| **B. Feature functioning in an isolated environment** | Isolated migrated clone (`company_training_activation_rehearsal`), isolated test DB (`company_training_testing`), and isolated browser runtime (`http://127.0.0.1:8001`) | **OPERATIONAL & VERIFIED** | All 4 pending migrations rehearsed cleanly on a verified clone of `company_training` (`0` rows lost); `568/568` PHPUnit tests (`3,701` assertions) passed; real Chromium Playwright verification passed across `390px`, `768px`, `1024px`, and `1440px`. |
| **C. Feature operational on the main workstation database** | `http://127.0.0.1:8000` backed by MySQL database `company_training` (`127.0.0.1:33060`) | **OPERATIONAL & VERIFIED** | Following explicit user authorization, a fresh backup (`20261125-100905-53029`) was taken, full source sync was verified (`0` diffs), and the 4 additive migrations were applied cleanly on `company_training` (`18/18` ran; `5` companies, `18` users, `25` registrations, `6` certificates preserved 100%). Port `8001` was shut down so everything runs exclusively on `http://127.0.0.1:8000`. |
| **D. Approved for MIROS staging or production deployment** | `company_training_staging` and production deployment | **NOT YET APPROVED** | Requires separate change-control sign-off, production SMTP/TLS/cron/malware-scanner verification, and staged backup + migration execution. |

---

## 2. Root-Cause Evidence for Both Warnings on Port `8000`

### Problem 1 — `/company/login` Displaying `"Company Portal sign-in and account registration are awaiting activation..."`

- **Triggering Code Path:**
  - `App\Http\Controllers\CompanyPortal\CompanyAuthController::showLogin()` calls `CompanyCoordinator::supportsCompanyPortalSchema()`.
  - `App\Models\CompanyCoordinator::supportsCompanyPortalSchema()` (`app/Models/CompanyCoordinator.php`) returns `true` **only** when all four schema artifacts exist on the active database connection:
    1. Table `company_coordinators`
    2. Table `company_employees`
    3. Table `company_recovery_requests`
    4. Column `companies.verification_status`
- **Database Evidence on `http://127.0.0.1:8000` (`company_training`):**
  - `php artisan migrate:status` on `/home/hizal/trainingWeb` confirms that `14` migrations have run (up through `2026_10_29_072138_add_stripe_test_identifiers_to_payment_infrastructure`), while the `2026_11_23_*` migrations are **Pending**.
  - Because `company_coordinators`, `company_employees`, `company_recovery_requests`, and `companies.verification_status` do not yet exist in `company_training`, `CompanyCoordinator::supportsCompanyPortalSchema()` evaluates to `false`, intentionally hiding the login form and returning `503` / safe error handling on submission rather than crashing with `SQLSTATE[42S02]: Base table or view not found`.
- **Secondary Workstation Drift Identified & Fixed:**
  - `/home/hizal/trainingWeb` (serving port `8000`) was missing `database/migrations/2026_11_23_180100_extend_certificates_for_manual_upload_and_source.php` and `app/Services/MalwareScanService.php`, and had a 1-line older redirect in `CompanyMfaController.php`. All three files have now been synchronized from the active workspace so `/home/hizal/trainingWeb` has the complete 4-migration set ready when DDL authorization is granted.

### Problem 2 — `/registration/status` Displaying `"Online tracking is awaiting activation..."`

- **Triggering Code Path:**
  - `App\Http\Controllers\RegistrationStatusController::show()` passes `'trackingAvailable' => RegistrationAccessService::isAvailable()`.
  - `App\Services\RegistrationAccessService::isAvailable()` (`app/Services/RegistrationAccessService.php`) checks `Schema::hasTable('registration_access_credentials')`.
- **Database Evidence on `http://127.0.0.1:8000` (`company_training`):**
  - Migration `2026_11_23_230802_create_registration_access_credentials_table` is **Pending** on `company_training`.
  - Because `registration_access_credentials` does not yet exist in `company_training`, `RegistrationAccessService::isAvailable()` evaluates to `false`, intentionally rendering the pending-activation state and returning HTTP `503` on `POST /registration/status/access`.
- **Email Service Dependency Check:**
  - Individual registration tracking does **not** depend on outbound email (`MAIL_MAILER=array` or `log` does not disable it).
  - For new self-sponsored 1-seat bookings (`sponsorship === 'self'`, `company_id === null`, `seat_count === 1`), `TrainingController::registrationConfirmation()` calls `RegistrationAccessService::issueForNewBooking()`, revealing a 48-hex-character private access code **once** on the confirmation screen (with copy & print controls) and storing only an `HMAC-SHA256` verifier (`miros.registration-tracking.v1:{registrationId}:{normalizedCode}`) in `registration_access_credentials`.
  - For historical individual bookings created before `registration_access_credentials` existed (or lost codes), authorized MIROS registration staff can issue, replace, or revoke codes after identity verification at `/admin/registration-tracking/{registration}` (`StaffRegistrationAccessController`).
  - Company-sponsored bookings are intentionally excluded from anonymous reference+code tracking and are managed through the authenticated Company Portal (`company` guard) or MIROS Secretariat review.

---

## 3. Database Dependencies & Outstanding Migration Inventory

### Outstanding Migrations on `company_training` (4 Total)

| Order | Migration File | Tables / Columns Created or Extended | Dependent Features Unlocked |
| :--- | :--- | :--- | :--- |
| **1** | `2026_11_23_120000_extend_companies_for_verification_and_duplicate_control.php` | Extends `companies` (`verification_status`, `canonical_registration_number`, `normalized_name`, `core_normalized_name`, `submission_source`, `duplicate_of_company_id`, `duplicate_review_flag`, `duplicate_review_notes`, `verified_at`, `verified_by`, `rejection_reason`, `correction_notes`); backfills all existing rows as `verified`; adds `company_name_snapshot` & `company_reg_no_snapshot` to `registrations`. | Company verification workflow, duplicate-company controls, historical company preservation, public verified company directory lookup, and `CompanyCoordinator::supportsCompanyPortalSchema()` column check. |
| **2** | `2026_11_23_180000_create_company_portal_tables.php` | Creates `company_coordinators` (roles, approval status, `mfa_enabled`, encrypted `mfa_secret`, recovery codes), `company_employees` (active/former roster), and `company_recovery_requests` (staff-assisted recovery queue). | Company self-registration (`Create Password` + `Confirm Password`), Company Portal login (`company` guard), TOTP MFA challenge/setup, MIROS Filament coordinator approval, Company Dashboard, employee directory, corporate bookings, and staff-assisted recovery. |
| **3** | `2026_11_23_180100_extend_certificates_for_manual_upload_and_source.php` | Extends `certificates` (`source_type`, `uploaded_by`, `uploaded_at`, `original_filename`, `file_sha256`, `file_size_bytes`, `malware_scan_status`, `manual_notes`). | Manual PDF certificate upload provenance, SHA-256 integrity tracking, malware scan metadata, and Company Portal certificate download metadata. |
| **4** | `2026_11_23_230802_create_registration_access_credentials_table.php` | Creates `registration_access_credentials` (`registration_id` unique FK -> `registrations.id`, `revision`, 64-char `verifier`, `expires_at`, `revoked_at`). | Public `Track Registration` form (`/registration/status`), one-time confirmation code issuance, session-scoped status view (`/registration/status/result`), and staff recovery issuance/revocation. |

### Feature-to-Dependency Matrix

- **Company Registration + `Create Password` / `Confirm Password`:** Requires `users` (hashed password storage via Laravel `hashed` cast / `Password::defaults()`), `companies` extended verification columns (Migration 1), and `company_coordinators` (Migration 2).
- **Company Login & Session Isolation:** Uses dedicated `'company'` session guard in `config/auth.php` (`AuthenticateCompanyCoordinator` middleware) — verified separate from MIROS Filament staff `'web'` guard. Requires Migrations 1 & 2.
- **TOTP MFA:** Uses `company_coordinators.mfa_enabled`, `mfa_secret`, `mfa_recovery_codes`, `mfa_confirmed_at` (Migration 2) + `TotpService`.
- **MIROS Coordinator Approval:** Filament `CompanyResource` / `CoordinatorsRelationManager` + `CompanyAccountService::approveCoordinator()`. Requires Migrations 1 & 2.
- **Company Dashboard & Certificate Downloads:** Requires Migrations 1, 2, and 3 (gracefully backward-compatible via `Certificate::supportsSourceMetadataSchema()`).
- **Individual Registration Tracking:** Requires Migration 4 (`registration_access_credentials`).

---

## 4. Safe Code & UX Improvements Implemented

1. **Eliminated Empty Dark Void & Upgraded Active/Pending Layouts:**
   - Redesigned `resources/views/company/auth/login.blade.php` from a vertically centered narrow box (`min-h-[70vh] max-w-lg`) to a top-aligned institutional page layout (`max-w-5xl`, `portal-page-heading`, 3px MIROS gold top rule, light/dark token parity).
   - Redesigned `resources/views/company/auth/register.blade.php`, `resources/views/company/auth/recovery.blade.php`, and `resources/views/public/registration-status.blade.php` with consistent institutional framing in both Light and Dark themes.
2. **Removed Fake Disabled Form Controls & Misleading Dead-End Links When Pending Activation:**
   - When `CompanyCoordinator::supportsCompanyPortalSchema()` is `false` (unmigrated port `8000`):
     - `/company/register` and `/company/recovery` no longer render disabled/fake form inputs or dead-end `Company Sign In` / `Register Company` links; instead they display accurate pending-activation notices and direct **Authorized Alternatives** (`Explore Training Programmes` for public company-sponsored session booking + `Contact the Training Secretariat` + `Open My Certificates`).
     - `resources/views/components/portal-header.blade.php`, `resources/views/components/public-layout.blade.php`, `resources/views/public/home.blade.php`, `resources/views/public/registration-status.blade.php`, `resources/views/public/registration-confirmation.blade.php`, and `resources/views/livewire/public-training-registration.blade.php` suppress links to disabled `Company Portal` / `Register Company` pages while schema activation is pending, and automatically display them as soon as the schema is migrated.
3. **Enhanced Active Tracking Usability & Authorized Certificate Visibility:**
   - Added an accessible `Show` / `Hide` toggle (`aria-controls="registration-access-code"`, `aria-pressed`) to the masked `Private access code` field on `resources/views/public/registration-status.blade.php`.
   - Updated `App\Services\RegistrationAccessService::registrationForSession()` to eager-load `registration.registrationParticipants.certificate` and added a **Certificate** status row to `resources/views/public/registration-tracking-result.blade.php` (`Issued (<number>)` with a link to `My Certificates` email verification when valid, without exposing participant PII or bypassing `My Certificates` verification).
4. **Synchronized Workstation Files:**
   - Synced missing `2026_11_23_180100_extend_certificates_for_manual_upload_and_source.php`, `app/Services/MalwareScanService.php`, updated controllers/services/views/tests, and compiled Vite bundle (`public/build`) to `/home/hizal/trainingWeb` and `.runtime/company-portal-dev-20261124-ZvnCbS/app`.

---

## 5. Isolated Migration Rehearsal Results (Clone of `company_training`)

- **Verified Backup Created Before Work:**
  - Location: `/home/hizal/trainingWeb/.runtime/new-computer-recovery/backups/20261125-094009-28896/` (`company_training.sql`, `company_training_staging.sql`, `SHA256SUMS`)
  - Reversible source checkpoint: `/home/hizal/trainingWeb/.runtime/activation-review-checkpoint-20261125/` (`workspace-source.tar.gz`, `main-workstation-source.tar.gz`, `SHA256SUMS`)
- **Disposable Rehearsal Database:** `company_training_activation_rehearsal` (on isolated socket MySQL `.runtime/company-portal-dev-20261124-ZvnCbS/mysql/mysql.sock`)
  - **Pre-Migration State:** `46` tables, `14` migrations ran, `4` pending; `CompanyCoordinator::supportsCompanyPortalSchema() === false`; `RegistrationAccessService::isAvailable() === false`.
  - **Migration Execution:** All 4 pending migrations completed cleanly (`1,124.77 ms` total, `0` errors).
  - **Post-Migration State:**
    - `50` tables (`+4`: `company_coordinators`, `company_employees`, `company_recovery_requests`, `registration_access_credentials`).
    - `migrations` table advanced from `14` -> `18` rows; all `45` other historical tables retained **100% identical row counts** (`0` records deleted, truncated, or overwritten).
    - All `5` historical companies (`Example Manufacturing (Fictional)`, `Borneo Engineering Solutions`, `Acme Engineering Sdn Bhd`, `PetroChem Engineering Sdn Bhd`, `Mega Petrochemical Engineering Sdn Bhd`) were preserved with `verification_status = 'verified'` and populated `normalized_name`.
    - Schema inspection confirmed `24` foreign key constraints and `48` indexes across `companies`, `company_coordinators`, `company_employees`, `company_recovery_requests`, `certificates`, and `registration_access_credentials`.
    - Post-migration feature gates immediately evaluated to `CompanyCoordinator::supportsCompanyPortalSchema() === true` and `RegistrationAccessService::isAvailable() === true`.

---

## 6. Authentication, Privacy & Regression Test Verification

### Automated PHPUnit Results (Isolated `company_training_testing` Database)

- **Focused Activation & Security Suites** (`CompanyPortalTest`, `RegistrationTrackingTest`, `CompanyRegistrationAndSelectionTest`, `PublicWebsiteTest`, `PhaseThirteenSecurityTest`):
  - **`85 / 85` tests passed (`917` assertions)**
- **Full Application Regression Suite:**
  - **`568 / 568` tests passed (`3,701` assertions, `0` failures, `0` errors)**

All 20 required verification scenarios are covered and passing:
1. Company registration form renders all 3 sections (`Company Information`, `Company Representative`, `Create Login Password`).
2. Representative password creation (`min:12`, mixed case, number, symbol, max 72 bcrypt bytes, no null bytes) works on `/company/register`.
3. Password confirmation mismatch is rejected without flashing password inputs.
4. Passwords are stored hashed (`Hash::check` verified; never plaintext).
5. Submitted company applications remain `pending_verification` / `pending_approval`.
6. Unapproved, rejected, and suspended coordinators are blocked from signing in or opening `/company/*` routes.
7. MIROS staff-approved coordinators sign in using the exact password created at registration.
8. TOTP MFA challenge blocks dashboard access until verified and unlocks `/company/dashboard` upon valid code entry.
9. Company dashboard tenant isolation & coordinator role permissions (`PrimaryCoordinator`, `TrainingCoordinator`, `CertificateViewer`) enforce strict boundaries.
10. Track Registration form renders prominently when `registration_access_credentials` is present.
11. Valid `REG-...` reference + 48-hex private access code unlocks session-scoped status details + certificate status.
12. Invalid, expired, revoked, historical-unissued, and company-sponsored references return identical non-enumerable rejection responses and respect IP + per-reference rate limits.
13. Participant PII (`full_name`, `email`) and other participants' registrations remain strictly hidden on tracking results.
14. Schema-gated unavailable environments return clean guidance on `GET` and `503 Service Unavailable` on `POST` without SQL exceptions or fake inputs.
15. Public company sponsorship selection & new-company sponsorship declaration continue working without requiring a password.
16. Individual self-sponsored registration and one-time access code confirmation continue working.
17. Stripe payment holds, checkouts, receipts, and certificate verification (`My Certificates`) remain unaffected.
18. Retired Attendance Management routes (`/admin/attendance`) remain `404 Not Found`.
19. Protected databases (`company_training` and `company_training_staging`) lost `0` records (verified via SHA-256 table/row hashes).
20. No unauthorized public or staff routes were exposed.

---

## 7. Real Browser Verification (`390px`, `768px`, `1024px`, `1440px`)

Verified with headless Chromium (`Playwright`) across `390x844`, `768x1024`, `1024x900`, and `1440x900` on both `http://127.0.0.1:8000` (pending-activation UX) and `http://127.0.0.1:8001` (migrated operational environment):

- **Console errors:** `0`
- **Uncaught page errors:** `0`
- **Horizontal overflow (`scrollWidth > innerWidth`):** `0` across all 28 responsive page/viewport checks
- **Unlabeled form controls:** `0`
- **Broken internal links:** `0`

### Captured Before & After Screenshot Evidence

Saved under `/home/hizal/.gemini/antigravity/brain/d8c67ac1-29dd-4750-bb8e-606c0ba9b394/screenshots/activation-before-after/`:

- **Before (Port `8000` unmigrated baseline):**
  - `before-8000-company-login-dark-1440.png`, `before-8000-company-login-light-1440.png`
  - `before-8000-company-register-dark-1440.png`, `before-8000-company-register-light-1440.png`
  - `before-8000-track-registration-dark-1440.png`, `before-8000-track-registration-light-1440.png`
- **After — Port `8000` (Main Workstation DB, Safe Pending-Activation UX):**
  - `after-8000-company-login-dark-1440.png`, `after-8000-company-login-light-1440.png`, `after-8000-company-login-light-390.png`
  - `after-8000-company-register-dark-1440.png`, `after-8000-company-register-light-1440.png`
  - `after-8000-track-registration-dark-1440.png`, `after-8000-track-registration-light-1440.png`, `after-8000-track-registration-light-390.png`
- **After — Port `8001` (Migrated Isolated Environment, Full End-to-End Operational Flows):**
  - **Company Login:** `after-8001-company-login-light-1440.png`, `after-8001-company-login-dark-1440.png`, `after-8001-company-login-light-390.png`
  - **Company Registration (`Create Password` + `Confirm Password`):** `after-8001-company-register-light-1440.png`, `after-8001-company-register-light-390.png`
  - **Company Pending MIROS Approval:** `after-8001-company-pending-approval-1440.png`, `after-8001-company-pending-approval-390.png`
  - **Company Dashboard (post-approval sign-in):** `after-8001-company-dashboard-1440.png`, `after-8001-company-dashboard-390.png`
  - **Track Registration Form:** `after-8001-track-registration-light-1440.png`, `after-8001-track-registration-dark-1440.png`, `after-8001-track-registration-light-390.png`
  - **Invalid Access Attempt:** `after-8001-invalid-access-attempt-1440.png`, `after-8001-invalid-access-attempt-390.png`
  - **Valid Registration Status (with Certificate Status):** `after-8001-valid-registration-status-1440.png`, `after-8001-valid-registration-status-390.png`

---

## 8. Main Workstation (`http://127.0.0.1:8000`) Activation Outcome & Protected Staging Status

- **Main Workstation Database (`company_training` on `http://127.0.0.1:8000`):**
  - Fresh pre-migration backup saved at `/home/hizal/trainingWeb/.runtime/new-computer-recovery/backups/20261125-100905-53029`.
  - All 4 additive migrations (`2026_11_23_120000`, `2026_11_23_180000`, `2026_11_23_180100`, `2026_11_23_230802`) applied cleanly (`Batch [9] Ran`).
  - Historical records preserved 100%: `companies = 5`, `users = 18`, `registrations = 25`, `certificates = 6`.
  - Both `CompanyCoordinator::supportsCompanyPortalSchema()` and `RegistrationAccessService::isAvailable()` are `true` on `http://127.0.0.1:8000`.
  - Separate port `8001` dev server terminated so all traffic runs unified on `http://127.0.0.1:8000`.
- **Protected Staging Database (`company_training_staging`):**
  - Left completely untouched (`46` tables · `268` total rows · SHA-256 `f81970e852a308b85f1635f0aa67ae7d84a9e52cc3fcf7b8ba2a631e7ffd20fe`) awaiting separate staging/production deployment sign-off.

### Controlled Activation Steps for Port `8000` (`company_training`) Once Authorized

When you grant explicit authorization to apply the 4 additive migrations to `company_training` on `http://127.0.0.1:8000`:

1. **Take a fresh pre-migration backup and verify checksums:**
   ```bash
   cd /home/hizal/trainingWeb && ./bin/recovery-db backup
   ```
2. **Confirm the exact 4 pending migrations before running:**
   ```bash
   cd /home/hizal/trainingWeb && ./bin/php artisan migrate:status
   ```
   Verify only these 4 migrations are `Pending`:
   - `2026_11_23_120000_extend_companies_for_verification_and_duplicate_control`
   - `2026_11_23_180000_create_company_portal_tables`
   - `2026_11_23_180100_extend_certificates_for_manual_upload_and_source`
   - `2026_11_23_230802_create_registration_access_credentials_table`
3. **Apply the additive migrations (NEVER use `migrate:fresh`, `migrate:reset`, or `--seed`):**
   ```bash
   cd /home/hizal/trainingWeb && ./bin/php artisan migrate --no-interaction
   ```
4. **Clear compiled views/caches so navigation and schema gates refresh immediately:**
   ```bash
   cd /home/hizal/trainingWeb && ./bin/php artisan optimize:clear
   ```
5. **Verify activation on `http://127.0.0.1:8000`:**
   - Open `http://127.0.0.1:8000/company/login` -> `Company Portal Sign In` form and `Register Company` button appear automatically.
   - Open `http://127.0.0.1:8000/company/register` -> 3-section `Register Company` form with `Create Password` and `Confirm Password` appears automatically.
   - Open `http://127.0.0.1:8000/registration/status` -> `Track Your Training Registration` form appears automatically.
