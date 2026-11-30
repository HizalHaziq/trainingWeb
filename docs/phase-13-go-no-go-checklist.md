# Phase 13 — Go/No-Go launch gates

Assessment: 2 November 2026. **PUBLIC LAUNCH: NO-GO.** No company authorization was supplied.

| Gate | Required evidence | Current assessment | Exact closure |
| --- | --- | --- | --- |
| A — Security | No unresolved critical defect or exposed active signing credential; approved ingress and incident closure | FAIL | Revoke exposed Stripe credentials; verify genuinely different replacement; migrate leaked staging APP_KEY safely; rotate exposed DB credentials; validate actual production proxy/origin/Host controls |
| B — Data | Records preserved; verified backups and recovery method reviewed | PARTIALLY VERIFIED | Final original-data/file preservation passes; complete corrected independent replay and approved encrypted offsite backup/retrieval exercise |
| C — Functionality | Core training and administrative workflows pass | PASS technical checks; supervisor UAT pending | Company reviewer completes actual workflow/older-administrator acceptance and records defects |
| D — Payments | Stripe test lifecycle verified; live disabled pending separate authorization | PARTIALLY VERIFIED | Simulated regression passes and historical test settlement retained; new genuine replacement-key delivery remains blocked |
| E — Operations | Hosting, domain, email, monitoring, incidents, backups and owners defined | BLOCKED | Complete company decision register, implement approved infrastructure and operational runbooks, agree RPO/RTO |
| F — Human approval | Authorized representative completes acceptance and signs scope | BLOCKED | Actual signed company decision; separate public deployment and live-payment authorizations |

## Required before Phase 14

1. Close credential incident with account owner: revoke exposed Stripe test API/CLI authorizations, privately install genuinely different credentials, execute the staging APP_KEY migration and coordinated database-password rotation. Recheck logs/sharing scope and revoke previously disclosed access.
2. Verify stale signatures fail without state changes, genuine test deliveries reach staging only, duplicate events settle once, and receipt/capacity/finance state is correct. Keep live payments disabled.
3. Supply an approved MySQL 8.4 binlog reader, complete the isolated replay from archived copies, approve encrypted offsite backup/key custody, then conduct a timed independent full-stack recovery with agreed RPO/RTO.
4. Complete the sixteen management decisions, approved company policies/contact/tax content and named operating/support owners. Validate the chosen provider's ingress, origin protection, TLS, cookie, Host and proxy behavior.
5. Run supervised UAT using the fictional dataset, resolve blocking defects, record accepted limitations, and obtain actual signatures. Re-run affected regression/security checks against the final approved release artifact.
6. Obtain explicit public deployment authorization. Obtain a separate live-payment authorization only after merchant verification and production payment checks are approved. Neither authorization is implied by starting Phase 14.

Gate owners, target dates and evidence references: **PENDING** in the [company approval pack](phase-13-company-approval-pack.md). This checklist authorizes no deployment, account purchase, key change or real payment.
