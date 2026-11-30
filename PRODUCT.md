# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Implementation & Launch Readiness Summary

This application is the **MIROS Training Portal** (*Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS)*), currently evaluated for supervised local UAT and demonstration (`TRAINING_DEMO_SITE=true`). **It is NOT approved for public production launch** until remaining organizational decisions (`docs/next-sprint/ORGANIZATIONAL-DECISIONS.md`), rotated Stripe TEST/live credentials, approved external mail delivery, supervised scheduler/queue operation, and official MIROS programme/legal content are signed off.

Historical audit evidence, completion reports, production deployment documentation, and company registration engineering reports in `docs/` are preserved intact for auditability.

## Users

- **Corporate HR & Safety Coordinators (Current Scope)**: Submit multi-participant company-sponsored registrations, provide company billing contact details, await administrative review/approval, and monitor registration status.
- **Individual Participants (Current Scope)**: Discover training programmes, verify real-time seat availability, register individually (self-sponsored), settle local/test payments or download receipts, check status via magic link, view issued certificates, and submit course evaluations.
- **Operations Administrators & Training Staff (Current Scope)**: Manage programmes/sessions/venues/instructors/banners, review and decide corporate registrations under concurrency protection, verify organizations, confirm participant training completion independently, manage first-time certificate issuance and revocation, configure public website settings, and export operational CSV reports.

## Product Purpose

An enterprise training registration and management web application providing public course discovery, transactional seat reservation with pessimistic locking, dual sponsorship checkout flows (self-sponsored vs. corporate-sponsored), company directory verification, magic-link status lookup, staff-confirmed training completion tracking, and verifiable PDF certificate issuance.

## Visual World & Design Tokens (Aligned with `DESIGN.md`)

- **Public Institutional Portal**: Black (`#101010`), clean white and light paper (`#ffffff`, `#f5f6f7`, `#f0f1f3`), dark ink (`#1f2328`), institutional blue links (`#2169aa`), amber highlights (`#ffa500`, `#ffba18`), accessible dark amber action/focus tokens (`#865000`, `#805000`), and dedicated dark mode (`#171819`, `#222426`, `#ffba18`).
- **Staff Admin Workspace (Filament 5)**: Separately scoped calm teal (`#176b5b` / dark `#268b75`) and slate-navy (`#172b44`) workspace palette.
- **Typography**: `Portal Source Sans 3` / `Source Sans 3` across public pages and authentication screens, with system font-scale adjustments (`Normal`, `Large`, `Extra large`).
- **Accessibility & Touch Ergonomics**: Target WCAG 2.2 AA contrast ratios (`>= 4.5:1` body, `>= 3:1` large text), keyboard `:focus-visible` outlines, responsive layouts across `390px`, `768px`, `1024px`, and `1440px`, light/dark/system persistence, and `>= 44×44px` minimum interactive touch targets on primary public controls, appearance toggles, category filters, and carousel indicators.

## Capability Status by Audit Category

### 1. Implemented and Verified (Local & Isolated Regression Verified)

- **Backend & Frontend Stack**: PHP 8.5, Laravel 13, MySQL 8.4, Filament 5, Livewire 4, Blade, Tailwind CSS v4, Alpine.js, Vite, and Stripe PHP SDK (local/TEST simulation mode).
- **Programme Catalogue, Homepage & Detail Discovery**: Redesigned MIROS institutional homepage with responsive AVIF/WebP workshop photography, live searchable/filterable catalogue (`/trainings`), category filter pills, training details (`/trainings/{slug}`) with coherent session status/deadline badges, per-training `registration_instructions`, and brochure downloads.
- **Company Selection & New Company Registration Workflow**: Verified-only rate-limited public company directory search (`id`, `name` only), `"My company is not listed"` submission with `pending_verification` status, multi-tier duplicate detection (Malaysian SSM canonicalization, legal/core name normalization, branch/domain/phone possible-duplicate flagging), immutable `registrations.company_snapshot` for recurring annual corporate bookings, and Filament `/admin/companies` staff verification, correction, rejection, deactivation, and duplicate-resolution workflows.
- **Transactional Seat Reservation & Privacy**: Row-level database locking (`lockForUpdate`) during reservation and admin decision transitions; temporary seat holds on `awaiting_payment` and opt-in timed `awaiting_approval` bookings; booking-isolated participant rows so anonymous known-email submissions never expose or overwrite stored profiles; full submitted name rendering on confirmation.
- **Administrative Lifecycle Concurrency & Staff Access Controls**: Stale-model lock/reread verification and reviewed-state protection when approving, rejecting, or cancelling registrations; Filament staff account administration (`/admin/staff`) with session revocation (`RequireCurrentStaffAccess`) and central audit history (`/admin/audit-history`).
- **Attendance Management (Intentionally Retired from Active Scope)**: Attendance tracking, QR camera check-in, attendance roster print/CSV exports, attendance dashboard widgets, attendance reports, and participant attendance statuses have been intentionally retired from all active UI, routes, services, and permissions (`docs/attendance-removal/ATTENDANCE-REMOVAL-REPORT.md`). Historical database tables (`attendance_records`, `attendance_histories`, `participant_checkin_tokens`) and recovered records remain preserved untouched at the database layer with `AttendanceRecordPolicy` denying all active application access/writes.
- **Website Settings Communications**: Filament settings management (`ManageSettings`) persisting branding, company identity, `company.registration_instructions` (displayed on registration Step 1 and confirmation next steps), and `company.contact_info` (displayed on homepage `#contact` and registration status assistance), with XSS HTML escaping and clean omission when empty.
- **Staff-Confirmed Completion, First-Time Issuance & Verification**: Explicit authorized staff completion confirmation (`ManageTrainingCompletions` / `CertificateEligibilityService`) gating certificate eligibility on 7 mandatory criteria (session concluded, knowledge assessment if configured, financial clearance, confirmed registration, explicit staff-approved completion/exemption, course evaluation if configured, and unique issuance check) without auto-completing participants; private PDF certificate generation with verification QR code; public verification (`/verify-certificate/{token}`); participant certificate portal (`/my-certificates`); evaluations; and 8 operational CSV reports.

### 2. Partially Implemented / Awaiting Governance Sign-Off

- **Assessment Scoring & Approval (`AUD-005`)**: Trainings expose `has_assessment` and `passing_score` settings, while staff score entry, dual-control review, reassessment, and approval UI exist only as an isolated Stage 2A prototype (`docs/post-audit-repair/stage-2a-assessment-design.md`) awaiting company policy approval.
- **Non-Destructive Certificate Versioning (`AUD-007`)**: Active application blocks destructive certificate overwrite via unique constraints and an explicit service refusal gate; full `Valid` / `Superseded` / `Revoked` / `Expired` version chaining exists as an isolated Stage 2A prototype (`docs/post-audit-repair/stage-2a-certificate-versioning-design.md`) awaiting recovered database schema approval.
- **Recovered Reservation-Hold Reconciliation (`AUD-010`)**: Nine historical `held` rows in recovered development data require backup and explicit row-by-row business reconciliation sign-off rather than blind expiration.

### 3. Environment, Integration, and Launch Blockers

- **External Stripe Hosted TEST Checkout (`AUD-011`)**: Deliberately disabled (`STRIPE_CHECKOUT_ENABLED=false`) without authenticated Stripe test credentials; only local mocked/signed callback simulations are verified.
- **External Email Delivery (`AUD-012`)**: Local and staging configurations use the `log` mail driver (`array` in tests); outbox dispatch logs local transport writes only and does not prove external inbox delivery.
- **Supervised Scheduler & Queue Operation (`AUD-013`)**: Console schedules (`reservations:expire`, `notifications:retry`, `media:cleanup`, `payments:reconcile`) are defined in `routes/console.php`, but continuous host/cron supervision is not running in this evaluation environment.
- **Database Recovery Freshness & Launch Content (`AUD-014`, `AUD-015`)**: Origin snapshot freshness against older source storage remains unverified; fictional company details, demo courses, and demo legal notices (`privacy`/`terms`) remain active pending real company and legal sign-off.

### 4. Not Implemented / Unconfirmed Proposed Corporate Scope (`INV-002`)

The following capabilities do **not** exist in application routes, database schema, or Filament resources and must be treated strictly as unconfirmed candidate scope requiring explicit approval before specification or build:

- Sponsorship authorization document upload workflows.
- HRD Corp claim submission, grant tracking, or claim reconciliation workflows.
- Formal pro-forma invoice generation and corporate invoice tracking modules.

## Evidence & Verification Baseline

- **Application PHPUnit Suite**: **526 tests passing, 3,074 assertions** (0 failures, 0 errors, 0 skips) executed against isolated MySQL (`company_training_testing`) and isolated storage (`phpunit.xml` `STORAGE_NAMESPACE=testing`), including attendance-retirement regression coverage and staff-confirmed completion governance tests.
- **Combined Isolated F1 Assessment + Certificate Versioning Rehearsal**: **575 tests passing, 3,104 assertions** verified separately in `company_training_combined_testing` (kept off recovered databases pending DDL approval).
- **Browser & Accessibility Verification**: Real-Chromium Playwright end-to-end checks across public and all 18 Filament admin routes, WCAG 2.0/2.1 AA `axe-core` sweeps (0 violations), Light/Dark/System & text-scale reflow (`390px`–`1440px`), and non-inline touch target verification (`>= 44×44` CSS px).
- **Supply Chain & Formatting**: Zero npm production vulnerabilities; one low-severity Composer advisory (`laravel/framework 13.39.0` — `CVE-2026-128083`, fixed in `>=13.40.0`, awaiting explicit dependency-upgrade approval); Laravel Pint formatting verified; Vite 8 production build verified (`npm run build`).
