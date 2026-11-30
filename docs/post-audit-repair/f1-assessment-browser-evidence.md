# Approval F1 — Real-Browser Chromium Verification Evidence (`AUD-005`)

**Execution Environment:** Isolated PHP HTTP server (`127.0.0.1:8012`, `-t public .runtime/stage-2a/qa-router.php`) backed strictly by `company_training_stage2a_testing` + `.runtime/stage-2a/browser-storage`  
**Seed Script:** [seed-f1-browser.php](file:///home/hizal/trainingWeb/.runtime/stage-2a/seed-f1-browser.php) *(fictional courses & synthetic test staff only)*  
**Browser Script:** [f1-browser-verify.py](file:///home/hizal/trainingWeb/.runtime/stage-2a/f1-browser-verify.py)  
**Raw Results:** [f1-browser-verify-results.json](file:///home/hizal/trainingWeb/.runtime/stage-2a/f1-browser-verify-results.json)

---

## 1. Execution Summary

- **Total Playwright Assertions:** `25 / 25` **PASSED (`true`)**
- **Browser Console Errors:** `0` (`[]`)
- **Uncaught Page Errors:** `0` (`[]`)
- **HTTP `5xx` Server Responses:** `0` (`[]`)
- **Orphan Background Processes Remaining:** `0` (`127.0.0.1:8012` server stopped cleanly on exit)

---

## 2. Verified Scenarios (`25 / 25` Checks)

| Scenario Category | Playwright Verification Checks | Observed Result |
|---|---|---|
| **Access Control (`F1.1`)** | `anonymous_completions_redirected_to_login`, `regstaff_denied_403_on_completions`, `finstaff_denied_403_on_completions` | **PASS** (`302` login redirect; `403` Forbidden for billing/registration roles) |
| **Missing Passing Score (`F1.4`)** | `missing_threshold_warning_visible`, `missing_threshold_blocks_cert`, `missing_threshold_post_refused` | **PASS** (explicit warning displayed; `60.00%` silent default absent; POST refused) |
| **Draft -> Submit -> Option A Block (`F1.2`, `F1.3`, `F1.5`)** | `draft_saved_stays_blocked`, `submitted_awaits_second_person`, `same_person_approval_denied_option_a` | **PASS** (Admin 1 saved `70.00%` Draft, submitted `72.00%`, blocked when clicking Approve on own entry) |
| **Rejection -> Correction -> Approval (`F1.5`)** | `rejected_returned_for_correction`, `passing_score_approved_unlocks_eligibility` | **PASS** (Admin 2 rejected with reason; Admin 1 resubmitted `86.50%`; Admin 2 approved) |
| **Finalized Attendance Prerequisite (`F1.6`)** | `partial_attendance_blocks_approval` | **PASS** (`50%` `Partial` attendance rejected on approval against `80%` threshold) |
| **Failing Score & Reassessment Block (`F1.5`, `F1.7`)** | `failing_score_approved_stays_blocked`, `reassessment_blocked_f1` | **PASS** (`58.00%` approved as `Failed Assessment`, cert blocked; `is_reassessment=1` refused) |
| **Approved Score Amendment (`F1.8`)** | `amendment_resets_approval_and_logs_audit`, `amendment_self_reapproval_denied`, `amendment_reapproved_by_different_admin` | **PASS** (Admin 2 amended `86.50% -> 88.50%` with reason; `assessment.amended` logged; Admin 2 blocked from self-approving amendment; Admin 1 re-approved `88.50%`; `Attempt #1/1` preserved) |
| **Initial Issuance, Duplicate Refusal & Non-Assessment (`F1.9`)** | `initial_certificate_issued`, `duplicate_reissue_refused_in_ui`, `normal_non_assessment_cert_issued` | **PASS** (Initial cert `v1` issued; second issue click refused cleanly; non-assessment course issued normally) |
| **Public Verification Redaction (`F1.10`)** | `public_verify_shows_valid`, `public_verify_redacts_scores_and_pii` | **PASS** (`/verify-certificate/{token}` showed Valid & Masked Name; `88.50`, `86.50`, NRIC, phone, moderator note absent) |
| **Mobile UI & Filament Verification** | `mobile_filament_completions_loads`, `mobile_prototype_no_overflow` | **PASS** (`/admin/completions` rendered cleanly at `390×844`; prototype mobile overflow `false`) |

---

## 3. Captured Screenshots (`docs/post-audit-repair/evidence/f1-screenshots/`)

1. [01-f1-completions-overview.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-screenshots/01-f1-completions-overview.png) — Isolated Assessment Review UI overview (desktop `1440×900`).
2. [02-f1-same-person-blocked.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-screenshots/02-f1-same-person-blocked.png) — Option A self-approval denial banner displayed when score submitter attempts approval.
3. [03-f1-approved-eligible-audit-history.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-screenshots/03-f1-approved-eligible-audit-history.png) — Approved `88.50%` (`Attempt #1/1`), two distinct actors displayed, and full 7-event immutable `AuditLog` timeline (`draft_saved -> submitted -> rejected -> submitted -> approved -> amended -> approved`).
4. [04-f1-failed-and-missing-threshold.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-screenshots/04-f1-failed-and-missing-threshold.png) — Approved `58.00%` failure card (`Failed Assessment`, `Certificate Blocked`, reassessment disabled).
5. [05-f1-public-verify-redacted.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-screenshots/05-f1-public-verify-redacted.png) — Public `/verify-certificate/{token}` showing valid status, masked name, and zero leaked assessment scores or internal notes.
6. [06-f1-mobile-filament-completions.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-screenshots/06-f1-mobile-filament-completions.png) — Real mobile (`390×844`) Filament `Training completions` interface.
7. [07-f1-mobile-prototype-completions.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-screenshots/07-f1-mobile-prototype-completions.png) — Mobile (`390×844`) isolated Assessment Review workspace with zero horizontal overflow.
