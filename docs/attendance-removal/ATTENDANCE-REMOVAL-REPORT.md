# MIROS Training Portal — Attendance Management Removal Report

**Project:** Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS)  
**Directory:** `/home/hizal/trainingWeb`  
**Date:** 23 November 2026  
**Stack Verified:** PHP 8.5.13, Laravel 13, MySQL 8.4.13, Filament 5, Livewire 4, Blade, Tailwind CSS 4, Vite 8  
**Pre-Removal Backup Archive:** `.runtime/attendance-removal/backup/pre-attendance-removal.tar` (`SHA-256: b5da15a65e5efad15ce32c5a3f3a1448c81dc1db15e3a636f9ccbffa4e2c12a2`)

---

## Executive Confirmation

**Attendance Management is completely absent from all active user-facing functionality, administrative navigation, widgets, reports, routes, check-in scanners, and active write services across the MIROS Training Portal.**

- All retired attendance URLs (`/admin/attendance`, `/admin/attendance/print/{session}`) return HTTP `404` for guests and all roles.
- Retired attendance reporting (`/admin/reports?report=attendance` and `ReportService::exportReportCsv('attendance', ...)`) is blocked with HTTP `403` / `AuthorizationException`.
- Historical attendance database tables (`attendance_records`, `attendance_histories`, `participant_checkin_tokens`) and recovered records in `company_training` and `company_training_staging` remain **preserved untouched** (zero tables dropped, zero rows deleted, zero migrations executed on recovered databases).
- **Certificate verification QR codes** (`/verify-certificate/{verificationToken}` and PDF QR generation via `CertificatePdfService`) remain fully operational and unaffected.

---

## 1. Attendance Features Removed from UI

### Public & Participant Portal
- **Homepage (`resources/views/public/home.blade.php`)**: Replaced *"with clear session capacity and attendance tracking"* with *"with clear session capacity and registration tracking"*.
- **Terms of Use (`resources/views/public/information.blade.php`)**: Replaced *"regarding schedules, attendance or certificate issuance"* with *"regarding schedules, registrations or certificate issuance"*.
- **Registration Tracking (`resources/views/public/registration-status.blade.php` & `app/Services/RegistrationStatusService.php`)**:
  - Removed the `Attendance` column and badge (`Present`, `Absent`, `Excused`, `Partial`, `Not recorded yet`) from every participant progress card.
  - Adjusted the participant progress layout from 3 columns to a balanced 2-column grid (`Completion` and `Certificate availability`).
  - Removed `registrationParticipants.attendance` eager loading from `RegistrationStatusService::getRegistrationsForEmail()`.

### Staff Admin Panel (Filament 5)
- **Sidebar Navigation**: Removed `Attendance & check-in` from the `Training Delivery` group (which now contains `Training completions`, `Certificates`, and `Training feedback`).
- **Admin Dashboard**:
  - Removed the `AttendanceOverview` statistics widget (`Overall attendance rate`, `Present / Checked in`, `Absent`, `Excused`).
  - Removed the `Attendance to record` card from `WorkQueue`.
  - Replaced the `Manage attendance` quick action in `OperationsQuickLinks` with `Training completions` (gated by `certificates.view`).
- **Training Programme Form (`TrainingResource`)**:
  - Renamed `Attendance and certificate requirements` to `Assessment and certificate requirements`.
  - Removed the `Minimum Attendance Required (%)` (`min_attendance_percentage`) form input.
- **Session Schedule Management (`SessionsRelationManager`)**:
  - Removed the `Attendance` percentage column.
  - Removed the `Attendance`, `Print sheet`, and `Export roster` attendance actions.
  - Added a direct `Completions` action link to `/admin/completions?session={id}` (gated by `certificates.view`).
- **Participant Detail View (`ParticipantResource`)**:
  - Removed `AttendancesRelationManager` (`Session attendance records` tab).
- **Training Completions (`ManageTrainingCompletions` & `manage-completions.blade.php`)**:
  - Removed the `Minimum attendance` summary card and the `Attendance` percentage column from the completion roster table.
  - Added explicit staff completion governance actions (`Confirm completion` and `Not completed`) for authorized staff (`certificates.manage`) and a clear policy notice.
- **Operational Reports (`ReportsPage`, `ReportService`, `reports-page.blade.php`)**:
  - Removed the `Participant attendance` report tab, view block, query method, and CSV export case (8 active operational reports remain).
  - Updated the `Completion summary` report (`completions`) to remove `Attended`, `Attendance rate (%)`, and `Roster locked`, replacing them with `Enrolled`, `Completed`, `Valid certificates`, `Completion rate (%)`, and `Completion status` (`Finalized` / `Open`).

---

## 2. Disabled / Removed Routes, Actions & Security Controls

| Former Endpoint / Action | Previous Behavior | Current Behavior After Removal |
|---|---|---|
| `GET /admin/attendance` (`filament.admin.pages.attendance`) | Live attendance roster & QR check-in page | **Removed** — returns HTTP `404` for guests and all staff roles; named route does not exist |
| `POST/PUT/DELETE /admin/attendance` | Livewire/form attendance mutations | **Removed** — returns HTTP `404` for all roles |
| `GET /admin/attendance/print/{session}` (`admin.attendance.print`) | Printable attendance roster | **Removed** — returns HTTP `404` for guests and all roles; named route does not exist |
| `GET /admin/reports?report=attendance` | Participant attendance report | **Blocked** — returns HTTP `403` (`reports.invalid`) |
| `ReportService::exportReportCsv('attendance', $user)` | Attendance CSV export | **Blocked** — throws `AuthorizationException` |
| `ManageAttendance` Livewire methods (`markStatus`, `scanQrToken`, `scanQrFrame`, `processManualCheckin`, `prepareCheckinToken`, `lockAttendance`, `unlockAttendance`, `overrideAttendanceAction`, `exportCsv`) | Manual/QR attendance writes & overrides | **Removed** — class and Blade views deleted |
| `Permissions-Policy` camera exception (`SecurityHeaders`) | Allowed `camera=(self)` on `/admin/attendance` | **Tightened** — unconditionally enforces `camera=(), microphone=(), geolocation=()` on all routes |
| `AttendanceRecordPolicy` | Checked `attendance.view` / `attendance.manage` | **Hardened fail-closed** — `before()` unconditionally returns `false` for all users and roles |
| `config/training.php` role matrix | Granted `attendance.view` & `attendance.manage` to Super Admin, Training Admin, Registration Staff | **Removed** — neither permission is assigned in active role configuration |
| `ManageTrainingCompletions::canAccess()` & `TrainingEvaluationResource::canAccess()` & `completions` report | Accepted `attendance.view` fallback | **Cleaned** — gated strictly by `certificates.view` |

---

## 3. Backend Code Retired vs. Preserved for Historical Compatibility

### Deleted Active Implementation Files (9 files removed)
1. `app/Filament/Pages/ManageAttendance.php` — Filament Attendance & QR check-in page.
2. `resources/views/filament/pages/manage-attendance.blade.php` — Attendance roster & camera scanner Blade template.
3. `resources/views/filament/pages/attendance-badge.blade.php` — Attendance QR badge modal template.
4. `resources/views/admin/attendance-print.blade.php` — Printable attendance roster template.
5. `app/Http/Controllers/AttendanceController.php` — Printable roster HTTP controller.
6. `app/Support/AttendanceQrFrame.php` — Server-side grayscale QR camera frame decoder (attendance-only).
7. `app/Filament/Widgets/AttendanceOverview.php` — Dashboard attendance statistics widget.
8. `app/Filament/Resources/Participants/RelationManagers/AttendancesRelationManager.php` — Participant attendance relation manager.
9. `app/Services/AttendanceService.php` — Attendance write, lock/unlock, QR token issuance, scan check-in, and CSV export service.

### Preserved Historical Compatibility Code (No Active UI or Write Endpoints)
The following classes and schema relations remain solely to preserve read/schema compatibility with historical tables retained in `company_training` and `company_training_staging`:
- `app/Models/AttendanceRecord.php`, `app/Models/AttendanceHistory.php`, `app/Models/ParticipantCheckinToken.php`, `app/Enums/AttendanceStatus.php` — historical Eloquent model/enum compatibility.
- `app/Policies/AttendanceRecordPolicy.php` — retained as an explicit fail-closed policy (`before()` returns `false`) so legacy `attendance.*` permission rows in recovered databases cannot authorize access or writes.
- Historical schema column casts & read-only relations on `TrainingSession`, `RegistrationParticipant`, `Participant`, `Training`, and `TrainingCompletionRecord` (active helper methods `isAttendanceLocked()`, `isAttendanceLockedByCompletion()`, `canUnlockAttendance()`, and `attendanceProgress()` were removed from `TrainingSession`).
- `chillerlan/php-qrcode` in `composer.json` — **preserved** because `CertificatePdfService` uses it for **certificate verification QR codes**.

---

## 4. Database Tables & Columns Preserved Untouched

No tables were dropped, no columns were dropped, no rows were deleted, and no schema migrations were run against the recovered databases:
- `attendance_records` — preserved (`company_training`: 6 rows; `company_training_staging`: 1 row).
- `attendance_histories` — preserved (`company_training`: 0 rows; `company_training_staging`: 0 rows).
- `participant_checkin_tokens` — preserved (`company_training`: 0 rows; `company_training_staging`: 0 rows).
- `trainings.min_attendance_percentage` — preserved with existing DB default (`80.00`), no longer exposed in active forms or eligibility checks.
- `training_sessions.attendance_locked_at` / `attendance_locked_by` — preserved for historical auditability, no longer read or written by active code.
- `training_completion_records.attendance_percentage` — preserved for historical rows, no longer evaluated or overwritten by `CertificateEligibilityService`.

---

## 5. Changes to Training Completion & Certificate Eligibility Rules

Removing Attendance must **never** auto-mark participants as completed or bypass certificate safeguards. `CertificateEligibilityService` was redesigned around **7 explicit mandatory criteria**:

1. **Session Concluded (`session_status`)**: Session `ends_at` is in the past AND session status is `Completed`/`Closed` or `completion_finalized_at` is set.
2. **Knowledge Assessment (`assessment`)**: Passes if the training has no assessment, OR an explicit `passing_score` (0–100) is set and the participant has either a staff-approved `Exempted` status or a recorded passing score.
3. **Financial Clearance (`financial`)**: Cleared via explicit completion clearance, approved company sponsorship terms, or confirmed/completed registration.
4. **Registration Status (`registration`)**: Registration must be `Confirmed` or `Completed`.
5. **Explicit Authorized Staff Completion Confirmation (`completion`)**:
   - **No automatic completion**: `syncCompletionRecord()` initializes new records to `AwaitingReview` (`is_eligible_for_certificate = false`) and never auto-promotes `NotStarted`, `InProgress`, or `AwaitingReview` to `Completed`.
   - Completion passes **only** when a `TrainingCompletionRecord` exists with status `Completed` or `Exempted` **and** valid staff sign-off (`approved_by !== null && approved_at !== null`).
   - Added audited transactional service methods `CertificateEligibilityService::approveCompletion()` (`completion.approved`) and `CertificateEligibilityService::markNotCompleted()` (`completion.marked_not_completed`), both requiring `certificates.manage` and refusing edits when completion records or the session are locked/finalized.
   - All 6 existing historical `training_completion_records` rows in `company_training` already contain `status = 'completed'`, `approved_by = 2`, and `approved_at` timestamps, ensuring 100% backward compatibility.
6. **Course Feedback Evaluation (`evaluation`)**: Required when `training_sessions.evaluation_required` is true; optional otherwise.
7. **Unique Issuance Check (`duplicate_check`)**: Blocks duplicate valid certificates and preserves existing non-destructive certificate versioning refusal behavior.

---

## 6. Files Changed

### Deleted (9 files)
- `app/Filament/Pages/ManageAttendance.php`
- `app/Filament/Resources/Participants/RelationManagers/AttendancesRelationManager.php`
- `app/Filament/Widgets/AttendanceOverview.php`
- `app/Http/Controllers/AttendanceController.php`
- `app/Services/AttendanceService.php`
- `app/Support/AttendanceQrFrame.php`
- `resources/views/admin/attendance-print.blade.php`
- `resources/views/filament/pages/attendance-badge.blade.php`
- `resources/views/filament/pages/manage-attendance.blade.php`

### Modified Application, Config, Views, Seeders & Documentation (17 files)
- `app/Filament/Pages/ManageTrainingCompletions.php`
- `app/Filament/Pages/ReportsPage.php`
- `app/Filament/Resources/Participants/ParticipantResource.php`
- `app/Filament/Resources/TrainingEvaluations/TrainingEvaluationResource.php`
- `app/Filament/Resources/Trainings/RelationManagers/SessionsRelationManager.php`
- `app/Filament/Resources/Trainings/TrainingResource.php`
- `app/Filament/Widgets/WorkQueue.php`
- `app/Http/Middleware/SecurityHeaders.php`
- `app/Models/TrainingSession.php`
- `app/Policies/AttendanceRecordPolicy.php`
- `app/Services/CertificateEligibilityService.php`
- `app/Services/RegistrationStatusService.php`
- `app/Services/ReportService.php`
- `config/training.php`
- `database/seeders/PhaseThirteenDemoSeeder.php`
- `resources/views/filament/pages/manage-completions.blade.php`
- `resources/views/filament/pages/reports-page.blade.php`
- `resources/views/filament/widgets/operations-quick-links.blade.php`
- `resources/views/public/home.blade.php`
- `resources/views/public/information.blade.php`
- `resources/views/public/registration-status.blade.php`
- `routes/web.php`
- `PRODUCT.md`

### Updated Automated Tests (11 files)
- `tests/Feature/AccessibleInterfaceTest.php`
- `tests/Feature/AdminStabilityTest.php`
- `tests/Feature/AttendanceAndCheckinTest.php`
- `tests/Feature/CertificateAndEvaluationTest.php`
- `tests/Feature/PhaseEightAuditTest.php`
- `tests/Feature/PhaseThirteenSecurityTest.php`
- `tests/Feature/PostAuditAttendanceControlsTest.php`
- `tests/Feature/PostAuditCertificateVersioningTest.php`
- `tests/Feature/PostAuditCompletionLifecycleTest.php`
- `tests/Feature/StaffAdministrationTest.php`
- `tests/browser_phase13.py`

### Created Verification & Documentation Artifacts
- `docs/attendance-removal/ATTENDANCE-REMOVAL-REPORT.md`
- `docs/attendance-removal/screenshots/01-homepage.png`
- `docs/attendance-removal/screenshots/02-admin-dashboard-no-attendance.png`
- `docs/attendance-removal/screenshots/03-staff-navigation-updated.png`
- `docs/attendance-removal/screenshots/04-registration-tracking-no-attendance.png`
- `docs/attendance-removal/screenshots/05-training-completions-no-attendance.png`
- `docs/attendance-removal/screenshots/06-certificate-management.png`
- `docs/attendance-removal/screenshots/07-operational-reports-updated.png`

---

## 7. Automated Tests, Formatting & Build Results

| Verification Check | Command / Environment | Result |
|---|---|---|
| Laravel Pint style check | `./bin/php vendor/bin/pint --dirty --format agent` | **Passed** |
| Production frontend build | `npm run build` (Vite 8.3.5) | **Passed** (`app.css`, `theme.css`, `app.js` built in 1.26s) |
| Full PHPUnit test suite | `./.runtime/next-sprint/qa-shell bin/php vendor/bin/phpunit` (isolated MySQL `company_training_testing`) | **526 / 526 tests passed, 3,074 assertions, 0 failures, 0 errors** (56.7s) |
| Route inspection | `./bin/php artisan route:list --path=attendance` | **0 routes matched** |
| Real-Chromium Playwright verification | `.runtime/attendance-removal/verify_attendance_removal.py` across `390px`, `768px`, `1024px`, `1440px` against isolated demo portal (`http://127.0.0.1:8178`) | **268 / 268 checks passed, 0 failures, 0 console errors, 0 page errors, 0 layout overflows** |
| Main portal HTTP smoke check | `http://127.0.0.1:8000` | `/` `200`, `/trainings` `200`, `/admin/login` `200`, `/admin/attendance` `404`, `/admin/attendance/print/1` `404` |

---

## 8. Real Browser Verification & Screenshots

All 7 screenshots were captured in headless Chromium at `1440px` after passing all 268 responsive checks across `390px`, `768px`, `1024px`, and `1440px`, and were visually inspected:

1. **Homepage** — `docs/attendance-removal/screenshots/01-homepage.png`  
   MIROS branding, hero workshop photography, programme search, and updated registration copy (no attendance tracking text).
2. **Admin Dashboard without Attendance** — `docs/attendance-removal/screenshots/02-admin-dashboard-no-attendance.png`  
   Quick actions (`Training completions` replaces `Manage attendance`), Work Queue (`Attendance to record` removed), and no `AttendanceOverview` widget.
3. **Updated Staff Navigation** — `docs/attendance-removal/screenshots/03-staff-navigation-updated.png`  
   Full Filament sidebar under `Training Delivery` showing only `Training completions`, `Certificates`, and `Training feedback`.
4. **Registration Tracking (`My Registrations`)** — `docs/attendance-removal/screenshots/04-registration-tracking-no-attendance.png`  
   Verified participant view showing clean 2-column `Completion` and `Certificate availability` status with zero Attendance column or badge.
5. **Training Completion Page** — `docs/attendance-removal/screenshots/05-training-completions-no-attendance.png`  
   4 summary cards (`Confirmed participants`, `Staff-confirmed completed`, `Certificates issued`, `Course evaluations`), governance notice, and explicit `Confirm completion` / `Not completed` staff actions for unapproved participants alongside `Download PDF` for issued certificates.
6. **Certificate Management** — `docs/attendance-removal/screenshots/06-certificate-management.png`  
   Active certificate registry with working `Session Completions` navigation and verified QR certificate verification endpoint (`/verify-certificate/{token}`).
7. **Updated Operational Reports** — `docs/attendance-removal/screenshots/07-operational-reports-updated.png`  
   8 active report tabs (no `Participant attendance` tab) and updated `Completion summary` columns (`Enrolled`, `Completed`, `Valid certificates`, `Completion rate (%)`, `Completion status`).

---

## 9. Database Preservation Verification

Post-change table counts, foreign key counts, and MySQL `CHECKSUM TABLE` fingerprints on `127.0.0.1:33060` were compared against `.runtime/production-readiness/pre-change-db-fingerprint.txt` and saved to `.runtime/attendance-removal/post-change-db-fingerprint.txt`:

- **`company_training_staging`**: **46 / 46 tables, 58 FKs — 100% identical checksums (0 diff)**, including `attendance_records` (`1` row, checksum `1481045435`), `attendance_histories` (`0` rows), `participant_checkin_tokens` (`0` rows), and `training_completion_records` (`1` row, checksum `1494532456`).
- **`company_training`**: **46 tables, 58 FKs preserved**:
  - `attendance_records`: **6 rows, checksum `2707268528` (100% identical)**.
  - `attendance_histories`: **0 rows, checksum `0` (100% identical)**.
  - `participant_checkin_tokens`: **0 rows, checksum `0` (100% identical)**.
  - `training_completion_records`: **6 rows, checksum `2545050896` (100% identical)**.
  - `certificates`: **6 rows, checksum `3625580666` (100% identical)**.
  - `migrations`: **14 rows, checksum `4113436813` (100% identical)**.
  - `permissions` (`31` rows) and `role_has_permissions` (`68` rows): **100% identical**.
  - *Transparency note:* `company_training.audit_logs`, `training_categories`, and `trainings` differed from the earlier 11:01 MYT baseline solely due to interactive user catalogue updates performed via the live local admin UI (`2026-11-23 06:35–07:04 UTC`), not from any migration, seeder, or automated test run during attendance removal.

---

## 10. Known Limitations & Notes

- **Legacy Permission Rows in Untouched Recovered Databases**: Because recovered databases `company_training` and `company_training_staging` were deliberately not mutated or reseeded, legacy `attendance.view` and `attendance.manage` rows still sit inert in their `permissions` / `role_has_permissions` tables. They have **zero effect** because all attendance routes, pages, widgets, services, and reports have been deleted and `AttendanceRecordPolicy::before()` unconditionally returns `false`. When a fresh environment runs `RolePermissionSeeder`, those permissions are no longer assigned to any role.
- **Role Scope Change for Registration Staff**: Because `attendance.view` was retired, `RegistrationStaff` (who does not hold `certificates.view`) no longer has read access to `/admin/completions`, `/admin/training-evaluations`, or the `Completion summary` report; those views are consistently governed by `certificates.view`.
- **Previously Identified Isolated Prototypes & Launch Blockers**: External Stripe hosted checkout, external SMTP delivery, supervised cron/queue workers, and Stage 2A assessment/certificate-versioning schema approvals remain unchanged and documented in `PRODUCT.md`.

---

## 11. Rollback Instructions

If Attendance Management ever needs to be restored to its exact pre-removal state:

1. Verify the pre-removal source archive integrity:
   ```bash
   sha256sum -c .runtime/attendance-removal/backup/SHA256SUMS
   ```
2. Extract the archive back into `/home/hizal/trainingWeb` (after backing up any newer changes made after 23 November 2026):
   ```bash
   tar -xf .runtime/attendance-removal/backup/pre-attendance-removal.tar -C /home/hizal/trainingWeb
   ```
3. Rebuild frontend assets and clear Laravel caches:
   ```bash
   npm run build
   ./bin/php artisan view:clear && ./bin/php artisan route:clear && ./bin/php artisan config:clear
   ```
4. No database rollback is required because no schema migrations were added and all historical attendance tables and records were preserved untouched.
