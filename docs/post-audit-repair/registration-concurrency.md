# AUD-003 — current-state registration decisions

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

**Status: FIXED AND VERIFIED.** Existing permitted transitions and payment review rules remain in place.

## Original defect and verified reproduction

Approval/rejection/cancellation locked the session but trusted status on the supplied model. Load two awaiting-approval copies, reject one, then approve the stale copy: the original code revived it as awaiting_payment. The new pre-fix stale-decision regressions also showed newer approve/cancel/reject decisions being overwritten. A stale simulated-payment call could revive rejected state.

A further Livewire-specific reproduction was necessary: mount Reject/Cancel confirmation, approve from another action, then confirm the older dialog. Filament rehydrated the record from the database, losing the state the staff member originally reviewed. Both new dialog regressions failed before the dialog correction, even after the basic service lock correction. A real two-tab browser now verifies the protection.

## Correction / changed files

- [BookingService](../../app/Services/BookingService.php): transactionally read current session ID, lock **session → registration**, reread current registration and validate terminal/allowed transitions against that state. Compare the original/reviewed status with the locked current status; stale decisions raise refresh/review guidance. Retry closures reread state, with the existing five-attempt deadlock policy retained. Expiry uses the same leading session lock. Simulated payment also reads locked current state and safely returns an already confirmed successful payment rather than duplicating it.
- [RegistrationResource](../../app/Filament/Resources/Registrations/RegistrationResource.php): approval/rejection/cancellation confirmation forms preserve a reviewed_status value, validate it as RegistrationStatus, and pass it to the service. This survives model rehydration. Existing policies remain authoritative; the status value is an optimistic-concurrency assertion, not an authorization credential. Tampering with it cannot permit terminal-state resurrection or bypass policies.
- [PaymentService](../../app/Services/Payment/PaymentService.php): lock and reload registration and recheck eligibility inside the checkout transaction, preventing stale initiation from extending a rejected hold. Existing gateway callbacks already use session → registration locks and continue to reread current state.

A freshly reviewed rejection of an approved booking remains allowed by the existing business rules. The repair prevents stale decisions; it does not silently invent a ban on deliberate fresh decisions or discard actual received payments.

## Tests added and results

[PostAuditRegistrationTransitionsTest](../../tests/Feature/PostAuditRegistrationTransitionsTest.php): reject→stale approve, approve→stale reject, cancel↔approve, double approval/rejection, fresh review, stale simulated payment, two stale dialog cases and invalid reviewed-status validation all pass.

[PostAuditAdministrativeConcurrencyTest](../../tests/Feature/PostAuditAdministrativeConcurrencyTest.php): **four real multi-process MySQL tests / 28 assertions pass**. Two workers load reviewed state, wait at a barrier, then race approve/reject, approve/cancel, approve/approve and reject/reject. Exactly one decision is applied; one is rejected as stale; one transition history is written and capacity never becomes negative. This is actual concurrent execution, not two mock calls.

[PostAuditPaymentDecisionTest](../../tests/Feature/PostAuditPaymentDecisionTest.php): **three signed/local payment interleaving cases / 14 assertions pass**. A verified callback between review and click prevents the stale rejection. A callback after rejection records the real successful payment for resolution without reviving the booking. Replay preserves one transaction/receipt. Stale checkout initiation cannot extend a rejected booking. These are locally signed webhook/application tests, not a real hosted checkout or a claim that Stripe network traffic was raced.

The existing full-suite last-seat multi-process registration case also passes, along with rollback, idempotency, release, expiration and payment replay coverage.

**Browser:** four checks pass: fresh approval, stale Reject in one tab blocked after another tab’s approval, fresh rejection, and fresh cancellation. [Results](evidence/registration-decisions.json) · [stale-dialog screenshot](evidence/screenshots/stale-dialog-blocked.png).

## Limits / approval

No original registration/payment/history row was repaired. No schema change or new transition policy was needed. Concurrency coverage exercises the named schedules and current-state assertions, not every possible production workload. Same-person separate-key booking policy remains undecided; Stripe-hosted TEST verification remains blocked separately.
