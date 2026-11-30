# Stage F1-P — Schema Migration Technical & Safety Review

**Document ID:** `F1-P / PART F (Sections 15 & 17)`  
**Migrations Reviewed (Read-Only):**
- Existing Active Baseline: `14` migrations (`0001_01_01_000000` through `2026_10_29_072138_add_stripe_test_identifiers_to_payment_infrastructure`)
- Stage 2A Proposal: [2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php)
- F1 UAT Migration: [2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/database/migrations/2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php)

**Governance Constraint:** No migration was edited, generated, or executed during F1-P. **The current UAT migration MUST NOT be promoted verbatim** — three specific schema/guard remediations are required when `F1-STAGING-EXEC` is authorized.

---

## 1. Before / After Schema Comparison (`training_completion_records`)

Read-only `SHOW CREATE TABLE company_training.training_completion_records` verified `22` existing columns (`6` rows in `company_training`, `1` row in `company_training_staging`) with `InnoDB`, `utf8mb4_unicode_ci`, and FKs `approved_by`, `locked_by`, `reopened_by` -> `users(id) ON DELETE SET NULL`.

| Column / Index / Constraint | Current Normal Schema (`14` Active Migrations) | Stage 2A Proposal (`2026_11_12_150102`) | F1 UAT Migration (`2026_11_13_001741`) | Review Assessment / Action Required |
|---|---|---|---|---|
| `assessment_status` | *(absent)* | `varchar(32) NOT NULL DEFAULT 'not_required'` `AFTER assessment_passed` | `varchar(32) NOT NULL DEFAULT 'pending'` *(appended at table end)* | **CRITICAL DEFECT IN UAT MIGRATION:** Default `'pending'` mislabels existing finalized non-assessed legacy rows as `pending`. Promotion migration MUST default `'not_required'` (and deterministically inspect `trainings.has_assessment`). |
| `assessment_attempt` | *(absent)* | `int unsigned NOT NULL DEFAULT 0` | `tinyint unsigned NOT NULL DEFAULT 0` | Fits F1 (`0` or `1`); keep `tinyint` or `int unsigned` consistently (`tinyint unsigned` supports `0..255`). |
| `assessment_revision` | *(absent)* | *(absent)* | `int unsigned NOT NULL DEFAULT 0` | **Required by UAT code:** Optimistic lock token mutated in `AssessmentService::mutate()`. Keep `int unsigned`. |
| `assessment_passing_score` | *(absent)* | *(absent)* | `decimal(5,2) NULL` | **Required by UAT code:** Snapshot threshold at submission/approval (`0.00`..`100.00`). Matches `trainings.passing_score` `decimal(5,2)`. |
| `assessment_entered_by` / `_at` | *(absent)* | `bigint unsigned NULL` FK `users(id) ON DELETE SET NULL` + `timestamp NULL` | `bigint unsigned NULL` FK `users(id) ON DELETE RESTRICT` + `timestamp NULL` | See Section 2 on `RESTRICT` vs `SET NULL` alignment (`F1.10`). |
| `assessment_submitted_by` / `_at` | *(absent)* | *(absent)* | `bigint unsigned NULL` FK `users(id) ON DELETE RESTRICT` + `timestamp NULL` | Required by UAT `AssessmentService` two-person submitter/approver separation. |
| `assessment_reviewed_by` / `_at` | *(absent)* | *(absent)* | `bigint unsigned NULL` FK `users(id) ON DELETE RESTRICT` + `timestamp NULL` | Required by UAT `AssessmentService` reviewer/rejection audit. |
| `assessment_approved_by` / `_at` | *(absent)* | `bigint unsigned NULL` FK `users(id) ON DELETE SET NULL` + `timestamp NULL` | `bigint unsigned NULL` FK `users(id) ON DELETE RESTRICT` + `timestamp NULL` | Required by UAT `AssessmentService` & `TrainingCompletionRecord` relationships. |
| Composite Index | `training_session_id, status` | *(none)* | `INDEX (training_session_id, assessment_status)` (`completion_session_assessment_status_index`) | Supports fast Filament completion roster filtering per session. |
| Runtime Safety Guard | *(none)* | `ALLOWED_DISPOSABLE_DATABASES = ['company_training_stage2a_testing']` | Hardcodes DBs (`company_training_f1_uat`, `company_training_testing`), port `33061`, env (`f1-uat`, `testing`) | **BLOCKER FOR PROMOTION:** Deliberately refuses staging/host; must be parameterized to an approved target check prior to `F1-STAGING-EXEC`. |

### Existing `TrainingCompletionRecord` Columns Preserved Untouched
- Existing columns `assessment_score` (`decimal(5,2) NULL`), `assessment_passed` (`tinyint(1) NOT NULL DEFAULT 0`), `status` (`varchar(32) NOT NULL DEFAULT 'not_started'`), `approved_by/at`, `locked_by/at`, `reopened_by/at`, and `audit_logs` polymorphic subject relation (`TrainingCompletionRecord::class`) are completely preserved. No columns are dropped or renamed.

---

## 2. Foreign-Key & Actor-Retention Trade-Off (`ON DELETE RESTRICT` vs `SET NULL`)

- Existing `training_completion_records` columns (`approved_by`, `locked_by`, `reopened_by`) currently use `ON DELETE SET NULL`, whereas `certificates` (`approved_by`, `revoked_by`) already uses `ON DELETE RESTRICT` (`reissued_by` uses `SET NULL`).
- UAT `2026_11_13_001741` chose `restrictOnDelete()` for all four new assessment actor FKs (`entered_by`, `submitted_by`, `reviewed_by`, `approved_by`) to forbid deleting administrator accounts referenced in legally sensitive assessment approvals.
- **Company Confirmation Required ([F1.10](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-assessment-policy-ratification.md#f110--privacy-and-audit-retention)):** Either (1) ratify `ON DELETE RESTRICT` and enforce soft/deactivated user accounts (`is_active = false`) instead of `DELETE FROM users`, or (2) use `ON DELETE SET NULL` consistently with existing `training_completion_records.approved_by` while preserving actor IDs/emails inside append-only `AuditLog.metadata`. Note also `audit_logs` already retains historical payloads without cascading deletes on `AuditLog` itself.

---

## 3. MySQL 8.4 Migration Safety Analysis (Section 17)

| Safety Dimension | Verified Evidence / Analysis | Impact & Required Safeguard |
|---|---|---|
| **MySQL 8.4 Privileges** | `training_app@127.0.0.1` has `GRANT ALL PRIVILEGES ON company_training.*` and `company_training_staging.*`, **`NO SUPER`**. | **Compatible:** `2026_11_13_001741` adds columns, B-tree indexes, and `FOREIGN KEY`s only (no `TRIGGER`s `SQLSTATE 1419`, no FK-referencing `CHECK`s `SQLSTATE 3823`). Verified on identical MySQL `8.4.13` in UAT. |
| **Implicit DDL Commits** | MySQL `8.4` implicitly commits before/after `ALTER TABLE`. Wrapping `Schema::table()` inside `DB::transaction()` provides **zero atomic DDL rollback** on mid-migration failure. | Requires pre-migration verified backup + putting target into maintenance mode (`php artisan down`) + sequential/clean DDL without mixing partial data transforms into uncommitted transactions. |
| **Lock Duration & Index Cost** | Target tables currently hold tiny row counts (`6` prod, `1` staging completions). Adding `12` columns, `4` FKs, and `1` composite index completes in milliseconds (`< 1s` metadata lock; InnoDB `ALGORITHM=COPY` triggered by adding new `FOREIGN KEY` constraints / row format additions). | Negligible latency on current dataset; still requires maintenance window and checking `innodb_lock_wait_timeout` (`50s` configured on `33060`) with zero concurrent Filament requests. |
| **Migration Ordering & Schema Version** | Active DB runs `14` migrations (last batch `8`). `2026_11_13_001741` has no conflict with F2/F3 `2026_11_12_150101` (`certificates` table) **unless** F2/F3 runtime expects `assessment_status`. *(Stage 2D noted `Stage2aCertificateVersioningService` references F1 columns—must decouple if F2/F3 runs first.)* | Apply **only F1 migration** cleanly on top of the `14` existing migrations. **Do NOT include Stage 2A `2026_11_12_150102` (superseded by F1 `2026_11_13_001741`) or Stage 2A F2 `2026_11_12_150101`.** |
| **Code/Service Coordination (Deploy Ordering)** | Promoting new UAT PHP code (`AssessmentService`, `TrainingCompletionRecord`, `CertificateEligibilityService`) *before* adding columns fails immediately with `SQLSTATE[42S22] Unknown column 'assessment_status'`. Conversely, applying migration with default `'not_required'` *before* new code leaves legacy non-assessed issuance unaffected while in maintenance mode. | Put target in maintenance mode -> deploy coordinated code -> apply remediated F1 migration (`default('not_required')`) -> clear target opcache/config/view cache -> run smoke tests -> bring target up. |
| **Backward Compatibility & Rollback Limits (`down()`)** | Once any row transitions away from initial null/zero state (`assessment_attempt > 0`, `assessment_revision > 0`, `assessment_status NOT IN ('pending','not_required')`, non-null actors/timestamps, or any `audit_logs` `event LIKE 'assessment.%'`), `down()` **intentionally throws `RuntimeException` and refuses rollback** ([L35-L52](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/database/migrations/2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php#L35-L52)). Furthermore, dropping columns implicitly commits DDL and cannot restore overwritten rows if history started. | **Point of no return:** Rollback past first live assessment entry MUST use **write-disablement / forward hotfix** OR **full restore from pre-migration backup** (sacrificing post-migration transactions unless reconciled). Never blindly drop assessment columns. |
| **Stale Cache / Octane / Config Risk** | Old config/route/blade/OPcache entries on PHP workers after migration cause mismatched Filament modal fields or Livewire snapshot signature errors (`#[Locked]` properties on `ManageTrainingCompletions`). | After coordinated promotion, clear *only the target environment's* caches (`config:clear`, `view:clear`, `filament:clear-cached-components`, restart PHP-FPM/worker if applicable) — **never clearing normal app caches during isolated staging**. |

---

## 4. Required Remediations Before `F1-STAGING-EXEC` Approval

When a later authorization creates the staging promotion patch (never during F1-P), the migration **must** be derived with these exact 3 corrections:
1. Change `$table->string('assessment_status', 32)->default('pending');` to **`->default('not_required')`**, and deterministically set `'pending'` only where joined `trainings.has_assessment = 1` (currently `0` rows).
2. Parameterize `assertIsolatedRuntime()` to recognize **only the specifically authorized staging/target environment and database identity** (instead of `33061` / `company_training_f1_uat`).
3. Reflect confirmed `F1.10` actor FK rule (`restrictOnDelete()` vs `nullOnDelete()`).
