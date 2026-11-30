# Stage 2C Email Readiness Report (`AUD-012`)

**Date:** 2026-11-13  
**Issue:** `AUD-012 — Safe external email delivery testing`  
**Local Transport Verification:** **LOCAL VERIFIED**  
**External Sandbox / Provider Verification:** **BLOCKED — EXTERNAL SANDBOX APPROVAL REQUIRED (Approval B)**

---

## 1. Current Mail Configuration & Queue Behavior

- **Configured Transports:** Both `.env` (local) and `.env.staging` (staging) use `MAIL_MAILER=log`. Isolated test suites run with `MAIL_MAILER=array` (and [Stage2cNotificationDeliveryTest.php](file:///home/hizal/trainingWeb/tests/Feature/Stage2cNotificationDeliveryTest.php) additionally tests a throwing transport to prove failure/retry behavior).
- **Queue Execution Model:** `grep` across `app/`, `bootstrap/`, `config/`, and `routes/` confirmed **zero `ShouldQueue` classes**. Although mailables (`RegistrationReceivedMail`, `PendingPaymentInstructionsMail`, `PaymentReceivedMail`, `PaymentFailedMail`, `PaymentResolutionRequiredMail`, `RefundProcessedMail`, `RegistrationConfirmedMail`, `RegistrationCancelledMail`, `RegistrationRejectedMail`, `CertificateIssuedMail`, `CertificateRevokedMail`, `FeedbackInvitationMail`, `SessionUpdatedMail`, `RegistrationStatusVerificationMail`) use Laravel's `Queueable` trait, [NotificationService.php](file:///home/hizal/trainingWeb/app/Services/NotificationService.php) dispatches them synchronously with `Mail::to($recipient)->send($mailable)`.
- **Recovered Database Outbox & Queues (`company_training`, read-only):**
  - `notification_outbox`: `46` total rows, all marked `status='sent'` (`registration_received=17`, `pending_payment_instructions=11`, `certificate_issued=6`, `payment_received=5`, `registration_confirmed=5`, `status_verification=2`).
  - `jobs=0`, `failed_jobs=0`.

---

## 2. Outbox Semantics & Code Bug Discovered and Fixed During Stage 2C

### Outbox Status Honesty

[NotificationOutbox.php](file:///home/hizal/trainingWeb/app/Models/NotificationOutbox.php) and [NotificationService.php](file:///home/hizal/trainingWeb/app/Services/NotificationService.php) record:
- `status='pending'` when created prior to handoff,
- `status='sent'` once `Mail::to()->send()` returns without throwing an exception,
- `status='failed'` (with `error_message` and incremented `attempts`) when transport throws.

**Critical limitation:** With `MAIL_MAILER=log` or local SMTP relay without provider webhooks/DSN feedback, `status='sent'` proves **local Laravel transport acceptance only**, NOT confirmed inbox delivery. Furthermore, `storage/logs/laravel.log` (`2,491,224` bytes) currently contains **`2` plaintext `/registration/status/verify?token=...` magic links** written during prior `MAIL_MAILER=log` local usage—confirming why `MAIL_MAILER=log` and debug logging must never be used in production ([STAGE2C Security Finding]).

### Defect Discovered & Fixed (`AUD-012` Retry Coverage + Overlap Lock)

1. **Incomplete `retryOutbox()` switch (`NotificationService.php`):** Previously, `NotificationService::retryOutbox()` only handled `7` of the `14` notification types. Any failed outbox row for `payment_received`, `payment_failed`, `payment_resolution_required`, `refund_processed`, `certificate_issued`, `certificate_revoked`, or `feedback_invitation` failed permanently on retry with `"Cannot reconstruct mailable from payload."`.
2. **Stage 2C Fix Applied:** Extracted `NotificationService::rebuildMailable()` inside [NotificationService.php](file:///home/hizal/trainingWeb/app/Services/NotificationService.php) handling **all `14` notification types** cleanly for `retryOutbox()`, and added `Cache::lock('notifications:retry', 600)` overlap protection inside [RetryFailedNotifications.php](file:///home/hizal/trainingWeb/app/Console/Commands/RetryFailedNotifications.php).
