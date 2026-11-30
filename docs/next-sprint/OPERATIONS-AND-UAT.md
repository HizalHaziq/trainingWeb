# Operations and acceptance runbook

## Hosted Stripe TEST acceptance

Use a dedicated disposable portal database, TEST account and private, authorized receiver. Supply the rotated `STRIPE_KEY`, `STRIPE_SECRET` and `STRIPE_WEBHOOK_SECRET` through the organization’s private configuration channel. Use `PAYMENT_PROVIDER=stripe`, `STRIPE_MODE=test`, and `PAYMENT_LIVE_ENABLED=false`. Enable `EXTERNAL_PAYMENTS_ENABLED` for that approved test environment. Use its own application key, storage, sessions, cache and mail sandbox. The receiver must preserve the raw request body and signature for `POST /payments/stripe/webhook`. Reject stale and live events. Keep the test settlement and refund evidence scoped to the synthetic registration.

1. Register for a fictional paid session. Verify the server-derived MYR amount and held seat. Start checkout twice and record that the same eligible attempt was reused.
2. Cancel once and confirm no payment or seat commitment. Complete a hosted TEST payment with Stripe’s approved test method, then verify the signed event, settled registration, committed seat, one TEST receipt, and authorized download.
3. Replay the signed event in the approved test receiver. Confirm there is still one settlement and one receipt. Force a declined test payment and confirm the retry remains traceable.
4. Request and authorize a TEST refund in Finance, submit it with the authorized test account, and verify provider status through the reconciliation command. Confirm the resulting local refund, receipt access, and separation of TEST and business totals. Record sanitized evidence for successful, cancelled, declined, replayed and refunded outcomes.

## Physical camera acceptance

Use fictional check-in codes in the isolated demonstration environment or a nominated UAT copy with HTTPS. Verify Chromium on desktop, Android Chromium, and iOS Safari. Browser localhost is useful on the workstation, and a phone needs its own approved secure origin.

| Step | Expected result |
|---|---|
| Open the selected training attendance page and deny permission. | A readable alert gives recovery guidance. Manual entry remains available and keyboard operable. |
| Enable the rear or desktop camera. Switch to another device when available. | The second preview starts, the first camera indicator turns off, and scanning waits for the new preview. |
| Scan a valid fictional badge, repeat it, then scan an expired and a wrong-session badge. | One attendance record, then clear rejection messages. The wrong-session badge remains usable in its own session if eligible. |
| Present a different QR format or unreadable card, then enter a valid code manually. | The scanner gives useful guidance. Authorized manual check-in still works. |
| Disconnect the active camera, retry, change training sessions, and leave the page. | The disconnection alert is announced, retry works when hardware returns, and the camera stops on session change or departure. |
| Use a keyboard or screen reader at 390 px and desktop. | Controls have names, focus is visible, and the result or error is announced. |

## Approved operations

The existing schedule runs `reservations:expire` every minute, `notifications:retry` every five minutes, `media:cleanup --scan-orphans` hourly, and `payments:reconcile` daily at 02:00 application time. Each uses overlap protection. Verify timezone, shared mutex storage, and scheduler heartbeat before enabling a service. Use one approved scheduler instance or a one-minute system timer for `./bin/php artisan schedule:run --no-interaction`. If an asynchronous queue is approved, use a private queue connection and a supervised `./bin/php artisan queue:work --tries=3 --timeout=90 --no-interaction`. Set the connection’s retry interval above the worker timeout. Use array mail or an isolated catcher until delivery is approved.

Alert on missing scheduler heartbeat, failed or repeatedly retried jobs, age and backlog of outbox entries, stale held seats, paid bookings in resolution, unmatched TEST provider events, unexpected external-mode changes, and media cleanup errors. Route alerts to the authorized owner with event and reference identifiers. Mask participant details, secrets and secure links. Retain staff-access audit events at least through the maximum staff session lifetime, since their sequence numbers invalidate stale sessions.

## Recovery and deployment checklist

1. Confirm the target database and storage, listing the backups for source, config, private PDFs, receipt and upload storage, and the two recovered databases. Protect encryption keys through the approved secret store. Record verified backup checksums and a restore owner.
2. Restore into a separate socket-bound MySQL instance. Validate schema counts, key constraints, application access, and sample file digests. Review the original backup history alongside this sprint’s unchanged-data checksum comparison. Keep the recovered schemas outside the restore target.
3. Review approved content, HTTPS and secure cookies, trusted proxies, mail, the payment TEST evidence, and an operating owner. Keep public deployment separate from local development.
4. Review candidate DDL and the timing, rollback and post-write recovery plans before changing a schema. Confirm database names, no unapproved migration or backfill on historical data, receipt and certificate privacy, and accepted staff UAT.
5. Review release logs and readiness checks before authorization. The deployment owner should have a source rollback, a verified data restore and a plan for preserving new history after any approved cutover. [Project README](../../README.md) · [Schema promotion notes](SCHEMA-PROMOTION.md)
