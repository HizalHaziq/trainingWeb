# Deployment Status Dashboard — MIROS Training Portal

**Application:** MIROS Training Portal  
**Release Candidate ID:** `rc-20261123-995a1c1de165`  
**Status Date:** 23 November 2026  
**Honest Headline:** **PRODUCTION NOT YET DEPLOYED — Stage A (Release Candidate & Handover Package) Complete; Stages B–E Awaiting MIROS IT Infrastructure & Formal Approvals.**

---

## 1. Stage-by-Stage Status

| Stage | Description | Current Status | Evidence / Exact Blocker |
| --- | --- | --- | --- |
| **Stage A — Production Readiness** | Inspect, harden, fix release-blocking config/security defects, verify in isolation, create deploy/backup templates and immutable RC manifest | **COMPLETE** | 517 PHPUnit tests (2,857 assertions) PASS; 23 Python guard tests PASS; 14-migration clean DB rehearsal PASS; `optimize` + `filament:optimize` + 11/11 cached HTTP smoke PASS; 46/46 backup/restore checksum matches on both recovered DBs; `deploy/` templates & E2E backup/restore scripts PASS; zero secrets leaked. |
| **Stage B — Authorized Staging** | Deploy RC to MIROS-approved staging VM/server with separate DB, storage, HTTPS, SMTP sandbox, and physical-device UAT | **BLOCKED — NOT DEPLOYED** | No MIROS staging VM, hostname, TLS certificate, staging MySQL database, or controlled Git remote has been provisioned yet. |
| **Stage C — Organizational Acceptance** | Stakeholder sign-off by MIROS System Owner, IT Infrastructure, IT Security, and Finance | **PACKAGE READY — AWAITING SIGN-OFF** | Sign-off package delivered in [MIROS-IT-APPROVAL-REQUEST.md](MIROS-IT-APPROVAL-REQUEST.md) (9 decisions: network scope, payment mode, receipt identity, clean DB, `laravel/framework` patch, SMTP/scheduler, RPO/RTO, F1/versioning gate, PDPA/admin IP policy). |
| **Stage D — Production Release** | Deploy approved release to central MIROS production host with monitoring, backups, and rollback ready | **BLOCKED — NOT DEPLOYED** | Requires completion of Stage B staging verification, Stage C written sign-offs, and provisioned production infrastructure. |
| **Stage E — Post-Deployment Verification** | Verify live HTTPS production portal end-to-end against actual deployed environment | **NOT STARTED** | Cannot run until Stage D is executed on the authorized production server. |

---

## 2. What Works Today vs. What Cannot Go Live Yet

### Operational & Verified Today (Local Workstation & Release Candidate Package)
- Single unified MIROS Training Portal (`/` public portal + `/admin` Filament 5 workspace) running locally on `http://127.0.0.1:8000` (local development/review only — **not** for production traffic).
- All core registration, seat-capacity locking, staff RBAC & instant session revocation, training/session scheduling, attendance & QR check-in, completion, initial certificate issuance/QR verification/revocation, reporting, and audit history workflows verified via automated tests.
- Production safety guards verified in code: simulated payments and Stripe TEST are unconditionally blocked in `APP_ENV=production`; `PAYMENT_LIVE_ENABLED=false` enforced in code; destructive DB commands prohibited in production; participant PII routes protected with `Cache-Control: no-store, private`; explicit non-wildcard `config/cors.php` active.
- Protected recovered databases (`company_training`, `company_training_staging`) remain **100% intact and backed up** with verified isolated restoration.
- Complete handover documentation (`docs/production-deployment/`, 13 documents) and reusable server/automation artifacts (`deploy/`, 11 files) ready for any MIROS IT engineer to execute independently.

### Explicitly Blocked / Not Ready for Unsupervised Live Launch Until Approved
1. **Centralized Always-On Hosting & HTTPS:** Application currently runs only on this personal workstation (`127.0.0.1:8000`); must be deployed to MIROS-managed infrastructure.
2. **Real Online Payment Collection (Paid Registrations):** Stripe integration is TEST-only (and intentionally blocked in `APP_ENV=production`); `EXTERNAL_PAYMENTS_ENABLED=false` and `PAYMENT_LIVE_ENABLED=false`. Paid online checkout cannot collect real funds until MIROS Finance authorizes a live payment gateway, merchant onboarding, and official receipt details.
3. **Automated Participant/Staff Emails & Background Seat-Hold Expiry:** Dependent on MIROS IT approving SMTP relay credentials and activating `miros-training-queue.service` and `miros-training-scheduler.timer` on the target server (affects self-service `/registration/status`, `/my-certificates`, staff password resets, and automatic 15-min/48-hour hold expiry).
4. **Low-Severity Framework Patch (`CVE-2026-128083`):** Requires approval to run `composer update laravel/framework` (`13.39.0` -> `>= 13.40.0`) before Stage D.
5. **Physical Mobile Camera QR UAT & MIROS IT VAPT:** Pending Stage B staging host.
6. **Gated Phase-2 Features (F1 Assessment Workflow & Certificate Reissue/Versioning):** Intentionally excluded from initial production release until separate policy & schema approval (`docs/next-sprint/COMBINED-REHEARSAL.patch`).

---

## 3. Complete Deliverable Index (`docs/production-deployment/` & `deploy/`)

| # | Deliverable | Path |
| ---: | --- | --- |
| 1 | Production Readiness Report | [PRODUCTION-READINESS-REPORT.md](PRODUCTION-READINESS-REPORT.md) |
| 2 | Deployment Architecture | [DEPLOYMENT-ARCHITECTURE.md](DEPLOYMENT-ARCHITECTURE.md) |
| 3 | Server Requirements | [SERVER-REQUIREMENTS.md](SERVER-REQUIREMENTS.md) |
| 4 | Environment Checklist | [ENVIRONMENT-CHECKLIST.md](ENVIRONMENT-CHECKLIST.md) |
| 5 | Security & Privacy Review | [SECURITY-REVIEW.md](SECURITY-REVIEW.md) |
| 6 | Database Migration & Backup Plan | [DATABASE-MIGRATION-AND-BACKUP-PLAN.md](DATABASE-MIGRATION-AND-BACKUP-PLAN.md) |
| 7 | Staged Release Checklist | [RELEASE-CHECKLIST.md](RELEASE-CHECKLIST.md) |
| 8 | Production Deployment Runbook | [DEPLOYMENT-RUNBOOK.md](DEPLOYMENT-RUNBOOK.md) |
| 9 | Rollback Plan | [ROLLBACK-PLAN.md](ROLLBACK-PLAN.md) |
| 10 | Operations & Monitoring Guide | [OPERATIONS-AND-MONITORING.md](OPERATIONS-AND-MONITORING.md) |
| 11 | Acceptance Test Results | [ACCEPTANCE-TEST-RESULTS.md](ACCEPTANCE-TEST-RESULTS.md) |
| 12 | MIROS IT Approval Request | [MIROS-IT-APPROVAL-REQUEST.md](MIROS-IT-APPROVAL-REQUEST.md) |
| 13 | Deployment Status Dashboard | [DEPLOYMENT-STATUS.md](DEPLOYMENT-STATUS.md) |
| — | Hardened Production `.env` Template | [`.env.production.example`](../../.env.production.example) |
| — | Versioned Nginx / PHP-FPM / Systemd / Logrotate / Scripts | [`deploy/`](../../deploy/) |

---

## 4. Immediate Next Step to Unblock Launch

Submit [MIROS-IT-APPROVAL-REQUEST.md](MIROS-IT-APPROVAL-REQUEST.md) alongside this handover folder to MIROS IT Infrastructure and the designated System Owner to provision **Stage B (Authorized Staging)** and confirm decisions `DEC-01` through `DEC-09`.
