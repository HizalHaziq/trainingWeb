# Stage 2C Scheduler & Background Operations Readiness (`AUD-013`)

**Date:** 2026-11-13  
**Issue:** `AUD-013 — Laravel scheduler and background operations`  
**Isolated Verification Status:** **LOCALLY VERIFIED ONLY**  
**Host Continuous Execution Status:** **NOT RUNNING (AWAITING APPROVAL C)**

---

## 1. Current Scheduler & Queue Topology

- **Active Host Services Checked:**
  - `crontab` is not installed on this workstation; `supervisord` is not installed.
  - `systemctl --user list-timers --all` lists only `arch-update.timer` (`0` trainingWeb units or timers).
  - Process check confirms `0` running `artisan schedule:work`, `queue:work`, `supervisord`, or `stripe listen` processes.
- **Queue Requirement Assessment:**
  - Codebase search (`app/`, `bootstrap/`, `config/`, `routes/`) confirmed **zero `ShouldQueue` classes**. Although mailables use the `Queueable` trait, dispatches occur synchronously via `Mail::to()->send()`. Recovered `company_training.jobs=0` and `failed_jobs=0`. A separate queue worker is therefore **not currently required** for notification dispatch, though `QUEUE_CONNECTION=database` is configured for future async jobs.
- **Timezone Observation:**
  - `config/app.php` sets `'timezone' => 'UTC'`, while [config/training.php](file:///home/hizal/trainingWeb/config/training.php) uses `display_timezone = 'Asia/Kuala_Lumpur'`. As a result, daily `02:00` scheduled tasks fire at **`02:00 UTC` (`10:00 MYT`)** unless `.timezone('Asia/Kuala_Lumpur')` is explicitly configured in a future approved change.

---

## 2. Scheduled Commands Registered ([routes/console.php](file:///home/hizal/trainingWeb/routes/console.php))

Verified directly via `.runtime/stage-2c/artisan.php schedule:list`:

| Schedule | Command | Reads | Mutates | Failure & Overlap Behavior |
|---|---|---|---|---|
| `* * * * *` | `reservations:expire` ([ExpireReservations.php](file:///home/hizal/trainingWeb/app/Console/Commands/ExpireReservations.php)) | `seat_reservations` (`status='held'`, `expires_at <= now()`), stale Stripe test checkouts | Expires stale holds, updates `registrations` (`cancelled`), reconciles/expires stale Stripe test checkouts | `withoutOverlapping()` on schedule + transactional lock per hold; idempotent repeat execution |
| `*/5 * * * *` | `notifications:retry` ([RetryFailedNotifications.php](file:///home/hizal/trainingWeb/app/Console/Commands/RetryFailedNotifications.php)) | `notification_outbox` (`status='failed'`, `attempts < 3`, limit `50`) | Retries up to `50` failed emails across all `14` notification types (Stage 2C repair in [NotificationService.php](file:///home/hizal/trainingWeb/app/Services/NotificationService.php)), updates `status`/`attempts` | `withoutOverlapping()` + Stage 2C `Cache::lock('notifications:retry', 600)` command-level lock |
| `0 * * * *` | `media:cleanup --scan-orphans` ([CleanupMedia.php](file:///home/hizal/trainingWeb/app/Console/Commands/CleanupMedia.php)) | Configured storage disks & media references | Removes orphaned unreferenced temporary/media files inside configured disks | `withoutOverlapping()` on schedule; strictly requires isolated/correct storage root |
| `0 2 * * *` | `payments:reconcile` ([ReconcilePaymentsCommand.php](file:///home/hizal/trainingWeb/app/Console/Commands/ReconcilePaymentsCommand.php)) | Non-final Stripe checkout `payments` / `PaymentAttempt` records | Syncs provider state via [PaymentReconciliationService.php](file:///home/hizal/trainingWeb/app/Services/Payment/PaymentReconciliationService.php); flags discrepancies (`NeedsResolution`) | `withoutOverlapping()`; returns exit code `1` on provider/egress error and flags affected payment cleanly |

---

## 3. Isolated Reliability & Rehearsal Evidence

1. **Automated Suite ([Stage2cSchedulerReliabilityTest.php](file:///home/hizal/trainingWeb/tests/Feature/Stage2cSchedulerReliabilityTest.php)):** **`3 tests, 39 assertions` (passed within the `457/457` Stage 2C PHPUnit run)** covering schedule registration & `withoutOverlapping()`, `Carbon::setTestNow` time-advance hold expiry, preservation of `Confirmed` and `AwaitingApproval` bookings, idempotent repeat invocation, and `Cache::lock` overlap rejection.
2. **End-to-End Isolated CLI Rehearsal ([stage-2c-scheduler-evidence.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-scheduler-evidence.json)):**
   - Guarded wrapper ([isolation.php](file:///home/hizal/trainingWeb/.runtime/stage-2c/isolation.php)) restricted DB to `company_training_testing` and storage to `.runtime/stage-2c/storage`.
   - `schedule:run` fired due minutely/5-minutely tasks (`reservations:expire`, `notifications:retry`).
   - `reservations:expire`: First run exited `0` (`Expired 1 seat reservation(s)` -> `expired_hold_final_status: cancelled`, `confirmed_booking_final_status: confirmed`), second immediate run exited `0` (`Expired 0 seat reservation(s)`).
   - `notifications:retry`: Concurrent invocation blocked cleanly by `Cache::lock` (`overlap_lock_acquired: true`), followed by clean recovery (`Successfully redelivered 1 notification(s)`, `outbox_final_status: sent`, `attempts: 2`).
   - `payments:reconcile`: With simulated provider egress failure on an active Stripe `PaymentAttempt`, exited non-zero (`exit_code: 1`, warning emitted, payment flagged).
   - **Important Runtime Wrapper Note:** `schedule:run` spawns child CLI commands using `/usr/bin/php`. On CachyOS hosts where system `/usr/bin/php` lacks project extensions (`pdo_mysql`, `intl`, `bcmath`, `iconv`), production cron/systemd timers MUST ensure `./bin/php` or an appropriately configured PHP binary with matching extensions is first on `PATH` (or invoke `[bin/php](file:///home/hizal/trainingWeb/bin/php)`).
