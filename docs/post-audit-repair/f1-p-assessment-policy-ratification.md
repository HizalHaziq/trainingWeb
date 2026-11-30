# Stage F1-P — Ten-Area F1 Assessment Policy Ratification Matrix

**Document ID:** `F1-P / Section 6`  
**Audit Finding:** `AUD-005` — Assessment Management  
**Document Purpose:** Formal company ratification review covering policy areas `F1.1` through `F1.10`.  
**Approval Discipline:** Every policy below is **AWAITING COMPANY APPROVAL**. Isolated UAT verification does **not** constitute business authorization, and **no policy in this document is marked APPROVED**.

---

## Policy Governance Summary

| Policy ID | Area | Provisional Implementation Matches Proposed Rule? | Current Status |
|---|---|---|---|
| **F1.1** | Authorized score entry | Yes (`certificates.manage` -> Super Administrator & Training Administrator) | **AWAITING COMPANY APPROVAL** |
| **F1.2** | Independent two-person approval | Yes (`approved_by !== entered_by` and `!== submitted_by`) | **AWAITING COMPANY APPROVAL** |
| **F1.3** | Scoring format | Yes (`0.00`–`100.00`, max 2 decimals, exact threshold `>=`) | **AWAITING COMPANY APPROVAL** |
| **F1.4** | Passing threshold | Yes (no `60%`/`75%` fallback; missing blocks assessment & issuance) | **AWAITING COMPANY APPROVAL** |
| **F1.5** | Assessment lifecycle | Review needed (`AssessmentStatus::Rejected` vs domain `FailedAssessment`; migration default `'pending'` vs `'not_required'`) | **AWAITING COMPANY APPROVAL** |
| **F1.6** | Attendance prerequisite | Yes (ended session, finalized qualifying attendance `Present 100%`/`Partial 50% >= min_attendance_percentage`) | **AWAITING COMPANY APPROVAL** |
| **F1.7** | Reassessment | Yes (strictly `assessment_attempt === 1`; retakes blocked pending future policy) | **AWAITING COMPANY APPROVAL** |
| **F1.8** | Audited amendments | Yes (written reason `5..1000` chars, old/new audit log snapshots, resets approval, independent reapproval; post-cert blocked) | **AWAITING COMPANY APPROVAL** |
| **F1.9** | Certificate eligibility | Yes (`hasApprovedPassingAssessment()` required; `Exempted`/`assessment_passed` bypasses removed) | **AWAITING COMPANY APPROVAL** |
| **F1.10** | Privacy & audit retention | Technical redaction implemented (`AuditLog` append-only); **formal retention schedule & post-cert correction rule UNDECIDED** | **AWAITING COMPANY APPROVAL** |

---

## Detailed Sign-Off Cards (`F1.1` – `F1.10`)

### F1.1 — Authorized Score Entry

- **Proposed rule:** Only `Training Administrator` and `Super Administrator` accounts holding existing `certificates.manage` permission may enter, edit drafts, submit, approve, reject, or amend assessment scores. Registration Staff, Finance Staff, Instructors without admin permission, and Participants cannot enter or modify scores.
- **Existing UAT behavior:** Enforced on UI action visibility, `ManageTrainingCompletions::mountAction()`, `ManageTrainingCompletions` handlers ([L171-L265](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Pages/ManageTrainingCompletions.php#L171-L265)), and every `AssessmentService` public method via `Gate::forUser($actor)->authorize('certificates.manage')` ([L74, L100, L124, L158, L179](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L74-L179)).
- **Company decision required:** Confirm whether `Training Administrator` and `Super Administrator` remain the sole score-entry roles, or whether a dedicated `Assessor` / `Instructor` permission must be created instead.
- **Alternatives:** (1) Keep `certificates.manage` for Training/Super Admin; (2) Split new granular permissions `assessments.enter` vs `assessments.approve` before production launch.
- **Security/business implications:** Sharing `certificates.manage` ensures at least two distinct eligible staff members exist per organization unit; if only one Training Admin exists, a Super Admin must act as the second reviewer.
- **Evidence:** [RolePermissionSeeder.php](file:///home/hizal/trainingWeb/database/seeders/RolePermissionSeeder.php), [F1AssessmentPolicyBoundaryTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentPolicyBoundaryTest.php), Browser Journey 7 ([uat-resume-01-filament-journeys.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-filament-journeys.md#L78-L82)).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.2 — Independent Two-Person Approval

- **Proposed rule:** Strict two-person separation is mandatory: the administrator who enters (`assessment_entered_by`) or submits (`assessment_submitted_by`) a score **cannot** approve or reject that same assessment (`assessment_approved_by !== entered_by` and `!== submitted_by`). Self-approval and self-rejection are both blocked.
- **Existing UAT behavior:** UI hides approval/rejection controls from the entrant/submitter ([ManageTrainingCompletions.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Pages/ManageTrainingCompletions.php)), and backend enforces `assertIndependentReviewer()` ([AssessmentService.php:308-316](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L308-L316)) plus re-validates two-person separation inside `hasApprovedPassingAssessment()` ([L64-L65](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L64-L65)).
- **Company decision required:** Formally ratify mandatory two-person separation, including confirming operational staffing capacity to maintain at least two independent authorized reviewers for every assessed session.
- **Alternatives:** (1) Strict two-person approval for all assessed courses (Recommended); (2) Two-person review only above defined compliance tiers (requires new `Training` tier flag and security review).
- **Security/business implications:** Eliminates unilateral mark fabrication and insider self-certification fraud; imposes operational dependency on having >= 2 active reviewing admins before certificates can be issued.
- **Evidence:** [AssessmentService.php:64-65,308-316](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L64-L65), [F1AssessmentConcurrencyTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentConcurrencyTest.php), Browser Journey 3 ([05-self-approval-blocked.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/05-self-approval-blocked.png)).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.3 — Scoring Format

- **Proposed rule:** Percentage scale from `0.00` to `100.00`, maximum two decimal places, no silent rounding up (`>= passing_score` comparison evaluates exact two-decimal values). Reject negative numbers, values `> 100.00`, `> 2` decimals, exponents (`1e2`), trailing dots, booleans, empty strings, and `NaN`/`INF`.
- **Existing UAT behavior:** Validation enforced both in Filament `assessmentScoreField()` ([ManageTrainingCompletions.php:59-68](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Pages/ManageTrainingCompletions.php)) and backend `AssessmentService::normalizeScore()` ([L336-L348](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L336-L348)), persisted in MySQL `DECIMAL(5,2)`.
- **Company decision required:** Ratify percentage format (`0.00`–`100.00`, max 2 decimals) and exact pass comparison without rounding (`74.99` fails against `75.00`).
- **Alternatives:** (1) `0.00`–`100.00` exact 2-decimal percentages (Recommended); (2) Pass/Fail binary or integer-only scores.
- **Security/business implications:** Prevents precision truncation surprises (`74.999` becoming `75.00` in SQL) and Defect 9 fixes ensure users see the exact format error in mobile modals.
- **Evidence:** Defect 9 fix ([uat-resume-01-validation-fix.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-validation-fix.md)), [F1AssessmentIntegrationTest.php:37](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentIntegrationTest.php#L37), [10-mobile-validation-error-390px.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/10-mobile-validation-error-390px.png).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.4 — Passing Threshold

- **Proposed rule:** Every training programme with `has_assessment = true` requires an explicitly configured `passing_score` (`0.00`–`100.00`, max 2 decimals). No silent `60.00%` or `75.00%` default fallback is applied. If `passing_score` is missing (`NULL`), score entry, assessment approval, and certificate issuance are blocked.
- **Existing UAT behavior:** Enforced in [TrainingResource.php:100-110](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Resources/Trainings/TrainingResource.php#L100-L110), [AssessmentService.php:24-33,227-229](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L24-L33), and [CertificateEligibilityService.php:84-97](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L84-L97). Furthermore, `AssessmentService` snapshots `assessment_passing_score` at submission and rejects approval if `trainings.passing_score` changed mid-review ([L133-L135](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L133-L135)). *(See [f1-p-passing-score-decision.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-passing-score-decision.md) regarding `75.00%` test fixtures.)*
- **Company decision required:** Ratify explicit per-programme thresholds with zero silent fallback, OR document a formal company standard pre-fill rule. Also ratify invalidation when `trainings.passing_score` is edited post-approval (`assessment_passing_score !== training.passing_score`).
- **Alternatives:** (1) Per-course explicit threshold, no fallback (Recommended); (2) Company standard benchmark threshold applied via explicit written policy without altering historical programmes.
- **Security/business implications:** Prevents misconfigured regulatory programmes from silently issuing certificates at an unintended `60.00%` mark.
- **Evidence:** [f1-p-passing-score-decision.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-passing-score-decision.md), Browser Journey 4 ([06-missing-threshold-blocked.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/06-missing-threshold-blocked.png)).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.5 — Assessment Lifecycle & Distinction from Workflow Outcome

- **Proposed rule:** Explicitly separate **workflow review status** (`NotRequired`, `Pending`, `Draft`, `Submitted`, `Approved`, `Rejected` in [AssessmentStatus.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Enums/AssessmentStatus.php#L5-L47)) from **substantive pass/fail outcome** (`assessment_passed` boolean + completion `TrainingCompletionStatus::FailedAssessment`). Note that an *approved failing assessment* reaches `assessment_status = approved` with `assessment_passed = false` and `status = failed_assessment` (admin-verified fail), whereas `assessment_status = rejected` means the *reviewer returned the administrative submission* for correction/resubmission.
- **Existing UAT behavior:** Enforced cleanly in `AssessmentService` ([L138-L148](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L138-L148)) and displayed distinctly (`Approved — Passed` vs `Approved — Failed` vs `Rejected`) in Filament. **Migration caveat noted:** UAT migration `2026_11_13_001741` ([L15](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/database/migrations/2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php#L15)) defaulted existing database rows to `'pending'` instead of `'not_required'`.
- **Company decision required:** Ratify the six-state workflow (`NotRequired`, `Pending`, `Draft`, `Submitted`, `Approved`, `Rejected`), confirm `Rejected` means returned administrative review (not failed candidate), and confirm legacy non-assessed rows initialize to `not_required` upon future migration.
- **Alternatives:** (1) Keep distinct workflow vs outcome statuses (Recommended); (2) Rename UI label for `Approved — Failed` to `"Verified — Fail"` to avoid trainer confusion.
- **Security/business implications:** Prevents approved failing scores from accidentally being re-entered cleanly without an audited amendment, while allowing clerical rejections to be corrected before approval.
- **Evidence:** [AssessmentStatus.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Enums/AssessmentStatus.php), [AssessmentService.php:138-169](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L138-L169), Browser Journey 2 ([04-failing-approved-ineligible.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/04-failing-approved-ineligible.png)).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.6 — Attendance Prerequisite

- **Proposed rule:** Assessment approval (though Draft entry and Submission may be staged earlier per current UAT code — verify whether desired) and certificate eligibility strictly require the training session to have ended (`ends_at` in past), attendance finalized/locked (`isAttendanceLocked() || completion_finalized_at !== null`), and participant's attendance score (`Present = 100%`, `Partial = 50%`, `Absent/Excused = 0%`) to satisfy `training.min_attendance_percentage`.
- **Existing UAT behavior:** `approveAssessment()` calls `assertQualifyingFinalizedAttendance()` ([AssessmentService.php:137,318-334](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L318-L334)). Note: `saveDraftScore()` and `submitForApproval()` do *not* require finalized attendance beforehand (allowing exam marks to be drafted before attendance closeout, while `approveAssessment()` and `CertificateEligibilityService::evaluate()` block approval/issuance until attendance is finalized and qualifying).
- **Company decision required:** Confirm (a) preservation of `Present = 100% / Partial = 50%` weightings, and (b) whether allowing `Draft`/`Submit` prior to attendance finalization (while blocking `Approve`) matches operations, or if `Draft` entry should also be blocked until attendance is finalized.
- **Alternatives:** (1) Block at `Approve` & `Issue` only (Existing UAT); (2) Block `Draft` entry too until session ends and attendance is finalized.
- **Security/business implications:** Prevents certifying no-show or under-attended participants who only sat a test.
- **Evidence:** [AssessmentService.php:35-42,318-334](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L35-L42), [CertificateEligibilityService.php:86-93](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L86-L93).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.7 — Reassessment Limit (Single Attempt Until Separate Policy)

- **Proposed rule:** Strictly **one original attempt (`assessment_attempt = 1`)** per registration participant. Reassessments/resits are **not supported or authorized** under F1; failing participants remain ineligible under that registration unless the company approves a future dedicated reassessment policy (`cooldown`, `max_attempts`, `fee`, `highest vs latest`).
- **Existing UAT behavior:** Hard-coded `assessment_attempt = 1` on draft/amendment ([L80, L192](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L80)), rejected when `assessment_attempt > 1` ([L248-L250](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L248-L250)), and `hasApprovedPassingAssessment()` explicitly checks `$record->assessment_attempt === 1` ([L51](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L51)).
- **Company decision required:** Formally ratify blocking retakes (`attempt = 1` only) for initial launch and acknowledge that failed trainees must re-register in a new session or wait for a future Stage 3 retake approval.
- **Alternatives:** (1) Launch F1 with `1` attempt only (Recommended); (2) Delay F1 until retake workflow (`N` attempts + fee rules) is designed, approved, and tested.
- **Security/business implications:** Avoids unapproved score overwriting via unlimited "retake" edits; requires clear trainee communication and refund/resit policy outside this subsystem.
- **Evidence:** [AssessmentService.php:51,80,248-250](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L248-L250), [F1AssessmentPolicyBoundaryTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentPolicyBoundaryTest.php).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.8 — Audited Score Amendments & Post-Certificate Lock

- **Proposed rule:** Once an assessment is `Approved`, changing its score requires an authorized amendment with a meaningful written reason (`5..1000` alphanumeric/text characters), retained prior/new snapshots in `AuditLog`, immediate reset of approval (`assessment_passed = false`, `approved_by/at = null`), transition back to `Submitted`, and independent two-person reapproval by an administrator other than the amender. Once a certificate is issued, direct score amendment is blocked until a separately governed certificate correction/versioning procedure (`F2`/`F3`) applies.
- **Existing UAT behavior:** Enforced in `amendApprovedScore()` ([AssessmentService.php:172-205](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L172-L205)), `normalizeReason()` ([L350-L358](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L350-L358)), certificate existence block ([L245-L247](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L245-L247)), and `AuditLog` append-only immutability ([AuditLog.php:30-34](file:///home/hizal/trainingWeb/app/Models/AuditLog.php#L30-L34)).
- **Company decision required:** Ratify the written-reason amendment rule, mandatory reapproval reset, and strict post-certificate score freeze while `F2`/`F3` remain inactive.
- **Alternatives:** (1) Full pre-certificate audited amendment with mandatory reapproval + post-certificate freeze (Recommended); (2) Forbid all edits after initial approval even before certificate issuance.
- **Security/business implications:** Ensures genuine grading/clerical corrections remain possible before certificate issuance with an unalterable audit trail, while preventing silent grade manipulation after a credential has left the system.
- **Evidence:** [AssessmentService.php:172-205,245-281](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L172-L205), Browser Journey 5 ([07-audited-amendment-history.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/07-audited-amendment-history.png)).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.9 — Certificate Eligibility Enforcement & Removal of Bypasses

- **Proposed rule:** For any assessment-required training (`has_assessment = true`), certificate eligibility strictly requires an independently approved passing score matching the programme's current `passing_score` alongside attendance, session completion, financial clearance, confirmed registration, completion workflow, feedback evaluation (if required), and duplicate check. A raw `assessment_passed` boolean or `TrainingCompletionStatus::Exempted` status alone **cannot** bypass the assessment workflow.
- **Existing UAT behavior:** UAT `CertificateEligibilityService::evaluate()` ([L83-L97](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L83-L97)) removes both the normal app's `?? 60.00` fallback ([normal L80](file:///home/hizal/trainingWeb/app/Services/CertificateEligibilityService.php#L80)) and its `Exempted`/`assessment_passed` bypass branches ([normal L85-L88](file:///home/hizal/trainingWeb/app/Services/CertificateEligibilityService.php#L85-L88)), requiring `AssessmentService::hasApprovedPassingAssessment()`.
- **Company decision required:** Confirm removal of `Exempted` and boolean `assessment_passed` shortcuts for assessed courses, and approve the handling of any future legacy assessed records ([f1-p-historical-data-compatibility.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-historical-data-compatibility.md)). *(Note: currently `0` assessed courses exist in recovered databases.)*
- **Alternatives:** (1) Zero bypasses on assessed courses (Recommended); (2) Separate formally audited `Exempted` workflow with reason/two-person sign-off (not implemented).
- **Security/business implications:** Closes critical privilege/completion bypass present in the normal codebase.
- **Evidence:** [CertificateEligibilityService.php:83-97](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L83-L97), [CertificateAndEvaluationTest.php:168-200](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/CertificateAndEvaluationTest.php#L168-L200).
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`

---

### F1.10 — Privacy Confidentiality & Audit Retention Period

- **Proposed rule:** Numeric assessment scores, assessment status, reviewer identities, and internal reasons are confidential: accessible only to `certificates.manage` roles, hidden from `Registration Staff` and `Finance Staff`, and **never exposed** on public certificate verification pages (`/verify-certificate/{token}`) or generated certificate PDFs. All assessment transitions are append-only in `AuditLog` (`audit_logs`) with database FK retention on user actors. Formal legal/PDPA retention schedule and deletion policy must be set by the company.
- **Existing UAT behavior:** `ManageTrainingCompletions::getAttendeesProperty()` ([L131-L143](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Pages/ManageTrainingCompletions.php#L131-L143)) hides score and actor attributes for users lacking `certificates.manage`; `CertificateVerificationController::verify()` ([L18-L70](file:///home/hizal/trainingWeb/app/Http/Controllers/CertificateVerificationController.php#L18-L70)) never queries or displays `assessment_score` and masks participant names; `AuditLog` blocks `updating`/`deleting` ([L30-L34](file:///home/hizal/trainingWeb/app/Models/AuditLog.php#L30-L34)). **Unresolved policy gap:** No retention duration (`N` years) or anonymization/archival SOP exists; UAT migration switches actor FKs from `nullOnDelete` (used on `training_completion_records.approved_by/locked_by/reopened_by`) to `restrictOnDelete` (matching `certificates.approved_by/revoked_by`).
- **Company decision required:** (1) Ratify exclusion of numeric scores from public verification and non-assessment staff views; (2) Establish formal legal/PDPA retention period (`e.g., 7 years`); (3) Ratify staff-account lifecycle handling under `restrictOnDelete` (deactivate rather than hard-delete staff users).
- **Alternatives:** (1) `restrictOnDelete` + soft/deactivated staff accounts + defined `N`-year archive schedule (Recommended); (2) `nullOnDelete` on actor columns while retaining actor ID/name inside immutable `AuditLog.metadata` JSON.
- **Security/business implications:** Protects trainee academic confidentiality under PDPA and preserves non-repudiation audit history, while preventing FK delete failures if an administrator leaves unless staff deactivation (`is_active`) is practiced.
- **Evidence:** [ManageTrainingCompletions.php:131-143](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Pages/ManageTrainingCompletions.php#L131-L143), [CertificateVerificationController.php](file:///home/hizal/trainingWeb/app/Http/Controllers/CertificateVerificationController.php), Browser Journeys 1 & 7.
- **Approval status:** `AWAITING COMPANY APPROVAL`
- **Authorized approver:** `________________________________________`
- **Date / version / signature:** `Date: ____________ | Policy Ver: ________ | Sig: ________________________`
