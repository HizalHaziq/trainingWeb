# MIROS IT Infrastructure & Organizational Approval Request — MIROS Training Portal

**To:** MIROS IT Infrastructure Team, IT Security Team, Finance Division, and Designated System Owner  
**From:** MIROS Training Portal Development / Delivery Lead  
**Date:** 23 November 2026  
**Release Candidate:** `rc-20261123-995a1c1de165` (`SHA-256: 995a1c1de165bccab9743690c2cd23f781591bf6c53b355e92e13e5475d1f937`)  
**Purpose:** Request authorized staging/production infrastructure and formal policy sign-offs required to progress the **MIROS Training Portal** from **Stage A (Ready Locally)** into **Stage B (Authorized Staging)** and **Stage D (Production Launch)**.

---

## 1. Current State & Why Approval Is Needed

The **MIROS Training Portal** application is hardened, packaged with reusable Nginx / PHP 8.5-FPM / MySQL 8.4 / systemd / encrypted-backup scripts (`deploy/`), and freshly verified locally (**517 passing PHPUnit tests / 2,857 assertions**, clean-production migration rehearsal, production cache verification, and checksum-exact backup/restore rehearsal).

**No unauthorized hosting, cloud account, domain, DNS change, SMTP relay, or live payment service has been provisioned.** Launching for organizational use requires MIROS IT infrastructure and stakeholder decisions below.

---

## 2. Infrastructure Resources Requested from MIROS IT

| # | Resource | Stage B (Staging — Immediate Need) | Stage D (Production — After Stage C Sign-Off) |
| --- | --- | --- | --- |
| 1 | **Compute / OS** | 1 Linux VM (Ubuntu 24.04 LTS / Debian 12 / RHEL 9), 2 vCPU, 4 GB RAM, 40 GB SSD | 1 Linux VM (or web + DB split), 2–4 vCPU, 4–8 GB RAM, 80+ GB SSD (or MIROS-approved managed Laravel host) |
| 2 | **Runtime Stack** | Nginx, PHP `8.5` (`php8.5-fpm`, `php8.5-cli` + required extensions in [SERVER-REQUIREMENTS.md](SERVER-REQUIREMENTS.md)), `poppler-utils` (`pdfinfo`, `pdfdetach`), `age`/`gpg` | Same verified runtime stack |
| 3 | **Database** | MySQL `8.4 LTS` clean schema `miros_training_staging` + least-privilege users | MySQL `8.4 LTS` clean schema `miros_training_production` + least-privilege app/migrator/backup users |
| 4 | **Domain & TLS** | Approved internal/staging HTTPS hostname + valid TLS 1.2/1.3 cert | Official MIROS HTTPS hostname + automated TLS renewal |
| 5 | **Network & Access** | Internal/VPN-restricted HTTPS (443) + SSH via MIROS bastion; optional `/admin` IP/VPN allowlist | Approved access scope (internal pilot vs public HTTPS 443); `/admin` IP/VPN policy |
| 6 | **Email (SMTP)** | Approved staging mail trap or internal test SMTP relay | Approved MIROS SMTP relay (`587`/`465`), sender address, SPF/DKIM/DMARC |
| 7 | **Backups & Monitoring** | Automated daily encrypted dump + off-server storage + `/up` probe | Encrypted off-server backup vault, retention policy, monitoring alerts (`/up`, TLS, errors, queues, disk, backup age) |
| 8 | **Source Control** | Authorized MIROS Git repository & release tagging access | Immutable signed release tags & controlled change-management process |

---

## 3. Organizational Policy Decisions Required (Stage C Sign-Off)

Please confirm each decision before Stage D production cutover:

| Decision ID | Topic | Options | Recommended Default | Owner | Decision / Initials |
| --- | --- | --- | --- | --- | --- |
| **DEC-01** | **Initial Launch Network Scope** | (A) Internal MIROS pilot (VPN/intranet, `SITE_DEMO_MODE=true`) vs (B) Public external launch (`SITE_DEMO_MODE=false`) | **(A) Internal pilot on Stage B -> (B) Public after Stage C sign-off** | System Owner & IT Security | `[ ] A  [ ] B` |
| **DEC-02** | **Payment Operating Mode at Launch** | (A) Offline / manual finance billing (`EXTERNAL_PAYMENTS_ENABLED=false`, online checkout disabled) vs (B) Authorized live Billplz FPX (`PAYMENT_LIVE_ENABLED=true`) vs (C) Future live Stripe implementation (requires separate live-Stripe code & finance authorization) | **(A) Offline/manual billing for initial release until merchant settlement & receipts are approved** | MIROS Finance & System Owner | `[ ] A  [ ] B  [ ] C` |
| **DEC-03** | **Official Receipt & Tax Identity** | Provide exact official MIROS legal/department name, registration/reference number (if applicable), Kajang/official address, finance phone, finance email, and SST status | Confirm written Finance values before enabling any receipts | MIROS Finance | `[ ] Approved values attached` |
| **DEC-04** | **Production Database Initialization** | (A) Clean empty production DB (`RolePermissionSeeder` + real MIROS staff/catalogues) vs (B) Selective import of approved non-test catalogues from archived `company_training` | **(A) Clean production DB** (zero test participants or sandbox transactions) | System Owner | `[ ] A  [ ] B` |
| **DEC-05** | **Laravel Framework Security Patch** | Authorize `composer update laravel/framework` from `13.39.0` to `>= 13.40.0` to resolve low-severity `CVE-2026-128083` (unused `Concurrency` driver) before Stage D | **Approve patch + full regression rerun before Stage D** | IT Security & Delivery Lead | `[ ] Approved` |
| **DEC-06** | **SMTP & Background Service Activation** | Authorize enabling MIROS SMTP relay and systemd queue worker + 1-minute scheduler (`reservations:expire`, `notifications:retry`, `media:cleanup`, `payments:reconcile`) | **Approve on Stage B first, then Stage D** | MIROS IT Ops | `[ ] Approved` |
| **DEC-07** | **Recovery Objectives (RPO / RTO)** | Define official target RPO (e.g., 24h daily encrypted dump vs tighter binlog PITR) and RTO + backup retention duration | Approve per MIROS IT BCM / DR policy | IT Ops & System Owner | `RPO: ___  RTO: ___` |
| **DEC-08** | **Gated F1 Assessment & Certificate Versioning** | Keep excluded from initial launch (approved initial certificate issuance active) vs schedule separate Stage 2 change request | **Keep separately gated for post-launch Phase 2** | System Owner & Training Ops | `[ ] Keep Gated` |
| **DEC-09** | **PDPA Privacy Notice & `/admin` IP Restriction** | Approve privacy/terms wording on `/information/privacy` & `/information/terms`, NRIC retention policy, and whether `/admin` requires VPN/IP allowlist | Review by MIROS Legal & IT Security during Stage B | IT Security & Legal | `[ ] Approved` |

---

## 4. Named Operational Ownership Sign-Off

| Role | Assigned MIROS Officer / Team | Signature & Date |
| --- | --- | --- |
| **System Owner (Training Division)** | ___________________________ | _______________ |
| **IT Infrastructure & Server Lead** | ___________________________ | _______________ |
| **IT Security / Governance Reviewer** | ___________________________ | _______________ |
| **Finance Representative (Payments & Receipts)** | ___________________________ | _______________ |

---

## 5. Supporting Handover Package

- [DEPLOYMENT-STATUS.md](DEPLOYMENT-STATUS.md) — Current stage-by-stage launch status
- [PRODUCTION-READINESS-REPORT.md](PRODUCTION-READINESS-REPORT.md) — Executive readiness & verification verdict
- [DEPLOYMENT-ARCHITECTURE.md](DEPLOYMENT-ARCHITECTURE.md) & [SERVER-REQUIREMENTS.md](SERVER-REQUIREMENTS.md) — Hosting & sizing specification
- [SECURITY-REVIEW.md](SECURITY-REVIEW.md) — Full 16-area security assessment & dependency audit
- [DATABASE-MIGRATION-AND-BACKUP-PLAN.md](DATABASE-MIGRATION-AND-BACKUP-PLAN.md) — Schema, preservation & encrypted recovery plan
- [DEPLOYMENT-RUNBOOK.md](DEPLOYMENT-RUNBOOK.md) & [ROLLBACK-PLAN.md](ROLLBACK-PLAN.md) — Repeatable IT deployment & rollback procedures
