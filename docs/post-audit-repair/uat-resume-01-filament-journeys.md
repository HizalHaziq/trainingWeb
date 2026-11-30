# UAT-RESUME-01: Real Filament Browser UAT Journeys & Visual Evidence Report

**Execution Environment:** Isolated Web Server `http://127.0.0.1:8031` & MySQL `33061` inside `uat-jail`  
**Browser Engine:** Chromium Headless Shell 1254 (Playwright)  
**Evidence Files:** [browser-journeys-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/browser-journeys-results.json)  
**Screenshots Directory:** [evidence/uat-resume-01/screenshots/](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/)  
**Overall Browser UAT Verdict:** **F1 ISOLATED UAT VERIFIED (8/8 Passed)**  

---

## 1. Journey Execution Summary

All eight required business journeys were executed against the real Filament 5 user interface using independent browser contexts for each administrative actor.

| Journey ID | Journey Name | Actors Involved | Status | Primary Screenshot |
|---|---|---|:---:|---|
| **Journey 1** | Passing Assessment Flow | Admin A, Admin B, Public Guest | **PASSED** | [02-passing-approved-issued.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/02-passing-approved-issued.png) |
| **Journey 2** | Failing Assessment Flow | Admin A, Admin B | **PASSED** | [04-failing-approved-ineligible.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/04-failing-approved-ineligible.png) |
| **Journey 3** | Self-Approval Prevention | Admin A | **PASSED** | [05-self-approval-blocked.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/05-self-approval-blocked.png) |
| **Journey 4** | Missing Passing Threshold | Admin A | **PASSED** | [06-missing-threshold-blocked.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/06-missing-threshold-blocked.png) |
| **Journey 5** | Audited Amendment Flow | Admin A, Admin B | **PASSED** | [07-audited-amendment-history.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/07-audited-amendment-history.png) |
| **Journey 6** | Non-Assessed Course Flow | Admin A | **PASSED** | [08-non-assessed-course-issued.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/08-non-assessed-course-issued.png) |
| **Journey 7** | Unauthorized Access Boundaries | Guest, Registration Staff, Finance Staff | **PASSED** | [09-unauthorized-access-denied.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/09-unauthorized-access-denied.png) |
| **Journey 8** | Mobile Accessibility & Reflow | Admin A (390px Mobile & 1440px Desktop) | **PASSED** | [10-mobile-validation-error-390px.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/10-mobile-validation-error-390px.png) |

---

## 2. Detailed Journey Observations & Verification Evidence

### Journey 1: Passing Assessment Flow
- **Session ID:** 3 (Course: "F1 UAT Passing Programme", Passing threshold: 75.00%).
- **Step 1:** Training Administrator A (`admina@f1-uat.example.test`) enters draft score `85.00%`. Score is saved in `draft` state.
- **Step 2:** Admin A clicks "Submit for review". Action modal confirms submission. Roster displays `Awaiting Review · 85.00%`.
- **Step 3 (Self-Approval Guard):** Submitter Admin A is shown the warning notice: `"A different administrator must approve or return your submission."`. The "Approve assessment" button is completely absent for Admin A.
- **Step 4:** Super Administrator B (`adminb@f1-uat.example.test`) signs in via an isolated browser context. Admin B sees the "Approve assessment" action button.
- **Step 5:** Admin B approves the assessment. Roster status transitions to `Approved — Passed · 85.00%`.
- **Step 6:** Attendee becomes eligible; Admin B clicks "Issue Certificate". Certificate `CERT-2026-000006` is generated.
- **Step 7 (Public Verification):** An anonymous browser opens `http://127.0.0.1:8031/verify-certificate/{token}`:
  - HTTP Status: `200 OK`.
  - Header: `"Valid Certificate of Completion"`.
  - Badge: `"Authentic and verified"`.
  - Participant name is privacy-masked: `"F******** P****** P**********"`.
  - Programme: `"F1 UAT Passing Programme"`.
  - Numeric score `85.00%` is **excluded from public view**, protecting assessment confidentiality.
- **Screenshots:**
  - [01-passing-awaiting-review.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/01-passing-awaiting-review.png)
  - [02-passing-approved-issued.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/02-passing-approved-issued.png)
  - [03-public-verification-passed.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/03-public-verification-passed.png)

### Journey 2: Failing Assessment Flow
- **Session ID:** 4 (Course: "F1 UAT Failing Programme", Passing threshold: 75.00%).
- **Steps:** Admin A drafts failing score `60.00%` and submits for review. Admin B approves the recorded score.
- **Result:** Roster transitions to `Approved — Failed · 60.00%`. Attendee is badged as `Ineligible`. The "Issue Certificate" action is absent, and batch issuance blocks the participant.
- **Screenshot:** [04-failing-approved-ineligible.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/04-failing-approved-ineligible.png).

### Journey 3: Self-Approval Prevention
- **Session ID:** 8.
- **Steps:** Admin A drafts `80.00%` and submits.
- **Result:** Admin A cannot approve own score. The approve action is hidden in the DOM, and any direct Livewire call returns 403 Forbidden.
- **Screenshot:** [05-self-approval-blocked.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/05-self-approval-blocked.png).

### Journey 4: Missing Passing Threshold
- **Session ID:** 5 (Programme missing passing score configuration).
- **Result:** Prominent alert box displayed: `"Assessment configuration incomplete. Set an explicit passing score from 0.00 to 100.00 in the training programme settings. Assessment approval and certificate issuance are blocked. There is no default passing percentage."`. "Enter draft score" button is omitted/blocked.
- **Screenshot:** [06-missing-threshold-blocked.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/06-missing-threshold-blocked.png).

### Journey 5: Audited Amendment Flow
- **Session ID:** 7.
- **Steps:** Admin A drafts `78.00%`, Admin B approves. Admin A clicks "Amend approved score", changes score to `82.00%`, and enters mandatory reason: `"Corrected clerical mark entry error from exam sheet"`. Score returns to review. Admin B re-approves.
- **Audit Verification:** Admin B clicks "Assessment history". Modal opens displaying the complete chronological audit log showing original approval, amendment event, reason text, and reapproval.
- **Screenshot:** [07-audited-amendment-history.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/07-audited-amendment-history.png).

### Journey 6: Non-Assessed Course Flow
- **Session ID:** 6 (Non-assessed programme).
- **Result:** "Assessment management" section is omitted. Roster column displays `"Not Required"`. Attendee is badged `"Eligible"`. Certificate `CERT-2026-000007` is issued directly upon attendance completion.
- **Screenshot:** [08-non-assessed-course-issued.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/08-non-assessed-course-issued.png).

### Journey 7: Unauthorized Access Boundaries
- **Guest Access:** Visiting `/admin/completions` redirects to `/admin/login`.
- **Finance Staff:** Visiting `/admin/completions` returns HTTP `403 Forbidden`.
- **Registration Staff:** Allowed to view attendance (HTTP `200 OK`), but Assessment Management section is completely hidden, scores are masked (`"Restricted to assessment administrators"`), and 0 assessment buttons are present.
- **Screenshot:** [09-unauthorized-access-denied.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/09-unauthorized-access-denied.png).

### Journey 8: Mobile Accessibility & Touch Targets
- **Viewport:** 390 × 844 px (iPhone 14 / mobile standard).
- **Touch Targets:** Checked 5 application buttons (`Re-Evaluate Criteria`, `Batch Issue Eligible Certificates`, `Dispatch Feedback Invites`, `Finalize & Lock Completions`, `Enter draft score`). All measured `>= 44 × 44` px (0 violations).
- **Reflow & Overflow:** `scrollWidth` (390 px) equals `clientWidth` (390 px). Zero horizontal overflow or clipped controls.
- **Modal Validation Error:** Typing `80.999` visibly renders error message inside mobile modal.
- **Axe-Core Automated Audit:** 0 critical or serious WCAG 2.1 AA violations on both mobile and 1440px desktop viewports.
- **Screenshots:**
  - [10-mobile-validation-error-390px.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/10-mobile-validation-error-390px.png)
  - [11-desktop-overview-1440px.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/screenshots/11-desktop-overview-1440px.png)
