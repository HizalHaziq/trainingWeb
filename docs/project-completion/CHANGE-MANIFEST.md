# MIROS Training Portal changed files

Compared the final workspace with the verified pre-change source archive. Git main had no tracked baseline. This list covers application source, development configuration, tests, compiled assets and the completion package. Local runtime caches and logs, ignored QA copies, dependencies and Git internals are outside the inventory. The recovered schema has no application migration changes.

The private `.env` change is limited to the display name. No credentials are included here. The signed-in demo data and screenshots use disposable fixtures. The rehearsal patches contain the separate or combined schema candidates for review.

## File inventory

| Status | Path |
|---|---|
| Updated | `.env` |
| Updated | `.env.example` |
| Updated | `README.md` |
| Updated | `app/Filament/Pages/ManageAttendance.php` |
| Updated | `app/Filament/Pages/ReportsPage.php` |
| Added | `app/Filament/Resources/AuditLogs/AuditLogResource.php` |
| Added | `app/Filament/Resources/AuditLogs/Pages/ManageAuditLogs.php` |
| Updated | `app/Filament/Resources/Certificates/CertificateResource.php` |
| Updated | `app/Filament/Resources/Certificates/Pages/ListCertificates.php` |
| Updated | `app/Filament/Resources/Registrations/RegistrationResource.php` |
| Updated | `app/Filament/Resources/Trainings/TrainingResource.php` |
| Added | `app/Filament/Resources/Users/Pages/ManageUsers.php` |
| Added | `app/Filament/Resources/Users/UserResource.php` |
| Updated | `app/Models/Registration.php` |
| Updated | `app/Models/SiteSetting.php` |
| Updated | `app/Models/TrainingSession.php` |
| Updated | `app/Policies/UserPolicy.php` |
| Updated | `app/Services/AttendanceService.php` |
| Updated | `app/Services/BookingService.php` |
| Updated | `app/Services/CertificateEligibilityService.php` |
| Updated | `app/Services/CertificateNumberService.php` |
| Updated | `app/Services/CertificatePdfService.php` |
| Updated | `app/Services/NotificationService.php` |
| Updated | `app/Services/Payment/PaymentService.php` |
| Updated | `app/Services/Payment/ReceiptService.php` |
| Updated | `app/Services/Payment/StripeCheckoutService.php` |
| Updated | `app/Services/Payment/StripePaymentService.php` |
| Updated | `app/Services/RegistrationStatusService.php` |
| Updated | `app/Services/ReportService.php` |
| Added | `app/Services/StaffAccountService.php` |
| Added | `app/Support/AttendanceQrFrame.php` |
| Updated | `config/app.php` |
| Updated | `config/payment.php` |
| Updated | `config/training.php` |
| Added | `docs/project-completion/CERTIFICATE-VERSIONING-REHEARSAL.patch` |
| Added | `docs/project-completion/CHANGE-MANIFEST.md` |
| Added | `docs/project-completion/COMBINED-SCHEMA-REHEARSAL.patch` |
| Added | `docs/project-completion/F1-REHEARSAL.patch` |
| Added | `docs/project-completion/FINAL-COMPLETION-REPORT.md` |
| Added | `docs/project-completion/SCHEMA-REHEARSALS.md` |
| Added | `docs/project-completion/screenshots/after-attendance.png` |
| Added | `docs/project-completion/screenshots/after-dashboard.png` |
| Added | `docs/project-completion/screenshots/after-home.png` |
| Added | `docs/project-completion/screenshots/after-login-mobile.png` |
| Added | `docs/project-completion/screenshots/after-login.png` |
| Added | `docs/project-completion/screenshots/after-staff.png` |
| Added | `docs/project-completion/screenshots/before-home.png` |
| Added | `docs/project-completion/screenshots/before-login-mobile.png` |
| Added | `docs/project-completion/screenshots/before-login.png` |
| Added | `docs/project-completion/screenshots/f1-assessment-browser.png` |
| Added | `docs/project-completion/test-evidence.json` |
| Removed | `public/build/assets/app-BFAGrGDB.css` |
| Added | `public/build/assets/app-D3oHYOeL.css` |
| Added | `public/build/assets/theme-BAzsQ9On.css` |
| Removed | `public/build/assets/theme-Ccbc0pgg.css` |
| Updated | `public/build/manifest.json` |
| Added | `resources/views/filament/pages/attendance-badge.blade.php` |
| Updated | `resources/views/filament/pages/manage-attendance.blade.php` |
| Updated | `resources/views/filament/pages/manage-completions.blade.php` |
| Updated | `resources/views/filament/pages/reports-page.blade.php` |
| Added | `resources/views/filament/pages/staff-role-permissions.blade.php` |
| Updated | `resources/views/public/registration-confirmation.blade.php` |
| Updated | `resources/views/public/registration-status.blade.php` |
| Updated | `tests/Feature/AdminQueryPerformanceTest.php` |
| Updated | `tests/Feature/AdminStabilityTest.php` |
| Updated | `tests/Feature/AttendanceAndCheckinTest.php` |
| Updated | `tests/Feature/CertificateAndEvaluationTest.php` |
| Updated | `tests/Feature/NotificationRenderingTest.php` |
| Updated | `tests/Feature/RegistrationStatusAndNotificationTest.php` |
| Added | `tests/Feature/StaffAdministrationTest.php` |
| Updated | `tests/Feature/Stage2cNotificationDeliveryTest.php` |
| Updated | `tests/Feature/Stage2cSchedulerReliabilityTest.php` |

## Local rollback and evidence

The owner-only source archive is `.runtime/project-completion/baseline/workspace.tar`. The sibling `SHA256SUMS` file records the verified archive digest. Extract into a private scratch directory first, compare the files listed above, and copy back only the approved source and asset scope. The original MySQL snapshot and restore evidence are in owner-only runtime directories. Preserve recovered data and Git refs when switching source revisions.

The machine-readable evidence lists final test counts, browser results, and the database and file preservation checks. [Test evidence](test-evidence.json)
