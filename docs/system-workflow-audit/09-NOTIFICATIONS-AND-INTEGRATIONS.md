# Notifications, jobs and integrations

## Notification triggers

| Event | Destination/channel | Implementation and verification |
| --- | --- | --- |
| Booking received | Primary booking contact email | Public and company roster services trigger NotificationService after commit. |
| Pending payment instructions | Primary booking contact email | Paid public booking and approval to awaiting_payment, with a private checkout entry point where eligible. |
| Confirmed booking | Primary booking contact email | Registration approval or successful payable fulfilment where the caller invokes it. |
| Registration rejected/cancelled | Primary booking contact email | Staff transition commits and invokes the corresponding notice. Explicit resend is available in registration admin. |
| Session postponed/cancelled | Mailable and service implementation exist | The current Filament session-status actions do not invoke the service. A status change keeps registrations and requires separate outreach. |
| Payment received/failed/requires resolution | Email to applicable recipients | Gateway/service handling invokes relevant notices. Stripe resolution can also notify authorized finance staff in-app. |
| Refund disbursement | Payment contact email | Triggered after recorded or verified refund processing. |
| Certificate issued/revoked | Applicable certificate recipient email | Issuance and revocation services invoke after commit. |
| Certificate mailbox lookup | Email to normalized lookup address | Conditional registration match, generic response, short-lived one-time link. Outbox encrypts link payload and checks retry deadline. |
| Course feedback | Participant email when staff sends invitation | Completions action calls the evaluation/notification service. Tokenized route accepts one submission and can satisfy eligibility when required. |
| Company registration, approval or recovery | Pending UI or staff-assisted workflow | Company application/approval and recovery use state, audit records and staff review. No automatic company approval or recovery email hook was found. |
| MIROS staff password reset | Framework password broker email | Filament handles staff reset. Array/log mode shows a support message about unavailable external delivery. |

[NotificationService](../../app/Services/NotificationService.php#L36) · [BookingService after-commit dispatch](../../app/Services/BookingService.php#L273) · [Company roster after-commit dispatch](../../app/Services/CompanyPortalBookingService.php#L251) · [Stripe finance alert](../../app/Services/Payment/StripePaymentService.php#L164) · [Staff password recovery](../../app/Filament/Auth/RequestPasswordReset.php#L15) · [Feedback route](../../app/Http/Controllers/CourseFeedbackController.php#L17)

## Outbox and delivery failures

NotificationService normalizes the recipient and uses a cache lock and delivery key to avoid duplicate automatic sends. It records pending, attempts delivery synchronously via the configured mail transport, and stores sent or failed with attempts and redacted error detail. Explicit resends can be distinct. Sent means the configured transport accepted the message. The local array transport retains mail in memory and does not reach inboxes. Retries rebuild a mailable from stored references under a lock, skip sent rows, obey attempt/batch bounds (defaults three attempts and 50 rows), and stop retrying expired access links. A message interrupted before a failed state may remain pending, which the failed-only retry scan does not pick up. [NotificationService::dispatch, retryOutbox and deliver](../../app/Services/NotificationService.php#L184) · [Retries](../../app/Services/NotificationService.php#L314) · [Stage2cNotificationDeliveryTest](../../tests/Feature/Stage2cNotificationDeliveryTest.php)

## Scheduled and worker processes

| Schedule | Effect | Runtime evidence |
| --- | --- | --- |
| Every minute, reservations:expire | Cancels eligible elapsed holds, releases capacity and attempts to expire stale Stripe TEST sessions. | Declared. No active matching scheduler process/timer observed in the inspected user/system context. |
| Every five minutes, notifications:retry | Retries qualifying failed outbox messages under job and row locks. | Declared. Main mail transport remains array. |
| Hourly, media:cleanup --scan-orphans | Processes deferred/orphan media cleanup. | Declared. Report does not infer a recent successful run. |
| Daily 02:00, payments:reconcile | Checks supported provider state and flags mismatches/exceptions. The application schedule uses UTC. | Declared. No provider operation was run in this audit. |

All four scheduled commands use withoutOverlapping. Local queue connection was sync. The repository includes systemd definitions for a scheduler and database queue worker. Their presence does not demonstrate deployment. SMTP or equivalent approved email transport is required for external messages. Stripe TEST requires a configured provider and webhook forwarding/reachability. Callback delivery, background execution and inbox delivery each need operational evidence. [routes/console.php](../../routes/console.php#L7) · [ExpireReservations](../../app/Console/Commands/ExpireReservations.php#L15) · [RetryFailedNotifications](../../app/Console/Commands/RetryFailedNotifications.php) · [Deployment units](../../deploy/systemd) · [Runtime status](10-ACTIVATION-AND-RUNTIME-STATUS.md)

Other integrations include the legacy Billplz gateway, Poppler PDF inspection, optional ClamAV and local QR/PDF generation. No sandbox payment, external email, scheduler job or callback was sent against the main environment. [Payment gateway matrix](06-BOOKING-PAYMENT-AND-STATE-TRANSITIONS.md) · [Certificate prerequisites](07-TRAINING-COMPLETION-AND-CERTIFICATES.md)
