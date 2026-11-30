# Stage F1-P — Historical Data Compatibility & Transition Options Review

**Document ID:** `F1-P / Section 16`  
**Scope:** Strictly read-only inspection (`SET TRANSACTION READ ONLY`) of `company_training` and `company_training_staging` on `127.0.0.1:33060` across all 10 required compatibility dimensions.  
**Data Integrity Rule:** Zero historical rows altered, backfilled, approved, or re-scored. Legacy `assessment_passed` flags are never treated as formal independent approvals, and missing scores are never backfilled with `60%` or `75%`.

---

## 1. Read-Only Baseline Metrics Across Both Recovered Schemas

| Table / Metric | `company_training` (Primary Recovered) | `company_training_staging` (Recovered Staging) |
|---|---:|---:|
| **`trainings` total (`published` / `draft` / `soft_deleted`)** | `9` (`7` / `2` / `0`) | `3` (`3` / `0` / `0`) |
| **`trainings` with `has_assessment = 1`** | **`0`** | **`0`** |
| **`trainings` with non-null `passing_score`** | **`0`** (`0` missing assessed, `9` `NULL` non-assessed) | **`0`** (`0` missing assessed, `3` `NULL` non-assessed) |
| **`training_sessions` total / `completed` / `attendance_locked`** | `17` / `1` / `0` | `4` / `1` / `0` |
| **`training_completion_records` total (`status = completed`)** | **`6`** (`6` completed) | **`1`** (`1` completed) |
| **Records with non-null `assessment_score`** | **`0`** | **`0`** |
| **Records with `assessment_passed = 1`** | **`0`** (`6` have `0`) | **`0`** (`1` has `0`) |
| **Records with `financial_cleared = 1`** | `6` | `1` |
| **Records with `is_locked = 1`** | `0` | `0` |
| **Records with NULL `approved_by` / `approved_at`** | **`0`** (all `6` populated) | **`0`** (`1` populated) |
| **Records with `reopened_at` / `exception_reason`** | `0` | `0` |
| **`certificates` total (`valid`, linked `completion_record_id`, `previous_cert_id`)** | `6` (`6` valid, `6` linked, `0` reissues) | `1` (`1` valid, `1` linked, `0` reissues) |
| **`audit_logs` total / `assessment.*` events** | `206` / **`0`** | `50` / **`0`** |
| **`registrations` total / active (`pending`/`held`/`confirmed`)** | `21` / `4` | `5` / `3` |

---

## 2. Ten-Area Historical Compatibility Analysis

1. **Existing assessed-course records:** **`0` of `9`** production trainings and **`0` of `3`** staging trainings have `has_assessment = 1`. There are **zero** historical assessed trainings in either recovered database today.
2. **Existing completion records:** `6` production rows (`company_training`) and `1` staging row (`company_training_staging`) exist, all `status = 'completed'`, `is_locked = 0`, tied `1:1` to issued valid certificates.
   - **SCHEMA CONFLICT IDENTIFIED:** UAT migration `2026_11_13_001741` ([L15](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/database/migrations/2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php#L15)) defaults `assessment_status` to **`'pending'`**. Applying `'pending'` unmodified onto those `6` + `1` completed non-assessed records would falsely label finalized non-assessed records as `'pending'` in raw SQL until synced! Changing the migration default to **`'not_required'`** cleanly resolves this conflict for all existing rows (`has_assessment = 0`).
3. **Existing `passing_score` values & missing passing-score values:** All `12` trainings (`9` prod + `3` staging) have `passing_score = NULL`, which is valid and expected when `has_assessment = 0`. UAT `CertificateEligibilityService::evaluate()` checks `$hasAssessment` first (`! $hasAssessment => 'No assessment required'`, [L91](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L91)), so missing `passing_score` causes zero conflict on non-assessed courses. Any future programme toggled to `has_assessment = 1` without a `passing_score` will immediately display the missing-threshold warning and block scoring/certificates (working as designed).
4. **Legacy `assessment_passed` Boolean values:** Currently `0` rows have `assessment_passed = 1` in recovered schemas. Even if a future or pre-launch imported dataset (e.g., under `Approval D` old-disk comparison) ever contained legacy rows with `assessment_passed = 1` and `NULL` workflow columns, UAT `hasApprovedPassingAssessment()` ([AssessmentService.php:44-66](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L44-L66)) **strictly rejects them** unless `assessment_status = approved`, `assessment_attempt = 1`, `assessment_score >= passing_score`, `assessment_passing_score === training.passing_score`, and independent non-null entrant/submitter/approver FKs exist. Legacy booleans never bypass F1.
5. **Existing issued certificates (`6` prod, `1` staging):** All `6` + `1` already have persisted certificates tied to completed non-assessed sessions. Under `CertificateEligibilityService` (`duplicate_check`), existing valid certificates remain valid, downloadable, and publicly verifiable; F1 code does not retroactively revoke legacy certificates.
6. **Historical records with incomplete scoring:** In the current recovered schemas (`0` assessed courses), `assessment_score IS NULL` across all `6` + `1` rows means "not applicable," not "incomplete." If old-disk data under `Approval D` contains assessed courses with partial scoring, see Section 3 transition options.
7. **Nullable actor fields (`entered_by`, `submitted_by`, `reviewed_by`, `approved_by`):** Notice all `6` prod + `1` staging records currently have non-null legacy completion `approved_by`/`approved_at`, whereas all new F1 `assessment_*` actor columns will initialize as `NULL` (requiring `nullable()` in migration — satisfied by both Stage 2A and `2026_11_13_001741`). **Zero fabricated actor IDs may ever be inserted.**
8. **Existing `audit_logs` entries:** `206` prod (`auth: 121`, `attendance: 29`, `catalogue: 22`, `registration: 17`, `payment: 10`, `payments: 3`, `reservation: 3`, `staff: 1`) and `50` staging audit rows exist, all `0` `assessment.*`. `AuditLog` append-only rules stay 100% compatible.
9. **Non-assessed training programmes:** All `9` prod and `3` staging courses currently run with `has_assessment = 0`. Browser Journey 6 and UAT feature tests confirm that when `has_assessment = 0`, `AssessmentManagement` UI controls remain hidden, `assessment_status` stays `NotRequired`, and eligibility evaluates attendance/session/financial/evaluation gates seamlessly without assessment barriers.

---

## 3. Explicit Transition Options If Older Disk Recovery (`Approval D`) Reveals Historical Assessed Records

Because `company_training` currently shows `0` assessed courses while `AUD-014` (`Approval D`) has not yet certified freshness against the unmounted old-computer MySQL volume (`/dev/sda2`), company leadership must also keep ready a clear transition rule in case older assessed records exist there or in custom company seed imports:

- **Option T1 — Clean Non-Assessed / Fresh Assessed Start (Default if `Approval D` confirms `0` assessed rows):**
  - Initialize all existing non-assessed rows with `assessment_status = 'not_required'`, leaving `assessment_score = NULL` and `passing_score = NULL`. Zero backfill.
- **Option T2 — Quarantine & Explicit Two-Person Re-Verification (If legacy assessed rows appear without workflow actors):**
  - Do **NOT** backfill `60%`/`75%` or fabricate actors. Mark migrated assessed rows lacking workflow actors as `assessment_status = 'pending'`, preserve previously issued `certificates` under grandfathered validity (unless company orders formal audit revocation), and block *new* certificate issuance on unverified completions until an explicit `passing_score` is configured and two administrators enter/verify scores from source exam records.
- **Option T3 — Grandfathered Read-Only Historical Tagging (Requires Formal Board Exception):**
  - Flag only explicitly listed historical certificates/completions as pre-F1 legacy records in audit metadata, excluded from new F1 scoring mutations. (Requires bespoke schema flag & `F1-POLICY` exception — not built in UAT.)
