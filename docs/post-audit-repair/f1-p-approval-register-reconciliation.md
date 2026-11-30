# Stage F1-P — Canonical Approval Register Reconciliation

**Document ID:** `F1-P / Section 7`  
**Purpose:** Reconcile drifted approval identifiers across prior post-audit reports (`Stage 2C`, `Stage 2D`, `UAT-RESUME-01`) back to canonical Stage 2D IDs, and introduce explicit non-overlapping `F1-*` promotion gates so no policy approval can ever be misconstrued as staging, host, or production authorization.

---

## 1. Identified Identifier Drift & Conflict Audit

Across Stages 2C, 2D, and UAT-RESUME-01, several inconsistent labels appeared in status reports:

| Later / Drifted Label Used | Where Used | Canonical Stage 2D / Stage F1-P ID | Conflict Risk If Left Unreconciled |
|---|---|---|---|
| `F1-Host` | [uat-resume-01-remaining-approvals.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-remaining-approvals.md#L13,L23,L45) | **`F1-POLICY`** + **`F1-STAGING-*`** + **`F1-HOST`** | Dangerously collapsed business policy sign-off (`F1-POLICY`), named-staging rehearsal, and host persistent-environment modification into one signature. |
| `Approval D` for *Historical Held Reservations* | [uat-resume-01-remaining-approvals.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-remaining-approvals.md#L15) | Canonical **`E`** *(Historical reservation reconciliation)* | Stage 2D reserved **`D`** strictly for *Old-computer database recovery* (`AUD-014`). Calling reservation cleanup `D` risked mixing DB acquisition with deleting/expiring held seats. |
| `Approval E1 / E2 / E3` (`Stripe Live`, `Prod Mail`, `Scheduler`) | [uat-resume-01-remaining-approvals.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-remaining-approvals.md#L16-L17,L36-L39) | Canonical **`A`** (Stripe TEST), **`B`** (External mail sandbox), **`C`** (Persistent scheduler), **`G3`** (Production deploy) | Stage 2D defined **`E`** as *Historical reservation reconciliation*, **`A`** as *Stripe TEST only*, and **`G3`** as *Production deployment*. Moreover, referencing *"live webhook keys"* under `E1` implied live payments, which are **strictly unauthorized**. |
| `Approval F` (single label in Stage 2C) | [stage-2c-approval-requests.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2c-approval-requests.md#L34) | Split in Stage 2D into **`F1`** (`AUD-005`), **`F2`** (`AUD-007` schema), and **`F3`** (`AUD-007` runtime) | Stage 2D intentionally decoupled Assessment (`F1`) from Certificate Versioning Schema (`F2`) and Runtime (`F3`). Re-merging them risks enabling reissue before assessment rules are ready. |

---

## 2. Canonical System-Wide Approval Register (Preserving Stage 2D IDs)

Every canonical identifier retains its exact Stage 2D definition from [stage-2d-approval-register.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2d-approval-register.md):

| Canonical ID | Audit Scope | Exact Meaning | Current Status (F1-P) | Relationship to Other Gates |
|---|---|---|---|---|
| **F1** *(Parent umbrella, decomposed below)* | `AUD-005` | Assessment policy & controlled lifecycle (`F1-POLICY` -> `F1-STAGING-*` -> `F1-HOST` -> `F1-PRODUCTION`) | **IN REVIEW (AWAITING COMPANY APPROVAL)** | Must never authorize `F2`, `F3`, `A–E`, `G1–G3`, or live Stripe. |
| **F2** | `AUD-007` | Certificate versioning **schema** (`certificates` table lineage columns & unique partial constraints) | **AWAITING APPROVAL (REVIEWED IN STAGE 2D)** | Independent of `F1`; schema migration only, runtime remains disabled. |
| **F3** | `AUD-007` | Certificate versioning **runtime & reissue activation** (`Superseded` lifecycle, reissue UI) | **BLOCKED BY F2 / AWAITING APPROVAL** | Requires `F2` verification and explicit business reissue policy sign-off. |
| **D** | `AUD-014` | Old-computer MySQL database acquisition & freshness comparison (`@home/hizal/.../trainingweb-mysql/_data` / `/dev/sda2`) | **BLOCKED / AWAITING AUTHORIZATION** | Never means reservation repair; read-only comparison schema only. |
| **E** | `AUD-010` | Historical held reservation reconciliation (`9` holds in `company_training`, `1` in `company_training_staging`) | **AWAITING BUSINESS DECISION** | Prerequisite before enabling `C` (persistent scheduler) against recovered DBs. |
| **A** | `AUD-011` | **Stripe TEST mode** connection (`sk_test_*` / `whsec_*` & hosted test card round-trip) | **AWAITING TEST CREDENTIALS** | Explicitly **TEST-mode only**. Live Stripe processing is NOT authorized under `A` or any `F1-*` gate. |
| **B** | `AUD-012` | External **email sandbox** testing (allowlisted recipients + verified sandbox SMTP/API) | **AWAITING SANDBOX CREDENTIALS** | Sandbox only; production domain/SPF/DKIM activation belongs to `G3`. |
| **C** | `AUD-013` | Persistent Laravel scheduler installation (`schedule:run` timer/cron) | **BLOCKED BY E / AWAITING APPROVAL** | Must never target `company_training` while unresolved historical holds (`E`) remain. |
| **G1** | `AUD-015` | Real company legal/brand content (SSM/SST, PDPA policy, Terms, real courses/fees/venues) | **AWAITING COMPANY CONTENT** | Required prior to real company UAT (`G2`) and production (`G3`). |
| **G2** | All | Controlled full-company UAT across all modules (`F1`–`F3`, `A`–`E`, `G1`) | **AWAITING PREREQUISITES** | Depends on business policy approvals & target readiness. |
| **G3** | All | Production environment provisioning, live security cutover, and deployment | **NOT AUTHORIZED / BLOCKED** | Requires explicit go-live gate after `F1`–`F3`, `A`–`E`, `G1`, `G2`, and live payment/mail governance. |

---

## 3. Granular F1 (`AUD-005`) Promotion Gate Hierarchy

To eliminate accidental broad authorization during assessment promotion, `F1` is broken into six strictly sequential, non-overlapping gates:

| Gate ID | Scope Authorized | Explicitly NOT Authorized by This Gate | Pre-Conditions |
|---|---|---|---|
| **F1-POLICY** | Formal written business ratification of the ten F1 rules (`F1.1`–`F1.10`) and passing-score policy ([f1-p-assessment-policy-ratification.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-assessment-policy-ratification.md)). | Any code edit, migration, staging setup, host modification, backup change, or activation. | Completed F1-P policy review. |
| **F1-STAGING-PLAN** | Approval of the exact target specification, backup/restore runbook, and 7-stage staging procedure ([f1-p-staging-promotion-plan.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-staging-promotion-plan.md)). | Executing SQL dumps, restores, migrations, or code integration on any database or workspace. | `F1-POLICY` granted (or evaluated together with documented rules). |
| **F1-STAGING-EXEC** | Executing backup verification, code cherry-pick, Vite build, and remediated F1 schema migration **exclusively against the one named isolated non-production target** (e.g., `company_training_f1_staging`). | Modifying `/home/hizal/trainingWeb`, `company_training`, `company_training_staging`, `.env`, caches, or enabling external Stripe/mail/scheduler. | `F1-POLICY` + `F1-STAGING-PLAN` + remediated migration & PDF hardening ready + fresh verified backup. |
| **F1-STAGING-ACCEPT** | Formal technical and business acceptance of completed rehearsal results, integrity checks, and UAT verification inside the named staging target. | Modifying normal host application code, recovered databases, or deploying live. | `F1-STAGING-EXEC` completed with `100%` passing tests, restore drill, and integrity proof. |
| **F1-HOST** | Future independent authorization to promote approved F1 code/migration into `/home/hizal/trainingWeb` and a designated persistent host database. | Production live cutover (`F1-PRODUCTION`/`G3`), `F2`/`F3` versioning, live Stripe, or unapproved mail/scheduler changes. | `F1-STAGING-ACCEPT` + resolved `D`/`E` recovery/reservation prerequisites (if targeting recovered DBs). |
| **F1-PRODUCTION** | Future independent authorization to activate F1 assessment workflows on live production infrastructure. | Anything outside the separately signed `G3` production launch package. | `F1-HOST` + `A`–`E` + `G1` + `G2` + `G3` prerequisites satisfied. |

---

## 4. Non-Implication & Live-Payment Prohibition Rules

1. **Granting `F1-POLICY` does NOT authorize `F1-STAGING-EXEC` or `F1-HOST`.**
2. **Granting `F1-STAGING-PLAN` does NOT authorize running migrations or backups.**
3. **Completing `F1-STAGING-EXEC` or `F1-STAGING-ACCEPT` does NOT authorize changing `/home/hizal/trainingWeb`, `company_training`, or `company_training_staging`.**
4. **No live payment mode (Stripe `sk_live_*` / real money capture) or real outbound participant mail is authorized under ANY `F1-*` or `A`/`B` gate.**
