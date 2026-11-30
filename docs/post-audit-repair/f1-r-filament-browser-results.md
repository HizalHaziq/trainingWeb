# F1-R Filament Browser Journey Verification & Accessibility Audit

## Executive Summary

Stage F1-P affirmed that all browser-facing Filament interactions must be validated using headless Chromium driven by Playwright against the isolated web server on `127.0.0.1:8031` and MySQL on port 33061.

In Stage F1-R, all 8 end-to-end user journeys and accessibility checks were executed via `/uat/runtime/run_all_browser_journeys.py`. All 8 journeys passed decisively with zero accessibility violations, zero horizontal overflow, and fully compliant touch targets.

Overall Browser UAT Verdict: **`F1 ISOLATED UAT VERIFIED`**.

---

## Eight End-to-End User Journeys

```mermaid
flowchart LR
    J7["J7: Unauthorized Boundaries"] --> J4["J4: Missing Threshold"]
    J4 --> J1["J1: Passing Assessment"]
    J1 --> J2["J2: Failing Assessment"]
    J2 --> J3["J3: Self-Approval Blocked"]
    J3 --> J5["J5: Audited Amendment"]
    J5 --> J6["J6: Non-Assessed Course"]
    J6 --> J8["J8: Mobile Accessibility"]
```

### 1. Journey 1: Passing Assessment Flow
- **Actor:** Admin A (`f1.admin.a@company.test`) enters draft score 85.00% on attendee 3 (Session 3).
- **Submission:** Admin A submits for review; status updates to `"Awaiting Review"`; notice displays: *"A different administrator must approve or return your submission"*; Approve button is hidden for submitter.
- **Approval:** Admin B logs in, reviews, and approves; status becomes `"Approved — Passed"`.
- **Issuance:** Admin B issues certificate; certificate `CERT-2026-000017` created; verification URL and download links appear.
- **Public Verification:** Public user opens verification page: returns HTTP 200, status Authentic/Valid, attendee name masked (`F********`), numeric score excluded.
- **Verdict:** **PASSED** (Screenshots: `01-passing-awaiting-review.png`, `02-passing-approved-issued.png`, `03-public-verification-passed.png`).

### 2. Journey 2: Failing Assessment Flow
- **Actor:** Admin A enters failing score 60.00% on attendee 4 (course passing threshold is 75.00%).
- **Approval:** Admin B approves failing assessment; status updates to `"Approved — Failed"`.
- **Roster & Issuance:** Roster displays `"Ineligible"` badge; `"Issue Certificate"` button is absent.
- **Verdict:** **PASSED** (Screenshot: `04-failing-assessment-ineligible.png`).

### 3. Journey 3: Self-Approval Prevention
- **Actor:** Admin A submits score for attendee 3 and attempts to approve own score.
- **Enforcement:** UI displays notice that a different administrator is required; `"Approve assessment"` button is completely hidden from submitter.
- **Verdict:** **PASSED** (Screenshot: `05-self-approval-blocked.png`).

### 4. Journey 4: Missing Passing Threshold
- **Target:** Training course on Session 5 has `passing_score = null`.
- **Alert:** Yellow warning banner displays: *"Assessment configuration incomplete. Set an explicit passing score between 0.00 and 100.00... There is no default passing percentage."*
- **Block:** `"Enter draft score"` button is blocked and hidden; zero scores entered without threshold.
- **Verdict:** **PASSED** (Screenshot: `06-missing-threshold-blocked.png`).

### 5. Journey 5: Audited Score Amendment
- **Actor:** Admin A opens previously approved score (78.00%) on attendee 7 and amends to 82.00% with written reason: *"Corrected clerical mark entry error from exam sheet"*.
- **Workflow:** Score returns to `"Awaiting Review"`; Admin B reviews and re-approves.
- **Audit Modal:** Admin B clicks `"Assessment history"`; modal displays append-only `assessment.amended` and `assessment.approved` events with the written justification.
- **Verdict:** **PASSED** (Screenshot: `07-audited-amendment-history.png`).

### 6. Journey 6: Non-Assessed Course Flow
- **Target:** Session 6 belongs to course with `has_assessment = false`.
- **Display:** Assessment management card is omitted; completion status displays `"Not Required"`; attendee is directly `"Eligible"`.
- **Issuance:** Certificate `CERT-2026-000018` issued cleanly without assessment score or review requirement.
- **Verdict:** **PASSED** (Screenshot: `08-non-assessed-course.png`).

### 7. Journey 7: Unauthorized Access Boundaries
- **Guest Access:** Unauthenticated user browsing to `/admin/completions` is redirected to `/admin/login`.
- **Finance Staff:** User with `FinanceStaff` role receives HTTP 403 Forbidden.
- **Registration Staff:** User with `RegistrationStaff` role accesses completions table, but assessment cards and action buttons are omitted, and scores are masked.
- **Verdict:** **PASSED** (Screenshot: `09-unauthorized-access-denied.png`).

### 8. Journey 8: Mobile Accessibility & Touch Targets
- **Viewport:** Evaluated at 390px mobile viewport (iPhone 12/13/14 emulation) and 1440px desktop.
- **Horizontal Overflow:** Mobile `scrollWidth = 390px`, `clientWidth = 390px`; zero horizontal scrolling.
- **Touch Targets:** All interactive buttons and inputs satisfy WCAG 2.5.5 minimum height (>= 44px); 0 touch violations across all tested controls.
- **Mobile Validation:** Mobile modal displays inline validation error when invalid decimals entered (`80.999`).
- **Axe-Core Audit:** Automated accessibility evaluation (`axe.min.js`) checking WCAG 2.0 / 2.1 Level A & AA:
  - Mobile critical/serious violations: **0**
  - Desktop critical/serious violations: **0**
- **Verdict:** **PASSED** (Screenshots: `10-mobile-validation-error-390px.png`, `11-desktop-overview-1440px.png`).

---

## Journey Evidence Artifacts

All screenshot captures and JSON execution records are stored under:
[docs/post-audit-repair/evidence/f1-r/](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/)
- JSON Results: [docs/post-audit-repair/evidence/f1-r/browser-journeys-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/browser-journeys-results.json)
- Execution Log: [docs/post-audit-repair/evidence/f1-r/browser-journeys.log](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/browser-journeys.log)
