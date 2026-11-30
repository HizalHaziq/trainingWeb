# Stage 2A — Assessment Management Workflow & UI Design (AUD-005)

## 1. Investigation of Existing Implementation

Inspection of the active application confirms the following current assessment components:

- **Training Configuration** ([Training.php](file:///home/hizal/trainingWeb/app/Models/Training.php), [TrainingResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Trainings/TrainingResource.php)):
  - `trainings.has_assessment` (`boolean`)
  - `trainings.passing_score` (`decimal(5,2)`, nullable)
- **Completion Record Storage** ([2026_10_29_013905_create_phase_seven_certificates_and_evaluations_tables.php](file:///home/hizal/trainingWeb/database/migrations/2026_10_29_013905_create_phase_seven_certificates_and_evaluations_tables.php), [TrainingCompletionRecord.php](file:///home/hizal/trainingWeb/app/Models/TrainingCompletionRecord.php)):
  - `training_completion_records.assessment_score` (`decimal(5,2)`, nullable)
  - `training_completion_records.assessment_passed` (`boolean`, default `false`)
  - `training_completion_records.status` (`TrainingCompletionStatus` enum includes `FailedAssessment`, `AwaitingReview`, `Exempted`, `Completed`, etc.)
  - `training_completion_records.eligibility_notes`, `approved_by`, `approved_at`, `is_locked`, `locked_by`, `locked_at`, `reopened_by`, `reopened_at`, `reopen_reason`
- **Eligibility Evaluation** ([CertificateEligibilityService.php](file:///home/hizal/trainingWeb/app/Services/CertificateEligibilityService.php#L78-L94)):
  - Checks `has_assessment`, reads `assessment_score` and `assessment_passed`, and honors `TrainingCompletionStatus::Exempted`.
- **Admin Completion Page** ([ManageTrainingCompletions.php](file:///home/hizal/trainingWeb/app/Filament/Pages/ManageTrainingCompletions.php), [manage-completions.blade.php](file:///home/hizal/trainingWeb/resources/views/filament/pages/manage-completions.blade.php)):
  - Displays existing score text if present, but provides **no assessment entry form, validation, review/approval action, or reassessment workflow**.

### Gaps Identified in Active Application

1. **Silent `60.00%` Default Fallback**: `CertificateEligibilityService::evaluate()` computes `$passingScore = (float) ($training->passing_score ?? 60.00)`, silently enforcing an unapproved 60% passing score even when `passing_score` is `NULL`.
2. **Unapproved Flag Trust**: `$completion->assessment_passed` passes eligibility even without an approval actor/timestamp or score validation.
3. **No Entry vs Approval Distinction**: `approved_by`/`approved_at` reflects overall completion approval and is cleared or overwritten by general completion actions; it cannot distinguish who recorded a draft score from who approved it.
4. **No Score Validation or Attempt Tracking**: No validation enforces bounds (`0.00–100.00`), precision (`DECIMAL(5,2)`), locked-record guards, or reassessment attempt history.
5. **No Authorization Separation**: No dedicated service action enforces `certificates.manage`, confirmed-registration scope, or audit logging for assessment edits.

---

## 2. Schema Sufficiency Determination

Can the existing schema handle basic assessment entry safely?

- **Zero-DDL Option (Existing Schema + `audit_logs`)**: Basic single-result entry and audit logging *could* use `training_completion_records.assessment_score` + `assessment_passed` + `eligibility_notes` paired with append-only `audit_logs`, avoiding any new tables. However, it cannot cleanly separate **draft entry** from **approved assessment**, query attempt counts directly in SQL widgets, or enforce optional dual-control (`assessment_entered_by !== assessment_approved_by`).
- **Recommended Minimal Extension (No New Tables Needed)**: Add **six workflow/actor columns directly onto `training_completion_records`** (verified in [2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php)):
  - `assessment_status` (`varchar(32)`, default `'not_required'` — `not_required | pending | submitted | approved | failed | exempted`)
  - `assessment_attempt` (`int unsigned`, default `0`)
  - `assessment_entered_by` (`foreignId -> users.id`, nullable, `nullOnDelete`)
  - `assessment_entered_at` (`timestamp`, nullable)
  - `assessment_approved_by` (`foreignId -> users.id`, nullable, `nullOnDelete`)
  - `assessment_approved_at` (`timestamp`, nullable)
- Every draft entry, amendment (`previous_score -> new_score`), approval, failure verification, and reassessment attempt is recorded immutably in `audit_logs` (`AuditLog` blocks updates/deletes via `LogicException`). No additional child table is needed unless company requirements later demand weighted rubric sub-scores.

---

## 3. Proposed State & Workflow Architecture

```text
[Participant Attends Session]
        │
        ▼
[Attendance Recorded >= min_attendance_percentage & Payment Cleared]
        │
        ├── has_assessment = false ──► evaluation unlocks Completed (assessment_status = not_required)
        │
        └── has_assessment = true
                ├── passing_score = NULL ──► BLOCKED: "Passing score threshold has not been configured"
                └── passing_score set
                        ▼
                [1. Admin Records Score (0.00–100.00)] ──► assessment_status = submitted
                        │                                    assessment_passed = false (still blocked!)
                        ▼                                    audit_logs: assessment.recorded / amended
                [2. Authorized Review & Approve]
                        ├── Optional dual control check (allow_self_approval policy)
                        ├── score >= passing_score ──► assessment_status = approved
                        │                               assessment_passed = true
                        │                               syncCompletionRecord() -> Completed & Eligible
                        │                               audit_logs: assessment.approved
                        └── score < passing_score  ──► assessment_status = failed
                                                        assessment_passed = false
                                                        status = FailedAssessment (Cert Blocked)
                                                        audit_logs: assessment.failed_verified
                                                                │
                                                                ▼
                                                        [3. Reassessment Attempt (+reason)]
                                                          increments assessment_attempt
                                                          audit_logs: assessment.reassessment_recorded
```

---

## 4. Security, Validation, and Privacy Controls

Verified in [Stage2aAssessmentService.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aAssessmentService.php):

- **Authorization**: Strictly enforces `Gate::forUser($actor)->authorize('certificates.manage')` (`SuperAdministrator` and `TrainingAdministrator` only; `FinanceStaff`, `RegistrationStaff`, and `Participant` receive `AuthorizationException`). No new role is introduced unless explicitly approved.
- **Input & State Validation**:
  - Score must be numeric, finite, within `0.00–100.00`, max 2 decimal places; empty/boolean/malformed inputs rejected.
  - Rejects entry on non-assessment trainings (`has_assessment = false`).
  - Rejects entry/approval when `passing_score` is `NULL` (eliminates silent `60.00%` fallback).
  - Rejects entry when registration is unconfirmed, record `is_locked = true`, or an active non-revoked certificate already exists.
  - Requires descriptive reason (≥ 5 characters) when amending a previously saved score or recording a reassessment attempt.
- **Privacy Guarantee**: `assessment_score` and internal evaluator notes remain strictly inside authenticated admin tables and `audit_logs`; public verification (`/verify-certificate/{token}`) never renders or serializes participant marks, NRIC numbers, or telephone numbers.

---

## 5. Coordinated Filament UI Integration Plan

Upon business policy approval, `ManageTrainingCompletions` will receive:

1. **Assessment Columns**: Score (`%`), Assessment Status badge (`Submitted`, `Approved`, `Failed`, `Exempted`, `Not Required`), and Attempt count (`#1`, `#2`).
2. **Row Action — Record / Reassess Score**: Modal form capturing score (`0.00–100.00`), optional reassessment flag, and mandatory audit reason for amendments/retakes (hidden when `has_assessment = false` or `is_locked = true`).
3. **Row Action — Review & Approve Result**: Evaluates submitted draft against `training->passing_score`, updates `assessment_passed`, recalculates completion eligibility, and displays blocker messages clearly if `passing_score` is unconfigured.
4. **Prototyped Reference UI**: Implemented and tested in isolated prototype view [completions.blade.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/views/completions.blade.php) via [Stage2aPrototypeController.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aPrototypeController.php).
