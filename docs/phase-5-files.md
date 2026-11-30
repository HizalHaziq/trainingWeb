# Phase 5 File Manifest
**Company Training Operations & Reporting**

This manifest records all files created and modified during **Phase 5 — Company Training Operations & Reporting** on 28 October 2026.

## Created Files (18)

### 1. Migrations & Database (2)
- `database/backups/company_training_phase4_backup.sql` (Pre-migration MySQL database backup)
- `database/migrations/2026_10_28_123722_create_phase_five_operations_and_attendance_tables.php`

### 2. Enums & Models (3)
- `app/Enums/AttendanceStatus.php`
- `app/Models/AttendanceHistory.php`
- `app/Models/ParticipantCheckinToken.php`

### 3. Business Services & Artisan Commands (3)
- `app/Services/AttendanceService.php`
- `app/Services/ReportService.php`
- `app/Console/Commands/RetryFailedNotifications.php`

### 4. Filament 5 Pages, Widgets & Resources (5)
- `app/Filament/Pages/ManageAttendance.php`
- `app/Filament/Pages/ReportsPage.php`
- `app/Filament/Pages/ManageSettings.php`
- `app/Filament/Widgets/AttendanceOverview.php`
- `app/Filament/Widgets/OperationsQuickLinks.php`
- `app/Filament/Resources/Registrations/RelationManagers/StatusHistoriesRelationManager.php`
- `app/Filament/Resources/Participants/ParticipantResource.php`
- `app/Filament/Resources/Participants/Pages/ListParticipants.php`
- `app/Filament/Resources/Participants/Pages/ViewParticipant.php`
- `app/Filament/Resources/Participants/Pages/EditParticipant.php`
- `app/Filament/Resources/Participants/RelationManagers/RegistrationsRelationManager.php`
- `app/Filament/Resources/Participants/RelationManagers/AttendancesRelationManager.php`

### 5. Views & Templates (4)
- `resources/views/filament/widgets/operations-quick-links.blade.php`
- `resources/views/filament/pages/manage-attendance.blade.php`
- `resources/views/filament/pages/reports-page.blade.php`
- `resources/views/filament/pages/manage-settings.blade.php`
- `resources/views/admin/attendance-print.blade.php`
- `app/Http/Controllers/AttendanceController.php`

### 6. Automated Feature Tests (3)
- `tests/Feature/AttendanceAndCheckinTest.php`
- `tests/Feature/ParticipantDirectoryTest.php`
- `tests/Feature/OperationalReportingAndSettingsTest.php`

### 7. Browser Automation & Screenshots (11)
- `.runtime/verify_phase5_browser.py`
- `.hallmark/phase5/01_admin_login.png`
- `.hallmark/phase5/02_admin_dashboard_desktop.png`
- `.hallmark/phase5/03_attendance_desktop.png`
- `.hallmark/phase5/04_attendance_print_sheet.png`
- `.hallmark/phase5/05_participants_directory.png`
- `.hallmark/phase5/06_reports_desktop.png`
- `.hallmark/phase5/07_settings_desktop.png`
- `.hallmark/phase5/08_attendance_tablet.png`
- `.hallmark/phase5/09_attendance_mobile.png`
- `.hallmark/phase5/10_reports_mobile.png`

---

## Modified Files (8)

- `app/Models/AttendanceRecord.php` (Added new columns, status casts, histories relation, lock flags)
- `app/Models/TrainingSession.php` (Added attendance progress helpers, lock checks, lock relations)
- `app/Models/Participant.php` (Added masked ID helper, duplicate detection, relations)
- `app/Models/Company.php` (Added pending approvals count, sponsored participant relations)
- `app/Models/RegistrationParticipant.php` (Added checkinToken relation)
- `app/Models/SiteSetting.php` (Added get/set helpers and getCompanySettings() fallback structure)
- `app/Services/NotificationService.php` (Added retryOutbox and retryFailedNotifications methods)
- `routes/console.php` (Scheduled `notifications:retry` every 5 minutes)
- `routes/web.php` (Added printable attendance sheet route)
- `app/View/Composers/PublicLayoutComposer.php` (Bound full dynamic company settings to public views)
- `app/Filament/Widgets/TrainingOverview.php` (Updated capacity and session metrics)
- `app/Filament/Widgets/RegistrationOverview.php` (Updated active registrations and review metrics)
- `app/Filament/Widgets/FinanceOverview.php` (Distinguished simulated settlements from genuine revenue)
- `app/Filament/Resources/Registrations/RegistrationResource.php` (Added status histories relation manager)
- `app/Filament/Resources/Companies/CompanyResource.php` (Added pending review badges, CSV export, billing access controls)
- `app/Filament/Resources/Trainings/RelationManagers/SessionsRelationManager.php` (Added one-click operational attendance, print sheet, and CSV actions)

