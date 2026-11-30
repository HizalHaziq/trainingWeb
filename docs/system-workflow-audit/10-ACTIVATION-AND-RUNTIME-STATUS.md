# Activation and runtime status

**Inspection date:** 25 November 2026 MYT. **Main connection:** MySQL 8.4.13, schema company_training. **Staging:** company_training_staging, inspected through schema metadata. The workspace and /home/hizal/trainingWeb are distinct directories. The port 8000 PHP listener serves the latter. Audited application, route, config, migration and Blade files matched across both directories when compared. The workspace contains additional or changed test files.

## Evidence and safety scope

- Observed the 127.0.0.1:8000 listener, its serving source and a 200 for the static build manifest on that listener. Checked current configuration from that checkout and queried schema metadata and aggregate status using Laravel Boost read-only queries. The listener uses database sessions and database cache. To preserve protected records, fresh Chromium page checks used the serving source in a GET/HEAD-only mirror with an array session/cache, external browser requests blocked and MySQL session read-only. No application form was submitted to the protected main or staging database.
- Authenticated Chromium checks used an independently named, schema-only disposable MySQL database on a separate socket and synthetic users, a synthetic roster, applications and a generated PDF. No historical rows were cloned. Mail was trapped in the array transport and external payments were disabled. The framework tests used a second disposable database preloaded with empty schema definitions and role fixtures. No migrations were run in the audit.
- Existing reports were reviewed as historical evidence. The activation review described the previous missing-table state and an isolated rehearsal. The current main schema has since changed. Earlier browser reports about the attendance UI or activation warnings document their capture dates only. [Earlier activation review](../activation-review/COMPANY-PORTAL-AND-TRACKING-ACTIVATION.md) · [Historical browser index](../presentation-screenshot-index.md)

## Versions and environment

| Observation | Result |
| --- | --- |
| PHP listener and CLI | PHP 8.5.13. Serving process has a project extension scan directory. |
| Composer / installed runtime | Laravel 13.39.0, Filament 5.11.0, Livewire 4.4.8, Spatie Permission 8.3.2, Stripe PHP 22.0.1. |
| Installed frontend | Tailwind CSS 4.3.3. |
| Main config | Local environment, debug off, application timezone UTC and display Asia/Kuala_Lumpur. Database sessions with 60-minute lifetime, database cache, sync queue, array mailer. Config cache absent in serving checkout. |
| Migration ledger | Main 18 ran, zero pending. Staging 14 recorded and missing the four November migrations. Main has 50 tables and staging 46. |
| Main payment policy | Stripe provider in TEST mode. External checkout flag and local checkout configuration gate pass. Live flag off. Global gateway mode reports sandbox. Simulation available locally. Active provider forwarding and connectivity were not established in this audit. |
| Main storage dependencies | Poppler pdfinfo and pdfdetach available. No configured or detected ClamAV scanner. Private certificate storage is required for downloads. |
| Main workflow population | No coordinator, employee relationship, tracking credential or manually sourced certificate rows at inspection. Existing certificates and registration/payment states were present. Payment aggregates included only test, sandbox and simulated records. Outbox aggregate had sent records under the configured transport semantics. |

[Auth config](../../config/auth.php#L40) · [Training config](../../config/training.php#L10) · [Payment config](../../config/payment.php#L12) · [File disks](../../config/filesystems.php#L38) · [Outbox semantics](09-NOTIFICATIONS-AND-INTEGRATIONS.md)

## Activation gates

| Feature | Main | Staging / exact gate | Fresh evidence |
| --- | --- | --- | --- |
| Public pages, programme dates and registration entry | Active | Base training and session schema. Publication and eligibility checked per date. | Chromium rendered home, catalogue, upcoming catalogue, a programme dates section and the selected registration page. |
| Company Portal and onboarding | Schema active | Inactive on staging. Requires company_coordinators, company_employees, company_recovery_requests and companies.verification_status via CompanyCoordinator::supportsCompanyPortalSchema. | On main read-only mirror, /company/login had an enabled password field and /company/register had two. The warning “Company Portal sign-in and account registration are awaiting activation” was absent. Unauthenticated portal pages redirected to sign-in. |
| Company directory extended verification | Active | Staging lacks verification_status and related November extensions. Legacy schema falls back to legacy behavior. | Main schema metadata. Synthetic Companies list and pending company record rendered. |
| Individual tracking | Schema active | Inactive on staging. Requires registration_access_credentials. The per-booking gate additionally requires an eligible booking and an issued/current code. | On main mirror the reference and password-masked access-code form rendered. “Online tracking is awaiting activation” was absent. Unauthenticated result redirected to the form. |
| Staff Filament | Route and public sign-in active | Requires active/verified authorized account and corresponding resource permission. | Main mirror redirected protected routes to sign-in. Synthetic authorized admin loaded dashboard, registrations, companies, session management, payments, certificates, completions, reports, staff, audit and settings. |
| Employee directory and company PDFs/ZIP | Schema active, authenticated behavior isolated | Staging portal inactive. Individual tenant approval and authorized sponsored records/files required. | Synthetic browser signed in, opened dashboard, active/former directories, roster booking, history and coordinators. Opened/cancelled employee removal dialog. Authenticated PDF request returned 200 and PDF bytes. Bulk UI yielded a ZIP containing the PDF. |
| Manual certificates | Source metadata active on main | Staging lacks source columns. The upload service can fall back to ordinary certificate fields, so source metadata and audit parity are unavailable there. The audit did not exercise a staging upload. | Main column metadata and isolated manual-upload tests. No main manual certificate was issued or opened. |
| Participant email access, staff email reset and delivery | Routes/code available, inbox delivery unavailable under array mail | Requires an approved real delivery transport and operational provisioning. Company recovery remains staff-assisted. | Main certificate lookup page rendered. Synthetic mail/outbox tests verified dispatch semantics and retry. No external delivery. |
| Attendance | Retired | Legacy tables/grants remain in inspected schemas. No active check-in or panel. | Main mirror /admin/attendance returned 404. Isolated retirement tests verify route/report behavior. |
| Live payment and release readiness | Disabled for the observed main setup | Production Stripe is blocked by application. Billplz live has separate explicit policy gates. | Source and sanitized config checks. No payment was submitted. |
| Scheduler, reconciliation and retry | Registered in code | Depends on an actual supervised scheduler, provider connectivity and transport. | No matching active process or timer observed from the inspected user/system context. This observation cannot establish past or external runs. |

[Portal schema](../../app/Models/CompanyCoordinator.php#L58) · [Company schema](../../app/Models/Company.php#L65) · [Tracking gate](../../app/Services/RegistrationAccessService.php#L21) · [Manual source schema](../../app/Models/Certificate.php#L80) · [Payment availability](../../app/Services/Payment/PaymentService.php#L25) · [Schedules](../../routes/console.php#L7)

Four staging-pending migrations:

1. 2026_11_23_120000_extend_companies_for_verification_and_duplicate_control
2. 2026_11_23_180000_create_company_portal_tables
3. 2026_11_23_180100_extend_certificates_for_manual_upload_and_source
4. 2026_11_23_230802_create_registration_access_credentials_table

## Test and browser observations

The first isolated suite attempt exposed missing harness prerequisites (role fixtures and PHP intl/iconv). After matching those prerequisites and retaining read-only controls for protected schemas, the 13 selected feature classes passed **182 tests and 1,515 assertions**. They covered public/catalogue, booking, tracking, company selection/portal, manual PDF, attendance retirement, completion, Stripe with mocked client, authorization, notifications and operational settings/reporting. A second selection of nine classes covered 64 more cases across admin schedules, access, registration, certificate versioning and Stripe availability. One first run needed a missing temporary file-session directory. After creating that directory, the focused retry passed. In total, 246 distinct test cases passed across the two selections and the focused retry. Both selections used the current main schema shape without executing migrations. [CompanyPortalTest](../../tests/Feature/CompanyPortalTest.php) · [RegistrationTrackingTest](../../tests/Feature/RegistrationTrackingTest.php) · [ManualCertificateUploadTest](/run/media/hizal/3580ab09-4896-4a71-8c51-18b81d10ec1a/@home/hizal/trainingWeb/tests/Feature/ManualCertificateUploadTest.php) (workspace test) · [StripePaymentIntegrationTest](../../tests/Feature/StripePaymentIntegrationTest.php)

Fresh main browser captures of sign-in and tracking and synthetic captures of the removal modal and admin screens were kept in the audit's private temporary evidence directory. They use no private business documents or access-code screenshots. A fresh isolated browser submitted a paid self-sponsored booking, read the one-time access code and unlocked its status from a new context. No checkout was initiated. The synthetic admin opened the registration approval confirmation and reviewed a pending company. Approval and verification mutations were covered by synthetic services/tests. The audit did not use authenticated main staff or company accounts.

### Browser captures

- [Main company sign-in](/tmp/miros-workflow-audit-nzd1gg60/main-company-login.png)
- [Main tracking form](/tmp/miros-workflow-audit-nzd1gg60/main-tracking.png)
- [Synthetic employee removal dialog](/tmp/miros-workflow-audit-nzd1gg60/isolated-employee-removal.png)
- [Synthetic approval confirmation](/tmp/miros-workflow-audit-nzd1gg60/isolated-approve-registration.png)
- [Synthetic training session management](/tmp/miros-workflow-audit-nzd1gg60/isolated-admin-training-sessions.png)
