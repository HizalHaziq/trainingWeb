# 05 — Registration Changes, Session Disruptions & Concurrency Safeguards

---

## 1. Controlled Session Postponement & Cancellation (`UpdateTrainingSessionSchedule`)

All Filament schedule edit and quick-status actions (`EditTrainingSession`, `ViewTrainingSession`, `TrainingSessionResource`, and `SessionsRelationManager`) now execute through `App\Actions\UpdateTrainingSessionSchedule`:

1. **Optimistic Concurrency & Row Locking:**
   - Locks `TrainingSession` with `lockForUpdate()` and compares `status`, `starts_at`, and `ends_at` against the state reviewed by the administrator. If another staff member changed the session concurrently, saving fails cleanly with a reload prompt instead of silently overwriting.
2. **Mandatory Reason When Bookings Exist:**
   - Moving `starts_at`/`ends_at` or setting `status` to `Postponed` or `Cancelled` on a session that has registrations requires a non-empty `status_note` (`Record a reason so staff can follow up with existing bookings.`).
3. **Postponement Handling (`SessionStatus::Postponed`):**
   - Preserves all existing `registrations`, `registration_participants`, `seat_reservations`, and `payments` without silently transferring payment obligations to another session.
   - Records `session.schedule_changed` in `audit_logs` with `before`, `after`, `reason`, and `affected_registration_ids`.
   - Surfaces a pending task in the Training Administrator `WorkQueue` (`AuditLog::pendingScheduleFollowUp()`) and adds a **Record schedule follow-up** (`record_follow_up`) action on `ViewTrainingSession` so staff record how affected sponsors/participants were contacted (`session.follow_up_completed`).
   - Blocks `BookingService::approve()` while a session is `Postponed`, `Cancelled`, `Draft`, `Completed`, or no longer in the future.
4. **Cancellation Handling (`SessionStatus::Cancelled`):**
   - Retains all historical registrations, participant rosters, and payment/receipt records.
   - Automatically flags non-cancelled/non-rejected registrations that have `Succeeded` payments with `resolution_required = true` (`Session cancelled. Finance must review the existing settlement.`), placing them immediately into the Finance `Needs Review` queue (`Payment::needsFinanceReview()`).
   - Prevents completion review, finalization, and certificate issuance (`TrainingSession::allowsCompletionReview() === false`).

---

## 2. Policy-Gated Corporate Employee Substitution (`CompanyPortalBookingService::substituteEmployee`)

- **Supporting Architecture Implemented, Deferred by Default:**
  - Configured in `config/training.php`:
    - `'employee_substitution_enabled' => (bool) env('TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION', false)` (**`false` by default**)
    - `'employee_substitution_cutoff_hours' => (int) env('TRAINING_EMPLOYEE_SUBSTITUTION_CUTOFF_HOURS', 48)`
  - Route `POST /company/registrations/{reference}/substitute` (`CompanyTrainingController::substitute`) and `CompanyPortalBookingService::substituteEmployee()` both reject requests while `training.employee_substitution_enabled` is `false`, ensuring unapproved self-service substitution cannot occur until MIROS signs off on the cutoff policy.
- **Transactional Safeguards When Enabled:**
  - Re-verifies active `CompanyCoordinator` (`canRegisterTraining()`) and locks `Company`, `TrainingSession`, `Registration`, both `CompanyEmployee` records, and `RegistrationParticipant` under `DB::transaction(..., 5)`.
  - Enforces cutoff window (`now()->addHours($cutoffHours)->lte($session->starts_at)`), eligible booking status (`Pending`, `AwaitingApproval`, `AwaitingPayment`, or `Confirmed` without `resolution_required`), active verified roster status (`hasRosterProfile()`) on the incoming employee, absence of completion/certificate records on the outgoing slot, and absence of duplicate active enrollment on the session for the incoming employee.
  - Updates `registration_participants.participant_id` in place — **preserving `seat_count`, `SeatReservation`, and all `Payment` records untouched** — and records both `outgoing_participant_id` and `incoming_participant_id` plus `reason` in `RegistrationStatusHistory` and `AuditLog` (`registration.employee_substituted`).

---

## 3. Booking Cancellation & Concurrency Enforcement

- **Staff-Managed Booking Cancellation Preserved:** Public/company self-service booking cancellation remains intentionally absent; authorized MIROS staff (`registrations.manage`) cancel eligible non-terminal bookings via `BookingService::cancel()`, releasing held/committed seats and cancelling `Pending` payments while flagging settled payments for Finance review.
- **Concurrency & Race Protection Verified:**
  - Deterministic locking order (`TrainingSession` -> `Registration` -> `Payment` / `SeatReservation`) prevents overbooking, double confirmation, duplicate receipts, or lost cancellation flags under concurrent approval, cancellation, and payment webhook/reconciliation replay (`races.log` + `RegistrationLifecycleAndConcurrencyTest` + `PaymentSecurityAndWorkflowTest`).
