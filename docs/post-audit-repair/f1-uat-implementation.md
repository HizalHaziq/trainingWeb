# F1 isolated UAT implementation

Date: 13 November 2026, Asia/Kuala_Lumpur.

**Status: PARTIALLY VERIFIED. Further execution: BLOCKED. Operational activation: AWAITING FORMAL COMPANY APPROVAL.**

Implementation exists only in `/home/hizal/trainingWeb/.runtime/f1-uat-app`. The recovered application's `app`, routes, migrations, views and configuration were not promoted or replaced. No deployment was performed.

Execution stopped after the isolation negative-path test supplied the original application's storage directory. The isolation provider rejected the configuration, but Laravel's exception handler appended 1,892 bytes to the original `storage/logs/laravel.log`. The log was preserved without restoration. The database server for this UAT runtime was stopped. The final pre-copy database checksum comparison also found a changed original development cache table (17 rows before and after); all business tables remain unchanged. See [preservation evidence](evidence/f1-uat/preservation-final-summary.json) and [the preservation report](f1-uat-preservation-report.md). This report records partial implementation and verification; it does not authorize restarting write-based work.

## Runtime and source boundary

The copy has independent dependencies, environment key, storage, cache, sessions and logs. Its MySQL server uses a separate data directory and port `33061`; `company_training_f1_uat` holds fictional browser fixtures, while `company_training_testing` on that same isolated server is reserved for application tests. The latter name is retained for compatibility with existing test guards; it is not the recovered server's testing database. Neither recovered business schema exists on this server. UAT mail uses the array transport; outbound payment activation remains disabled.

Installed versions were verified before implementation: PHP 8.5.12, Laravel 13.39.0, Filament 5.11.0 and Livewire 4.4.8. No dependency changes were introduced.

The provider validates runtime database credentials, host, port, environment, application location, writable paths and transport configuration. Its rejection logging path has the unresolved preservation failure described above. The current provider must not be described as proving complete isolation under invalid configuration.

## Implementation inventory

All paths in this table are relative to the isolated application directory.

| File | Change |
|---|---|
| `app/Enums/AssessmentStatus.php` | New explicit assessment lifecycle and permitted transitions. |
| `app/Services/AssessmentService.php` | New authorized draft, submission, independent approval, rejection and amendment operations, with revision checks, row locks and audit history. |
| `app/Models/TrainingCompletionRecord.php` | Workflow fields, typed enum/integer/decimal/date casts and entrant, submitter, reviewer and approver relations. |
| `app/Services/CertificateEligibilityService.php` | Removed the 60% fallback, requires independently approved passing assessments, retains existing registration/payment/completion/evaluation gates, and locks current course and registration state during issuance. |
| `database/migrations/2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php` | Additive UAT-guarded workflow schema; no certificate-versioning schema. |
| `app/Filament/Pages/ManageTrainingCompletions.php` | Real Filament actions, authorization, participant/session/actor-bound modal context and stale revision handling. |
| `app/Filament/Resources/Trainings/TrainingResource.php` | An explicit passing percentage is required when assessment is enabled; existing configured values are retained. |
| `resources/views/filament/pages/manage-completions.blade.php` | Assessment controls and status integrated into the existing completions workflow. |
| `resources/views/filament/pages/assessment-management.blade.php` | Assessment context, warnings, authorized controls and readable responsive layout. |
| `resources/views/filament/pages/assessment-history.blade.php` | Escaped audit history with actors and recorded reasons. |
| `app/Providers/UatIsolationServiceProvider.php`, `bootstrap/providers.php` | Isolated runtime restrictions and transport guards. These are UAT infrastructure, not future business-feature promotion files. |
| `tests/Feature/F1AssessmentIntegrationTest.php` | New service and actual Filament/Livewire regression cases. |
| `tests/Feature/F1AssessmentPolicyBoundaryTest.php` | New manual-review, registration/payment, locking, state, threshold-drift and independent-review boundary cases. Authored only; not executed. |
| `tests/Feature/F1AssessmentConcurrencyTest.php` | New two-process, two-reviewer MySQL approval race using a reviewed-revision barrier. Authored only; not executed. |
| `tests/Feature/CertificateAndEvaluationTest.php` | Existing passing-assessment fixture now uses draft, submission and independent approval; its certificate eligibility expectation was retained. |

The independent `.env`, PHPUnit runtime configuration and generated build assets belong to this UAT runtime. They contain no permission to promote the feature. The original Stage 2A proposal files remain unchanged.

## Backend behavior

`AssessmentStatus` defines `NotRequired`, `Pending`, `Draft`, `Submitted`, `Approved` and `Rejected`. Assessment state remains separate from `TrainingCompletionStatus` and certificate state.

The public `AssessmentService` operations are:

- `saveDraftScore(participant, rawScore, actor, expectedRevision)`.
- `submitForApproval(participant, actor, expectedRevision)`.
- `approveAssessment(participant, actor, expectedRevision)`.
- `rejectAssessment(participant, actor, reason, expectedRevision)`.
- `amendApprovedScore(participant, newScore, actor, reason, expectedRevision)`.

Every operation authorizes `certificates.manage` through the existing gate. The existing permission model grants this capability to Super Administrators and Training Administrators. No normal-runtime roles or privileges were broadened. Authorization remains in the service even when the UI hides controls.

Scores are decimal percentages from 0.00 through 100.00 with at most two decimal places. Booleans, missing values, arrays, scientific-notation strings and excessive precision are rejected. An assessment-required course must have an explicit valid passing threshold. No missing threshold is populated automatically.

Drafts remain unapproved. Submission records its actor separately from the score entrant. Approval and rejection require a different administrator from **both** the current score entrant and submitter; moving someone else's draft through submission cannot make either person an independent reviewer. A submitted assessment must be returned before ordinary editing. Approval records a passing or failing result without conflating assessment approval with certificate issuance.

Approval requires recorded, qualifying attendance and an ended, finalized session. This uses the existing `TrainingSession::isAttendanceLocked()` contract: a completed session counts as attendance locked; an explicit attendance lock or completion finalization also participates in the existing workflow. Attendance retains the application rule: Present = 100%, Partial = 50%, other statuses = 0%.

Amendments apply only to approved scores, require a changed score and a meaningful written reason, preserve previous values and approval metadata in audit history, and return the result to submitted/unapproved state. The amendment actor must obtain independent reapproval. The original attempt remains attempt 1. There is no reassessment action.

A locked completion or any previously issued certificate blocks assessment mutation. Such corrections require a separate review; the service does not silently revoke, replace or reissue certificates.

Existing manual completion review states and their approval fields remain separate. Passing assessment approval does not clear a pre-existing manual `AwaitingReview` or `NotCompleted` block. Non-assessed programmes retain their attendance/completion certificate path without score entry.

## Transactions, stale state and audit

Assessment writes run in transactions with deadlock retries. They lock session, training, registration, registration participant and completion state. Every mutation compares the caller's expected `assessment_revision` with the locked record and increments the revision once. A stale review cannot approve a later corrected submission.

The submitted passing threshold is retained in `assessment_passing_score`. If the configured course threshold changes after submission, approval refuses until return and resubmission. Certificate eligibility also checks the approved threshold snapshot against current configuration. This is a conservative block requiring separate review; it does not silently reinterpret an old approval.

The existing append-only `AuditLog` records `assessment.draft_saved`, `assessment.draft_updated`, `assessment.submitted`, `assessment.rejected`, `assessment.approved`, `assessment.failed_verified` and `assessment.amended`. Entries identify the completion record, actor, original attempt, revision, previous/new scores and states, threshold, reason, and before/after workflow metadata. Model-level audit update/delete refusal remains unchanged.

## Eligibility and certificate boundary

An assessed-course certificate requires a submitted, independently approved, passing assessment with complete actor/time metadata, original attempt 1 and matching configured threshold, plus the existing registration, financial, attendance, completion and required evaluation gates. Raw `assessment_passed = true`, an unapproved score, or an exemption status cannot independently satisfy the assessment gate.

First issuance still creates a unique certificate identity and private PDF and retains the public verification privacy contract. The existing service refuses another certificate row for a participant even when an internal caller passes `allow_reissue`. Stage 2A versioned reissue remains inactive.

**Unresolved PDF safety limitation:** `CertificatePdfService::generateAndSave()` is unchanged and performs an unconditional `Storage::put()` to `certificates/{certificate number}.pdf`; it does not provide exclusive file creation or inspect a false storage return. Database rollback does not roll back that filesystem write. A PDF orphaned by a later transaction failure could collide with a reused, rolled-back certificate number, and the existing revoke path deliberately regenerates the same PDF path. Therefore the broader requirement that no existing PDF can ever be overwritten is **not implemented or verified**, despite the ordinary duplicate-row/reissue guard. No correction or failure-injection test was attempted after the preservation stop.

## Schema and rollback

The migration adds assessment status, attempt, revision and threshold snapshot plus entered/submitted/reviewed/approved actor/time pairs. Actor foreign keys restrict deletion to retain identities. A session/status index supports workflow filtering. Existing scores, passing thresholds and business fields are not backfilled or marked approved.

The migration is guarded to the isolated MySQL port, permitted environment and UAT/testing schemas; runtime host and credential restrictions are supplied by the isolation provider. Its `down()` refuses when workflow history, actors, timestamps, non-default state, a threshold snapshot or assessment audit history exists. A safe empty-history rollback removes only the new workflow columns and index. It does not remove the original score column or certificate schema.

Up/down/re-up, legacy-row preservation, missing-value non-backfill, actor foreign-key integrity, actor deletion restriction, assessment index presence and history-bearing rollback refusal passed in the disposable UAT database; see [migration rehearsal results](../../.runtime/f1-uat/migration-rehearsal-results.json). The final additional malformed-state/actor checks in `down()` were strengthened after that rehearsal and were not rerun before the preservation stop.

## Actual verification and outstanding work

The targeted assessment/certificate run in [phpunit-assessment-05.log](../../.runtime/f1-uat/phpunit-assessment-05.log) passed **67 tests and 231 assertions**. The later expanded integration run in [phpunit-assessment-06.log](../../.runtime/f1-uat/phpunit-assessment-06.log) completed **43 tests, 42 passed, 1 failed, 173 assertions**; the remaining failure is visible rendering of the custom precision-validation message; the regex error assertion passed. That later run is not an all-pass result.

The new policy-boundary file contains 13 parameterized cases and the concurrency file contains one real-process race case. Both were authored and syntax-checked before the stop; neither was executed. Their presence is not proof that concurrency, threshold drift or all manual-review failure modes passed.

The attempted full baseline reported 458 tests, 455 passed, 3 failed, 2,477 assertions while work was already overlapping the copied page. It cannot be presented as a clean pre-integration baseline. Full final regression, the new concurrency and policy-boundary tests, all requested two-account browser journeys and final Pint verification remain incomplete. The runtime was stopped before these could be completed.

Formal company approval is still required for all ten F1 policy decisions. Normal operational activation remains **BLOCKED — FORMAL COMPANY F1 POLICY APPROVAL REQUIRED**. Further isolated execution also requires resolution of the preservation incident and explicit authority to resume under the user's stop rule. No production-readiness or company UAT sign-off claim is made.
