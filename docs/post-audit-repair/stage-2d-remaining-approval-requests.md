# Stage 2D Consolidated Remaining Approval Requests

**Date:** 2026-11-13  
**Purpose:** Single actionable decision brief listing every explicit authorization needed from the owner / company management before leaving Stage 2D preparation. Each decision is independent.

---

## 1. Decision Checklist for Owner & Management Response

Please reply explicitly with your decisions per ID (e.g., `Approve F1 Option B`, `Defer D / Choose E2`, etc.):

- **F1 — Assessment Business Rules (`AUD-005`):**
  1. Confirm authorized roles (`certificates.manage` admins only, or add `Instructor`/`Assessor`).
  2. Choose **Option A** (`allow_self_approval = false`, separate preparer & approver) OR **Option B** (single authorized admin enters & approves with audit trail).
  3. Confirm percentage format (`0.00–100.00`, strict `score >= passing_score`, zero rounding) and authorize removing the active `60.00%` silent default in `CertificateEligibilityService.php:80`.
  4. Decide reassessment cap (`0` retakes / `N` retakes / free vs paid retake / latest vs highest) and whether pre-finalization assessment approval (**Q11**) is forbidden until attendance passes `min_attendance_percentage`.
  5. Decide `Late` attendance percentage (`100%` vs `50%` vs `0%` alignment) and `Exempted` restriction (`SuperAdministrator` only).

- **F2 — Certificate Versioning Migration (`AUD-007`):**
  - Authorize rehearsal of [2026_11_12_150101_stage2a_prepare_certificate_version_history.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150101_stage2a_prepare_certificate_version_history.php) against a backed-up non-production database first (and authorize decoupling `Stage2aCertificateVersioningService` from F1 if F2 ships ahead of F1).

- **F3 — Certificate Runtime & Reissue Policy (`AUD-007`):**
  - Decide whether an **expired** valid certificate may be reissued directly or requires recertification; confirm aligning legacy `revokeCertificate()` to preserve PDFs non-destructively; authorize F3 UI/runtime integration strictly after F2 verifies clean.

- **D — Old-Computer Database Recovery (`AUD-014`):**
  - Choose **D1** (read-only acquisition & isolated comparison of `/dev/sda2` `trainingweb-mysql/_data`) OR **D2** (accept recovery freshness limit and waive old-disk check because production will start cleanly).

- **E — Historical Held Reservations (`AUD-010`):**
  - Choose **E1** (SHA-256 backup + exact row reconciliation for `sr_id = 1, 2, 4, 7, 8, 14, 17, 19, 21` in `company_training`) OR **E2** (leave demo DB frozen & initialize clean production schema).

- **A — Stripe TEST Account (`AUD-011`):**
  - Identify owner Stripe TEST account, authorize CLI authentication & `.env.uat` `sk_test_*`/`whsec_*` setup for `UAT-11` hosted checkout & refund verification (never live keys).

- **B — Email Sandbox & Allowlist (`AUD-012`):**
  - Choose **B1** (local `Mailpit`) OR **B2** (named staging SMTP sandbox) + provide exact allowlisted tester emails for `UAT-12` (never real participant emails).

- **C — Persistent Scheduler (`AUD-013`):**
  - Authorize installing `trainingweb-scheduler.timer`/`.service` via `./bin/php` **strictly on dedicated UAT or cleaned DB** (never on untouched `company_training`), and confirm timezone alignment (`UTC` vs `Asia/Kuala_Lumpur`).

- **G1 — Company, Legal & Scope Sign-Off (`AUD-015`, `INV-001`, `INV-002`):**
  - Supply official SSM identity, logo, SST details, contacts/address, approved courses/dates/fees/trainers/venues, PDPA Privacy Policy, Terms & Refund Policy; decide `INV-001` (duplicate participant email in same session) and confirm `INV-002` (sponsorship upload / HRD Corp claim / pro-forma invoices) remains deferred.

- **G2 — Controlled UAT Kickoff:**
  - Authorize provisioning isolated `company_training_uat` DB + UAT storage and assigning named staff UAT testers to execute [stage-2d-uat-test-catalogue.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2d-uat-test-catalogue.md).

- **G3 — Production Go-Live:**
  - Held strictly until all UAT Exit Criteria, hardening, backups, and `F1–G2` approvals complete (**separate future sign-off required**).
