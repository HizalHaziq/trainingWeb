# Stage 2D Dedicated Controlled UAT Environment & Entry/Exit Criteria

**Date:** 2026-11-13  
**Authorization Status:** **DESIGNED ONLY — ENVIRONMENT NOT ACTIVATED PENDING APPROVALS (`G2` / `A` / `B` / `C`)**

---

## 1. Strict Environment Separation Architecture

UAT must **never** share databases, storage directories, sessions, cache tables, cookies, or logs with recovered development (`company_training`), recovered staging (`company_training_staging`), or `storage/app/{private,public}`:

| Layer | Controlled UAT Specification | Safety / Isolation Guarantee |
|---|---|---|
| **Database Schema** | Dedicated disposable/sanitized schema `company_training_uat` owned by restricted least-privilege DB user `training_uat`@`127.0.0.1` (`GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES` on `company_training_uat.*` ONLY — zero privileges on `company_training*`). | Fresh `migrate --force` + approved fictional UAT seeder (or explicitly **Approval E**-sanitized clone). |
| **File Storage Root** | Isolated `LARAVEL_STORAGE_PATH=/var/lib/trainingweb-uat/storage` (or host-separated UAT storage dir), mode `0750`, dedicated `public/storage` symlink pointing solely to UAT `storage/app/public`. | Generated certificate/receipt PDFs cannot collide with or overwrite `storage/app/private/CERT-2026-*.pdf`. |
| **Application Environment (`.env.uat`)** | `APP_ENV=uat`, `APP_DEBUG=false`, `APP_KEY=<distinct UAT key>`, `LOG_CHANNEL=daily` (`LOG_LEVEL=notice`), `SESSION_COOKIE=training_uat_session`, dedicated HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true` (when TLS reverse proxy active), `SITE_DEMO_MODE=true` (until `G1` content approved). | Prevents cross-site cookie collision with `127.0.0.1:8000` dev server and blocks stack-trace disclosure. |
| **Network & Access Control** | Not publicly exposed to search engines/internet: bind behind VPN, IP allowlist, or HTTP Basic Auth gate with `X-Robots-Tag: noindex, nofollow`. | Zero accidental public bookings during UAT. |
| **Fictional Data & Accounts** | Synthetic participants (`*@uat-example.test`), fictional companies, unique per-tester UAT passwords generated privately and rotated/revoked at UAT close. | Zero real customer PII (`PDPA` safe). |
| **External Gateways (Strictly Gated)** | Default: `EXTERNAL_PAYMENTS_ENABLED=false`, `PAYMENT_LIVE_ENABLED=false`, `STRIPE_MODE=test`, `MAIL_MAILER=array`/`log`. Activate Stripe TEST ONLY after **Approval A**; activate Sandbox SMTP ONLY after **Approval B** (with recipient allowlist firewall). | Impossible to trigger real charges or mail real participants. |
| **Logging Retention & Protection** | Daily rotating logs (`LOG_DAILY_DAYS=14`), mode `0640` restricted to UAT ops user; do **not** run `MAIL_MAILER=log` during `UAT-12` external mail verification so verification tokens are not saved to plaintext logs. | Mitigates `laravel.log` magic-link exposure finding. |
| **Backup, Reset & Cleanup Procedure** | Automated pre-UAT baseline snapshot (`mysqldump --single-transaction` + tar of UAT `storage/app`), deterministic reset script (`migrate:fresh` + UAT seeder + purge UAT `storage/app/private/{certificates,receipts}`), and post-UAT decommission checklist (`stripe logout`, revoke sandbox SMTP key, drop UAT DB or snapshot archival evidence, wipe UAT credentials). | Repeatable clean resets between UAT cycles and clean teardown afterwards. |

---

## 2. Formal UAT Entry Criteria (Must All Pass Before Starting UAT Cycle)

- [ ] **All approved application regression tests green** (`457/457` PHPUnit passing at Stage 2C/2D boundary, `0` skipped, `0` advisories, Vite built, Pint clean).
- [ ] **Current security findings reviewed:** Stage 1 (`AUD-001..004, 006`) and Stage 2B (`AUD-008/009/016/017`) intact; `.env.uat` uses `APP_DEBUG=false`, fresh `APP_KEY`, and log protection.
- [ ] **Dedicated UAT database and isolated UAT storage verified clean** (fail-closed startup guard verifies `company_training_uat`, zero overlap with `company_training` / `company_training_staging`).
- [ ] **Existing roles approved (`SuperAdministrator`, `TrainingAdministrator`, `RegistrationStaff`, `FinanceStaff`)** with private UAT tester credentials issued securely.
- [ ] **Fictional UAT seed data prepared** (published courses, open/completed sessions, protected historical profile fixture, zero real customer records).
- [ ] **External gates explicitly aligned:** `UAT-08` marked `BLOCKED` until **Approval F1**; `UAT-10` marked `BLOCKED` until **Approvals F2/F3**; `UAT-11` marked `BLOCKED` until **Approval A**; `UAT-12` marked `BLOCKED` until **Approval B**; recovery/scheduler parts aligned with **Approvals C/D/E**.
- [ ] **Written **Approval G2** granted to commence Controlled UAT.**

---

## 3. Formal UAT Exit Criteria (Must All Pass Before Signing Off Controlled UAT)

- [ ] **All mandatory in-scope UAT scenarios pass** (`UAT-01..UAT-07`, `UAT-09`, `UAT-13..UAT-15`, plus `UAT-08`, `UAT-10`, `UAT-11`, `UAT-12`, `UAT-16` once their respective approvals A–F are executed).
- [ ] **Zero unresolved P0 critical defects.**
- [ ] **Zero unresolved P1 high defects** affecting mandatory core workflows (registration, payment, approval, attendance, completion, certificates, security).
- [ ] **All P2/P3 defects documented** with business-accepted remediation schedule or formal risk waiver.
- [ ] **Every required business policy rule settled** (`F1` assessment rules, `F2/F3` versioning/expired-cert rule, `INV-001` duplicate person booking, `INV-002` corporate scope, `AUD-015` company/legal replacements).
- [ ] **Verified backup/restore drill & scheduler monitoring evidence accepted.**
- [ ] **Formal written sign-off obtained from authorized company stakeholders** (do **NOT** auto-sign on business users' behalf).
