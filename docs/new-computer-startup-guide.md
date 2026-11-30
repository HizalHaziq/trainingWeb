# Start the recovered application on this computer

Project: `/home/hizal/trainingWeb`. Development and staging were restored from the saved 2 November 2026 SQL snapshots. The website keeps its existing design and administrator accounts.

Stabilization update, 10 November 2026: the five approved Symfony security patches are installed and Composer audit is clean. The old physical database's latest contents and genuine Stripe checkout still require owner access; see [the current stabilization report](post-migration-final-report.md).

## 1. Open a terminal

Your login shell is Fish. Run `bash` first so the following commands work exactly as written:

```bash
bash
cd /home/hizal/trainingWeb
```

## 2. Start the recovered MySQL database

```bash
./bin/recovery-db start
./bin/recovery-db status
```

Expected: `mysqld is alive`. This uses the recovered MySQL 8.4.13 server on `127.0.0.1:33060`; it needs no administrator password. Its data lives inside this project, under `.runtime/new-computer-recovery/mysql-data`.

Use this helper instead of `bin/local-db`: Podman was not installed, and the original container data on the mounted old disk was not moved. Do not delete `.runtime/new-computer-recovery`, run `composer setup`, regenerate application keys, run destructive seeders, or initialize another database on port 33060.

## 3. Start the website

```bash
./bin/php artisan serve --host=127.0.0.1 --port=8000 --no-reload --no-interaction
```

Leave that terminal open. Open `http://127.0.0.1:8000` in your browser. Administrator login is `http://127.0.0.1:8000/admin`; use your existing account. No account was added and no password was reset.

The recovery session may already have the servers running. If the command reports that port 8000 is occupied, first open the website: do not start duplicate servers or kill unrelated processes.

The production frontend is already built. For optional asset editing with live reload, open another Bash terminal in the project and run:

```bash
npm run dev -- --host=127.0.0.1
```

Leave that terminal open while editing. When finished, stop it with Ctrl+C and run `npm run build` to restore the production bundle workflow. Normal website startup does not need Vite's development server.

## 4. Optional queue worker and scheduler

Open separate terminals, enter `bash`, and change to `/home/hizal/trainingWeb` in each.

For queued work:

```bash
./bin/php artisan queue:work --tries=3 --no-interaction
```

The [reservation review](post-migration-reservation-review.md) found nine development and one staging hold. Isolated expiry would cancel two historical unpaid development bookings and preserve confirmed/approval cases. Their cleanup is not yet authorized. **Keep the continuous scheduler stopped on recovered data until the owner approves the historical-record decision.** After that approval, make a fresh backup and start exactly one scheduler per environment:

```bash
./bin/recovery-db backup
./bin/php artisan schedule:work --no-interaction
```

Run one scheduler per environment. Development mail is captured in Laravel's log instead of sent to customers. Logs may contain sensitive registration/reset links; view them privately.

## 5. Optional local staging and HTTPS

Staging already has its own restored database, cache/session/queue tables and storage namespace. In another terminal:

```bash
cd /home/hizal/trainingWeb
./bin/php artisan serve --env=staging --host=127.0.0.1 --port=8080 --no-reload --no-interaction
```

Open `http://127.0.0.1:8080`. For the existing local HTTPS rehearsal, use another terminal:

```bash
cd /home/hizal/trainingWeb
python3 bin/https-reverse-proxy.py
```

Open `https://127.0.0.1:8443`. The transferred self-signed certificate is only for this loopback rehearsal; the browser will show a certificate warning. Automated HTTPS checks ignored certificate trust errors. No global certificate trust was installed.

If staging needs background processing, append `--env=staging` to the queue/scheduler commands. Do not switch its database to `company_training`.

## 6. Stripe status and manual reauthentication

```bash
./bin/stripe-test-status
```

Expected recovery status: CLI installed, profile not authenticated, secret API key/signing secret missing, live payments false. The listener intentionally refuses to start until fresh private TEST credentials are configured.

The earlier browser pairing code expired. Running the following command in your own terminal creates a fresh login flow. Stripe CLI 1.55.9 may require an account Administrator/IAM Admin to enable Settings → Team and security → MCP and CLI access.

To authenticate with your own browser:

```bash
"$HOME/.local/bin/stripe" login
```

Follow the browser prompts and confirm the expected test account name/account ID. Do not paste credentials in chat. CLI authentication does not populate Laravel's API credentials. In your chosen sandbox's API keys page, create/rotate a fresh test API secret. Configure `STRIPE_KEY` (publishable), `STRIPE_SECRET` (server secret) and the matching `STRIPE_WEBHOOK_SECRET` privately in the selected test environment. The existing gateway accepts test secret keys beginning with `sk_test_`; other token types are not interchangeable.

Before enabling the existing staging listener, retain `STRIPE_MODE=test` and `PAYMENT_LIVE_ENABLED=false`, verify the existing compromised-credential denylist, and obtain the CLI signing secret using the same application test API key. A Dashboard webhook secret may differ from the CLI secret. The guard checks authentication, signing-secret matching and duplicate listeners, but does not configure credentials for you. See [the reconnection report](post-migration-stripe-reconnection.md) before proceeding.

After those prerequisites are complete:

```bash
export PATH="$HOME/.local/bin:$PATH"
./bin/stripe-test-listen
```

The helper forwards only to staging on port 8080 and binds Stripe requests to the configured staging test API key. Do not run a second listener to development. No genuine hosted checkout was performed during recovery/stabilization; automated Stripe tests use mocked API calls and locally signed fixtures.

## 7. Useful health, build and test commands

```bash
./bin/recovery-db status
curl --fail http://127.0.0.1:8000/up
./bin/php artisan migrate:status --no-interaction
./bin/php artisan queue:failed --no-interaction
./bin/composer check-platform-reqs
npm run build
./bin/php artisan test --compact
python3 -m unittest discover -s tests -p 'test_*.py'
```

The complete PHP suite uses the separate `company_training_testing` database and its restricted account. Keep `.env.testing` and `phpunit.xml` intact. Current result: 395 tests, 1,981 assertions, no skips or failures; 14 offline Python tests also pass. The five approved Symfony security patches resolved all ten reported advisories; Composer and npm audits are now clean. Future dependency changes still require approval.

Assets are already built. Normal startup does not require reinstalling packages, running migrations, generating keys or seeding records. Use `./bin/php` and `./bin/composer` so the installed project PHP extensions are enabled.

## 8. Back up and stop safely

Before important work:

```bash
./bin/recovery-db backup
```

The command prints a private backup directory containing development/staging SQL dumps and `SHA256SUMS`. Copy it, `storage/app`, the environment files and the source/lockfiles to a separate safe disk. Keep secrets private; SQL backups contain personal data and password hashes. Local backups alone do not protect against loss of this computer.

Stop each foreground PHP/queue/scheduler/proxy process with **Ctrl+C in its own terminal**. Then stop the project's database:

```bash
./bin/recovery-db stop
```

The database helper stops only its own MySQL socket. Do not use broad `pkill`, remove volumes or wipe databases. Services started during recovery are session processes, not installed system services; after a reboot, repeat the startup steps.
