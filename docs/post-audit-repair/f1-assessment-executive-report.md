# Approval F1 — Executive Report (`AUD-005`: Assessment Management)

**Date:** 2026-11-13  
**Project:** Company Training Registration & Management System (`/home/hizal/trainingWeb`)  
**Programme Phase:** Approval F1 — Controlled Assessment Policy Implementation (`AUD-005`)  
**Implementation Status:** **IMPLEMENTED AND VERIFIED IN ISOLATION** *(Isolated disposable database `company_training_stage2a_testing` and isolated storage only; NOT activated in production or active application runtime)*

---

## 1. Executive Summary

Provisional Assessment Policy rules **`F1.1–F1.10`** for **`AUD-005` (Assessment Management)** have been implemented and verified strictly inside the isolated Stage 2A/F1 prototype environment ([Stage2aAssessmentService.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aAssessmentService.php), [Stage2aPrototypeController.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aPrototypeController.php), [completions.blade.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/views/completions.blade.php)).

All work respected strict isolation boundaries:
- Zero production/staging database changes (`46/46` tables unchanged in both `company_training` and `company_training_staging`).
- Zero active application code, configuration, route, view, migration, `.env`, or filesystem edits (`14` active migrations unchanged; `253` private and `10` public storage files unchanged).
- Stage 2A Certificate Versioning (`AUD-007` / Approval F2) and Stage 1 certificate reissue refusal in active runtime remain strictly preserved (`CertificateEligibilityService.php:306-308`).

---

## 2. Verification Scorecard

| Verification Layer | Scope | Result | Source |
|---|---|---|---|
| **Isolated F1 / Stage 2A PHPUnit** | `Stage2aAssessmentPrototypeTest` (10 F1 tests) + `Stage2aCertificateVersioningPrototypeTest` (4 Stage 2A boundary tests) | **PASSED (`14 tests, 186 assertions`)** | [Stage2aAssessmentPrototypeTest.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/tests/Stage2aAssessmentPrototypeTest.php) |
| **Active Application PHPUnit** | Full standard regression suite on `company_training_testing` | **PASSED (`457 tests, 2,481 assertions`)** | [phpunit-stage2c.xml](file:///home/hizal/trainingWeb/.runtime/stage-2c/phpunit-stage2c.xml) |
| **Chromium Playwright E2E** | Desktop (`1440×900`) & Mobile (`390×844`) isolated F1 workflow + real mobile Filament `/admin/completions` + public `/verify-certificate/{token}` | **PASSED (`25/25 checks, 0 console/page/5xx errors`)** | [f1-browser-verify-results.json](file:///home/hizal/trainingWeb/.runtime/stage-2a/f1-browser-verify-results.json) |
| **Code Formatting (`Pint`)** | Modified isolated PHP files | **PASSED (`0 remaining formatting errors`)** | [Stage2aAssessmentService.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aAssessmentService.php) |
| **Preservation Audit** | Databases, storage, migrations, `.env`, `APP_KEY`, active files | **100% PRESERVED (`0 unintended diffs`)** | [f1-assessment-preservation-report.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-assessment-preservation-report.md) |

---

## 3. Key Policy Rules Enforced & Discrepancies Resolved

1. **Authority (`F1.1`):** Strictly enforced `certificates.manage` (`SuperAdministrator`, `TrainingAdministrator`). `RegistrationStaff`, `FinanceStaff`, `Participant`, and anonymous callers receive `AuthorizationException` / HTTP `403` / login redirect.
2. **Option A Two-Person Approval (`F1.2`):** Unconditionally enforces `assessment_entered_by !== actor->id` on both approval and rejection/return (even if an internal caller attempts `allow_self_approval => true`). Verified feasible using existing staff role distribution (`super_administrator=2`, `training_administrator=1`).
3. **Score Format & Explicit Threshold (`F1.3`, `F1.4`):** Enforces `0.00–100.00` (max 2 decimals) with exact `score >= passing_score` comparison and zero implicit rounding. Eliminated silent `60.00%` fallback in isolated evaluation, UI, entry, and approval.
4. **Separated Workflow Lifecycle (`F1.5`):** Implemented distinct states (`draft`, `submitted`, `approved`, `rejected`, plus `pending`/`not_required`) orthogonal to `TrainingCompletionStatus` (`Completed`, `FailedAssessment`, `AwaitingReview`). Approving a failing score sets `assessment_status = approved`, `assessment_passed = false`, and `FailedAssessment` while keeping certificate eligibility blocked.
5. **Finalized Attendance Prerequisite & Stage 2A Discrepancy Resolution (`F1.6`):** Removed the earlier `Stage2aAssessmentService.php:72` reference to nonexistent `AttendanceStatus::Late`. Isolated logic strictly retains the active rule (`CertificateEligibilityService.php:62`: `Present = 100%`, `Partial = 50%`, others `0%`) and blocks assessment approval before session conclusion, attendance finalization/lock, and qualifying attendance percentage.
6. **Single Attempt & Approved Score Amendments (`F1.7`, `F1.8`):** Reassessments (`is_reassessment = true` or `max_attempts > 1`) are hard-blocked (`attempt = 1`). Amendments to already-approved scores (pre-certification, unlocked) require an explicit written reason (`>= 5` alphanumeric/meaningful characters), record immutable `AuditLog` history (`previous_score`, `new_score`, actors, timestamps, reason), preserve `assessment_attempt = 1`, and reset approval state to `submitted` requiring re-approval by a second authorized admin.
7. **Preservation & Privacy (`F1.9`, `F1.10`):** Non-assessed courses complete normally, active Stage 1 certificate reissue refusal remains intact, and public `/verify-certificate/{token}` never exposes raw scores, participant NRIC/IDs, phone numbers, or internal notes.

---

## 4. Remaining Unresolved Active-Runtime Risks (Until Company Acceptance & Promotion)

Because Approval F1 is authorized **for isolated verification only**, the live active application (`app/`) intentionally remains unmodified and still retains the pre-F1 risks that must be updated upon formal company acceptance:
- `app/Services/CertificateEligibilityService.php:80` still executes `$passingScore = (float) ($training->passing_score ?? 60.00);` (silent `60%` fallback).
- `app/Services/CertificateEligibilityService.php:87` still honors raw `$completion->assessment_passed` without approval actor/timestamp verification.
- `app/Filament/Pages/ManageTrainingCompletions.php` does not yet render active F1 assessment entry, review/approval, rejection, or amendment UI controls.

See [f1-remaining-company-decisions.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-remaining-company-decisions.md) for promotion prerequisites and future company decisions (`AUD-007` versioning, reassessment policy, Filament rollout).
