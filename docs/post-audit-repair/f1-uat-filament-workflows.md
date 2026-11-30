# F1 UAT Filament workflows

Status: **PARTIALLY VERIFIED**. Normal operational activation: **BLOCKED — FORMAL COMPANY F1 POLICY APPROVAL REQUIRED.**

Date: 2026-11-13, Asia/Kuala_Lumpur. Implementation exists only in `.runtime/f1-uat-app`. The normal application page, views and programme editor were not modified by this integration.

## Implemented interface

The existing Filament 5 Training completions page retains its session selector, governance toolbar and completion roster. A responsive Assessment management section appears for assessed programmes and authorized `certificates.manage` administrators. It shows programme/session context, the acting administrator, participant identity, assessment state, numeric score, entry/review actors, and current certificate eligibility warnings.

| Filament action | Intended behaviour | Service boundary |
|---|---|---|
| `draftAssessment` | Enter or correct an unapproved draft percentage | `AssessmentService::saveDraftScore` |
| `submitAssessment` | Submit the saved draft for independent review | `submitForApproval` |
| `approveAssessment` | Independently approve the submitted score, including an approved failing result | `approveAssessment` |
| `rejectAssessment` | Return the submission with a written reason | `rejectAssessment` |
| `amendAssessment` | Correct an approved score with a mandatory reason and independent reapproval | `amendApprovedScore` |
| `assessmentHistory` | Show chronological audit events, actors, prior/new scores and reasons | Read-only `AuditLog` query |

Displayed states distinguish Pending, Draft, Awaiting Review, Approved — Passed, Approved — Failed, Rejected and Not Required. Approved Passed/Failed describes the recorded assessment result; current attendance/configuration eligibility warnings are shown separately.

Score/reason controls use native Filament forms and actions. New assessment controls have a minimum 44px height and wrap outside the horizontally scrolling legacy roster. These are source-level implementation facts; mobile reflow, keyboard operation and contrast have not received completed real-browser verification.

## Authorization, stale state and privacy

Six named assessment mounts explicitly authorize `certificates.manage`; each mutation also calls the authorized backend service. The modal captures locked participant, selected session, actor and assessment revision properties. At execution it verifies the actor/session context and passes the captured revision to the transactional service. The service remains responsible for state, independence, attendance, configuration and issued-certificate checks.

Score-entry administrators and submitters do not see approval/return controls for their own submission. The backend must also refuse a forged self-review call. Registration Staff retains the application's existing completion-page access through `attendance.view`, but receives no assessment controls or numeric display. Sensitive completion fields are hidden from the collection's serialization, and unauthorized staff receive a generic eligibility tooltip. Finance Staff and participants lack completion-page access under existing permissions.

The programme editor removes the `60.00` default, requires an explicit threshold when assessment is enabled, and validates the percentage/precision. Existing configured values are retained. The completion page warns when assessment configuration is incomplete and withholds normal entry/approval controls. No recovered programme records were backfilled.

Issued-certificate assessment changes display a separate-review warning. No certificate reissue action or Stage 2A certificate-versioning schema was enabled.

## Verification and unresolved rendering issue

The real component tests include save → submit → independent approval, stale modal refusal, forged self-approval, cross-session refusal and programme threshold validation. The latest assessment run recorded **43 tests: 42 passed, 1 failed, 173 assertions** in `.runtime/f1-uat/phpunit-assessment-06.log`.

The failure is `test_real_filament_score_form_rejects_invalid_precision`: the regex error assertion passes, but the subsequent assertion that the custom error text appears in the rendered component HTML fails. The invalid score was rejected; display of the error message remains unresolved.

Read-only inspection confirms the page already receives `<x-filament-actions::modals />` from Filament's native page component (`vendor/filament/filament/resources/views/components/page/index.blade.php:139`). The failing response includes an empty `wire:partial="action-modals"` host. It is therefore inaccurate to conclude that the page simply lacks a modal host. Whether this is partial-render test behaviour or a visible browser defect requires a resumed, authorized investigation.

PHP syntax checks, Blade compilation and targeted Pint formatting completed before the safety stop. They do not substitute for the unfinished browser journeys.

## Files requiring future review

All paths below are relative to `.runtime/f1-uat-app`:

- `app/Filament/Pages/ManageTrainingCompletions.php`
- `app/Filament/Resources/Trainings/TrainingResource.php`
- `resources/views/filament/pages/manage-completions.blade.php`
- `resources/views/filament/pages/assessment-management.blade.php`
- `resources/views/filament/pages/assessment-history.blade.php`

These files depend on the separately documented assessment service/model/enum/migration changes. Promotion was not executed. Browser verification stopped after the preservation discrepancy described in `f1-uat-preservation-report.md`; no formal company sign-off or production readiness is claimed.
