# User Acceptance Testing (UAT) Test Plan

**Project:** Company Training Registration & Management System  
**Codebase:** `/home/hizal/Applications/trainingWeb`  
**Platform Stack:** PHP Laravel 13, MySQL 8.4 via Podman, Livewire 4, Filament 5, Tailwind CSS v4, Stripe PHP SDK v22, Stripe CLI v1.55.3  
**Design Systems:** Impeccable Design Guidelines & Hallmark v2.0.0 Corporate Design System  
**Target Audience Scope:** Corporate HR & Safety Officers, Older Adult Participants (Ages 50–70), Operations Staff, Finance Officers, and Training Coordinators  
**Execution Environment:** Local test environment (`http://127.0.0.1:8000` & `http://127.0.0.1:8000/admin`)  
**Payment Gateway Mode:** Stripe Sandbox / Test Mode strictly (`PAYMENT_LIVE_ENABLED=false`, `STRIPE_MODE=test`)  

---

## 1. Objectives & Scope

### 1.1 Primary Goals
1. Validate that real users—specifically first-time public visitors, older adults (aged 50–70), corporate training coordinators, and non-technical company staff—can successfully and comfortably navigate and accomplish all primary business goals.
2. Confirm that public registration, atomic seat reservation, corporate group registration, online Stripe test payment, and digital certificate verification function with complete transactional integrity.
3. Validate older-user accessibility: readable typography, scalable font preferences (Normal / Large / Extra Large), WCAG AA contrast, generous touch targets (>= 44x44px), reflow under 200% browser zoom, and zero horizontal overflow across responsive viewports (390px, 768px, 1024px, 1440px).
4. Verify administrative role-based access control (RBAC) across Super Administrator, Training Administrator, Registration Staff, Finance Staff, and Participant roles.
5. Provide a clear, actionable checklist for human supervisor acceptance testing.

### 1.2 Out of Scope
- Enabling live payment processing (strictly forbidden; test mode only).
- Public internet hosting or external network tunnelling.
- Automated fabrication of human supervisor sign-offs.

---

## 2. Testing Roles & Stakeholder Personas

| Role / Persona | Representative Profile | Core Responsibilities & UAT Objectives |
| :--- | :--- | :--- |
| **First-Time Public Visitor** | Prospective participant looking for occupational safety certification | Immediately understand site purpose, browse catalog, search/filter courses, read syllabus, review pricing and schedule, locate registration. |
| **Older Adult Participant (Ages 50–70)** | Senior technician / supervisor with visual or motor considerations | Read clear typography, toggle Large/Extra Large font scaling, switch Light/Dark mode, interact with large touch targets, complete forms without cryptic technical jargon. |
| **Self-Sponsored Individual** | Direct paying trainee | Complete 4-step wizard, proceed to Stripe hosted test checkout, pay with test card, receive instant confirmation, download PDF receipt, check status. |
| **Corporate Training Coordinator** | HR / Safety Officer registering cohorts | Register employee cohorts, submit company SSM and billing details, request HRD Corp grant claim processing, track group status awaiting approval. |
| **Training Administrator** | Operations manager | Oversee course catalog, schedule sessions, assign venues & instructors, monitor capacity, record attendance, approve completions, issue certificates. |
| **Registration Staff** | Administrative desk officer | Review pending participant applications, verify company sponsorship documents, approve/reject bookings, mark live attendance check-in. |
| **Finance Staff** | Accounts officer | Review payment transactions, verify receipts, inspect financial reports, initiate test refunds, perform reconciliation without editing curriculum. |
| **Super Administrator** | System owner | Full governance, site settings, staff management, audit logs, theme configuration, system oversight. |

---

## 3. Environment & Prerequisites

### 3.1 Local Service Infrastructure
- **Web Application:** `http://127.0.0.1:8000` via `./bin/php artisan serve --host=127.0.0.1 --port=8000`
- **Database Engine:** MySQL 8.4 LTS in Podman container `trainingweb-mysql` on `127.0.0.1:33060`
- **Stripe Webhook Forwarder:** Stripe CLI v1.55.3 executing `stripe listen --all-snapshot --forward-to 127.0.0.1:8000/payments/stripe/webhook`
- **Headless Browser Engine:** Playwright Chromium `/usr/bin/chromium`
- **Database Backups:** Full pre-test MySQL dump captured in `.runtime/backups/company_training_phase9_pre_backup.sql`

### 3.2 Staff Test Credentials
- **Super Administrator:** `uat.superadmin@example.test` / `UatPass2026!@#`
- **Training Administrator:** `uat.trainingadmin@example.test` / `UatPass2026!@#`
- **Registration Staff:** `uat.regstaff@example.test` / `UatPass2026!@#`
- **Finance Staff:** `uat.financestaff@example.test` / `UatPass2026!@#`
- **Participant (Forbidden from Admin):** `uat.participant@example.test` / `UatPass2026!@#`

---

## 4. Planned UAT Test Suites & Scenarios

### Suite 1: Public Website & Course Discovery
- **Scenario 1.1:** Headline, brand proposition, and purpose comprehension on homepage.
- **Scenario 1.2:** Catalogue discovery via header nav and hero CTA button.
- **Scenario 1.3:** Search functionality (keyword search with live debounce / Enter submission).
- **Scenario 1.4:** Category and location filters on catalogue.
- **Scenario 1.5:** Course detail inspection (title, objectives, target participants, duration, syllabus).
- **Scenario 1.6:** Price identification (clear display in Malaysian Ringgit `RM xxx.xx`).
- **Scenario 1.7:** Schedule, dates, venue location, and instructor details.
- **Scenario 1.8:** Real-time seat availability indicator.
- **Scenario 1.9:** Direct "Register Now" action.

### Suite 2: Older User Accessibility & Comfort (Ages 50–70)
- **Scenario 2.1:** Font size scaling: toggle "Large" and "Extra large" text sizing via header appearance popover.
- **Scenario 2.2:** Theme toggle: switch between Light Mode and Dark Mode; verify WCAG AA color contrast.
- **Scenario 2.3:** Touch target and clickable area sizing: buttons >= 44x44px or >= 38px height with ample padding.
- **Scenario 2.4:** Form input readability: comfortable input heights, clear placeholder contrast, distinct active focus ring.
- **Scenario 2.5:** 200% browser zoom reflow: test with zoomed viewport; verify no text truncation or broken layout.
- **Scenario 2.6:** Responsive viewports: 1440px desktop, 1024px landscape tablet, 768px portrait tablet, 390px mobile phone. Zero horizontal overflow required (`scrollWidth <= clientWidth`).

### Suite 3: Self-Sponsored Registration & Real Stripe Test Checkout
- **Scenario 3.1:** 4-step registration wizard for individual participant.
- **Scenario 3.2:** Input validation for participant name, NRIC/passport, email, and phone number.
- **Scenario 3.3:** Self-sponsored billing selection.
- **Scenario 3.4:** Order review, terms & conditions checkbox, privacy agreement checkbox.
- **Scenario 3.5:** Instant seat lock and registration reference generation (`REG-...`).
- **Scenario 3.6:** Transition to hosted Stripe Checkout (`https://checkout.stripe.com/`).
- **Scenario 3.7:** Payment execution using official Stripe test card (`4242 4242 4242 4242`, exp `12/34`, CVC `123`).
- **Scenario 3.8:** Return redirection to `/registration/payment/{ref}/return` with cryptographic signature.
- **Scenario 3.9:** Webhook arrival and database settlement (status: `confirmed`, payment: `succeeded`).
- **Scenario 3.10:** Official PDF receipt issuance and download (`/receipt/{number}/download`).
- **Scenario 3.11:** Registration status lookup via `/registration/status`.

### Suite 4: Corporate / Company-Sponsored Registration
- **Scenario 4.1:** Corporate registration wizard with multiple cohort participants.
- **Scenario 4.2:** Company details collection: Company Name, SSM Registration Number, PIC Name, Email, Phone, Billing Address.
- **Scenario 4.3:** Order submission with status `awaiting_approval` (HRD Corp claim / invoice workflow).
- **Scenario 4.4:** Administrator review in Filament back-office (`/admin/registrations`).
- **Scenario 4.5:** Administrator approval and confirmation.
- **Scenario 4.6:** Real-time seat capacity deduction.

### Suite 5: Complete Training Operational Lifecycle
- **Scenario 5.1:** Administrative creation of new training course and session.
- **Scenario 5.2:** Participant registration and payment settlement.
- **Scenario 5.3:** On-site attendance check-in (`/admin/attendance`) marked as `present`.
- **Scenario 5.4:** Training completion approval (`/admin/completions`) with criteria verification.
- **Scenario 5.5:** Digital certificate generation (`CERT-2026-xxxxxx`).
- **Scenario 5.6:** Public online certificate verification (`/verify-certificate/{token}`).
- **Scenario 5.7:** Post-training course evaluation & feedback submission (`/training-feedback/{token}`).
- **Scenario 5.8:** Operational and financial reporting export (`/admin/reports`).

### Suite 6: Staff Role Permissions & Separation of Duties (RBAC)
- **Scenario 6.1:** Super Administrator has unrestricted access across all resources.
- **Scenario 6.2:** Training Administrator can manage courses, sessions, venues, attendance; finance resources are restricted.
- **Scenario 6.3:** Registration Staff can manage registrations and participants; course curriculum editing is restricted.
- **Scenario 6.4:** Finance Staff can manage payments, receipts, refunds, and financial reports; training management is restricted.
- **Scenario 6.5:** Participant role is strictly forbidden from administrative panel (`/admin`).

### Suite 7: Error Handling & Fault Recovery
- **Scenario 7.1:** Submitting incomplete or invalid form inputs displays clear, human-friendly inline messages.
- **Scenario 7.2:** Visiting non-existent digital certificate verification link shows a polite "Certificate Not Found" page (zero raw exceptions).
- **Scenario 7.3:** Accessing registration status lookup with an invalid token displays "Verification link is invalid or expired" (zero raw exceptions).
- **Scenario 7.4:** Zero exposure of PHP stack traces, internal paths, or API secrets under all failure conditions.

---

## 5. Acceptance Criteria

| Criteria Area | Requirement for Technical PASS |
| :--- | :--- |
| **Functional Correctness** | 100% of defined critical user workflows execute successfully without blockers. |
| **Visual & UI Polish** | Conforms to Hallmark corporate aesthetic; clean typography, consistent spacing, no layout clipping. |
| **Older-User Usability** | Large & Extra Large font scaling functions cleanly; buttons >= 38px with >= 44px tap target; 200% zoom reflows. |
| **Multi-Device Support** | Zero horizontal overflow across 390px, 768px, 1024px, and 1440px viewports. |
| **Payment Security** | Stripe payments remain strictly in test mode (`PAYMENT_LIVE_ENABLED=false`). Verified webhooks and receipts. |
| **Role Enforcement** | 100% RBAC isolation enforced; unauthorized panel access properly blocked (HTTP 403 / redirect). |
| **Error Handling** | Polite, actionable feedback for invalid actions; zero unhandled PHP exceptions or stack traces. |
| **Automated Suite** | All 366 PHPUnit tests pass; Pint code style clean; Vite production asset compilation clean. |
| **Supervisor Readiness** | Clear, uncompleted UAT checklist prepared for actual human supervisor review. |

