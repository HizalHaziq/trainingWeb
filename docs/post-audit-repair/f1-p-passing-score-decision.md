# Stage F1-P — 75.00% Passing-Score Investigation & Business Decision Package

**Document ID:** `F1-P / Section 5`  
**Audit Finding:** `AUD-005` — Assessment Management  
**Review Scope:** Read-only forensic check of normal source code, isolated UAT source code, configuration files, recovered database records, test fixtures, Playwright scripts, and prior Stage 2A / 2D / UAT-RESUME-01 reports  
**Business Decision Status:** **AWAITING COMPANY APPROVAL** *(no passing score set, altered, or backfilled during F1-P)*

---

## 1. Executive Conclusion

**`75.00%` is NOT an approved company policy and is NOT a runtime default anywhere in normal or isolated UAT application code.**

Forensic search across both codebases confirms that `75.00` (`75`) exists **exclusively as a synthetic test and browser-seed fixture** chosen for isolated UAT scenarios, whereas the normal unmigrated application still carries a **`60.00` silent fallback** that provisional policy F1.4 proposes removing permanently.

Waiters/stakeholders must also disregard inaccurate wording in two UAT-RESUME-01 summary reports that compressed per-course test scenarios into `"75% passing score"` / `"70.00% vs 75.00% default per-programme passing threshold"`. UAT-RESUME-01 tested multiple explicit per-course thresholds (`75.00%`, `80.00%`, `90.00%`, plus `70.00%` in legacy evaluation tests and `null` blocked courses), confirming the runtime enforces **explicit per-programme thresholds with zero global fallback**.

---

## 2. Observed Evidence Inventory (Normal vs Isolated UAT vs Recovered DBs)

| Layer Inspected | Exact Location | Observed Behavior / Value | Classification |
|---|---|---|---|
| **Recovered Production Schema (`company_training`)** | `trainings` table (`9` rows: `7` published, `2` draft) | **`0` courses** have `has_assessment = 1`; **`0` courses** have a non-null `passing_score` (`min_attendance_percentage = 80.00` across all `9`). | Verified DB Fact (Read-Only) |
| **Recovered Staging Schema (`company_training_staging`)** | `trainings` table (`3` published rows) | **`0` courses** have `has_assessment = 1`; **`0` courses** have a non-null `passing_score` (`min_attendance_percentage` ranges `80.00`–`100.00`). | Verified DB Fact (Read-Only) |
| **Normal Code — Service Fallback** | [CertificateEligibilityService.php](file:///home/hizal/trainingWeb/app/Services/CertificateEligibilityService.php#L80) | `$passingScore = (float) ($training->passing_score ?? 60.00);` silently falls back to `60.00%` if `passing_score` is `NULL`. | Pre-F1 Defect (Still Active on Host) |
| **Normal Code — Form Default** | [TrainingResource.php](file:///home/hizal/trainingWeb/app/Filament/Resources/Trainings/TrainingResource.php#L100-L107) | TextInput `passing_score` applies `->default(60.00)` when creating programmes. | Pre-F1 Defect (Still Active on Host) |
| **UAT Code — Assessment Service** | [AssessmentService.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L24-L33) | `hasValidPassingScore()` rejects `passing_score === null` and enforces finite bounds `0.00`–`100.00`. `mutate()` ([L227-L229](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L227-L229)) throws `BookingException` when missing: *"No default passing score is applied."* | Enforces Provisional F1.4 |
| **UAT Code — Eligibility Service** | [CertificateEligibilityService.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/CertificateEligibilityService.php#L84-L97) | Removes `?? 60.00` entirely (`$passingScore = AssessmentService::hasValidPassingScore($training) ? (float) $training->passing_score : null`). Blocks assessment and certificate issuance when missing. | Enforces Provisional F1.4 |
| **UAT Code — Filament Training Form** | [TrainingResource.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Filament/Resources/Trainings/TrainingResource.php#L100-L110) | Removes `->default(60.00)`. Enforces `->required(fn (Get $get): bool => (bool) $get('has_assessment'))` and strict 2-decimal regex `0.00`–`100.00`, with helper text: *"There is no default passing mark."* | Enforces Provisional F1.4 |
| **UAT Browser Seed Script** | [.runtime/f1-uat/seed-browser.php](file:///home/hizal/trainingWeb/.runtime/f1-uat/seed-browser.php#L42) | Synthetic browser fixture sets `'passing_score' => in_array($scenario, ['normal', 'missing'], true) ? null : '75.00'`. | Fictional Browser Test Fixture |
| **UAT Playwright Journey Script** | [.runtime/f1-uat/run_all_browser_journeys.py](file:///home/hizal/trainingWeb/.runtime/f1-uat/run_all_browser_journeys.py#L284) | Tests failing score `60.00%` against Journey 2 fixture seeded at `75.00%`. | Fictional Browser Test Fixture |
| **UAT PHPUnit Suites** | [F1AssessmentIntegrationTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentIntegrationTest.php#L58,L415), [F1AssessmentPolicyBoundaryTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentPolicyBoundaryTest.php#L158,L183,L224), [F1AssessmentConcurrencyTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentConcurrencyTest.php#L30) | Helper `attendee(?string $passingScore = '75.00')` uses `75.00%` as default parameter for test convenience, while boundary tests explicitly exercise `80`, `90`, and `75`. Legacy `CertificateAndEvaluationTest` & `PostAuditCompletionLifecycleTest` continue testing `60.00` / `70.00`. | Fictional Automated Test Data |
| **Misleading Report Wording** | [uat-resume-01-remaining-approvals.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-remaining-approvals.md#L13,L26), [uat-resume-01-executive-report.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-executive-report.md#L62) | Summarized the browser seed value inaccurately as `"75% passing score"` or `"default per-programme passing threshold (e.g. 70.00% vs 75.00%)"`. | Report Wording Error (Not Reflected in Runtime Code) |

---

## 3. Why Neither `60.00%` Nor `75.00%` Can Be Inferred as Approved Policy

1. **Test fixtures do not create company policy:** Using `75.00%` in [seed-browser.php](file:///home/hizal/trainingWeb/.runtime/f1-uat/seed-browser.php#L42) and [F1AssessmentIntegrationTest.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/tests/Feature/F1AssessmentIntegrationTest.php#L415) only exercised inequality logic (`score >= training.passing_score`) against a missing-threshold scenario (`null`) and boundary cases (`80%`, `90%`).
2. **Zero historical evidence of `75.00%`:** No training row in `company_training` or `company_training_staging` configures `passing_score = 75.00` (all `12` courses currently have `has_assessment = 0` and `passing_score = NULL`). No signed policy document exists in the repository.
3. **Different programmes legitimately differ:** Safety compliance, statutory regulatory courses, and internal workshops frequently require distinct passing marks (e.g., `70.00%`, `75.00%`, `80.00%`, `90.00%`, or `100.00%` for critical regulatory exams). A silent fallback risks issuing invalid compliance certificates if an instructor forgets to fill in the field.

---

## 4. Explicit Company Passing-Score Decision Required

Before promoting F1 code to staging or creating assessed courses, the designated company authority must record a formal decision choosing one of the following mutually exclusive models (recorded formally in [f1-p-assessment-policy-ratification.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-assessment-policy-ratification.md#f14--passing-threshold) and [f1-p-staging-approval-package.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-p-staging-approval-package.md#approval-f1-policy)):

### Recommended Default Model (Option A — Matches UAT Implementation)
- Every programme with `requires assessment = yes` **must** configure its own explicit `passing_score` between `0.00` and `100.00` (up to 2 decimal places).
- Thresholds may vary freely across programmes (`70.00%`, `75.00%`, `80.00%`, `90.00%`, etc.).
- **No silent default (`60.00%` or `75.00%`)** is applied by code or form presets.
- If `passing_score` is missing (`NULL`), assessment score entry, approval, and certificate issuance are all blocked.
- **No historical backfill:** Existing `NULL` values on the `9` production and `3` staging non-assessed courses remain `NULL` untouched.

### Alternative Option B — Documented Company Standard Pre-Fill (Requires New Policy & Code Change If Chosen)
- If management requires a standard benchmark (such as `75.00%` or `80.00%`) as the ordinary UI starting suggestion:
  - It must be explicitly approved in writing under `F1-POLICY`.
  - Any programme-specific exception (e.g., `90.00%`) must remain protected from silent overwrite when editing or migrating programmes.
  - Note: Choosing Option B would require a later UI-only adjustment (still never silently evaluating `NULL` in backend eligibility), whereas Option A requires zero change to UAT service logic.

> [!IMPORTANT]
> **Historical Guardrail:** During Stage F1-P, no passing score on `company_training` or `company_training_staging` was modified, set, or backfilled. Any future update to a programme's `passing_score` after participants already have approved scores immediately invalidates certificate issuance for mismatches unless re-submitted and re-approved, because `AssessmentService::approveAssessment()` snapshots `assessment_passing_score` ([L110, L133-L135](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Services/AssessmentService.php#L110-L135)).
