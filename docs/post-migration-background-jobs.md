# Background operations after migration

10 November 2026, Asia/Kuala_Lumpur. **Isolated queue/scheduler verification: PASS. Continuous processing on recovered history remains intentionally stopped.**

Actual configured schedules:

| Task | Frequency |
| --- | --- |
| `reservations:expire` | Every minute |
| `notifications:retry` | Every five minutes |
| `media:cleanup --scan-orphans` | Hourly |
| `payments:reconcile` | Daily at 02:00 UTC, the existing app timezone |

Each uses `withoutOverlapping()`. The UI displays Malaysia time; no application timezone was changed.

Development/staging use database queues, with separate databases/job tables. Both have zero queued and zero failed jobs at inspection. Isolated copies use a restricted account, separate storage/cache/session/queue namespaces, array mail and disabled external payments.

## Actual execution

- An isolated database queue worker with `--stop-when-empty --tries=3` exited cleanly.
- The real isolated `reservations:expire` command cancelled exactly two eligible unpaid development-copy registrations and preserved confirmed/succeeded-payment cases. The staging-copy command expired none.
- A real isolated `schedule:run` executed both reservation expiry and notification retry successfully at the observed minute.
- Neither isolated environment had failed jobs.
- The full regression suite covers notification transport failure/retry, media cleanup boundaries, booking concurrency, certificate generation, payment reconciliation and provider error handling.

No genuine provider reconciliation was attempted with missing credentials. Automated reconciliation uses controlled provider responses. No notification was sent to real participants.

## Recommended normal commands

After the historical reservation decision described in `post-migration-reservation-review.md` is authorized, run one scheduler and one worker per desired environment:

```bash
./bin/php artisan queue:work --tries=3 --no-interaction
./bin/php artisan schedule:work --no-interaction
```

For staging, use `--env=staging` on each command. Keep log mail during local verification. Queue retry timeout settings remain the existing values; no persistent cron, automatic workstation service or duplicate scheduler was installed.

Do not run `payments:reconcile` on recovered financial records merely to test startup: it can update reconciliation state and needs working provider access. Do not launch media orphan cleanup on original storage as a smoke test. Those changes were verified through the existing isolated tests.

Evidence: `queue.log`, `scheduler.log`, `database/expiry-development-copy.log`, `database/expiry-staging-copy.log`, `database/reservation-expiry-isolated.json`, and PHPUnit XML under `.runtime/post-migration-stabilization/`.
