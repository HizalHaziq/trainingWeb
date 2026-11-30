# Phase 1 implementation report

Verified on 28 October 2026 (Asia/Kuala_Lumpur). Phase 2 has not started. No public deployment or live payment processing was performed.

## Result

The Laravel application starts on localhost and provides a protected Filament staff workspace. The foundation contains the core schema, Eloquent models and relationships, factories, seeders, authentication, five staff/participant roles, authorization policies, audit events and a dashboard driven by MySQL records.

The empty active workspace was initialized at `/home/hizal/Applications/trainingWeb`. `~/Projects/company-training-system` is a symbolic link to that same checkout, matching the requested development location without duplicating source or credentials. Git was initialized; no commit or remote push was made.

## Environment and compatibility

| Component | Verified version/environment |
| --- | --- |
| Actual host | CachyOS Linux (Arch family), x86_64 |
| Additional target runtime | Official Ubuntu 24.04 container, rootless Podman |
| Host PHP | 8.5.12 |
| Ubuntu PHP | 8.3.6, Ubuntu packaged security build |
| Composer | 2.10.3, installer checksum verified |
| Laravel | 13.39.0 |
| Filament | 5.11.0 |
| Livewire | 4.4.8; includes Alpine |
| Role/permission package | Spatie Laravel Permission 8.3.2 |
| MySQL | Community Server 8.4.13, official image |
| Node / npm | 22.23.3 / 10.9.9; frontend assets only |
| Tailwind / Vite | See committed npm lockfile |

Composer's PHP platform is 8.3.0, ensuring the lockfile does not silently require PHP 8.4/8.5. Both PHP runtimes passed installed-package platform checks. The host's preinstalled MariaDB is not used. Missing installed PHP modules are enabled by a project wrapper; system PHP configuration was not changed.

MySQL is loopback-only on port 33060, with a persistent volume, UTC sessions, InnoDB tables and strict mode. Development uses `company_training` / `training_app`; tests use `company_training_testing` / `training_test`. Generated passwords are private ignored files. The test account has no development schema grants.

## Implemented behavior

- Laravel session login/logout and queued staff password reset, using the native guard/broker. Password hashes, reset token hashing/consumption, CSRF protection and session rotation use Laravel's mechanisms.
- Explicit active/verified/staff-permission requirements in every environment. Participants and unassigned users cannot enter `/admin`. Account/IP login throttles remain effective across fresh Livewire instances. Reset responses do not disclose account eligibility.
- Five roles synchronized from `config/training.php`. Policies enforce management boundaries; widgets also authorize direct mounts. Finance and registration sections are restricted to appropriate staff.
- Database-derived programme/published/upcoming/completed counts, participant/registration/pending/confirmed counts, pending payments and confirmed MYR revenue. Upcoming sessions, recent registrations and a status chart use records, not hardcoded totals.
- Normalized core domain tables and relationship constraints; integer money; backed status enums; unique identifiers/references; encrypted hidden online-joining details; foundational payment event/idempotency indexes.
- Repeatable synthetic fixtures: three programmes, three sessions, one participant, one pending company-sponsored registration and one pending simulated-payment record. No submitted fixture is represented as paid or confirmed.
- Hidden-input staff creation with password validation and audit logging. A generated local super administrator can be created only in `APP_ENV=local`; its random password is stored privately and never printed.
- Security/no-cache response headers, encrypted database sessions, local avatars, limited auth/provisioning audit metadata and model-level append-only audit records.

## Validation results

| Check | Result |
| --- | --- |
| `./bin/php artisan test --compact`, PHP 8.5 host | **40 passed, 221 assertions**, 7.23 seconds |
| Same suite, Ubuntu 24.04 / PHP 8.3.6 | **40 passed, 221 assertions**, 6.97 seconds |
| MySQL database constraints and relationships | Passed within feature suite; actual MySQL 8 asserted |
| Migration rollback, Ubuntu, dedicated test database only | All seven migrations rolled back successfully; test suite recreated schema |
| Composer validation / platform checks | Passed on both PHP runtimes |
| Composer audit | No advisories or abandoned packages reported |
| npm audit / frontend build | Zero vulnerabilities reported; Vite build passed |
| Laravel Pint | Formatting applied, final check passed |
| Host localhost `/admin/login` and `/up` | HTTP 200 on port 8000 |
| Ubuntu localhost `/admin/login` and `/up` | HTTP 200 on temporary port 8001 |
| Chromium desktop 1440×1000 | Sign-in, real dashboard, chart and logout passed |
| Chromium mobile 390×844 | Same checks passed; no page-level horizontal overflow |
| Authenticated POST without CSRF token | Rejected with HTTP 419 in both browser contexts |
| Browser page/network failures | None in successful checks |
| Secret exclusion | `.env`, `.env.testing`, `.runtime/` and generated credentials ignored by Git |

The feature suite covers rejected credentials, inactive/unverified/participant access, throttling, reset notifications and token reuse, logout audit events, role policies, direct widget access, mass-assignment protection, escaped dashboard content, SQL CHECK/foreign-key/unique constraints, pending payment defaults, encryption, seeder repeatability, staff password validation and dashboard calculations.

The permission-seeding cache defect found during testing was corrected by creating all permission records before clearing the package cache and syncing role assignments. A newly instantiated user's active-state default now matches the database default, allowing valid freshly provisioned users to pass panel authorization before reload.

Private local verification artifacts are in `.runtime/`: test logs, browser result JSON, desktop/mobile screenshots, audit results, Ubuntu logs and the generated local login file. They are not source-controlled. The temporary QA servers/container are stopped after verification; the development MySQL container/data remain available.

## Files created or changed

The initial workspace was empty; all project files are new. The [complete source manifest](phase-1-files.txt) lists every non-ignored project file. Main implementation groups:

| Paths | Purpose |
| --- | --- |
| `composer.json`, `composer.lock`, `package.json`, `package-lock.json` | Verified and locked PHP/frontend dependencies |
| `.env.example`, `.gitignore`, `compose.yaml`, `bin/` | MySQL/local configuration, PHP wrapper, safe setup and lifecycle commands |
| `database/migrations/` | Framework, RBAC, training, registration/finance and content/audit schemas |
| `app/Enums/`, `app/Models/` | Roles/status types, domain entities, relations, casts, identifiers and audit guards |
| `database/factories/`, `database/seeders/` | Synthetic records, repeatable permission/data setup |
| `config/training.php`, `app/Policies/` | Permission matrix and backend model authorization |
| `app/Filament/Auth/`, `app/Console/Commands/CreateStaff.php` | Staff authentication/recovery and provisioning |
| `app/Filament/Pages/`, `app/Filament/Widgets/` | Role-specific dashboard and database-derived overview |
| `app/Providers/`, `bootstrap/`, `app/Http/Middleware/`, `routes/web.php` | Providers, auth/audit hooks, security headers and routing |
| `public/images/`, `resources/`, `vite.config.js` | Original staff branding and frontend asset pipeline |
| `tests/`, `phpunit.xml` | MySQL-backed automated verification and database safety guard |
| `README.md`, `docs/` | Exact setup, architecture, role matrix, operations and phase report |
| `AGENTS.md`, `boost.json`, agent skill/config directories | Development tooling generated by Laravel Boost as required by the scaffold's project instructions |

## Commands for the existing checkout

```bash
cd ~/Projects/company-training-system
./bin/local-db start
./bin/php artisan test --compact
npm run build
./bin/php artisan serve --host=127.0.0.1 --port=8000
```

Open <http://127.0.0.1:8000/admin>. Local administrator: `admin@example.test`; read the private `.runtime/local-admin.txt` for its generated password. Use `./bin/php artisan app:create-staff` to provision a personal staff account. Run `./bin/php artisan queue:work --tries=3` to process local reset notifications.

## Manual configuration and remaining scope

Native Ubuntu installation commands and native MySQL setup are in the [README](../README.md). PHP/test/server behavior was verified inside Ubuntu; a full native Ubuntu installation, Node installation there and external SMTP delivery were not executed. The default mail driver logs locally.

The company must later supply actual branding/content, venues, staff assignments, a mail transport, production secrets/infrastructure, data retention decisions and a personal data protection review. No company identification data is collected in this foundation.

Registration concurrency, status transitions, file uploads, payments/callback signatures, reconciliation/refunds, PDF receipts/certificates, QR verification and backup restoration drills remain in their specified later phases. The existing tables/policies are foundations, not claims that those workflows are functional.

The next phase is **Phase 2 — Public Homepage**: public Blade layout/navigation/footer, database-managed banner carousel, catalogue/search/filtering and programme detail pages. It has not been started.
