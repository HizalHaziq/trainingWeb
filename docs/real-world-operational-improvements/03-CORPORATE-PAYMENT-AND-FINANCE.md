# 03 — Corporate Billing, Payment Requests & Financial Reconciliation

---

## 1. Corporate Group-Booking Lifecycle

Company-sponsored group registrations follow an explicit, auditable lifecycle using existing persisted `RegistrationStatus`, `PaymentStatus`, `ReservationStatus`, and `ReconciliationStatus` enums:

1. **Company Submits Group Registration (`awaiting_approval`):**
   - Coordinator selects active verified employees on `/company/trainings/register`.
   - `CompanyPortalBookingService::registerEmployees()` locks the session, verifies capacity and duplicate-enrollment rules, calculates `total_cents = seat_count × feePerSeat` strictly server-side from the session/programme fee, stores per-participant `fee_cents` snapshots and company name/SSM snapshots, holds seats (`ReservationStatus::Held`), and creates a `Pending` `Payment` record when `total_cents > 0`.
   - Example verified in PHPUnit (`CompanyPortalTest::test_twenty_person_corporate_payment_request_uses_stored_price_and_approved_status`): **20 employees × RM 450.00 = RM 9,000.00 (`900000` sen)**. Subsequent changes to `training_sessions.fee_cents` do **not** alter the stored booking total.
2. **MIROS Registration Review (`BookingService::approve`):**
   - Registration Staff or Super Administrator reviews the booking and sponsor status under row locks (`TrainingSession` + `Registration`).
   - Free or already-settled bookings transition directly to `confirmed` (`ReservationStatus::Committed`).
   - Fee-bearing unpaid bookings transition to `awaiting_payment` with a renewed seat-hold deadline and dispatch `PendingPaymentInstructionsMail` after commit.
3. **Company Reviews Approved Payment Request (`/company/registrations/{reference}/payment`):**
   - Authorized coordinators (`canRegisterTraining()`) open **Payment details** from Upcoming Training or Training History (`resources/views/company/trainings/payment.blade.php`).
   - Displays programme title, reference (`REG-...`), participant count, unit rate × seat count breakdown, booking status, seat-hold deadline (MYT), payment status (`(test record)` badge when sandbox/simulated), and verified receipt reference (`Receipt::number`) once settled.
   - Displays state-accurate guidance:
     - `awaiting_approval`: wait for MIROS approval before arranging payment.
     - `awaiting_payment`: request approved payment instructions from MIROS Finance quoting `REG-...` (plus opt-in non-production Stripe TEST checkout button **only** when `COMPANY_STRIPE_TEST_CHECKOUT=true`, `APP_ENV != production`, and Stripe TEST mode is active; disabled `false` by default).
     - `resolution_required`: MIROS Finance is reviewing the booking; do not send duplicate funds.
     - `confirmed`: booking confirmed; receipt number displayed when issued.
4. **Finance Verification, Settlement & Reconciliation:**
   - Verified gateway settlement (`StripePaymentService` or `PaymentService::recordVerifiedBill()`) checks amount, MYR currency, session bookability, capacity under `lockForUpdate()`, and absence of prior settlement or resolution flags before committing seats and generating a `Receipt`.

---

## 2. Manual Bank-Transfer Evidence Review & Role Separation

- **No Unapproved Tax Invoices or Fake Settlements:** Per MIROS Finance governance, the portal does **not** generate unapproved tax invoices, e-Invoices, or allow Registration Staff to mark unverified bank transfers as settled money.
- **Finance External Transfer Evidence Recording (`app/Filament/Resources/Payments/PaymentResource.php`):**
  - Authorized Finance Staff (`payments.reconcile`) can use **Flag for Review** (`flag_for_review`) to record observed external transfer metadata (`transfer_reference`, `transfer_amount` in MYR, `transfer_date`, and `review_notes`) inside a database transaction.
  - Recording transfer evidence keeps `Payment::status` unchanged (`pending`), marks `reconciliation_status = Flagged`, sets `registration.resolution_required = true` (`Finance is reviewing payment evidence.`), displays the recorded evidence in a read-only `External transfer evidence under review` section (`payments.reconcile` only), and writes `payment.flagged_for_review` to `audit_logs`.
- **Unified Finance Review Queue (`Payment::scopeNeedsFinanceReview()`):**
  - `PaymentResource` navigation badge, `ListPayments` `Needs Review` tab, and `WorkQueue` `Payment issues to review` all use `Payment::needsFinanceReview()`, capturing `Mismatched`, `Flagged`, and `RequiresResolution` payments **plus** payments whose linked `Registration` has `resolution_required = true`.

---

## 3. Unified Gateway & Reconciliation Safeguards (`PaymentService::recordVerifiedBill`)

- Billplz signed webhooks (`PaymentWebhookService`) and scheduled/manual reconciliation (`PaymentReconciliationService`) now converge on a single transactional method `PaymentService::recordVerifiedBill()`:
  - Locks `TrainingSession` -> `Registration` -> `Payment` in deterministic order to prevent deadlocks.
  - Enforces idempotency when `Payment` is already `Succeeded` or `Refunded`.
  - Detects underpayment/overpayment (`received !== payment.amount_cents || received !== registration.total_cents`), cancelled/rejected bookings, unavailable/past sessions, expired holds where capacity is now full, and duplicate settlements on the same booking.
  - When an exception occurs on received funds, records the received money (`Succeeded` + `paid_amount_cents`) for financial truthfulness **without** confirming seats, sets `ReconciliationStatus::Mismatched` or `RequiresResolution`, sets `registration.resolution_required = true`, and logs `payment.requires_review`.
- **Stripe Safety:** `payment.live_enabled` remains `false`; `payment.company_test_checkout` defaults to `false`; no live keys or external charges are used.
