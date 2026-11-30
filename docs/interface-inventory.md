# Complete Interface Inventory

This document catalogues every public and administrator interface in the Company Training Registration & Management System, establishing surface classification, route mappings, view templates, target modes (Persuade, Operate, Read), and Impeccable redesign focus areas.

---

## 1. Public Surfaces

| Interface | Route / URL | Blade Template(s) | Mode | Key Functions & Components | Redesign Focus |
|---|---|---|---|---|---|
| **Public Homepage** | `/` | `resources/views/public/home.blade.php`<br>`resources/views/layouts/public.blade.php` | Persuade | Dynamic banner carousel, featured trainings, category cards, trust indicators, quick course search bar | Eliminate AI clichés (stacked icon containers, uppercase eyebrows, nested cards), tighten 1280x800 fold rhythm, ensure ≥4.5:1 contrast on placeholder text. |
| **Training Catalogue** | `/trainings` | `resources/views/public/catalogue.blade.php`<br>`resources/views/livewire/training-catalogue.blade.php` | Persuade | Category filter pills, keyword search, price/session metadata, responsive grid, pagination | Clean filter controls, high-contrast badges, tabular numbers for pricing (`RM X.XX`), smooth Livewire state updates. |
| **Training Details** | `/trainings/{slug}` | `resources/views/public/training.blade.php` | Persuade | Course overview, syllabus, instructor bio, upcoming sessions table, dynamic seat availability pills | Asymmetric 2-column layout (content vs. sticky booking rail), clear session date cards, instant "Register" CTA triggers. |
| **Registration Wizard** | `/trainings/{slug}/register/{session}` | `resources/views/public/register.blade.php`<br>`resources/views/livewire/public-training-registration.blade.php` | Operate | 4-step wizard: 1. Session Tier, 2. Participant Repeater, 3. Sponsorship & Billing, 4. Pro-Forma Review & Seat Lock | Crisp step progression bar, validation error banners, 44px touch targets, clean summary ledger without nested cards. |
| **Registration Confirmation** | `/registration/confirmation/{reference}` | `resources/views/public/registration-confirmation.blade.php` | Operate | Reference badge (`REG-...`), 15-minute reservation timer, payment instructions, simulated checkout, PDF/print link | Clear payment instruction typography, high-contrast status badge, single-click copy reference button, printable view. |
| **Registration Status Tracking** | `/registration/status` | `resources/views/public/registration-status.blade.php` | Operate | Reference number lookup form, email magic link requester, rate limit messaging | Minimalist search card, clear recovery links, instant feedback. |
| **Magic Token Verification** | `/registration/status/verify` | `resources/views/public/registration-status.blade.php` | Operate | Authenticated registration overview, participant list, payment status badge, download receipt/invoice | High-contrast status timeline, attendee details table, pro-forma breakdown. |
| **Information & Policies** | `/information/{page}` | `resources/views/public/information.blade.php` | Read | Terms & conditions, privacy policy, refund policy, FAQ | Optimal reading column width (65ch), high-contrast headings, accessible typography. |

---

## 2. Shared Public Shell Components

| Component | Blade Template | Purpose | Redesign Focus |
|---|---|---|---|
| **Global Header** | `resources/views/components/public-header.blade.php` | Navigation bar, search shortcut, status lookup link, mobile drawer toggle | Touch target compliance (≥44px), clean mobile drawer animation, active link indicators. |
| **Global Footer** | `resources/views/components/public-footer.blade.php` | Brand identity, category links, legal links, accreditation badges, copyright | Clean typographic hierarchy, WCAG AA contrast (≥4.5:1), no undersized legal text (<11px). |
| **Brand Logo** | `resources/views/components/brand-logo.blade.php` | Scalable vector mark and company wordmark | Crisp vector rendering at all scales. |
| **Flash Messages** | `resources/views/components/flash-messages.blade.php` | Success, warning, and error toast alerts | High-contrast semantic colors, clean dismissal trigger. |

---

## 3. Administrator Surfaces (Filament 5)

| Interface | Route / URL | Component / Page Class | Mode | Functions & Redesign Focus |
|---|---|---|---|---|
| **Admin Login** | `/admin/login` | `App\Filament\Auth\Login` | Operate | Brand logo, email/password inputs, remember me, error alerts. Clean input styling, visible focus-visible outline. |
| **Admin Dashboard** | `/admin` | `App\Filament\Pages\Dashboard`<br>Widgets: `TrainingOverview`, `FinanceOverview`, `RegistrationOverview`, `AttendanceOverview`, `OperationsQuickLinks` | Operate | Operational metric cards, active session capacity meters, quick link action bars. Remove card-in-card nesting, tabular numerals for currency and metrics. |
| **Training Programme Management** | `/admin/trainings`<br>`/admin/trainings/create`<br>`/admin/trainings/{record}/edit` | `App\Filament\Resources\TrainingResource` | Operate | Programme list table, category filters, rich text syllabus editor, session relation manager. Streamlined form layout and table density. |
| **Category Management** | `/admin/training-categories` | `App\Filament\Resources\TrainingCategoryResource` | Operate | Category listing, slug generation, active toggle, ordering. High-contrast badges, compact table. |
| **Banner Management** | `/admin/banners` | `App\Filament\Resources\BannerResource` | Operate | Hero banner list, image upload, CTA links, display order. Clean image preview thumbnails, order management. |
| **Venue Management** | `/admin/venues` | `App\Filament\Resources\VenueResource` | Operate | Venue list, classroom capacity, address, map link. Clear capacity indicators, contact data table. |
| **Instructor Management** | `/admin/instructors` | `App\Filament\Resources\InstructorResource` | Operate | Instructor profiles, credentials, assigned courses. Clean card/table presentation, credential tags. |
| **Registration Management** | `/admin/registrations`<br>`/admin/registrations/{record}` | `App\Filament\Resources\RegistrationResource` | Operate | Registration table, status badges, payment state management, participant breakdown, cancellation/approval modal. |
| **Company Management** | `/admin/companies` | `App\Filament\Resources\CompanyResource` | Operate | Corporate client directory, HRD Corp registration numbers, contact person data, linked registrations. |
| **Participant Management** | `/admin/participants`<br>`/admin/participants/{record}` | `App\Filament\Resources\ParticipantResource` | Operate | Comprehensive participant registry, IC/Passport numbers, dietary requirements, attendance records. |
| **Attendance Operations** | `/admin/attendance` | `App\Filament\Pages\ManageAttendance` | Operate | Session selector, live attendance check-in toggle, QR code verification modal, statistics bar. |
| **Printable Attendance Sheet** | `/admin/attendance/print/{session}` | `resources/views/admin/attendance-print.blade.php` | Read | Print-optimized clean roster table with signature columns, session meta, and training venue details. |
| **Operations Reports** | `/admin/reports` | `App\Filament\Pages\ReportsPage` | Operate | Date range filters, revenue summary, participant demographics, attendance percentage charts, CSV export triggers. |
| **Website Settings** | `/admin/website-settings` | `App\Filament\Pages\ManageSettings` | Operate | Site metadata, contact phone/email, emergency hotline, bank transfer instructions, simulated payment toggle. |
| **Custom Admin Styles** | Injected via Filament panel | `resources/views/filament/custom-styles.blade.php` | Operate | Custom scrollbar, caret tinting, tabular numeral enforcement, focus ring standardization across all Filament components. |

