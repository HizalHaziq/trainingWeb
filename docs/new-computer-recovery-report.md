# New computer recovery report

Recovery date: 10 November 2026 (Asia/Kuala_Lumpur). Local recovery completed from the available SQL snapshots. External Stripe checkout and a clean Composer security audit remain unresolved.

## Inventory before recovery changes

- Existing application confirmed at `/home/hizal/trainingWeb`: Company Training Registration & Management System, with `artisan`, `composer.json`, `bootstrap/app.php`, and `routes/web.php`.
- Host: CachyOS (Arch family), x86_64, user `hizal`, home `/home/hizal`, login shell Fish. Commands in this report use Bash unless stated otherwise.
- All application directories survived: `app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `public`, `storage`, `tests`, `docs`, and `bin`. Existing MIROS inspired design and its regression reports are present.
- `composer.lock`, `package-lock.json`, `vendor`, and `node_modules` are present. Git has an empty `main` branch with no commits or remotes; this is not evidence of a Git clone. Exact transfer method is unknown.
- `.env`, `.env.testing`, `.env.staging`, audit environments, and `.runtime/mysql.env` survived. Existing application keys will be preserved. No credentials are reproduced here.
- PHP 8.5.12, Node 26.13.0, npm 12.2.2, Git, Python Playwright, cached Chromium, and Poppler PDF tools are installed.
- Composer, Podman, Docker, Stripe CLI, and a Chromium executable on the ordinary PATH are missing. The system `mysql`/`mysqld` are MariaDB 13.0.2, not MySQL 8.4.
- The existing `bin/php` enables installed `pdo_mysql`, `intl`, `bcmath`, and `iconv` extensions per project. No global PHP configuration change is needed.
- `public/storage` is a broken link to `/home/hizal/Applications/trainingWeb/storage/app/public`. Local public/private/staging storage and generated artifacts survived; database reference checks are pending.
- No database or application server was listening on project ports at initial inspection. No local Podman volume directory exists on this computer.
- Logical SQL backups exist under `database/backups`, `.runtime/backups`, `.runtime/phase-13`, and `.runtime/miros-theme`. Latest identified development snapshot: `.runtime/miros-theme/company_training-after.sql` (2 November 2026, MySQL 8.4.13); matching staging snapshot: `.runtime/miros-theme/company_training_staging-after.sql`.
- Storage backup archives and binlog archives survived. Existing SQL backups will be copied and verified before import. No empty database will be described as recovered data.
- A mounted previous-system disk contains the old home directory and `trainingweb-mysql` Podman volume. Its accessibility and usefulness are being investigated read only. Original source and disk data will not be modified.
- Existing Stripe reports document credential containment after exposure. Authentication and fresh safe test credentials must be checked; previously exposed secrets must not be reused.
- Administrator privilege requires the user's local password. No password has been requested or captured; no operating system packages or persistent services have been changed.

## Recovery performed

Installed Composer 2.11.1 in `/home/hizal/.local/bin` using the official installer with its SHA-384 verified. Ran `./bin/composer install --no-interaction --prefer-dist` using the existing lockfile. No application dependency versions were upgraded. Confirmed Laravel 13.39.0, Filament 5.11.0, Livewire 4.4.8, Stripe PHP 22.0.1 and PHPUnit 12.5.42.

Ran `npm ci --ignore-scripts` and `npm run build` using the existing lockfile. Node 26.13.0 meets Vite's installed engine requirement. Existing Blade, Tailwind 4, Alpine/Livewire, Filament assets, fonts, icons and MIROS inspired styling were retained. Vite's warning about `/images/institutional-pattern.svg` is harmless: that existing public asset loads successfully in the browser.

Installed the official MySQL 8.4.13 Linux generic minimal distribution inside `.runtime/new-computer-recovery/tools/mysql`, matching the dump's original server version. Its archive matched the checksum published by MySQL. All server libraries were available. The bundled interactive `mysql` client additionally needs `libncurses.so.6`; imports used the already installed MariaDB **client** against the actual MySQL 8.4 server. The application uses PHP's MySQL PDO driver. MySQL's bundled `mysqladmin` and `mysqldump` work and support the recovery helper.

The user chose SQL snapshot recovery instead of installing Podman. No sudo command, system package installation, global PHP change, persistent service, or public deployment was performed. The system MariaDB server was not used or changed. `bin/local-db` and `compose.yaml` remain available for the old Podman workflow; **use `bin/recovery-db` for this computer's recovered data**.

Added `bin/recovery-db` to start, stop, inspect and back up this project-owned server. It refuses to initialize an empty replacement, checks for a port conflict, binds only `127.0.0.1:33060`, and shuts down through the project's private MySQL socket. Clean shutdown/restart, repeated start, health check and logical backups all passed.

Installed Stripe CLI 1.55.9 in `/home/hizal/.local/bin` from the official Stripe GitHub release, verifying its SHA-256 digest. `stripe whoami` reports `Authenticated: false`. Corrected `bin/stripe-test-status`: a successful CLI exit does not mean the profile is authenticated, and this project uses `PAYMENT_GATEWAY`. Added two offline regressions for authenticated/unauthenticated reporting.

## Database recovery and integrity

Source snapshots, both dated 2 November 2026:

- Development: `.runtime/miros-theme/company_training-after.sql`.
- Staging: `.runtime/miros-theme/company_training_staging-after.sql`.

Safety copies and SHA-256 checksums are in `.runtime/new-computer-recovery/safety`. Imports ran into a new, isolated MySQL data directory, not an existing populated database. No development or staging migration, destructive seeder, reset, application key generation or administrator provisioning was run. All 14 migrations already appear as run in both databases.

| Item | Development | Staging |
| --- | ---: | ---: |
| Database | `company_training` | `company_training_staging` |
| Tables | 46 | 46 |
| Trainings | 9 | 3 |
| Registrations | 21 | 5 |
| Payments | 23 | 6 |
| Users | 16 | 8 |
| Foreign keys checked | 58 | 58 |
| Orphaned foreign keys | 0 | 0 |
| Payment/receipt/attendance association mismatches | 0 | 0 |
| Pending / failed queue jobs at recovery | 0 / 0 | 0 / 0 |

Development also retains 17 sessions, 3 instructors, 4 venues, 11 participants, 5 companies, 8 receipts, 6 attendance records, 6 certificates, 2 banners and 6 website settings.

Compared 42 business tables in each database against fresh imports of the original safety snapshots: all matched. Exclusions were cache, cache locks, sessions, audit logs, and certificate download counters/timestamps. Browser PDF checks legitimately advanced staging certificate download metadata. Login/session/cache activity is expected runtime activity. Historical MIROS report counts also match apart from runtime cache state.

The original Podman volume is still on the mounted old disk under `@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data`. It belongs to container user 100998 and was neither read as database content nor attached, modified or overwritten. **This recovery verifies the 2 November SQL snapshots, not any later changes in that volume.** Recovering its latest state remains optional follow-up requiring administrator access and a safety copy first. The exact original transfer mechanism cannot be proven.

## Environment and storage

`.env`, `.env.testing` and `.env.staging` remain byte for byte identical to their safety copies; all existing application keys are valid 32-byte keys. Existing database usernames/passwords were preserved when provisioning this isolated server. The testing account has privileges only on `company_training_testing`; PHPUnit forces that database, and `Tests/TestCase.php` rejects non-testing targets. Tests never targeted the restored development or staging databases.

Verified resolved application configuration: local environment, development URL on port 8000, MySQL database `company_training`, database sessions/cache/queues, log mail, Stripe gateway in test mode, and live payments disabled. Staging resolves its own database, cache prefix, session cookie, queue tables and `storage/app/staging` namespace. No configuration cache was present. Composer's existing hooks refreshed route/view and Filament assets.

Repaired the broken `public/storage`, `public/storage-staging` and `public/storage-miros-ui` symlinks using relative targets to their public disks. Private storage was not linked publicly. Laravel's storage/framework, logs and bootstrap/cache directories are writable without blanket permission changes.

Six referenced development uploads were absent: one thumbnail, one cover, one brochure, two gallery images and an instructor photo. Restored their exact archived contents from `.runtime/backups/phase-11/storage_app_backup_phase11.tar.gz`, verifying agreement with independent earlier archived copies. All **32 development and 2 staging media references** now resolve, including certificates and receipts. File paths and hashes are recorded privately in `.runtime/new-computer-recovery/restored-media.json`.

## Website, administration and browser verification

Development is running at `http://127.0.0.1:8000`; administrator entry is `http://127.0.0.1:8000/admin`. Existing local administrator credentials worked without a password reset. Fifteen authenticated development destinations returned HTTP 200, covering dashboard, training, registrations, attendance, certificates, payments, reports, banners, website settings, instructors, venues, participants, companies, completions and evaluations.

Staging is running at `http://127.0.0.1:8080`, with the existing Python HTTPS proxy at `https://127.0.0.1:8443`. The transferred local certificate is still within its validity period; it is self-signed and lacks a Subject Alternative Name. HTTPS automation explicitly ignored certificate trust errors. It is a local rehearsal certificate, not a trusted public certificate; no system trust store was changed.

Real Chromium results:

- Existing Phase 13 suite: **182 checks passed**, zero failed, across development/staging/HTTPS and 390/1440 pixel widths. Includes authenticated staging pages, secure HTTPS cookie, anonymous PDF denial and certificate verification.
- Development administrator: **15 protected pages passed**, zero JavaScript errors, using the original local account.
- Existing MIROS interaction checks adapted to the recovered data: **25 passed**, zero failed. Includes mobile/keyboard navigation, theme persistence, carousel controls, search/filter behavior, validation, privacy consent and successful individual/company registration submissions.
- Final page/image/font/network checks: **27 passed**, zero failed across all three origins. No missing images, failing font loads, JavaScript errors, console errors or HTTP errors on the checked valid pages.

Browser write checks used the separate `company_training_recovery_testing` database, restricted `training_recovery` account, `.env.recovery-ui`, isolated `storage/app/recovery-ui`, array mail and disabled external payments. No new administrator was created. Its temporary application server on port 8006 was stopped after verification; the fictional QA database/files remain isolated for inspection.

An exploratory asset run initially used the development catalogue slug against staging and guessed `/information/contact`, while a deliberate database restart interrupted its final HTTPS requests. Those checks failed for those specific reasons. The corrected final run used each environment's actual catalogue and the existing homepage `#contact` link, after restart, and passed 27/27. These were verification-input/transient-service issues; no application routes or features were rewritten.

Boost's browser log channel has no log file; current browser console/page/network checks were captured directly with Playwright instead of treating historical logs as current evidence.

## Queues and scheduler

Verified the four configured schedules: reservation expiry every minute, notification retry every five minutes, media cleanup hourly and payment reconciliation daily at 02:00 in the existing application timezone (UTC). The UI continues to display Malaysia time.

Queue workers with `--stop-when-empty` exited cleanly in development and isolated QA. A real `schedule:run` in QA successfully executed reservation expiry, with no failed jobs. The PHPUnit suite covers notification retry, reservation expiry, payment workflows and certificates.

No persistent scheduler was started against the recovered snapshot: it contains **9 held reservations**, and running expiry would change recovered historical business records. Working queue/scheduler commands are provided in the startup guide for normal operation. Mail remains captured in Laravel logs or QA's array mailer; nothing was sent to customers. No cron or system service was installed.

## Stripe verification and blockers

The complete PHPUnit run includes **53 Stripe cases / 249 assertions**, using mocked SDK requests and locally signed webhook fixtures. Webhook signature validation, invalid signatures, duplicate events, idempotency and payment associations are exercised. The offline listener guard tests passed using a fake CLI. The real listener correctly refuses startup with missing credentials.

Both development and staging lack a usable Stripe secret API key and webhook signing secret, consistent with the prior credential-containment work. CLI authentication also needs the account owner's browser login. No genuine hosted Stripe TEST checkout or externally delivered Stripe webhook was executed during this recovery. Existing denylist checks remain intact; do not reuse previously exposed credentials or assume a Dashboard signing secret matches a CLI listener. Live payments remain disabled.

## Automated checks and security findings

| Check | Current result |
| --- | --- |
| Composer strict validation | PASS |
| Composer platform requirements | PASS |
| Locked Composer installation | PASS |
| npm clean installation | PASS |
| Vite production build | PASS |
| Laravel Pint, dirty files, agent format | PASS |
| Complete PHPUnit | **395 passed; 1,981 assertions; 0 errors, failures or skipped tests** |
| Booking/concurrency subset within full suite | 19 cases / 72 assertions |
| Attendance/certificate subset within full suite | 41 cases / 138 assertions |
| Authorization/proxy/security subset within full suite | 31 cases / 101 assertions |
| Python recovery/listener/status tests | **12 passed** |
| Real browser checks | **249 checks passed** across the four groups above |
| Publishable source/report credential scan | PASS |
| npm audit | PASS: 0 vulnerabilities |
| Composer audit | **FAIL: 10 advisories across 5 locked Symfony packages** |

The first PHPUnit run passed 394/395. One printed-roster fixture used fixed November 2026 session dates but inherited a deadline relative to today's date. Added an explicit compatible deadline, following the neighboring test; no application logic or assertions were weakened. The affected test then passed with 8 assertions, followed by the full 395/1,981 pass.

Composer audit reports 3 advisories in `symfony/html-sanitizer`, 4 in `symfony/http-foundation`, and one each in `symfony/http-kernel`, `symfony/routing` and `symfony/yaml`. No abandoned packages were reported. Exact advisory identifiers/links are in the private `composer-audit.json`. Dependency updates require separate approval under the project instructions and were not performed as part of recovery. Consequently the required overall verification gate is FAIL even though functional tests pass.

## Final readiness

| Area | Verdict | Scope / limitation |
| --- | --- | --- |
| DEVELOPMENT WEBSITE | WORKING | Local website, assets and isolated registration workflows verified |
| ADMIN DASHBOARD | WORKING | Original development account and existing staging accounts verified |
| ORIGINAL DATABASE | RECOVERED AND VERIFIED | 2 November SQL snapshots; later volume state not recovered |
| FILE STORAGE | RESTORED | Every checked snapshot reference resolves; six missing originals recovered |
| STRIPE | TEST MODE PARTIALLY VERIFIED | Mocked/signed local tests pass; external checkout blocked by credentials/authentication |
| STAGING | WORKING | Separate database/storage/cache/session/queue state; HTTP and local HTTPS verified |
| FULL REGRESSION | FAIL | 395 functional tests pass; mandatory Composer audit reports 10 advisories |

Remaining work: fresh private Stripe test credentials and browser authentication; separately approved dependency security patches; optional recovery of changes newer than the SQL snapshots from the old physical volume; review historical held reservations before enabling continuous expiry. Copy the recovered project storage and private logical backups to a separate safe disk before decommissioning the previous computer. No public deployment or live payment activation occurred.

Private evidence: `.runtime/new-computer-recovery/` contains import logs, source checksums, record/reference checks, audits, PHPUnit XML/logs, browser screenshots/results, offline test logs and post-recovery logical backups. This directory also contains database data and private connection files; do not publish it or the environment files.

Installation references: [Composer installer verification](https://getcomposer.org/doc/faqs/how-to-install-composer-programmatically.md), [MySQL generic binary installation](https://dev.mysql.com/doc/refman/8.4/en/binary-installation.html), [Stripe CLI releases](https://github.com/stripe/stripe-cli/releases), [Stripe browser login](https://support.stripe.com/questions/sign-in-to-stripe-cli). A representative current dependency finding is the [Symfony HtmlSanitizer advisory](https://github.com/symfony/symfony/security/advisories/GHSA-q8jq-xrf4-v5j8).
