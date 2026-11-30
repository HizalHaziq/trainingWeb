# Phase 4 — Participant Registration & Seat Booking System

Implemented in the existing Laravel 13 application on 28 October 2026 (Asia/Kuala_Lumpur). Local development only; nothing was deployed to production. Pre-migration MySQL database and storage backups were created prior to applying schema changes.

---

## 1. Executive Summary

Phase 4 delivers an end-to-end, concurrency-safe participant registration and seat booking engine for the Company Training Registration & Management System. The implementation replaces the temporary "coming-soon" placeholders with a responsive, multi-step public registration wizard, MySQL row-locking reservation management, enumeration-resistant status tracking, resilient outbox email notifications, and administrative management in Filament 5.

All existing training programmes, sessions, venues, instructors, media assets, user accounts, and historical fixtures (`REG-LOCAL-FIXTURE-001`, `PAY-LOCAL-FIXTURE-001`) have been preserved.

---

## 2. Implemented Features

### Public Multi-Step Registration (`/trainings/{slug}/register/{session}`)
- **Step 1 — Training Selection & Review**: Displays training details, hero thumbnail, date, time in Malaysia Time (MYT), delivery mode (physical venue or online platform), duration, pricing per participant in Malaysian Ringgit (MYR), and real-time available capacity.
  - Server-side validation rejects unpublished programmes, draft sessions, cancelled/postponed schedules, closed registrations, past deadlines, and sold-out sessions.
- **Step 2 — Participant Information**: Dynamic participant repeater supporting both single and multi-participant (group) applications up to a configurable maximum (`config('training.max_group_participants', 10)`).
  - Validates full name, email address, Malaysian phone format (`01x-xxxxxxx` or international E.164), optional job title, and optional identification number.
  - Enforces distinct emails within the same application to prevent accidental duplicate entries.
- **Step 3 — Sponsorship**: Toggle between **Self-sponsored** and **Company-sponsored**.
  - Company sponsorship collects company name, registration number (SSM), contact person, official email, contact phone, and optional billing address.
  - Automatically associates or provisions the company in the database.
- **Step 4 — Review & Calculation**: Displays an itemized breakdown of participants, schedule, pricing calculated strictly server-side (never trusting browser values), terms and conditions checkbox, and personal data privacy notice acknowledgement.
- **Step 5 — Submission & Confirmation**: Creates registration atomically and redirects to `/registration/confirmation/{reference}` with a unique reference (e.g. `REG-20261028-XXXXXX`), participant summary, payment instructions, and next steps.
  - Public registration reference is non-sequential and cryptographically random.

### Concurrency-Safe Seat Reservation Engine (`BookingService`)
- **Row-Level MySQL Locking**: Uses database transactions with `SELECT ... FOR UPDATE` on `training_sessions` during capacity evaluations to prevent race conditions when multiple users contest the final seat.
- **Explicit Reservation States**:
  - `Held`: Temporary hold while payment or corporate review is pending.
  - `Committed`: Confirmed seat reservation.
  - `Released`: Manually cancelled or rejected reservation.
  - `Expired`: Automatically timed-out reservation released by scheduler.
- **Explicit Registration States**:
  - `Pending Approval`: Corporate registrations awaiting administrative verification.
  - `Awaiting Payment`: Self-sponsored paid trainings awaiting payment.
  - `Confirmed`: Paid, free, or approved registrations.
  - `Rejected`: Denied by staff with a recorded reason.
  - `Cancelled`: Cancelled by applicant or staff with a recorded reason.
  - `Completed`: Post-session completion state.
- **Holding Policies**:
  - Configurable 15-minute temporary hold (`config('training.seat_hold_minutes', 15)`) for self-sponsored paid trainings.
  - Configurable 48-hour hold (`config('training.company_approval_hold_hours', 48)`) for company-sponsored applications pending staff review.
  - Free trainings (`price === 0`) transition atomically to `Confirmed` registration and `Committed` reservation upon submission.
- **Idempotency Safeguards**: Browser retries and duplicate form clicks are protected by client-generated `idempotency_key` tokens verified within the database transaction.

### Secure Status Tracking (`/registration/status`)
- **Enumeration Resistance**: Status lookup form accepts email and reference. Submissions return uniform friendly messages regardless of whether the email or reference exists, preventing malicious scrapers from probing registration records.
- **Single-Use Verification Tokens**: A secure 64-character verification token with a 30-minute validity window is emailed to the verified applicant. Clicking the link verifies their identity, invalidates the token, and displays their verified dashboard (`/registration/status/verify?token=...`).
- **Data Protection**: Personal identification numbers (NRIC) and private financial records are not exposed in URLs, logs, or unauthenticated status pages.

### Outbox-Backed Email Notifications (`NotificationService`)
- Implemented 7 Mailables with responsive HTML templates:
  1. `RegistrationReceivedMail`: Acknowledges submission and outlines next steps.
  2. `RegistrationConfirmedMail`: Confirms verified enrollment.
  3. `RegistrationRejectedMail`: Informs of application denial with staff reason.
  4. `RegistrationCancelledMail`: Informs of cancellation with staff reason.
  5. `PendingPaymentInstructionsMail`: Provides bank transfer and payment reference instructions.
  6. `RegistrationStatusVerificationMail`: Sends single-use magic login link for status tracking.
  7. `SessionCancelledOrPostponedMail`: Alerts participants to schedule changes.
- **Failure Resilience**: Notifications are persisted to the `notification_outbox` table before mail dispatch. Transient mail transport failures are caught and logged without aborting or rolling back successful database transactions.

### Staff Administration in Filament 5
- **Registration Management (`/admin/registrations`)**:
  - Filterable by programme, session, date range, and status.
  - Searchable by registration reference, applicant name, and company.
  - Detail view with participant breakdown, company billing details, status histories, and payment logs.
  - Actions:
    - **Approve**: Confirms reservation, re-verifying that session capacity is not exceeded before committing.
    - **Reject**: Releases held seats and captures a required rejection reason.
    - **Cancel**: Releases seats and records cancellation reason.
    - **Resend Email**: Dispatches notification outbox retries.
    - **Simulate Payment**: Admin utility to simulate payment reconciliation in local testing.
    - **Export CSV**: Exports participant attendance rosters with contact details.
- **Company Management (`/admin/companies`)**:
  - Full CRUD for corporate clients.
  - Dedicated relation managers showing all associated registrations and participant rosters.
- **Audit Logging**: Every status transition records an immutable audit entry in `registration_status_histories` capturing user ID, old status, new status, and timestamp.

---

## 3. Database Schema & Migration

Migration `2026_10_28_080000_create_phase_four_registration_and_reservation_tables.php` was applied against development MySQL 8.4.13:

1. **`companies`**: Added `contact_person` (varchar 255, nullable).
2. **`participants`**: Added `id_number` (varchar 64, nullable).
3. **`registrations`**:
   - Added `idempotency_key` (varchar 64, nullable, unique).
   - Added `rejection_reason` (text, nullable).
   - Added `admin_notes` (text, nullable).
   - Extended `status` enum to include `rejected`.
4. **`seat_reservations`**:
   - `id` (bigint unsigned, primary key).
   - `registration_id` (foreign key to `registrations`, cascade on delete).
   - `training_session_id` (foreign key to `training_sessions`, cascade on delete).
   - `seats_reserved` (unsigned smallint).
   - `status` (enum: `held`, `committed`, `released`, `expired`).
   - `held_until` (timestamp, nullable).
   - `committed_at`, `released_at`, `expired_at` (timestamps, nullable).
5. **`registration_verification_tokens`**:
   - Single-use 64-character tokens with email mapping and 30-minute expiration.
6. **`registration_status_histories`**:
   - Audit trail capturing `from_status`, `to_status`, `changed_by_user_id`, and `reason`.
7. **`notification_outbox`**:
   - Transactional email outbox with payload, status (`pending`, `sent`, `failed`), and retry tracking.

---

## 4. Preservation of Historical Data

- **Pre-Migration Backups**:
  - MySQL Database Dump: `database/backups/company_training_phase3_backup.sql` (387 KB).
  - Storage Backup: `storage/backups_phase3/`.
- **Fixture Verification**:
  - Historical registration `REG-LOCAL-FIXTURE-001` and payment `PAY-LOCAL-FIXTURE-001` remain intact with all relationships preserved.
  - Existing 7 programmes, 14 sessions, 4 categories, 2 banners, 3 venues, and 2 instructors remain unchanged.
  - Existing admin credentials (`admin@example.test`) and role hierarchy remain intact.

---

## 5. System Routes & URLs

Base URL: `http://127.0.0.1:8000`

| Purpose | Route Path |
| --- | --- |
| Public Training Details | `/trainings/{slug}` |
| Public Multi-Step Registration | `/trainings/{slug}/register/{session}` |
| Registration Confirmation | `/registration/confirmation/{reference}` |
| Public Status Tracking Form | `/registration/status` |
| Tokenized Status Dashboard | `/registration/status/verify?token={token}` |
| Filament Registrations Management | `/admin/registrations` |
| Filament Companies Management | `/admin/companies` |

---

## 6. Verification & Test Results

### Automated Test Suite
- Baseline before Phase 4: **129 passed, 908 assertions**.
- Full suite after Phase 4: **162 passed, 1,046 assertions, 0 failures, 0 errors** (executed in 16.25 seconds).

| Test Class | Scenarios Covered | Tests | Assertions |
| --- | --- | :---: | :---: |
| `RegistrationBookingTest` | Individual registration, company sponsorship, multi-participant groups, server-side fee recalculation, draft/closed/full session rejection, invalid phone/email validation, idempotency double-click prevention. | 12 | 56 |
| `RegistrationLifecycleAndConcurrencyTest` | MySQL row-locking concurrency simulation (`SELECT ... FOR UPDATE`), multi-process race conditions for the last seat, automatic expiration of held seats, idempotent expiration, race conditions between payment and expiry, capacity-safe staff approvals. | 7 | 25 |
| `RegistrationStatusAndNotificationTest` | Enumeration-resistant status lookup, magic token generation, token expiration and single-use invalidation, unauthenticated access blocks, outbox mail dispatching, mail transport failure resilience. | 8 | 32 |
| `RegistrationAdministrationTest` | Filament registration listing, search and filters, staff approval with capacity checks, staff rejection with required reason, staff cancellation, participant CSV export, non-admin role access restrictions. | 5 | 22 |
| `PhaseFourDataPreservationTest` | Verification of pre-migration SQL backup and development fixture integrity. | 1 | 3 |
| **Existing Phase 1–3 Tests** | Duplication, media lifecycle, safe PDF, instructors, venues, catalogue, auth, audit trails. | 129 | 908 |
| **Total Test Suite** | | **162** | **1,046** |

### Concurrency & Multi-Process Stress Test
- Tested simultaneous registration attempts for a session with only 1 remaining seat using multi-process PHP workers running concurrently against MySQL:
  - Worker 1 successfully secured the seat and committed the reservation.
  - Worker 2 was blocked by row-level locking until Worker 1 completed, whereupon Worker 2 rechecked capacity and cleanly received a `BookingException: This session is fully booked`.
  - Zero overselling or phantom seat reservations occurred.

### Browser Automation (Playwright on Chromium)
Executed `.runtime/verify_phase4_browser.py` against the active local Laravel server:
1. **Desktop Registration**: Successfully registered participant `Amirul bin Hassan` through all 5 steps; verified dynamic fee recalculation, receipt of reference, and reservation commitment.
2. **Mobile Registration (iPhone 390×844)**: Completed full registration workflow on mobile viewport with no layout shifts, responsive participant repeater, and touch-friendly controls.
3. **Status Tracking & Token Verification**: Requested verification email, extracted single-use token, verified authenticated status dashboard, confirmed masking of sensitive details.
4. **Filament Admin Management**: Logged into `/admin/registrations` as `admin@example.test`, inspected registration details, approved application, simulated payment reconciliation, and downloaded participant CSV export.

### Code Style & Bundling
- `vendor/bin/pint --format agent`: Clean pass, adhering to Laravel coding standards.
- `npm run build`: Clean production asset compilation with Vite.

---

## 7. Operations & Maintenance

### Reservation Expiration Scheduler
The scheduler releases reservations that exceed the 15-minute hold timeout. It is configured to run every minute in `routes/console.php`.

To run the expiration worker locally:
```bash
./bin/php artisan reservations:expire
```
Or run the standard scheduler:
```bash
./bin/php artisan schedule:work
```

### Simulated Payment Helper
For local staging and testing of payment webhooks:
```bash
./bin/php artisan payment:simulate {reference}
```

---

## 8. Boundaries & Next Steps (Phase 5 / Phase 6)

- **Phase 5 (Upcoming)**: Attendance tracking, QR code check-in, course evaluation forms, and automated digital certificate generation.
- **Phase 6 (Future)**: Real payment gateway integration (Stripe / Billplz / ToyyibPay), automated receipt generation, and refund processing. Real monetary transactions remain disabled in Phase 4.

