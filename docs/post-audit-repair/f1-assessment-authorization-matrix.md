# Approval F1 — Assessment Authorization & Two-Person Control Matrix (`F1.1–F1.2`, `F1.8`, `F1.10`)

**Baseline Role Distribution Observed in `company_training` (Read-Only):** `super_administrator = 2`, `training_administrator = 1`, `registration_staff = 1`, `finance_staff = 1`, `participant = 10`.  
*(Two-person Option A separation is supported using the existing `3` authorized `certificates.manage` accounts without creating new roles or staff accounts.)*

---

## 1. Permission & Role Access Matrix

Authority source: [config/training.php](file:///home/hizal/trainingWeb/config/training.php#L16-L44) (`certificates.manage` permission).

| Actor / Role | Enter Draft Score | Submit Score | Reject / Return (`Reason >= 5 chars`) | Approve Score (`Finalized Attendance`) | Amend Approved Score (`Pre-Cert & Unlocked`) | Reassessment (`Attempt > 1`) | View Public Verify (Scores Redacted) |
|---|---|---|---|---|---|---|---|
| **`SuperAdministrator`** | **Allowed** | **Allowed** | **Allowed (Only if `!= Submitter`)** | **Allowed (Only if `!= Submitter`)** | **Allowed (Resets approval for `!= Amender`)** | **Blocked (`F1.7`)** | **Allowed** |
| **`TrainingAdministrator`** | **Allowed** | **Allowed** | **Allowed (Only if `!= Submitter`)** | **Allowed (Only if `!= Submitter`)** | **Allowed (Resets approval for `!= Amender`)** | **Blocked (`F1.7`)** | **Allowed** |
| **`RegistrationStaff`** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Blocked / Denied** | **Allowed** |
| **`FinanceStaff`** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Blocked / Denied** | **Allowed** |
| **`Participant`** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Denied (`403`)** | **Blocked / Denied** | **Allowed** |
| **`Anonymous / Unauthenticated`** | **Redirect (`302` -> Login)** | **Redirect (`302` -> Login)** | **Redirect (`302` -> Login)** | **Redirect (`302` -> Login)** | **Redirect (`302` -> Login)** | **Redirect (`302` -> Login)** | **Allowed (`200`, No Scores/PII)** |

---

## 2. Two-Person Separation Rules (Option A — Unconditional)

1. **Initial Submission -> Review:**
   - User `A` calls `submitForApproval()` -> sets `assessment_entered_by = A`.
   - User `A` calling `approveAssessment()` or `rejectAssessment()` -> **Denied (`BookingException`: Option A forbids submitter self-approval / self-rejection)**, even if `allow_self_approval => true` is passed by a caller.
   - User `B` (`B != A`) calls `approveAssessment()` or `rejectAssessment()` -> **Allowed** (assuming attendance & threshold prerequisites pass).
2. **Post-Rejection Correction -> Re-Approval:**
   - User `B` rejects with written reason -> status `rejected`.
   - User `A` (or another authorized admin `C`) edits score and resubmits -> sets `assessment_entered_by = actor` (while preserving `assessment_attempt = 1`).
   - Whichever admin submits the corrected score cannot approve that resubmission; a different admin must approve it.
3. **Approved Score Amendment (`F1.8`) -> Re-Approval:**
   - User `X` calls `amendApprovedScore()` (e.g., Admin `B` corrects an error before certificate issuance).
   - `assessment_entered_by` is set to `X`, approval fields (`assessment_approved_by`, `assessment_approved_at`, `assessment_passed`, `is_eligible_for_certificate`) are cleared, and `assessment_status` resets to `submitted`.
   - User `X` calling `approveAssessment()` on their own amendment -> **Denied (`Option A`)**.
   - Any other authorized admin `Y` (`Y != X`, e.g., Admin `A` or `C`) -> **Allowed** to re-approve.

---

## 3. Verified Enforcement Evidence

- Verified at **service layer** (`AuthorizationException` + `BookingException`) in [Stage2aAssessmentPrototypeTest.php](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/tests/Stage2aAssessmentPrototypeTest.php#L440-L515).
- Verified at **HTTP route layer** (`302` anonymous, `403` for `RegistrationStaff` & `FinanceStaff`, `200` for `TrainingAdministrator` & `SuperAdministrator`) in both PHPUnit and Chromium Playwright ([f1-browser-verify-results.json](file:///home/hizal/trainingWeb/.runtime/stage-2a/f1-browser-verify-results.json)).
