# Local operation and future deployment boundaries

## Credentials and access

`.env`, `.env.testing`, `.runtime/` and logs are ignored by Git. Local setup generates separate random application/test/root database secrets and independent Laravel application keys. The MySQL container uses its own persistent volume and never relies on the host's MariaDB service. Only the loopback host port is published.

Do not overwrite `.env` or discard the volume to fix an authentication error. MySQL's container entrypoint provisions accounts only for a new volume. Retain the existing secret files alongside the local volume. `bin/configure-local.php` refuses to overwrite any existing generated configuration.

Create staff with `./bin/php artisan app:create-staff`. Passwords are entered with hidden terminal input and must contain at least 12 characters, mixed case, a number and a symbol. The command is a trusted administration operation and does not provide a public endpoint. To disable a compromised account, an authorized database/console operator must set `is_active=false`; web administration for staff accounts is not part of Phase 1.

## Local email

`MAIL_MAILER=log` prevents external delivery. Filament queues reset notifications; run:

```bash
./bin/php artisan queue:work --tries=3
```

Reset notifications contain sensitive URLs in `storage/logs/laravel.log`. Do not attach this file to issue reports or expose it through the web server. Tests use a notification fake for reset delivery and validate the hashed broker token and its consumption. SMTP delivery is unconfigured and untested.

## Backup and restoration procedure

Before any production use, define encrypted off-machine retention, access ownership, recovery point/recovery time objectives and a scheduled restoration drill. Back up uploaded files and `APP_KEY` as well as MySQL: losing the key makes encrypted session/joining data unreadable. Keep application keys separately from the data backup with controlled access.

For native MySQL 8 on Ubuntu, a local manual backup can use the schema-scoped account and an interactive password prompt:

```bash
umask 077
mkdir -p .runtime/backups
mysqldump --host=127.0.0.1 --port=3306 --user=training_app --password --single-transaction --routines --triggers --no-tablespaces --set-gtid-purged=OFF company_training > .runtime/backups/company-training.sql
```

For the container, use `mysqldump` inside it with credentials supplied through a private client option file or inherited container environment; do not put secrets in shell arguments or commit dump files. Port 33060 is the host container port. Do not use the development database for restoration trials.

An administrator creates a separate empty database and restoration-only user, granting access solely to that database. Restore the dump there, using a matching MySQL 8 client:

```bash
mysql --host=127.0.0.1 --port=3306 --user=training_restore --password company_training_restore_testing < .runtime/backups/company-training.sql
```

Verify schema/migration versions, row counts, foreign keys, a sample of relationships and decryptable protected fields, then exercise the application against the restored database in an isolated configuration. Only the dedicated restoration database may be dropped afterward. End-to-end backup restoration testing remains a Phase 8 requirement; Phase 1 does not claim it has passed.

## Before production

Nothing has been publicly deployed. The current PHP development server is only for localhost. Later production preparation must include:

- A supported PHP/MySQL runtime, HTTPS web server rooted at `public/`, `APP_ENV=production`, `APP_DEBUG=false`, secure session cookies, correct trusted proxy/host settings and a secret manager.
- Separate migration and runtime database identities. Runtime access must exclude DDL and direct updates/deletes on immutable audit records; local schema-wide migration grants are not the production grant model.
- Private storage for brochures/receipts/certificates where appropriate, explicit authorized downloads, safe media validation, image optimization and web-server upload limits when those modules exist.
- A queue worker supervisor, transactional/after-commit notifications, authenticated SMTP, scheduled jobs, log rotation/retention and failed-job monitoring.
- Staff MFA and recovery procedures appropriate to company policy; these are not configured in Phase 1.
- Tested transactional seat reservation/expiry, allowed registration transitions, callback signature/merchant/amount/currency checks, duplicate event handling and authorized refunds in their respective phases.
- Review of Malaysia's applicable personal data protection requirements, data retention/consent notices, disclosure minimization and incident response with the company before release. No compliance certification is asserted.
- Backup/restore drills and the remaining Phase 8 automated/browser/concurrency/security checks.

`PAYMENT_MODE=simulated` is the configuration default, but payment execution is not implemented yet. No gateway keys or card details are stored, and no live payments are activated. Public deployment and live payments require the approvals specified in the project brief.
