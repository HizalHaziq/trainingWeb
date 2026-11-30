# Exact Changed-File Manifest & Promotion Allowlist

Comparing isolated working copy `.runtime/miros-portal-app` against unmodified normal source `/home/hizal/trainingWeb` (`88` changed/added entries across `app/`, `resources/`, `bootstrap/`, `tests/`, and `public/`, of which **`78` reviewed allowlisted files** enter `miros-visual-promotion.patch`).

---

## 1. Visual-Only Promotion Allowlist (Candidate Package for Review)

These files belong in `miros-visual-promotion.patch` after organizational approval of MIROS branding/copy and target staging verification:

### A. Design Tokens, Stylesheets & Brand SVG Assets (9 files)
- `resources/css/tokens.css`
- `resources/css/app.css`
- `resources/css/institutional-tokens.css`
- `resources/css/institutional.css`
- `resources/css/filament/admin/theme.css`
- `public/images/brand.svg`
- `public/images/favicon.svg`
- `public/images/public-logo.svg`
- `public/images/training-fallback.svg`
- *(Run `npm run build` cleanly on the approved target rather than copying raw hashed `public/build/assets/*` filenames across environments.)*

### B. Public, Participant, Booking, Error & Email Presentation Blade Views (40 files)
- `resources/views/components/public-layout.blade.php`
- `resources/views/components/portal-header.blade.php`
- `resources/views/components/portal-carousel.blade.php`
- `resources/views/components/training-card.blade.php`
- `resources/views/components/emails/layout.blade.php`
- `resources/views/emails/layout.blade.php`
- `resources/views/emails/registration-received.blade.php`
- `resources/views/emails/pending-payment-instructions.blade.php`
- `resources/views/emails/payment-received.blade.php`
- `resources/views/emails/payment-failed.blade.php`
- `resources/views/emails/certificate-issued.blade.php`
- `resources/views/emails/certificate-revoked.blade.php`
- `resources/views/emails/feedback-invitation.blade.php`
- `resources/views/errors/layout.blade.php`
- `resources/views/livewire/training-catalogue.blade.php`
- `resources/views/livewire/public-training-registration.blade.php`
- `resources/views/public/home.blade.php`
- `resources/views/public/catalogue.blade.php`
- `resources/views/public/training.blade.php`
- `resources/views/public/training-media.blade.php`
- `resources/views/public/coming-soon.blade.php`
- `resources/views/public/information.blade.php`
- `resources/views/public/registration-confirmation.blade.php`
- `resources/views/public/registration-status.blade.php` *(includes participant attendance/completion/certificate progress view and mobile sponsorship wrap fix)*
- `resources/views/public/my-certificates.blade.php`
- `resources/views/public/certificate-verify.blade.php`
- `resources/views/public/certificate-verify-not-found.blade.php`
- `resources/views/public/course-feedback.blade.php`
- `resources/views/public/payment-checkout.blade.php`
- `resources/views/public/payment-return.blade.php`
- `resources/views/public/stripe-payment-status.blade.php`
- `resources/views/admin/attendance-print.blade.php`
- `resources/views/filament/brand.blade.php`
- `resources/views/filament/pages/manage-attendance.blade.php`
- `resources/views/filament/pages/manage-completions.blade.php`
- `resources/views/filament/pages/manage-settings.blade.php`
- `resources/views/filament/pages/reports-page.blade.php`
- `resources/views/filament/widgets/operations-quick-links.blade.php`
- `resources/views/filament/widgets/work-queue.blade.php` *(semantic `<ul>/<li>` fix resolving `axe` `definition-list`/`dlitem`)*
- `resources/views/vendor/filament/components/pagination/index.blade.php` *(added view override setting table-specific `aria-label` to resolve `axe` `landmark-unique` without modifying `vendor/`)*

### C. Narrowly Scoped Filament Navigation & Table Accessibility Configuration (14 PHP files)
- `app/Filament/Pages/ManageAttendance.php` (`$navigationGroup = 'Training Delivery'`)
- `app/Filament/Pages/ManageSettings.php` (`$navigationGroup = 'Administration'`)
- `app/Filament/Pages/ManageTrainingCompletions.php` (`$navigationGroup = 'Training Delivery'`)
- `app/Filament/Pages/ReportsPage.php` (`$navigationGroup = 'Administration'`)
- `app/Filament/Resources/Banners/BannerResource.php` (`$navigationGroup = 'Administration'`, `$navigationLabel = 'Website announcements'`)
- `app/Filament/Resources/Certificates/CertificateResource.php` (`$navigationGroup = 'Training Delivery'`)
- `app/Filament/Resources/Companies/CompanyResource.php` (`$navigationGroup = 'Registration Management'`, `$navigationLabel = 'Organizations'`)
- `app/Filament/Resources/Instructors/InstructorResource.php` (`$navigationGroup = 'Training Management'`)
- `app/Filament/Resources/Participants/ParticipantResource.php` (`$navigationGroup = 'Registration Management'`)
- `app/Filament/Resources/Payments/PaymentResource.php` (`$navigationGroup = 'Administration'`, `$navigationLabel = 'Payment records'`)
- `app/Filament/Resources/TrainingCategories/TrainingCategoryResource.php` (`$navigationGroup = 'Training Management'`)
- `app/Filament/Resources/TrainingEvaluations/TrainingEvaluationResource.php` (`$navigationGroup = 'Training Delivery'`, `$navigationLabel = 'Training feedback'`)
- `app/Filament/Resources/Trainings/TrainingResource.php` (`$navigationGroup = 'Training Management'`, `$navigationLabel = 'Training programmes'`)
- `app/Filament/Resources/Venues/VenueResource.php` (`$navigationGroup = 'Training Management'`)

---

## 2. Narrow Scope-Exception PHP Files (Explicit Line-Level Review Required Before Promotion)

Four PHP files sit outside pure navigation labels and require explicit reviewer approval along with the promotion patch:

1. `app/Providers/Filament/AdminPanelProvider.php`
   - Updated panel color `Color::Amber`, 4 navigation group order (`Training Management`, `Registration Management`, `Training Delivery`, `Administration`), and `Table::configureUsing(...)->recordActionsColumnLabel(__('Actions'))` to eliminate `empty-table-header` accessibility violations across Filament resource tables. Zero middleware/auth changes.
2. `app/Services/RegistrationStatusService.php`
   - Added 3 eager-loading relations inside `getRegistrationsForEmail()`: `'registrationParticipants.attendance'`, `'registrationParticipants.completionRecord'`, and `'registrationParticipants.certificate'` to support the participant dashboard progress view without N+1 queries. Zero authorization or query-scoping changes.
3. `app/Filament/Auth/RequestPasswordReset.php` & `app/Filament/Resources/Registrations/RegistrationResource.php`
   - Copy/label adjustments checking `in_array(config('mail.default'), ['array', 'log'], true)` so staff modals/notifications do not falsely promise inbox email delivery when SMTP is disabled. No rate limit, audit log, token generation, or approval logic changed.

---

## 3. Accompanying Test-Suite Copy Updates (11 files)

These test edits retain all security, authorization, escaping, seat-hold, and workflow assertions while matching updated MIROS Training Portal copy and status terminology:
- `tests/Feature/AccessibleInterfaceTest.php`
- `tests/Feature/AdminStabilityTest.php`
- `tests/Feature/AuthenticationTest.php`
- `tests/Feature/CertificateAndEvaluationTest.php`
- `tests/Feature/NotificationRenderingTest.php`
- `tests/Feature/PhaseEightAuditTest.php`
- `tests/Feature/PostAuditCompletionLifecycleTest.php`
- `tests/Feature/PublicWebsiteTest.php`
- `tests/Feature/RegistrationBookingTest.php`
- `tests/Feature/RegistrationStatusAndNotificationTest.php`
- `tests/Feature/TrainingCatalogueTest.php`

---

## 4. Preview-Only & Isolation Files (MUST NOT BE PROMOTED)

Never copy or merge these files into normal or staging applications:
- `app/Providers/UiThemeIsolationServiceProvider.php` (added)
- `bootstrap/ui_theme_phpunit_bootstrap.php` (added)
- `bootstrap/ui_theme_prebootstrap_guard.php` (added)
- `bootstrap/app.php` (isolation hook only)
- `bootstrap/providers.php` (isolation provider registration only)
- `bootstrap/cache/services.php` (preview compiled cache)
- `public/index.php` (prebootstrap guard include)
- `public/build/*` (built preview Vite artifacts; regenerate via `npm run build` in target)
- `.env`, `.env.testing`, `phpunit.xml`, `artisan`
- `.runtime/miros-portal/*`, `DESIGN.md`, `PRODUCT.md`, `.impeccable/*`
