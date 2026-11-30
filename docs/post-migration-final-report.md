# Post-migration stabilization — final report

10 November 2026, Asia/Kuala_Lumpur. The existing application remains operational, all ten reported dependency advisories are patched, and local automated/browser checks pass. Database freshness and genuine Stripe checkout remain blocked by access prerequisites.

## Changes made

- Backed up development/staging databases, original configuration, storage, source, lockfiles and Git state; verified checksums and restored both SQL backups into isolated test schemas with matching table counts.
- With explicit user approval, patched only five Symfony packages to 7.4.23. Composer audit now reports zero advisories. Laravel 13.39.0, Filament 5.11.0, Livewire 4.4.8 and Stripe PHP 22.0.1 are unchanged.
- Hardened the existing staging Stripe listener with explicit CLI authentication, application test-key binding and duplicate-listener prevention. Added two offline regressions.
- Updated obsolete browser test selectors to the current MIROS navigation while retaining their behavioral assertions. No page/template/CSS/application feature was redesigned or removed.
- Reviewed all recovered held reservations and exercised expiry only on copies. Original development/staging business records, application keys and configuration remain unchanged.
- Updated the startup guide and wrote the seven companion reports linked below.

## Verification matrix

| Component | Actual result | Evidence under `.runtime/post-migration-stabilization/` | Status |
| --- | --- | --- | --- |
| MySQL | Existing 8.4.13 server healthy; 46 tables in each restored database | Backup verification, baseline and migration logs | PASS |
| Development website | Current public routes, images, fonts and registration workflows verified | Browser current-origin smoke, page matrix and interactions | PASS |
| Admin dashboard | Existing accounts work; four-width pages and isolated training CRUD pass | `browser/admin-matrix.json`, training CRUD and development admin results | PASS |
| Staging | Separate database/key/storage/cache/session/queue state; HTTP/HTTPS working | Environment checks and current-origin smoke | PASS |
| Symfony security fixes | Exactly five approved patch updates; zero advisories | `security/audit-final.json`, update log and lockfile comparison | PASS |
| Database freshness | Old physical files are newer than the available logical dumps; protected files not yet copied/read | `database/old-volume-metadata.json`, old-disk backup inventory | BLOCKED |
| Recovered reservations | Nine development + one staging hold reviewed; original records unchanged | Reservation audit and isolated expiry results | PASS |
| Stripe CLI authentication | Browser pairing expired; actual profile still unauthenticated | Private login completion and CLI status checks | BLOCKED |
| Stripe test checkout | Fresh usable API/listener secrets and verified account missing | Stripe reconnection/E2E reports | BLOCKED |
| Stripe webhooks | Mocked/locally signed tests and actual invalid-signature HTTP checks pass; no genuine delivery | PHPUnit, listener guard and invalid webhook HTTP evidence | PARTIALLY VERIFIED |
| Queue and scheduler | Real worker/schedule execution on isolated copies; failed-job counts zero | Queue/scheduler logs and expiry comparison | PASS |
| Public website design | Existing MIROS theme preserved; all four requested widths and both themes pass | 128 page cases and screenshots | PASS |
| PHPUnit | 395 passed, 1,981 assertions, zero failures/errors/skips | `phpunit.xml` | PASS |
| Browser tests | 413 checks plus nine accessibility tests passed | Browser JSON/logs/screenshots | PASS |

## Required owner actions

1. Complete `/home/hizal/.local/bin/stripe login` in your own terminal/browser, authorize the intended test account, and confirm its expected name/account ID. If required, have an account Administrator/IAM Admin enable CLI access. Configure newly rotated test API credentials privately; then obtain the matching listener secret. Genuine hosted checkout and forwarding can be completed only after those prerequisites.
2. To establish the latest recoverable database state, run the protected-volume copy command in the database comparison report with your local administrator password. A verified isolated copy/export must precede comparison; no merge is authorized.
3. Decide on the historical hold cleanup list before enabling a continuous scheduler on recovered data. Nothing in this report authorizes cancelling the original two eligible bookings or modifying paid/confirmed holds.

## Reports

- [Security remediation](post-migration-security-remediation.md)
- [Database comparison](post-migration-database-comparison.md)
- [Reservation review](post-migration-reservation-review.md)
- [Stripe reconnection](post-migration-stripe-reconnection.md)
- [Stripe hosted-test verification](post-migration-stripe-e2e-verification.md)
- [Background jobs](post-migration-background-jobs.md)
- [Regression results](post-migration-regression-results.md)
- [Startup guide](new-computer-startup-guide.md)

All application/database services remain local. No public deployment, live payment activation, real card use, automatic workstation service or customer notification occurred. The temporary QA servers were stopped after verification; isolated QA data/evidence remains private for review. The original MySQL service and normal development/staging/HTTPS servers remain running.
