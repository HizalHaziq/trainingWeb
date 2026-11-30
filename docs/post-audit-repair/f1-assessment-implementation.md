# Approval F1 — Isolated Technical Implementation Summary

**Implementation Environment:** `company_training_stage2a_testing` + `.runtime/stage-2a/{storage,browser-storage}` + `docs/post-audit-repair/evidence/stage-2a-proposals/`

---

## 1. Files Modified Strictly Within Isolated Proposal Scope

| File | Role in Isolated F1 Implementation | Key Changes |
|---|---|---|
| [Stage2aAssessmentService.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aAssessmentService.php) | Core F1 policy engine (`936` lines) | Added lifecycle constants (`draft`, `submitted`, `approved`, `rejected`), `saveDraftScore()`, `submitForApproval()`, `rejectAssessment()`, `amendApprovedScore()`, strict Option A two-person `approveAssessment()`, `calculateAttendancePercentage()` (active rule without `Late`), `assertAttendanceFinalizedForApproval()`, hard `is_reassessment` block (`F1.7`), strict `0.00–100.00` validation (`validateAndNormalizeScore()`), explicit `passing_score` check (`F1.4`), immutable `AuditLog` recording. |
| [Stage2aPrototypeController.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aPrototypeController.php) | HTTP controller (`296` lines) | Added `submitScore()`, `rejectScore()`, `amendScore()`, loaded chronological `AuditLog` entries + actor names in `completions()`, preserved `Gate::authorize('certificates.manage')` across all staff routes. |
| [completions.blade.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/views/completions.blade.php) | Isolated review & eligibility UI (`294` lines) | Exposed Draft vs Submit actions, Option A self-review indicator, Approve & Reject/Return with written reason, Approved Score Amendment panel (error correction only; reassessment disabled), missing passing mark warning banner, duplicate/reissue refusal trigger + Approval F2 inactive note, `min-h-[44px]` responsive inputs/buttons, and authenticated Audit History list. |
| [Stage2aAssessmentPrototypeTest.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/tests/Stage2aAssessmentPrototypeTest.php) | Isolated unit & HTTP test suite (`612` lines) | Implemented `10` comprehensive tests covering `F1.1–F1.10` including HTTP auth (`403` / `302`), Option A bypass rejection, rejected->resubmitted cycle, failing boundaries (`74.99` vs `75.00`), attendance finalization (`Open`, `Partial`, `Absent`), amendment reset & re-approval, Stage 1 reissue refusal, and public verification privacy. |
| [qa-router.php](file:///home/hizal/trainingWeb/.runtime/stage-2a/qa-router.php) | Disposable QA router | Added `/submit`, `/reject`, and `/amend` routes under `stage2a-prototype` prefix pointing strictly to `company_training_stage2a_testing`. |
| [seed-f1-browser.php](file:///home/hizal/trainingWeb/.runtime/stage-2a/seed-f1-browser.php) & [f1-browser-verify.py](file:///home/hizal/trainingWeb/.runtime/stage-2a/f1-browser-verify.py) | Isolated Playwright fixtures & runner | Seeded isolated fictional courses (`F1 QA ...`) and staff accounts (`0600` credentials JSON); automated `25` E2E assertions across Chrome desktop (`1440×900`) and mobile (`390×844`). |

---

## 2. Schema Used Without Additional Migration Complexity

Reuses the 6 non-destructive workflow columns already applied strictly on disposable database `company_training_stage2a_testing` ([2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/2026_11_12_150102_stage2a_prepare_assessment_workflow_columns.php)):
- `assessment_status` (`varchar(32)`: `not_required`, `pending`, `draft`, `submitted`, `approved`, `rejected`)
- `assessment_attempt` (`unsignedInteger`: `0` before entry, locked to `1` on original entry & post-approval error amendments)
- `assessment_entered_by`, `assessment_entered_at`
- `assessment_approved_by`, `assessment_approved_at`

Rejection reasons, prior/new amendment snapshots, and chronological transitions are stored in append-only `audit_logs` ([AuditLog.php](file:///home/hizal/trainingWeb/app/Models/AuditLog.php), which throws `LogicException` on update/delete).

---

## 3. Lifecycle Flow & Attendance Alignment

1. **Draft (`draft`):** `saveDraftScore()` records normalized score, sets `assessment_attempt = 1`, `assessment_entered_by`, logs `assessment.draft_saved`/`draft_updated`. Certificate issuance and approval are blocked.
2. **Submitted (`submitted`):** `submitForApproval()` transitions to `submitted` and sets `TrainingCompletionStatus::AwaitingReview`. Only another authorized admin (`!== assessment_entered_by`) may act next.
3. **Rejected / Returned (`rejected`):** `rejectAssessment()` requires written reason (`>= 5` chars) from a second admin, resets approval metadata, logs `assessment.rejected`, allowing Admin #1 (or another admin) to correct & resubmit while keeping `attempt = 1`.
4. **Approved (`approved`):** `approveAssessment()` enforces finalized qualifying attendance (`Present = 100%`, `Partial = 50%`, else `0%`; ended & locked/completed session), checks `score >= passing_score`, sets `assessment_passed` (`true`/`false`), logs `assessment.approved` or `assessment.failed_verified`, and syncs `TrainingCompletionStatus::Completed` (passing) or `FailedAssessment` (failing).
5. **Amended (`approved -> submitted`):** `amendApprovedScore()` (blocked if `is_locked = true` or valid cert exists) requires written reason (`>= 5` chars) and differing score, logs `assessment.amended` (`previous_score`, `new_score`, `previous_approved_by/at`, `amended_by`), keeps `attempt = 1`, clears approval, and forces re-approval by a *different* authorized admin.

### Resolved Stage 2A Discrepancy (`AttendanceStatus::Late`)
Previous Stage 2A prototype line `72` evaluated `$attendance->status === AttendanceStatus::Late`. Active `App\Enums\AttendanceStatus` ([AttendanceStatus.php](file:///home/hizal/trainingWeb/app/Enums/AttendanceStatus.php)) only defines `Present`, `Absent`, `Excused`, and `Partial` (`Late` does not exist — evaluating the right-hand comparison when `$attendance->status` was `Partial`/`Absent`/`Excused` caused an undefined constant error). F1 replaced this cleanly via [Stage2aAssessmentService::calculateAttendancePercentage()](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/Stage2aAssessmentService.php#L71-L89) matching [CertificateEligibilityService.php:62-66](file:///home/hizal/trainingWeb/app/Services/CertificateEligibilityService.php#L62-L66).
