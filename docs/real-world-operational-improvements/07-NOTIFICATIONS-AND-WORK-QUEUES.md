# 07 — Notifications, Outbox Reliability & Staff Work Queues

---

## 1. Notification Inventory — Active vs Transport-Captured

| Notification / Workflow | Trigger | Current Workstation Status (`MAIL_MAILER=array`) |
| :--- | :--- | :--- |
| `registration_received` | Public booking or Company Portal roster submission (after DB commit) | Outbox recorded; captured in memory (`array` transport) |
| `pending_payment_instructions` | Paid self-sponsored booking or staff approval to `awaiting_payment` | Outbox recorded; captured in memory |
| `registration_confirmed` | Free booking, free approval, or verified payment settlement | Outbox recorded; captured in memory |
| `registration_rejected` / `registration_cancelled` | Staff reject/cancel transition or manual resend | Outbox recorded; captured in memory |
| `payment_received` / `payment_failed` / `payment_resolution_required` | Verified settlement, failed attempt, or flagged payment anomaly (+ in-app Filament alert to Finance on Stripe review) | Outbox recorded; captured in memory |
| `refund_processed` | Verified Stripe TEST refund or recorded manual refund disbursement | Outbox recorded; captured in memory |
| `certificate_issued` / `certificate_revoked` | System PDF generation, manual PDF upload, or revocation | Outbox recorded; captured in memory |
| `status_verification` | `/my-certificates` email verification lookup (encrypted link + `retry_before` expiry) | Outbox recorded; captured in memory |
| `feedback_invitation` | Staff dispatch from `/admin/completions` | Outbox recorded (`token` omitted from stored payload); captured in memory |
| `session_cancelled_or_postponed` | Mailable exists; schedule changes create a staff follow-up queue item (`session.schedule_changed`) rather than auto-emailing cohorts | Staff-managed outreach with `Record schedule follow-up` audit |
| Company Portal approval & recovery | Status screen + staff-assisted corporate callback (`CompanyRecoveryRequest`) | Active without email dependency; zero employee OTP friction |

---

## 2. Outbox Reliability & Privacy Improvements (`NotificationService`)

1. **Redacted Token Storage on Feedback Invitations:**
   - `NotificationService::dispatch()` now strips `token` from the persisted `notification_outboxes.payload` on `feedback_invitation` rows; retries rebuild the mailable safely from `evaluation_id` (`Stage2cNotificationDeliveryTest::test_feedback_retry_reference_omits_private_token`).
2. **Recovery of Interrupted Stale `pending` Outbox Records:**
   - Previously, if a PHP worker was interrupted after inserting a `pending` outbox row before `deliver()` completed, `retryFailedNotifications()` queried only `status = 'failed'` and left the row stuck forever.
   - `retryOutbox()` and `retryFailedNotifications()` now include `status = 'pending'` rows whose `updated_at` is older than `10` minutes while leaving fresh in-flight `<10 min` rows untouched (`test_stale_pending_outbox_record_is_recovered_while_fresh_pending_is_left_alone`).
3. **Honest Staff Feedback on Dispatch:**
   - `ManageTrainingCompletions::sendFeedbackInvitations()` inspects each returned `NotificationOutbox` status and reports both `Accepted by the configured mail transport` and `Missing recipient or delivery needing review` with warning styling when any item fails.
4. **No Unnecessary Employee Email Verification:**
   - Employees added to a company roster never need accounts, passwords, or email OTP challenges. Individual self-sponsored participants retain one-time `REG-...` + 48-hex tracking codes (`RegistrationAccessService`) without needing email delivery.

---

## 3. Role-Scoped Staff Operational Work Queues (`WorkQueue`)

Without introducing a separate ticketing table or redesigning Filament, `App\Filament\Widgets\WorkQueue` (`resources/views/filament/widgets/work-queue.blade.php`) surfaces actionable work strictly filtered by each staff role's permissions:

- **Registration Staff (`registrations.view`, `companies.view`, `companies.manage`):**
  - Pending registrations (`pending` + `awaiting_approval`) -> direct link to Registrations `Pending Approval` tab.
  - Companies awaiting verification -> direct link to Companies `Pending Verification` tab.
  - Company coordinator requests awaiting approval (`CompanyCoordinator::pending()`) -> direct link to Companies resource.
  - Bookings flagged for exception resolution (`resolution_required = true`) -> direct link to Registrations resource.
- **Training Administrator (`sessions.manage`, `certificates.view`):**
  - Completions awaiting review -> direct link to `/admin/completions`.
  - **Schedule changes awaiting follow-up** (`AuditLog::pendingScheduleFollowUp()`): shows programme title, session ID, change ID, affected booking count, reason, and MYT timestamp with direct link to `ViewTrainingSession` (`Record schedule follow-up`).
  - Upcoming sessions summary.
- **Finance Staff (`payments.view`):**
  - **Payment issues to review** (`Payment::needsFinanceReview()`): counts and links directly to Payments `Needs Review` tab covering flagged external transfer evidence, amount mismatches, post-cancellation/over-capacity settlements, and bookings requiring financial resolution.
- **Super Administrator (`audit.view` + all domain permissions):**
  - Sees all role queues above plus **Recent mail delivery & outbox alerts** (`failed` and stale `pending` `NotificationOutbox` rows with notification type, status, attempt count, and MYT timestamp, without exposing private message bodies).
