# F1 UAT assessment schema review

Date: 13 November 2026 (MYT). Assessment schema: **PARTIALLY VERIFIED**; up/down/re-up and normal history protection passed in isolated UAT, but the final added rollback hardening was not rerun. Overall acceptance: **BLOCKED** following the preservation discrepancies recorded in [the preservation report](f1-uat-preservation-report.md). No promotion or recovered-database migration is authorized.

## Integrated migration

The isolated application contains `database/migrations/2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php`. It reviews and extends the six-column Stage 2A assessment proposal without applying the separate Stage 2A certificate-versioning migration.

Execution is restricted to MySQL on port 33061, environment `f1-uat` or `testing`, and databases `company_training_f1_uat` or `company_training_testing`. These databases reside on an independent MySQL 8.4.13 server with a separate data directory. The UAT runtime provider additionally checks loopback host, restricted user, application path and writable paths.

The migration adds the following fields to `training_completion_records`:

| Fields | Type and default | Purpose |
|---|---|---|
| `assessment_status` | `varchar(32)`, non-null, `pending` | Assessment lifecycle independent of completion and certificate status |
| `assessment_attempt` | Unsigned tiny integer, `0` | Original attempt; application service restricts entered attempts to one |
| `assessment_revision` | Unsigned integer, `0` | Stale action detection |
| `assessment_passing_score` | Nullable `decimal(5,2)` | Submitted passing-threshold snapshot |
| `assessment_entered_by`, `assessment_submitted_by`, `assessment_reviewed_by`, `assessment_approved_by` | Nullable foreign IDs referencing `users`, deletion restricted | Durable attribution for entry, submission and review |
| `assessment_entered_at`, `assessment_submitted_at`, `assessment_reviewed_at`, `assessment_approved_at` | Nullable timestamps | Lifecycle timing |

A composite index covers `training_session_id, assessment_status`. Existing participant uniqueness and relationships remain intact. Two-person separation, input precision, allowed transitions and the single-attempt rule are enforced by the service; these rules are not database check constraints.

There is no backfill of scores, passing thresholds, actors or approvals. Existing assessed rows receive `pending` assessment status, attempt/revision zero and null workflow metadata. Existing score and Boolean fields remain stored but do not establish independent approval.

## Executed rehearsal

The original 14 application migrations were applied to the empty isolated browser database. Two synthetic legacy completion records were then created: an assessed completed record containing a score and pass Boolean, and a non-assessed completed record. Both trainings deliberately lacked a passing threshold. No recovered records were imported.

| Check | Actual result |
|---|---|
| F1 up on existing synthetic records | Passed; every existing field preserved |
| Missing scores/thresholds and approval metadata | Passed; no invented configuration or approval |
| Down before new assessment history | Passed; workflow fields removed and legacy rows retained |
| Re-up | Passed; expected defaults restored |
| Nonexistent actor foreign key | Rejected by MySQL |
| Delete referenced actor | Rejected by MySQL |
| Down after new assessment draft history | Refused before dropping workflow schema; history retained |
| Composite index | Present |
| Certificate versioning schema | Inactive |

Evidence: [rehearsal results](evidence/f1-uat/migration-rehearsal-results.json), [base up](evidence/f1-uat/migration-base-up.log), [F1 up](evidence/f1-uat/migration-f1-up.log), [safe down](evidence/f1-uat/migration-f1-safe-down.log), [re-up](evidence/f1-uat/migration-f1-reup.log), and [history rollback refusal](evidence/f1-uat/migration-f1-history-down-refused.log).

## Rollback and promotion limits

`down()` refuses when assessment attempts, revisions, lifecycle timestamps or `assessment.*` audit records exist. After operational history exists, use a reviewed forward migration or an explicitly approved restoration procedure. No unsafe down operation was performed against preserved business records. MySQL DDL causes implicit commits, so deployment rollback cannot rely on wrapping this migration in a transaction.

After the successful rehearsal, the rollback guard was strengthened to also refuse non-default status, non-null actor IDs and a threshold snapshot. These additional malformed-state protections are present in source but were not rerun before the preservation stop. They must not be described as fully verified.

Both recovered databases retain their 14 original migrations and have no `version`, `is_current`, `superseded_at` or `reissue_request_id` certificate columns. Assessment migration and certificate reissue were not activated there.

This UAT migration has an intentional isolation allowlist. Future promotion requires formal F1 policy approval, reviewed target-environment guards, backup/restore rehearsal and separately authorized activation. F2/F3 certificate versioning remains outside F1.
