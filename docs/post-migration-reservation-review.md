# Recovered reservation review

10 November 2026, Asia/Kuala_Lumpur. **Review and isolated expiry verification: PASS. Historical cleanup: not authorized or executed.**

Development still has nine held reservations; staging has one. None has a future non-null expiry. One development fixture has an indefinite hold. The other development hold dates are historical, but registration state determines whether expiry is permitted.

Database timestamps below are UTC, as stored; add eight hours for Malaysia time.

| Development reservation ID | Registration state | Expiry UTC | Payment state | Proposed handling |
| --- | --- | --- | --- | --- |
| 1 | pending | null | simulated pending | Keep unchanged; review indefinite local fixture |
| 2 | confirmed | 30 Oct 08:44:30 | Billplz succeeded | Preserve payment/booking; review stale hold metadata separately |
| 4 | awaiting approval | 30 Oct 08:44:45 | simulated pending | Preserve pending approval; staff decision required |
| 7 | awaiting payment | 30 Oct 01:54:23 | simulated pending | Eligible for expiry; obtain cleanup authorization |
| 8 | awaiting approval | 1 Nov 01:39:30 | simulated pending | Preserve pending approval; staff decision required |
| 14 | awaiting payment | 30 Oct 08:09:37 | simulated pending | Eligible for expiry; obtain cleanup authorization |
| 17 | confirmed | 1 Nov 07:58:41 | simulated pending | Preserve confirmed booking; reconcile stale metadata separately |
| 19 | confirmed | 1 Nov 08:01:04 | simulated pending | Preserve confirmed booking; reconcile stale metadata separately |
| 21 | confirmed | 1 Nov 08:02:36 | simulated pending | Preserve confirmed booking; reconcile stale metadata separately |

Staging reservation 4 is `awaiting_approval`, expires 2 November 15:12:43 UTC, and has a simulated pending payment. Preserve it pending the staff approval decision.

## Actual isolated execution

Fresh development/staging backups were imported into `company_training_postmigration_testing` and `company_training_postmigration_stage_testing`. The accounts, storage, cache/session/queue namespaces and mail were isolated. Running the real `reservations:expire` command:

- Expired exactly development-copy reservations **7 and 14**, cancelled their unpaid registrations and pending simulated payments, and recorded status/audit history.
- Preserved all four confirmed registrations, including the succeeded Billplz payment associated with reservation 2.
- Preserved both development awaiting-approval bookings, the indefinite fixture and staging's awaiting-approval booking.
- Found no stale Stripe checkout requiring provider reconciliation in these copies.

`BookingService::expireHeldReservations()` selects only pending/awaiting-payment registrations with expired non-null deadlines and rechecks status after acquiring a row lock. Confirmed bookings are excluded even when stale hold fields remain. Existing concurrency and Stripe regression tests also pass. No succeeded payment associated with an eligible expired booking was found in the actual recovered records.

Availability already excludes expired pending/awaiting-payment deadlines; formal expiry would update lifecycle/history and payment state rather than restore seats currently counted as available. Stale metadata on confirmed registrations does not remove their committed occupancy because capacity calculations explicitly include confirmed registrations.

## Recommended action list — not executed

1. Authorize or defer normal expiry for reservations 7 and 14 after checking their historical context.
2. Decide whether the indefinite local fixture should remain.
3. Resolve company approval cases through existing staff workflows.
4. Reconcile confirmed bookings with stale hold metadata without cancelling their succeeded payments or confirmed seats.

Do not enable a continuous scheduler against the recovered databases until this historical-record decision is authorized. Evidence: `database/reservations.json`, `reservation-expiry-isolated.json`, and the two isolated expiry logs under `.runtime/post-migration-stabilization/`.
