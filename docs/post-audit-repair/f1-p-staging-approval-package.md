# Stage F1-P — Separate Owner & Company Approval Forms

**Document ID:** `F1-P / PART I (Section 22)`  
**Governance Rules:**
- These six approval packages are **strictly separate and sequential**.
- **No signature or decision below is pre-filled.**
- Approving `F1-POLICY` does not approve `F1-STAGING-PLAN` or `F1-STAGING-EXEC`.
- Completing `F1-STAGING-EXEC` and `F1-STAGING-ACCEPT` does **not** authorize `F1-HOST` or `F1-PRODUCTION`.
- **No live payment mode, production mail activation, or F2/F3 certificate versioning is included in any form below.**

---

## Form 1: Approval `F1-POLICY` — Formal Acceptance of Ten Assessment Policies (`F1.1`–`F1.10`)

- **Gate ID:** `F1-POLICY`
- **Authorization Granted If Signed:** Ratifies the company assessment business policy (authorized roles, two-person approval separation, `0.00–100.00` percentage scoring, explicit per-programme passing threshold choice without silent `60%`/`75%` fallback, lifecycle statuses, finalized attendance prerequisite, single original attempt rule, audited score amendment & post-certificate lock, removal of assessed exemptions/boolean bypasses, score confidentiality, and audit retention/FK deletion rule).
- **Explicit Exclusions:** Grants **NO permission** to modify source code, write migrations, run backups, provision staging, modify `company_training` / `company_training_staging`, or activate assessments.
- **Reference Dossiers:**
  - [f1-p-passing-score-decision.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-passing-score-decision.md)
  - [f1-p-assessment-policy-ratification.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-assessment-policy-ratification.md)
- **Decisions Required Before Signature:**
  - Passing Threshold Selection: `[ ] Option A: Explicit per-programme threshold, zero silent default (Recommended)` | `[ ] Option B: Documented standard pre-fill (specify: ____%)`
  - Actor Foreign-Key Rule (`F1.10`): `[ ] Restrict delete + deactivate departing staff` | `[ ] Set NULL on delete (relying on AuditLog JSON history)`
  - Retention Period (`F1.10`): `______ years`
  - Individual `F1.1`–`F1.10` Sign-Off Confirmed: `[ ] Yes` | `[ ] Revisions Attached`
- **Decision:** `[ ] APPROVED` | `[ ] REJECTED` | `[ ] DEFERRED`
- **Named Authorized Approver:** `________________________________________`
- **Title / Authority:** `________________________________________`
- **Policy Version & Effective Date:** `Version: __________ | Effective Date: ______________`
- **Signature & Timestamp:** `________________________________________ | Date: ______________`

---

## Form 2: Approval `F1-STAGING-PLAN` — Approval of Staging Target Architecture & Rehearsal Runbook

- **Gate ID:** `F1-STAGING-PLAN`
- **Prerequisites:** Evaluated alongside or following `F1-POLICY`.
- **Authorization Granted If Signed:** Approves the target specification (`f1-staging` / `company_training_f1_staging` on isolated MySQL `127.0.0.1:33062` + `STORAGE_NAMESPACE=f1_staging`), the 15-step backup/restore runbook, the required pre-promotion code/migration remediations (PDF hardening & parameterized `'not_required'` migration), and the 7-stage procedure.
- **Explicit Exclusions:** Plan acceptance **only** — grants **NO authorization** to run backups, restores, migrations, server starts, or file copies.
- **Reference Dossiers:**
  - [f1-p-staging-promotion-plan.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-staging-promotion-plan.md)
  - [f1-p-backup-restoration-readiness.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-backup-restoration-readiness.md)
  - [f1-p-schema-migration-review.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-schema-migration-review.md)
  - [f1-p-pdf-atomicity-review.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-pdf-atomicity-review.md)
- **Decision:** `[ ] APPROVED` | `[ ] REJECTED` | `[ ] REVISIONS REQUIRED`
- **Named Authorized Approver:** `________________________________________`
- **Title / Authority:** `________________________________________`
- **Signature & Date:** `________________________________________ | Date: ______________`

---

## Form 3: Approval `F1-STAGING-EXEC` — Authorization to Execute Staging Promotion Against One Named Target

- **Gate ID:** `F1-STAGING-EXEC`
- **Mandatory Prerequisites:** Both signed **`F1-POLICY`** AND signed **`F1-STAGING-PLAN`**.
- **Authorized Target Identity (Exact Scope Only):**
  - **Application Directory:** `/home/hizal/trainingWeb/.runtime/f1-staging/app`
  - **MySQL Endpoint & Schema:** `127.0.0.1:33062` / `company_training_f1_staging` (User: `f1_staging_app@127.0.0.1`)
  - **Storage Namespace:** `STORAGE_NAMESPACE=f1_staging`
  - **Web Bind:** `127.0.0.1:8032` (Loopback/isolated only; `MAIL_MAILER=array`; Stripe & cron disabled)
- **Permitted Operations Only:**
  1. Execute fresh SHA-256 backup + verified scratch restore drill of `company_training`, `company_training_staging`, and `storage/app/private/certificates/*.pdf` into disposable restore-verify schema.
  2. Prepare remediated migration (`default('not_required')`, `company_training_f1_staging` runtime guard), PDF hardening fixes (`'throw' => true` / bool checks, post-lock `exists()`, post-commit mail order, `revokeCertificate()` fix), and adapted `F1AssessmentConcurrencyTest.php`.
  3. Apply remediated F1 schema + approved F1 source diff + `npm run build` + target cache clear + full verification strictly inside `/home/hizal/trainingWeb/.runtime/f1-staging/app`.
- **Mandatory Protection Boundary:** Zero writes to `/home/hizal/trainingWeb`, `127.0.0.1:33060` (`company_training` / `company_training_staging`), host `.env*`, host `storage/app/private`, or `storage/logs/laravel.log`.
- **Backup Evidence Verified Attached Prior to Signing:** `Archive Path: ______________________ | SHA256SUMS Pass: [ ] Yes | Restore Drill Seconds: ______`
- **Decision:** `[ ] AUTHORIZED FOR NAMED STAGING TARGET ONLY` | `[ ] DENIED`
- **Named Authorized Approver:** `________________________________________`
- **Signature & Date:** `________________________________________ | Date: ______________`

---

## Form 4: Approval `F1-STAGING-ACCEPT` — Acceptance of Completed Staging Rehearsal Evidence

- **Gate ID:** `F1-STAGING-ACCEPT`
- **Mandatory Prerequisites:** Completion of `F1-STAGING-EXEC` with verified evidence dossier.
- **Verification Evidence Required Before Signing:**
  - `[ ]` Fresh SQL + PDF backup SHA-256 & restore drill verified clean
  - `[ ]` Historical non-assessed records (`assessment_status = 'not_required'`) verified intact with zero fabricated marks/actors
  - `[ ]` Pint, Composer/npm dependency audits, Vite build, and full PHPUnit suite passing `100%`
  - `[ ]` Real MySQL concurrency tests (including dual-worker issuance) passing
  - `[ ]` PDF hardening & `afterCommit`/rollback fault-injection tests passing
  - `[ ]` Business tester UAT across 8 two-admin Filament journeys + mobile accessibility signed off
  - `[ ]` Recovered host `33060` & `/home/hizal/trainingWeb` `f1s_fingerprint` `all_preserved: true` confirmed
- **Explicit Exclusions:** Staging acceptance does **not** authorize host modification (`F1-HOST`) or production deployment (`F1-PRODUCTION`).
- **Decision:** `[ ] STAGING REHEARSAL ACCEPTED` | `[ ] REJECTED / REWORK REQUIRED`
- **Technical Lead Approver & Date:** `________________________________________ | Date: ______________`
- **Business UAT Owner & Date:** `________________________________________ | Date: ______________`

---

## Form 5: Approval `F1-HOST` — Future Independent Authorization for Host Application / Persistent Environment

- **Gate ID:** `F1-HOST`
- **Mandatory Prerequisites:** Signed `F1-STAGING-ACCEPT`; resolution of `Approval D` (old-computer DB freshness, `AUD-014`) and `Approval E` (historical holds reconciliation, `AUD-010`) before migrating recovered persistent databases; pre-maintenance backup & verified restore.
- **Scope:** Authorizes applying the validated F1 promotion diff and remediated migration into `/home/hizal/trainingWeb` and the named persistent host database (`__________________`).
- **Explicit Exclusions:** **NEVER implied by `F1-POLICY` or `F1-STAGING-*` approvals.** Does **NOT** authorize public launch (`F1-PRODUCTION` / `G3`), live Stripe, outbound participant email, persistent scheduler (`C`), or F2/F3 versioning.
- **Decision:** `[ ] BLOCKED PENDING PREREQUISITES` | `[ ] AUTHORIZED (ONLY WHEN PREREQUISITES SIGNED)`
- **Target Database Named Explicitly:** `________________________________________`
- **Named Owner Approver & Date:** `________________________________________ | Date: ______________`

---

## Form 6: Approval `F1-PRODUCTION` — Future Separate Production Cutover Authorization

- **Gate ID:** `F1-PRODUCTION`
- **Mandatory Prerequisites:** `F1-HOST` + independent resolutions for **`F2`/`F3`** (if certificate versioning desired), **`D`** (DB recovery freshness), **`E`** (historical reservations), **`A`** (Stripe TEST verification & separate live payment governance), **`B`** (verified email sandbox & production SPF/DKIM/DMARC), **`C`** (scheduler unit/cron), **`G1`** (real company SSM/SST/PDPA legal content & courses), **`G2`** (controlled company UAT), and **`G3`** (production infrastructure & TLS security hardening).
- **Explicit Exclusion:** Current system is **NOT** production-ready; this form cannot be signed during staging or F1 review.
- **Decision:** `[ ] NOT AUTHORIZED / BLOCKED BY PREREQUISITES` | `[ ] PRODUCTION GO-LIVE AUTHORIZED`
- **Executive Approver, Date & Cutover Window:** `________________________________________ | Date: ______________`
