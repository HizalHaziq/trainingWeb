# Phase 5 — Company Training Operations & Reporting
**Company Training Registration & Management System**  
**PHP 8.5.12 (8.3+ compatible) | Laravel 13 | MySQL 8.4 (Podman port 33060) | Livewire 4 | Tailwind CSS v4 | Filament 5 | Hallmark v2.0.0**  
**Execution Environment:** Local development only (`http://127.0.0.1:8000`)  
**Date:** 28 October 2026 (Asia/Kuala_Lumpur)

---

## 1. Executive Summary

Phase 5 introduces enterprise-grade daily operations, participant directory governance, attendance & QR check-in workflows, analytical reporting, and centralized website customization to the Company Training Registration & Management System.

All features strictly reuse existing domain models and service architectures (`BookingService`, `NotificationService`, `AttendanceService`, `ReportService`). All 162 previous Phase 1–4 tests and 26 new Phase 5 tests pass without regressions (188 tests total, 1,155 assertions). Pre-migration MySQL backups and development fixtures (`REG-LOCAL-FIXTURE-001`, `PAY-LOCAL-FIXTURE-001`) have been preserved intact.

---

## 2. Implemented Features

### 1. Operations Overview Dashboard (`/admin`)
- **Capacity & Programme Utilization:** Real-time visibility into published programmes, scheduled sessions, completed sessions, and aggregate available vs reserved seats.
- **Registration Pipeline:** Counts for active registrations, corporate registrations awaiting review, self-sponsored awaiting payment, and confirmed participants.
- **Attendance Progress:** Aggregate attendance statistics (Present, Absent, Excused, and percentage completion across active sessions).
- **Financial Status Transparency:** Explicit separation of pending payments from simulated settlements in local staging, clearly noting that genuine commercial revenue is disabled until Phase 6.
- **Quick Operations Navigation:** Hallmark-styled direct operational shortcuts to Registrations, Programmes, Attendance, Participants, Companies, and Reports.

### 2. Complete Attendance Management (`/admin/attendance`)
- **Session-Based Attendance Roster:** Staff can select any scheduled or completed session to view confirmed participants.
- **State Machine:** Supports `Present`, `Absent`, `Excused`, and `Partial`.
- **Duplicate Prevention:** Enforces database-level uniqueness per participant and session.
- **Audit Logging & Correction Tracking:** Corrections require an audit note and record an immutable transition in `attendance_histories`.
- **Roster Locking & Override Safeguards:** Sessions can be locked to prevent unauthorized modifications; post-lock adjustments strictly require an authorized override reason.
- **Printable Attendance List:** Generates clean, printer-friendly rosters at `/admin/attendance/print/{session}` with corporate headers, masked NRIC numbers, and instructor sign-off lines.
- **CSV Export:** Streamed attendance roster exports with timestamp and user audit logging.

### 3. Cryptographically Secure QR Attendance Check-in
- **Session-Bound Tokens:** 64-character cryptographically random tokens bound to specific session and participant combinations.
- **Opaque Payloads:** Full NRIC numbers and personal details are excluded from QR tokens to protect data privacy.
- **Replay & Forgery Prevention:** Scanned tokens are marked as used; double-scanning triggers an instant notice ("Participant already checked in at HH:MM").
- **Camera Scanner with Permission Fallback:** HTML5 live video scanner with graceful handling of denied camera permissions or missing camera hardware.
- **Manual Code Entry:** Immediate text input fallback for fast keyboard check-in.

### 4. Participant Directory (`/admin/participants`)
- **Directory Governance:** Staff-accessible directory listing full names, contact info, job titles, and sponsoring companies.
- **Personal Data Protection:** Identification numbers (NRIC/Passport) are masked by default (e.g., `**********-1234`).
- **Duplicate Detection:** Automatic badge and filter flagging participants sharing identical email addresses or identification numbers.
- **Audit Logging for Data Changes:** Modifying participant records requires a stated reason logged in `audit_logs`.
- **Rosters & Histories:** Dedicated relation managers displaying enrollment history and attendance records.
- **Permitted Data Export:** Streamed CSV export with staff audit tracking.

### 5. Corporate Client Governance (`/admin/companies`)
- **Sponsorship Records:** Displays SSM registration numbers, contact persons, billing contacts, and sponsored participant counts.
- **Pending Approvals Filter:** Dedicated badge and filter identifying corporate registrations requiring administrative approval.
- **Sensitive Billing Controls:** Billing addresses and invoices are restricted to authorized administrative/finance staff.

### 6. Analytical Reporting & Exports (`/admin/reports`)
- Dedicated reporting dashboard supporting 9 operational reports:
  1. **Registration summary:** Date range filtering with participant seat counts and fees.
  2. **Programme popularity:** Course rankings by confirmed enrollments and generated fees.
  3. **Registration count by session:** Breakdown of confirmed, pending, and available seats.
  4. **Participant attendance:** Session check-in progress, methods, and recorders.
  5. **Company-sponsored registrations:** Corporate volume, pending reviews, and billings.
  6. **Cancellations and rejections:** Breakdown of dropped bookings and staff rejection reasons.
  7. **Training capacity utilization:** Visual percentage meters of seat occupancy.
  8. **Pending-payment summary:** Tracking unsettled applications.
  9. **Training completion summary:** Post-session attendance rates and roster lock statuses.
- **Export & Print Capabilities:** CSV streaming for all reports and print-optimized layout.

### 7. Centralized Company Website Settings (`/admin/website-settings`)
- Staff can customize company name, logo, contact email, phone, office address, social links, footer text, registration guidelines, and contact page text.
- Changes persist to `site_settings` and update the public website via `PublicLayoutComposer`.

### 8. Operational Reliability & Notification Retries
- **Command:** `php artisan notifications:retry {--limit=50} {--max-attempts=3}`
- **Scheduler:** Configured in `routes/console.php` to run every 5 minutes without overlapping.
- **Outbox Resilience:** Automatically redelivers failed notifications and updates attempt counts.

---

## 3. Database Schema Migrations

Migration: `2026_10_28_123722_create_phase_five_operations_and_attendance_tables.php`

1. **`attendance_records` (Extended):**
   - Added `training_session_id` (foreign key to `training_sessions`, cascade).
   - Changed `status` to varchar(32) supporting `present`, `absent`, `excused`, `partial`.
   - Added `check_in_method` (varchar 32, default `'manual'`).
   - Added `checked_in_at` (timestamp, nullable).
   - Added `notes` (text, nullable).
   - Added `is_locked` (boolean, default false).
   - Added `override_reason` (text, nullable).
2. **`attendance_histories` (Created):**
   - `id`, `attendance_record_id`, `from_status`, `to_status`, `reason`, `changed_by_user_id`, `created_at`.
3. **`participant_checkin_tokens` (Created):**
   - `id`, `registration_participant_id`, `training_session_id`, `token` (char 64, unique), `expires_at`, `used_at`, `used_by_user_id`, `timestamps`.
4. **`training_sessions` (Extended):**
   - Added `attendance_locked_at` (timestamp, nullable).
   - Added `attendance_locked_by` (foreign key to `users`, nullable).

---

## 4. Administrator Routes

| Method | URI | Route Name | Purpose |
| :--- | :--- | :--- | :--- |
| `GET` | `/admin` | `filament.admin.pages.dashboard` | Operations overview dashboard |
| `GET` | `/admin/attendance` | `filament.admin.pages.attendance` | Attendance management & QR check-in |
| `GET` | `/admin/attendance/print/{session}` | `admin.attendance.print` | Official printable attendance roster |
| `GET` | `/admin/participants` | `filament.admin.resources.participants.index` | Staff participant directory |
| `GET` | `/admin/participants/{record}` | `filament.admin.resources.participants.view` | Detailed participant profile |
| `GET` | `/admin/participants/{record}/edit` | `filament.admin.resources.participants.edit` | Participant record corrections (audit-logged) |
| `GET` | `/admin/reports` | `filament.admin.pages.reports` | Operational analytics & CSV exports |
| `GET` | `/admin/website-settings` | `filament.admin.pages.website-settings` | Company branding & public site settings |
| `GET` | `/admin/registrations` | `filament.admin.resources.registrations.index` | Enhanced registration queue |
| `GET` | `/admin/companies` | `filament.admin.resources.companies.index` | Corporate client management |

---

## 5. Automated Test Results

- **Baseline before Phase 5:** 162 passed, 1,046 assertions.
- **Current Total:** **188 passed, 1,155 assertions, 0 failures, 0 errors** (executed in 20.05 seconds).

```text
Tests:    188 passed (1155 assertions)
Duration: 20.05s
```

| Suite | Tests | Assertions | Result |
| :--- | :---: | :---: | :---: |
| [`AttendanceAndCheckinTest`](file:///home/hizal/Applications/trainingWeb/tests/Feature/AttendanceAndCheckinTest.php) | 11 | 35 | **Passed** |
| [`ParticipantDirectoryTest`](file:///home/hizal/Applications/trainingWeb/tests/Feature/ParticipantDirectoryTest.php) | 6 | 21 | **Passed** |
| [`OperationalReportingAndSettingsTest`](file:///home/hizal/Applications/trainingWeb/tests/Feature/OperationalReportingAndSettingsTest.php) | 9 | 53 | **Passed** |
| Existing Phase 1–4 Tests | 162 | 1,046 | **Passed** |
| **Total Test Suite** | **188** | **1,155** | **100% Passed** |

---

## 6. Browser Verification

Executed via automated Playwright Chromium (`.runtime/verify_phase5_browser.py`):
1. **Admin Login (`/admin/login`):** Authenticated successfully with `admin@example.test`.
2. **Operations Dashboard (`/admin`):** Rendered quick operations shortcuts, programme statistics, capacity breakdown, and finance summaries.
3. **Attendance Management (`/admin/attendance`):** Verified live session selector, progress counters, video scanner interface, camera failure fallback messages, and confirmed roster.
4. **Printable Attendance Sheet (`/admin/attendance/print/1`):** Verified clean `@media print` layout, corporate branding, masked IDs, and trainer signature lines.
5. **Participant Directory (`/admin/participants`):** Verified masked ID columns, duplicate flags, and export actions.
6. **Operational Reports (`/admin/reports`):** Verified 9 report switchers, date range filtering, KPI cards, and CSV export streaming.
7. **Website Settings (`/admin/website-settings`):** Form verified with pre-populated values and audit persistence.
8. **Responsive Viewports:** Verified layout integrity on Tablet (768×1024) and Mobile (390×844 iPhone 14) with touch-friendly controls.

Screenshots captured and stored in `.hallmark/phase5/`:
- `01_admin_login.png`
- `02_admin_dashboard_desktop.png`
- `03_attendance_desktop.png`
- `04_attendance_print_sheet.png`
- `05_participants_directory.png`
- `06_reports_desktop.png`
- `07_settings_desktop.png`
- `08_attendance_tablet.png`
- `09_attendance_mobile.png`
- `10_reports_mobile.png`

---

## 7. Hallmark Design System Compliance

- **Linter Result:**
  ```text
  $ node .agents/skills/hallmark/scripts/sloplint.mjs resources/views resources/css
  sloplint: clean. 0 FAIL, 0 REFLEX, 0 WARN across 3 file(s).
  ```
- **Floor Rules Adherence:**
  - **Floor #1 (Token Architecture):** All surfaces, borders, and colors map directly to `:root` tokens in `tokens.css`.
  - **Floor #4 (No Horizontal Overflow):** Strict `overflow-x: clip` preserved.
  - **Floor #9 (No Tracked Uppercase Eyebrows):** All headers, table heads, badges, and tabs use sentence case Public Sans and Albert Sans.
  - **Floor #11 (No Cards in Cards):** Flat dividers and subtle surface transitions utilized in place of nested boxed cards.
  - **Floor #26b (Interactive States):** Full `:focus-visible` offset rings and `active:translate-y-px` button feedback.

---

## 8. Data Preservation Results

- **Pre-Migration Backups:**
  - SQL Dump: `database/backups/company_training_phase4_backup.sql` (476 KB).
  - Storage Backup: `storage/backups_phase5/`.
- **Fixture Verification:**
  - `REG-LOCAL-FIXTURE-001` (ID: 1, Status: `pending`) preserved.
  - `PAY-LOCAL-FIXTURE-001` (ID: 1, Status: `pending`) preserved.
  - All 8 training programmes, 16 sessions, 2 corporate companies, 3 participants, 4 users, and 5 seat reservations remain intact.

---

## 9. Background Schedulers & Workers

The following console commands are registered and must run in local operations:

1. **Seat Hold Expiration:**
   ```bash
   ./bin/php artisan reservations:expire
   ```
   *(Scheduled every minute in `routes/console.php`)*
2. **Notification Outbox Retries:**
   ```bash
   ./bin/php artisan notifications:retry
   ```
   *(Scheduled every 5 minutes in `routes/console.php`)*
3. **Media Cleanup:**
   ```bash
   ./bin/php artisan media:cleanup --scan-orphans
   ```
   *(Scheduled hourly in `routes/console.php`)*

To run all background schedules concurrently in local development:
```bash
./bin/php artisan schedule:work
```

---

## 10. Known Issues

- **None Unresolved:** All identified edge cases (missing `attended` key in empty session attendance progress, non-static `$view` variables in Filament 5 pages, heroicon name resolution, and Livewire array cast constraints) were identified, resolved, and confirmed with regression tests.

---

## 11. Remaining Payment Gateway Requirements for Phase 6

Phase 5 successfully establishes operations and reporting without live monetary charges. For **Phase 6 (Payment Gateway Integration & Production Financial Settlements)**, the following requirements remain:

1. **Payment Gateway Provider Selection:** Integration with a Malaysian payment gateway (ToyyibPay, Billplz, Curlec, or Stripe Malaysia for FPX & Cards).
2. **Webhook Verification & Signature Handling:** Cryptographic HMAC signature verification for asynchronous payment callbacks.
3. **Automated Tax Invoicing & Receipts:** Formal Malaysian SST/e-Invoice compliant digital receipts with sequential tax invoice numbering.
4. **Automated Refunds & Reconciliation:** Partial and full refund processing linked to cancellation workflows.
5. **Production Financial Logging:** Moving from simulated staging records to strict double-entry ledger audits for genuine revenue collection.

