# AUD-005 — assessment requirements for approval

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

**Status: AWAITING BUSINESS REQUIREMENTS. No grading system was implemented.**

## Existing implementation and confirmed gap

Training has has_assessment and passing_score; completion stores nullable DECIMAL(5,2) assessment_score, assessment_passed, status, approved_by/at and lock/reopen fields. The existing eligibility rule allows an assessed attendee when the configured score threshold is met, assessment_passed is recorded, or an explicit Exempted state applies. The admin completion view displays those values but offers no authorized score-entry, assessor approval, reassessment or score-amendment workflow.

Schema/models/services/policies/UI and prior phase documentation were inspected. Prior phase reports establish the existing threshold/gate behavior, but they are not company approval for assessor authority, overrides, reassessment or audit retention. No complete approved business specification for those decisions was found. Existing regression tests verify supplied scores/gates, not a working staff entry screen.

## Proposed implementation specification — decisions required

| Concern | Existing fact | Decision needed before implementation |
|---|---|---|
| Authorized assessor | certificates.manage controls certificate operations; no separate assessor permission | Which role may enter scores? Can training administrators or assigned instructors assess? Is a new permission required? |
| Score format/range | Storage supports two decimal places; displayed as percent | Confirm 0–100%, decimal precision, empty/not-yet-graded handling, and whether pass/fail-only courses exist. No arbitrary format will be activated. |
| Passing threshold | Per-training passing_score exists; service currently falls back to 60 when unset | Confirm threshold source, missing-threshold behavior and inclusive boundary. Do not silently apply a universal company pass score. |
| Manual entry | No write action | Confirm which supporting evidence/reference must accompany entry and whether bulk entry is allowed. Start with authorized per-attendee entry after approval. |
| Assessment approval | Generic completion approved_by/at is not a dedicated assessment approval record | Confirm whether entry requires second-person approval, whether self-approval is allowed, and who may publish final results. |
| Reassessment | No defined attempt lifecycle | Confirm maximum attempts, waiting period, fee/attendance conditions, highest/latest score rule and effect on already issued certificates. |
| Amendments | AuditLog is append-only; assessment rows currently overwriteable | Require old/new score, actor, timestamp and reason; decide immutable attempt/history schema and approval. Any migration needs separate approval. |
| Unauthorized access | Existing policies and management gates available | Apply dedicated assessor/reviewer policy at every action; reject forged participant/session IDs and prevent cross-session assignment access where required. |
| Certificate eligibility | Existing attendance/assessment/review/finance/feedback gates remain enforced | Confirm whether only approved assessments qualify, how exemptions are approved and how later score corrections affect existing certificates. |
| Audit/privacy | Existing completion and audit models | Confirm retention, who can see individual marks/evidence, export restrictions and removal policy. Do not publish private assessment data through verification. |

Recommended implementation after approval: narrow staff actions for entry → review → final decision, explicit attempt/history model if required, validated score/threshold handling, permission checks, lock/reopen reasons and coordinated certificate rules. Keep exemption and manual override distinct and auditable; do not manufacture an assessment_passed flag to bypass policy.

## Tests required when approved

Authorized assessor and reviewer matrix; forbidden roles and unassigned sessions; score boundaries/precision/empty/invalid input; configured threshold; unapproved/fail/pass outcomes; reassessment attempts; self-approval policy; amendment history; lock/finalization; stale updates; certificate eligibility/revocation implications; and a real entry → approval → completion → certificate browser journey.

Stage 1 already verifies that an unpassed required assessment blocks an otherwise fully present attendee and that explicit manual review/failure states are not silently promoted. Full suite passes, but these tests do **not** satisfy the missing assessor workflow.

## Changed files / next approval

No assessment workflow, permission, schema or production grade was changed. Only this specification and shared completion-gate regressions were added. Company approval is needed for the decisions above, followed by authorization for any schema changes and implementation. This is ready for requirements review, not a claim of assessment completion.
