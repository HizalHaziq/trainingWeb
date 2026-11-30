# MIROS Training Portal — Next Sprint Changed Files

**23 November 2026 · Malaysia time**

Compared the final workspace against the verified pre-sprint source archive `.runtime/next-sprint/baseline/workspace.tar` (`SHA256SUMS` verified OK). Excluded ignored local runtime artifacts, dependencies, Git internals, framework caches, and logs. Zero migrations or bulk updates were applied to `company_training` or `company_training_staging`. Zero private environment credentials were modified.

## File inventory

| Status | Path |
|---|---|
| Updated | `app/Filament/Auth/Login.php` |
| Updated | `app/Filament/Pages/ManageAttendance.php` |
| Updated | `app/Filament/Resources/Users/UserResource.php` |
| Updated | `app/Filament/Widgets/RegistrationActivity.php` |
| Added | `app/Http/Middleware/RequireCurrentStaffAccess.php` |
| Updated | `app/Models/TrainingSession.php` |
| Updated | `app/Providers/Filament/AdminPanelProvider.php` |
| Updated | `app/Services/ReportService.php` |
| Updated | `app/Services/StaffAccountService.php` |
| Updated | `bootstrap/app.php` |
| Added | `docs/next-sprint/CHANGE-MANIFEST.md` |
| Added | `docs/next-sprint/COMBINED-REHEARSAL.patch` |
| Added | `docs/next-sprint/DEMO-GUIDE.md` |
| Added | `docs/next-sprint/NEXT-SPRINT-RESULTS.md` |
| Added | `docs/next-sprint/OPERATIONS-AND-UAT.md` |
| Added | `docs/next-sprint/ORGANIZATIONAL-DECISIONS.md` |
| Added | `docs/next-sprint/SCHEMA-PROMOTION.md` |
| Added | `docs/next-sprint/screenshots/after-home.png` |
| Added | `docs/next-sprint/screenshots/after-login-mobile.png` |
| Added | `docs/next-sprint/screenshots/f1-assessment-browser.png` |
| Added | `docs/next-sprint/screenshots/payment-report-after.png` |
| Added | `docs/next-sprint/screenshots/payment-report-before.png` |
| Added | `docs/next-sprint/screenshots/scanner-after.png` |
| Added | `docs/next-sprint/screenshots/scanner-before.png` |
| Added | `docs/next-sprint/test-evidence.json` |
| Added | `public/build/assets/app-5Bhm_dX7.css` |
| Removed | `public/build/assets/app-D3oHYOeL.css` |
| Removed | `public/build/assets/theme-BAzsQ9On.css` |
| Added | `public/build/assets/theme-CG8imyLO.css` |
| Updated | `public/build/manifest.json` |
| Updated | `resources/css/filament/admin/theme.css` |
| Updated | `resources/views/admin/attendance-print.blade.php` |
| Updated | `resources/views/filament/pages/manage-attendance.blade.php` |
| Updated | `resources/views/filament/pages/manage-completions.blade.php` |
| Updated | `resources/views/filament/pages/reports-page.blade.php` |
| Updated | `resources/views/livewire/public-training-registration.blade.php` |
| Updated | `resources/views/public/payment-checkout.blade.php` |
| Updated | `resources/views/public/registration-confirmation.blade.php` |
| Updated | `resources/views/public/registration-status.blade.php` |
| Updated | `tests/Feature/AttendanceAndCheckinTest.php` |
| Updated | `tests/Feature/CertificateAndEvaluationTest.php` |
| Updated | `tests/Feature/OperationalReportingAndSettingsTest.php` |
| Updated | `tests/Feature/RegistrationStatusAndNotificationTest.php` |
| Updated | `tests/Feature/StaffAdministrationTest.php` |
| Updated | `tests/Feature/StripePaymentAvailabilityTest.php` |

## Local rollback procedure

1. Verify archive integrity: `(cd .runtime/next-sprint/baseline && sha256sum -c SHA256SUMS)`.
2. Extract `.runtime/next-sprint/baseline/workspace.tar` into a private scratch directory first (do not extract directly over `.runtime/` or active storage).
3. Restore only the application source, views, CSS, tests, and `public/build/` assets listed above, then rebuild with `npm run build` if needed.
4. Restart the local server on port 8000 with `SESSION_DRIVER=file CACHE_STORE=file ./bin/php artisan serve --host=127.0.0.1 --port=8000 --no-reload --no-interaction`.
5. Do not touch `company_training` or `company_training_staging` unless under a separately authorized database restore review.

Machine-readable verification evidence: [test-evidence.json](test-evidence.json).
