# Staged Release Checklist — MIROS Training Portal

**Application:** MIROS Training Portal  
**Release Candidate ID:** `rc-20261123-995a1c1de165`  
**Document Date:** 23 November 2026

---

## Stage A — Production Readiness (Local Engineering & Release Candidate) — COMPLETE

- [x] Hosting environment discovered; confirmed no unauthorized public/cloud deployment performed.
- [x] Runtime stack & PHP 8.5 extensions verified (`PHP 8.5.13`, `MySQL 8.4.13`, `Laravel 13.39.0`, `Filament 5.11.0`, `Livewire 4.4.8`, `Tailwind 4.3.3`, `Vite 8.3.5`, `poppler-utils`).
- [x] Production fail-closed hardening applied (`BookingService`, `SimulatePaymentCommand`, `RegistrationResource`, `PaymentService`, `StripeGateway`, `BillplzGateway`, `SecurityHeaders`, `config/cors.php`, `config/session.php`, `config/training.php`, `config/payment.php`, `.env.production.example`).
- [x] Laravel Pint passed (`vendor/bin/pint --dirty --format agent`).
- [x] Full PHPUnit suite passed in isolation (**517 tests, 2,857 assertions, 0 failures**).
- [x] Python security, secret-scanner, recovery & Stripe guard unit suite passed (**23 tests, 0 failures**).
- [x] Clean-production DB migration & `RolePermissionSeeder` rehearsal passed (**14 migrations, 46 tables, 58 FKs, 5 roles, 31 permissions, 0 demo rows**).
- [x] Production optimization commands (`php artisan optimize`, `php artisan filament:optimize`) and cached production HTTP/header smoke checks (**11/11**) passed in isolation.
- [x] Production Vite frontend asset bundle built cleanly (`npm run build`).
- [x] Recovered databases (`company_training`, `company_training_staging`) backed up, SHA-256 verified, restore-tested in isolation (**46/46 checksum matches each**), and confirmed **100% unchanged** post-work.
- [x] Versioned Nginx, PHP 8.5-FPM, OPcache, systemd queue/scheduler, logrotate, deploy, rollback, backup, and restore-verification templates created in [`deploy/`](../../deploy/) and syntax/E2E verified.
- [x] Secret scan (`./bin/audit-report-secrets`) passed (`PASS`) with zero real credentials in deliverables.
- [x] Immutable release-candidate SHA-256 content manifest recorded (`rc-20261123-995a1c1de165`).
- [x] Pending F1 assessment & certificate-versioning features kept strictly gated (`COMBINED-REHEARSAL.patch` still applies cleanly).

---

## Stage B — Authorized Staging Deployment — BLOCKED (Awaiting MIROS Staging Host)

- [ ] MIROS IT provisions dedicated staging VM/server, staging hostname, TLS certificate, and isolated staging MySQL 8.4 DB (`miros_training_staging`).
- [ ] MIROS IT initializes controlled organizational Git repository, pushes release candidate, and creates signed/immutable release tag matching `rc-20261123-995a1c1de165` (after applying approved `laravel/framework >= 13.40.0` patch if bundled before staging).
- [ ] Install Nginx, PHP 8.5-FPM, OPcache, and `poppler-utils` per [DEPLOYMENT-RUNBOOK.md](DEPLOYMENT-RUNBOOK.md).
- [ ] Deploy release candidate via `deploy/scripts/deploy-release.sh` with unique staging `APP_KEY`, `STORAGE_NAMESPACE=staging`, and `APP_DEBUG=false`.
- [ ] Provision staging staff accounts via `php artisan app:create-staff` (never `--local-admin`).
- [ ] Execute staging verification:
  - [ ] Full public + admin functional UAT using real HTTPS origin (including **physical mobile camera QR attendance check-in**).
  - [ ] Approved SMTP sandbox delivery test (status lookup, certificate lookup, password reset, registration notifications).
  - [ ] If Stripe TEST sandbox validation is required on staging: configure **freshly rotated** Stripe TEST credentials (never reuse the previously exposed key), run hosted Stripe TEST checkout, webhook delivery, receipt generation, and refund verification on an isolated staging receiver.
  - [ ] Encrypted backup (`backup-portal.sh --encrypt-tool age|gpg`) + isolated restore verification (`verify-restore.sh`).
  - [ ] MIROS IT security review / VAPT against staging.

---

## Stage C — Organizational Acceptance & Go/No-Go Sign-Off — PACKAGE READY (Awaiting Stakeholder Sign-Off)

- [ ] MIROS IT Infrastructure approves hosting server, hostname, TLS renewal, firewall rules, monitoring, and off-server encrypted backups.
- [ ] MIROS IT Security signs off [SECURITY-REVIEW.md](SECURITY-REVIEW.md), PDPA privacy notice wording, and `/admin` access boundary.
- [ ] MIROS System Owner signs off clean production DB initialization (Option A) vs curated import, and confirms initial launch excludes F1 assessment & certificate versioning.
- [ ] MIROS Finance approves launch payment operating mode (`EXTERNAL_PAYMENTS_ENABLED=false` offline/manual billing vs authorized live gateway) and signs off official receipt identity fields.
- [ ] Authorized approval granted to update `laravel/framework` to `>= 13.40.0` (resolving `CVE-2026-128083`) and re-run full verification prior to Stage D.
- [ ] MIROS Operations approves RPO/RTO SLA and signs off [MIROS-IT-APPROVAL-REQUEST.md](MIROS-IT-APPROVAL-REQUEST.md).

---

## Stage D — Production Release — BLOCKED (Awaiting Stage B & Stage C Sign-Off)

- [ ] Change window approved and recorded; rollback owner assigned.
- [ ] Pre-release backup verified (for upgrades) or clean `miros_training_production` DB + least-privilege users verified (for initial launch).
- [ ] Production `shared/.env` verified (`APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`, `APP_URL=https://...`, `TRUSTED_PROXIES`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, approved payment & mail flags, mode `0640`/`0600`, zero `REPLACE_WITH_` strings).
- [ ] Release tarball checksum verified (`sha256sum -c`) and deployed atomically via `deploy/scripts/deploy-release.sh --confirm-approved`.
- [ ] Initial launch only: `RolePermissionSeeder` run and real MIROS Super Administrator provisioned via `php artisan app:create-staff`.
- [ ] Authorized background services enabled (`miros-training-queue.service`, `miros-training-scheduler.timer`) and encrypted backup cron/timer activated.
- [ ] Monitoring probes (`/up`, TLS expiry, errors, queue failures, disk space, backup freshness) verified active.
- [ ] Release version, timestamp, and active symlink recorded in MIROS IT release log; previous release retained for immediate rollback.

---

## Stage E — Post-Deployment Verification (Against Actual Production Host) — NOT STARTED

- [ ] `https://<approved-host>/` homepage & training catalogue load over HTTPS with HSTS and zero mixed-content/asset errors.
- [ ] HTTP -> HTTPS permanent redirect works; `/.env` and `/.git/HEAD` return 404/403.
- [ ] Staff login, RBAC isolation across roles, and participant blocking from `/admin` verified.
- [ ] Controlled end-to-end verification (or approved non-polluting smoke check) confirms registration capacity locking, approved payment guidance/workflow, attendance/QR check-in, certificate verification, and reports.
- [ ] Outbound SMTP (if enabled) and `reservations:expire` / `notifications:retry` scheduler logs verified healthy.
- [ ] First automated encrypted off-server backup completes and passes `verify-restore.sh`.
- [ ] Formal post-launch sign-off archived by MIROS System Owner and IT Lead.
