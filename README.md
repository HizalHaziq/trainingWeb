# MIROS Training Portal

Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS).

The portal connects public training discovery and registration with a protected staff workspace. The [completion report](docs/project-completion/FINAL-COMPLETION-REPORT.md) records the current implementation, testing evidence, and organizational approval gates.

## Stack and layout

| Layer | Technology and paths |
|---|---|
| Runtime | PHP 8.5, Laravel 13, MySQL 8.4 |
| Public interface | Blade, Livewire 4, Tailwind CSS 4, Vite 8. See `resources/views/public`, `app/Livewire`, and `routes/web.php` |
| Staff workspace | Filament 5, discovered resources and pages under `app/Filament` |
| Business rules | Laravel services for booking, attendance, completion, certificates, payments, mail, and reports |
| Data access | Eloquent models and the migrations in `database/migrations` |
| Test tooling | PHPUnit 12, Python Playwright, and Chromium. Use a disposable server and fictional fixtures |

The recovered development schema is `company_training`. Recovered staging is `company_training_staging` with a separate storage namespace. They each have 46 tables and 58 foreign-key constraints. A training has scheduled sessions. A registration books one or more participants into one session and can hold or commit seats. Payments and receipts belong to registrations. Attendance, completion, evaluations, and certificates belong to the people in a booking.

## Local startup and installation

For the existing recovered workspace, confirm the dependency directories and `public/build/manifest.json` are present. Check the reviewed [recovery startup guide](docs/new-computer-startup-guide.md) for the original executable and socket paths.

```bash
./bin/recovery-db start
SESSION_DRIVER=file CACHE_STORE=file ./bin/php artisan serve --host=127.0.0.1 --port=8000 --no-reload --no-interaction
```

Open the main website on loopback port 8000 and add `/admin` for the staff workspace. The file-backed local session and cache override keeps browser smoke traffic out of the recovered database session and cache tables. Use the project PHP wrapper so the installed MySQL, Intl, and other supported PHP modules are available. Run `npm run build` after modifying frontend assets. No Vite development process is required for served builds.

For a new disposable installation, use the lockfiles to install the project's reviewed PHP and JavaScript dependencies. Start from `.env.example` with a fresh application key, a unique database and database account, and separate storage. Verify the resolved database and its grants before migrating or seeding. Preserve the existing application's key and storage when resuming the recovered instance.

| Setting | Local purpose |
|---|---|
| `APP_NAME` and `APP_URL` | MIROS Training Portal and the actual localhost origin |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE` | Name the intended environment explicitly. A test account should have no grants on recovered schemas |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`, `MAIL_MAILER`, `STORAGE_NAMESPACE` | Keep test sessions, mutexes, jobs, outgoing mail, and files separate. Use the array transport for isolated development tests |
| `COMPANY_APPROVAL_EXPIRY_FROM` | Optional exact UTC cutover in `YYYY-MM-DD HH:MM:SS` format. Leave blank until the expiry policy and cutover are approved |
| `COMPANY_APPROVAL_HOLD_HOURS` | Length of an opted-in sponsored hold |
| `EXTERNAL_PAYMENTS_ENABLED`, `PAYMENT_PROVIDER`, `STRIPE_MODE` | External checkout selection and TEST policy. Configure fresh credentials privately in an approved isolated sandbox for hosted testing |
| `PAYMENT_LIVE_ENABLED` | Keep false while integration and organizational review are pending |
| `RECEIPT_COMPANY_*` | Finance-provided identity and contact fields. `RECEIPT_COMPANY_EMAIL` also receives payment-review notices |

## Workflows and roles

- **Public and participant.** The catalogue supports search and filters, scheduled training details and fees, brochures, and a guided registration form. Individuals and organizations can register one or more people. Participants use single-use email access links for registration status and certificates. Staff handle cancellation under the current booking policy.
- **Training operations.** Staff manage programmes, categories, instructors, venues, sessions, registrations, and attendance. Camera QR check-in and manual codes use the same session-bound, single-use validation. Completion determines eligibility for the first certificate. Certificate verification masks the recipient's name, and PDFs are private.
- **Finance.** Hosted checkout uses server-calculated totals. Returning from Stripe displays local state. Signed provider events and authoritative provider state drive settlement and seat commitment. Refunds and reconciliation are performed through authorized finance actions. TEST receipts are visibly marked.
- **Assessment and certificate versions.** Main requires an explicit assessment threshold and a recorded numeric result or approved exemption for assessed training. Separate and combined rehearsals cover the full F1 review workflow and version-aware certificate reissue. See the [schema gate notes](docs/project-completion/SCHEMA-REHEARSALS.md) before any promotion.
- **Reporting.** Nine reports cover registration dates, programme popularity, session counts, attendance, sponsorship, cancellations, capacity, pending payments, and completions. CSV exports require the report permission and `reports.export`. Registration date filters follow Malaysia calendar days. Completion output includes valid-certificate counts.

| Role | Typical access |
|---|---|
| Super Administrator | Staff access management, audit history, settings, and authorized operational, training, and finance actions |
| Training Administrator | Training delivery, programmes, venues, instructors, attendance, and certificates |
| Registration Staff | Registration decisions, participant and company directories, attendance, and permitted reports |
| Finance Staff | Payments, refunds, reconciliation, and finance reporting |
| Participant | Verified public self-service and authorized document access |

Staff administration assigns the existing staff roles. The role reference displays the configured database permissions. The web UI protects Super Administrator accounts from role change, suspension, and removal.

## Testing and troubleshooting

First demonstrate that the test database is disposable and that its account cannot access either recovered schema. Isolate mail, logs, cache, sessions, and storage. Run PHPUnit with the intended private testing configuration. Use Playwright with synthetic registrations, a test camera stream or fictional QR code, and separate browser contexts by role. Never use recovered users or payment records as test fixtures.

```bash
./bin/php vendor/bin/phpunit --log-junit test-results/phpunit.xml
npm run build
```

- If port 8000 is unreachable, check the local PHP listener and use `./bin/recovery-db status` to check the intended MySQL server.
- If there is a missing manifest or outdated stylesheet, rebuild Vite and check the entry files in `public/build/manifest.json`.
- If a staff login fails, use approved account recovery procedures and verify that the account is active, staff-authorized, and verified. The array and log mail transports do not deliver password reset or lookup links to an inbox.
- If a PDF or receipt is missing, inspect the private storage path and recover the matching file from an approved backup. A certificate download does not regenerate missing historical bytes.
- If a payment appears pending, inspect the authorized finance view and test webhook state. A browser return alone cannot verify settlement. Keep hosted TEST and reconciliation rehearsals separate from recovered records.

## Backup, restoration, and deployment preparation

Back up the verified source tree, private environment files, uploaded media, certificates, receipts, and both named databases before release work. Keep verified copies privately and rehearse restoration into a separate server. Compare schema metadata, representative files, checksums, and read-only workflow smoke evidence before any approved restore. Review the exact paths when rolling back source and assets. Leave database rollback and historical record reconciliation to their separately approved procedures.

The scheduler defines reservation expiry every minute, outbox retry every five minutes, media cleanup hourly, and payment reconciliation daily at 02:00 application time. Before activation, agree the historical-booking decision, run the commands on disposable data, and establish alerting for scheduler heartbeat, failed jobs, stuck outbox records, unresolved payments, and failed media cleanup.

For an approved rollout, use one supervised scheduler per environment with `./bin/php artisan schedule:work --no-interaction`, or a once-per-minute system timer invoking `./bin/php artisan schedule:run --no-interaction`. Use a shared lock-capable cache for multiple workers. If using the database queue, supervise `./bin/php artisan queue:work --tries=3 --timeout=90 --no-interaction` and configure the connection's retry interval longer than the worker timeout. A service unit or process supervisor should use the portal's unprivileged account, the release directory and its private environment, and restart on failure. Confirm TLS, intended proxy handling, approved mail delivery, merchant settings, tested off-host backup, and written UAT and release approvals before public use.
# trainingWeb
# trainingWeb
