# MIROS Training Portal — Admin Panel Usability Redesign Report

**Project:** Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS)  
**Directory:** `/home/hizal/trainingWeb`  
**Admin Workspace:** `http://127.0.0.1:8000/admin` (Isolated Demo Verification: `http://127.0.0.1:8178/admin`)  
**Date:** 23 November 2026  
**Stack Verified:** Laravel 13, Filament 5, Livewire 4, Tailwind CSS 4, Blade, PHP 8.5.13, MySQL 8.4.13  
**Pre-Redesign Backup Archive:** `.runtime/admin-usability/backup/pre-admin-redesign.tar` (`SHA-256: 1c5174da6c0a47cd7917522d8ad6a0dad51e7611a692211258b72ccf32195b30`)  
**Staff Quick-Start Guide:** [STAFF-QUICK-START-GUIDE.md](file:///home/hizal/trainingWeb/docs/admin-usability/STAFF-QUICK-START-GUIDE.md)

---

## 1. Original Usability Problems Identified (User-Centred Review)

Before making any code edits, the live Filament 5 administration panel was inspected in a real Chromium browser across 10 core staff workflows (`before-01-dashboard.png` through `before-04-training-form.png`). The following high-impact usability problems were verified:

1. **Critical Horizontal Table Clipping & Hidden Actions (`before-02-registrations.png`, `before-04-training-form.png`)**:
   - The **Registrations** table displayed 9 wide columns simultaneously (`Reference`, `Training programme`, `Schedule`, `Registrant`, `Seats`, `Total (MYR)`, `Sponsorship`, `Status`, `Submitted`). At `1440px` desktop width, the `Status` badge was clipped on the right edge (`Awaiting paym...`) and the entire **Actions column (`View`, `Edit`, `Approve`, `Reject`, `Cancel`) was pushed off-screen**, forcing staff to scroll horizontally just to approve or view a booking.
   - Similarly, the **Sessions** table at the bottom of the Training Programme edit form rendered 7 inline text buttons side-by-side (`Edit`, `Completions`, `Duplicate as draft`, `Open`, `Close`, `Cancel`, `Postpone`), clipping `Duplicate as dra...` off the right edge.
2. **No Direct Menu Item to View or Create Training Sessions**:
   - There was no **Training Sessions** item in the sidebar. To schedule or inspect a session, staff had to open `Training programmes`, click `Edit` on a programme, and scroll past 5 long form sections to the bottom relation manager.
3. **Permanent Filter Boxes Pushing Tables Down (`FiltersLayout::AboveContent`)**:
   - Every table displayed a permanently expanded `Filters` card with multi-column dropdowns and an `Apply filters` button above the search bar, consuming ~220px of vertical height before the first data row appeared and offering no one-click status tabs.
4. **Unclear Sidebar Hierarchy & Inconsistent Terminology**:
   - The sidebar used `Registration Management` (with `Participants` placed above `Registrations`, and companies labeled `Organizations` in the sidebar but `Companies` on the page heading).
   - `Payment records` and `Operational reports` were buried inside `Administration` alongside system-level `Audit history`, `Website announcements`, and `Staff accounts`.
   - Menu items lacked live pending-work badges, so staff could not see at a glance whether registrations, companies, completions, or payments required review.
5. **Dashboard Information Hierarchy & Missing Corporate Verification Queue**:
   - On the dashboard, `Your work at a glance` listed general counts (`Upcoming sessions`, `Participant records`) ahead of `Tasks requiring attention`.
   - New company submissions (`pending_verification`) were not surfaced in the dashboard work queue, and clicking `Pending registrations` did not pre-filter to pending approvals.
   - `Recent registrations` displayed only the technical `REG-...` reference code without the participant or company name, and neither dashboard table had a direct row action button (`Review` / `Open Session`).
6. **Raw Technical Identifiers in Audit History**:
   - `AuditLogResource` displayed raw integer `Actor ID` (`user_id`) instead of the staff member's name and used technical labels (`Record type`, `Event`).

### Verification of Prior Attendance Management Removal
- Confirmed that **Attendance Management remains 100% retired** from active scope: no attendance navigation items, widgets, QR check-in pages, printable rosters, or attendance reports exist (`/admin/attendance` and `/admin/attendance/print/{session}` return HTTP `404`), while historical database tables (`attendance_records`, `attendance_histories`, `participant_checkin_tokens`) and **certificate verification QR functionality** (`/verify-certificate/{verificationToken}`) remain intact.

---

## 2. New Sidebar Navigation Structure

The sidebar in [AdminPanelProvider.php](file:///home/hizal/trainingWeb/app/Providers/Filament/AdminPanelProvider.php) was reorganized into **4 clear, task-oriented navigation groups** (plus `Dashboard`), with live count badges for items requiring staff action and a collapsible `System Settings` group so advanced settings stay less prominent:

| Navigation Group | Menu Items (in order) | Live Badge & Access Control |
|---|---|---|
| *(Top Level)* | **Dashboard** (`/admin`) | `dashboard.view` |
| **Training Management** | 1. **Training Programmes** (`/admin/trainings`)<br>2. **Training Sessions** (`/admin/training-sessions`) *(New)*<br>3. **Categories** (`/admin/training-categories`)<br>4. **Venues** (`/admin/venues`)<br>5. **Instructors** (`/admin/instructors`) | `Training Sessions` displays upcoming open/scheduled session count (`info` badge); gated by `trainings.view`, `sessions.view`, `categories.view`, `venues.view`, `instructors.view` |
| **Registrations** | 1. **Registrations** (`/admin/registrations`)<br>2. **Companies** (`/admin/companies`)<br>3. **Participants** (`/admin/participants`) | `Registrations` displays pending/awaiting-approval count (`warning` badge); `Companies` displays `pending_verification` count (`warning` badge); gated by `registrations.view`, `companies.view`, `participants.view` |
| **Results & Finance** | 1. **Training Completions** (`/admin/completions`)<br>2. **Certificates** (`/admin/certificates`)<br>3. **Training Feedback** (`/admin/training-evaluations`)<br>4. **Payments** (`/admin/payments`)<br>5. **Reports** (`/admin/reports`) | `Training Completions` displays `awaiting_review` count (`warning` badge); `Payments` displays flagged/mismatched/requires-resolution count (`danger` badge); gated by `certificates.view`, `payments.view`, report permissions |
| **System Settings** *(Collapsible)* | 1. **Staff Accounts** (`/admin/staff`)<br>2. **Website Settings** (`/admin/website-settings`)<br>3. **Homepage Banners** (`/admin/banners`)<br>4. **Activity History** (`/admin/audit-history`) | Gated by `staff.manage`, `banners.manage`, `banners.view`, `audit.view` |

---

## 3. Redesigned Task-Focused & Role-Aware Dashboard

The dashboard ([Dashboard.php](file:///home/hizal/trainingWeb/app/Filament/Pages/Dashboard.php), [operations-quick-links.blade.php](file:///home/hizal/trainingWeb/resources/views/filament/widgets/operations-quick-links.blade.php), [WorkQueue.php](file:///home/hizal/trainingWeb/app/Filament/Widgets/WorkQueue.php), [work-queue.blade.php](file:///home/hizal/trainingWeb/resources/views/filament/widgets/work-queue.blade.php), [UpcomingSessions.php](file:///home/hizal/trainingWeb/app/Filament/Widgets/UpcomingSessions.php), [RecentRegistrations.php](file:///home/hizal/trainingWeb/app/Filament/Widgets/RecentRegistrations.php)) now answers **"What needs your attention today?"** immediately upon sign-in:

- **Welcoming Header & Role Context**:
  - Displays `"Welcome to MIROS Training Portal, {Name}. Manage training programmes, registrations and administrative tasks."`
  - Shows the signed-in user's role badge (`Super Administrator`, `Training Administrator`, `Registration Staff`, or `Finance Staff`) alongside a one-sentence summary of their role's responsibilities.
- **Role-Filtered Quick Actions**:
  - `Add training programme` (`create`, `Training`)
  - `Create training session` (`create`, `TrainingSession` → `/admin/training-sessions/create`)
  - `Review registrations` (`registrations.view` → `/admin/registrations`)
  - `Verify companies` (`companies.view` → `/admin/companies`)
  - `Training completions` (`certificates.view` → `/admin/completions`)
  - `View reports` (`ReportsPage::canAccess()` → `/admin/reports`)
  - `Payment records` (`payments.view` → `/admin/payments`)
- **"What needs your attention today" Priority Bar**:
  - Placed **above** the summary cards so pending work is never buried.
  - Each item links directly to the filtered tab or review page:
    - `Pending registrations` → `/admin/registrations?tab=pending_approval`
    - `Companies awaiting verification` → `/admin/companies?tab=pending_verification`
    - `Completions awaiting review` → `/admin/completions`
    - `Payment issues to review` → `/admin/payments?tab=needs_review`
  - When all actionable queues are `0`, displays a reassuring message: *"All caught up — no pending approvals or review items require immediate action."*
- **Actionable Dashboard Tables**:
  - `Upcoming sessions` now shows remaining seat availability (`9 of 10 left`) and a direct **`Open Session`** action link.
  - `Recent registrations` now shows the **Participant / Company** name in bold above the `REG-...` reference and provides a direct **`Review`** action link.

---

## 4. Table Usability, One-Click Status Tabs & Action Clarity

1. **Compact Dropdown Filter Trigger & One-Click Status Tabs**:
   - Changed global table filter layout in [AdminPanelProvider.php](file:///home/hizal/trainingWeb/app/Providers/Filament/AdminPanelProvider.php) from `FiltersLayout::AboveContent` to `FiltersLayout::Dropdown`, reclaiming ~200px of vertical screen space on every resource table.
   - Added one-click **Status Tabs with live counts** on:
     - **Registrations** ([ListRegistrations.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Registrations/Pages/ListRegistrations.php)): `All Registrations`, `Pending Approval`, `Awaiting Payment`, `Confirmed`, `Completed`, `Cancelled / Rejected`.
     - **Companies** ([ListCompanies.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Companies/Pages/ListCompanies.php)): `All Companies`, `Pending Verification`, `Verified Directory`, `Needs Correction / Duplicate`.
     - **Training Programmes** ([ListTrainings.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Trainings/Pages/ListTrainings.php)): `All Programmes`, `Published`, `Drafts`, `Archived`.
     - **Training Sessions** ([ListTrainingSessions.php](file:///home/hizal/trainingWeb/app/Filament/Resources/TrainingSessions/Pages/ListTrainingSessions.php)): `All Sessions`, `Upcoming & Open`, `Drafts`, `Completed`, `Closed / Cancelled`.
     - **Payments** ([ListPayments.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Payments/Pages/ListPayments.php)): `All Payments`, `Needs Review`, `Pending`, `Paid / Succeeded`, `Refunded`.
2. **Eliminated Horizontal Clipping Across All Resource Tables**:
   - **Registrations** ([RegistrationResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Registrations/RegistrationResource.php)): Consolidated default columns into 4 rich, scannable columns (`Participant / Company` with reference & sponsorship subtitle, `Training programme` with MYT schedule subtitle, `Fee & seats`, and `Registration status` badge), keeping secondary columns (`Reference`, `Session date`, `Seats`, `Sponsorship`, `Submitted`) available via the column toggle menu. Primary actions (`View`, `Approve Registration`, `Reject Registration`) stay visible inline while secondary actions (`Edit Notes`, `Cancel Registration`, `Prepare local notification` / `Resend email`, `Record Payment (Simulated)`) live in a clean `More` (`⋮`) menu.
   - **Companies** ([CompanyResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Companies/CompanyResource.php)): Shows `Company name` (with SSM / Reg No subtitle), `Verification status`, `Duplicate check`, `Primary contact` (with phone subtitle), `Pending bookings`, and `Total bookings`, with `Review / Edit` and `Verify Company` inline and secondary verification actions in `More` (`⋮`).
   - **Participants** ([ParticipantResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Participants/ParticipantResource.php)): Shows `Participant name` (with job title), `Contact details` (email + phone), `ID (Masked)`, `Company`, `Duplicate check`, and `Enrolled sessions`, with clear `View Participant` and `Edit` actions.
   - **Payments** ([PaymentResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Payments/PaymentResource.php)): Shows `Payment reference` (with booking reference subtitle), `Participant / Company`, `Amount (MYR)`, `Payment status`, `Reconciliation`, `Paid at (MYT)`, and `Gateway` (`STRIPE` / `BILLPLZ`), with `View` and `Download Receipt` inline and gateway/refund/flag actions in `More` (`⋮`).
   - **Activity History** ([AuditLogResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/AuditLogs/AuditLogResource.php)): Replaced raw `Actor ID` (`user_id`) with human-readable `Performed by` (`user.name` with fallback `'System or public visitor'`) and formatted `Module / Record` badges.

---

## 5. Form Simplification, Guidance & Visual Theme

- **Training Programme Form ([TrainingResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Trainings/TrainingResource.php))**:
  - Structured into clear, logical sections with plain-language descriptions and helper text:
    1. `Basic Information` (programme title, auto-generated web slug, category, delivery format, short summary)
    2. `Training Details & Entry Requirements` (full description, objectives, learning outcomes, target participants, entry requirements)
    3. `Schedule Capacity, Fees & Registration` (duration in minutes with `480 minutes = 1 full training day (8 hours)` helper, default seats, standard & promotional MYR fees, participant instructions)
    4. `Assessment and certificate requirements` (validity months, knowledge assessment toggle & passing score, certificate heading, authorized signatory)
    5. `Images, gallery and brochure`
    6. `Publication`
- **Dedicated Training Session Form ([TrainingSessionResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/TrainingSessions/TrainingSessionResource.php))**:
  - Divided into 3 guided sections (`Programme & Schedule (Malaysia Time)`, `Location, Trainer & Seat Capacity`, `Session Status & Completion Options`) and automatically pre-fills `capacity` from the selected programme's `default_capacity`.
- **Default Light Workspace Appearance with Preserved Dark Mode**:
  - Set `AdminPanelProvider` default theme mode to `ThemeMode::Light` for comfortable everyday staff use on bright content surfaces (`#f5f6f7` / `#ffffff`) paired with the charcoal MIROS sidebar (`#101010`) and selective gold active indicators (`#ffa500`), while keeping Light/Dark/System switching and font-scale controls (`Normal`, `Large`, `Extra large`) fully operational in the topbar.
  - Preserved the animated floating MIROS login page (`/admin/login`) intact.

---

## 6. Before and After Screenshots (Desktop & Mobile)

### Before Redesign (`1440px` Desktop)
- [before-01-dashboard.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/before-01-dashboard.png) — Original dashboard with general metrics above pending tasks and no `Create training session` or `Verify companies` quick actions.
- [before-02-registrations.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/before-02-registrations.png) — Original Registrations table with permanently expanded filter box, 9 wide columns, clipped `Status` badge, and off-screen `Actions`.
- [before-03-companies.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/before-03-companies.png) — Original Organizations/Companies table with permanent filter box and no status tabs.
- [before-04-training-form.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/before-04-training-form.png) — Original Training edit form with clipped session row action buttons at the bottom.

### After Redesign (`1440px` Desktop & `390px` Mobile)
- [after-01-dashboard-desktop.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-01-dashboard-desktop.png) — Redesigned role-aware dashboard with `"What needs your attention today"`, live sidebar badges, and actionable tables.
- [after-02-training-sessions.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-02-training-sessions.png) — New top-level **Training Sessions** resource with status tabs and unclipped actions.
- [after-03-registrations.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-03-registrations.png) — Redesigned **Registrations** table with status tabs (`All`, `Pending Approval`, `Awaiting Payment`, `Confirmed`, `Completed`, `Cancelled / Rejected`), compact dropdown filter icon, and 100% visible status & actions.
- [after-04-companies.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-04-companies.png) — Redesigned **Companies** directory with SSM/contact subtitles and unclipped review actions.
- [after-05-training-form.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-05-training-form.png) — Simplified **Training Programme** edit form and unclipped **Sessions** relation manager.
- [after-06-payments.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-06-payments.png) — Redesigned **Payments** page showing `Results & Finance` and collapsible `System Settings` sidebar groups plus payment status tabs.
- [after-07-dashboard-mobile-390.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-07-dashboard-mobile-390.png) — Mobile (`390px`) dashboard with responsive full-width quick action buttons and zero horizontal overflow.
- [after-08-sidebar-mobile-390.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-08-sidebar-mobile-390.png) — Mobile (`390px`) slide-out navigation drawer showing the redesigned groups and live badges.
- [after-09-registrations-mobile-390.png](file:///home/hizal/trainingWeb/docs/admin-usability/screenshots/after-09-registrations-mobile-390.png) — Mobile (`390px`) Registrations view with status tabs and responsive table container.

---

## 7. Automated Test & Browser Verification Results

| Verification Suite | Environment / Target | Result |
|---|---|---|
| Laravel Pint code style | `./bin/php vendor/bin/pint --dirty --format agent` | **Passed** |
| Vite 8 production build | `npm run build` | **Passed** (`app.css`, `theme.css`, `app.js` compiled in 1.10s) |
| Full PHPUnit regression suite | `./.runtime/next-sprint/qa-shell bin/php vendor/bin/phpunit` (`company_training_testing`) | **527 / 527 tests passed, 3,091 assertions, 0 failures** |
| Playwright 4-viewport verification | `.runtime/admin-usability/verify_admin_redesign.py` across `390px`, `768px`, `1024px`, `1440px` (`http://127.0.0.1:8178`) | **162 / 162 checks passed, 0 failures, 0 console errors, 0 page errors, 0 horizontal overflows** |
| Protected database preservation | `company_training` & `company_training_staging` on `127.0.0.1:33060` vs `.runtime/admin-usability/pre-change-db-fingerprint.txt` | **92 / 92 tables 100% identical (`0` diff)** |

---

## 8. Files Changed

### Created (6 files)
- `app/Filament/Resources/TrainingSessions/TrainingSessionResource.php`
- `app/Filament/Resources/TrainingSessions/Pages/ListTrainingSessions.php`
- `app/Filament/Resources/TrainingSessions/Pages/CreateTrainingSession.php`
- `app/Filament/Resources/TrainingSessions/Pages/EditTrainingSession.php`
- `docs/admin-usability/ADMIN-REDESIGN-REPORT.md`
- `docs/admin-usability/STAFF-QUICK-START-GUIDE.md`

### Modified (23 files)
- `app/Providers/Filament/AdminPanelProvider.php`
- `app/Filament/Pages/Dashboard.php`
- `app/Filament/Pages/ManageSettings.php`
- `app/Filament/Pages/ManageTrainingCompletions.php`
- `app/Filament/Pages/ReportsPage.php`
- `app/Filament/Resources/AuditLogs/AuditLogResource.php`
- `app/Filament/Resources/Banners/BannerResource.php`
- `app/Filament/Resources/Certificates/CertificateResource.php`
- `app/Filament/Resources/Companies/CompanyResource.php`
- `app/Filament/Resources/Companies/Pages/ListCompanies.php`
- `app/Filament/Resources/Participants/ParticipantResource.php`
- `app/Filament/Resources/Payments/PaymentResource.php`
- `app/Filament/Resources/Payments/Pages/ListPayments.php`
- `app/Filament/Resources/Registrations/RegistrationResource.php`
- `app/Filament/Resources/Registrations/Pages/ListRegistrations.php`
- `app/Filament/Resources/TrainingCategories/TrainingCategoryResource.php`
- `app/Filament/Resources/TrainingEvaluations/TrainingEvaluationResource.php`
- `app/Filament/Resources/Trainings/TrainingResource.php`
- `app/Filament/Resources/Trainings/Pages/ListTrainings.php`
- `app/Filament/Resources/Trainings/RelationManagers/SessionsRelationManager.php`
- `app/Filament/Resources/Users/UserResource.php`
- `app/Filament/Widgets/RecentRegistrations.php`
- `app/Filament/Widgets/UpcomingSessions.php`
- `app/Filament/Widgets/WorkQueue.php`
- `resources/css/filament/admin/theme.css`
- `resources/views/filament/widgets/operations-quick-links.blade.php`
- `resources/views/filament/widgets/work-queue.blade.php`
- `tests/Feature/AdminStabilityTest.php`

---

## 9. Remaining Limitations & Rollback Instructions

### Remaining Limitations
- **Recovered Database Extended Company Verification Columns**: As documented in `PRODUCT.md`, `Company::supportsExtendedVerificationSchema()` automatically adapts the `Companies` table and status tabs depending on whether the Stage 2 extended verification columns are present on the active database connection, ensuring zero errors on unmigrated recovered databases while providing full verification tabs and badges on migrated environments.
- **External Launch Blockers Unchanged**: Live Stripe credentials, external SMTP transport, supervised cron/queue workers, and Stage 2A assessment/certificate-versioning schema approvals remain governed by organizational sign-off.

### Rollback Instructions
To revert the admin usability redesign back to the pre-redesign checkpoint:
```bash
sha256sum -c .runtime/admin-usability/backup/SHA256SUMS
rm -rf app/Filament/Resources/TrainingSessions
tar -xf .runtime/admin-usability/backup/pre-admin-redesign.tar -C /home/hizal/trainingWeb
npm run build
./bin/php artisan view:clear && ./bin/php artisan route:clear && ./bin/php artisan config:clear
```
