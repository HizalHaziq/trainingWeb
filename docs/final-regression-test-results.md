# Final Regression Test Results

**Audit Date:** 2026-11-30  
**Scope:** Post-remediation execution of all automated PHP, Python, code-style, build, dependency, and browser/concurrency verification suites. Automated test counts are reported strictly separately from Business UAT scenario counts.

---

## 1. Automated Test Suite Summary (Baseline vs Final)

| Suite / Command | Baseline Result | Final Post-Fix Result | Delta | Exit Code | Saved Evidence Log |
|---|---|---|---|---:|---|
| PHPUnit (`./bin/php vendor/bin/phpunit`) | `602` tests, `602` passed, `4,170` assertions (`65.89 s`) | **`609` tests, `609` passed, `0` failed, `0` skipped, `4,210` assertions (`65.39 s`)** | `+7` regression tests (`+40` assertions) | `0` | `.runtime/business-workflow-audit/final-phpunit.log` |
| Python Security / DR / Stripe Tooling (`python3 -m unittest discover -s tests -p 'test_*.py' -v`) | `25/25` passed (`0.68 s`) | **`25/25` passed (`0.66 s`)** | Same (`0` regressions) | `0` | `.runtime/business-workflow-audit/final-python.log` |
| Laravel Pint (`./bin/php vendor/bin/pint --test`) | `passed` | **`passed`** | Clean | `0` | `.runtime/business-workflow-audit/final-pint.log` |
| Vite Production Build (`npm run build`) | `passed (2.25 s)` | **`passed (1.51 s)`** (`app-CyURfUwI.css`) | Fresh bundle | `0` | `.runtime/business-workflow-audit/baseline-vite-build.log` (rebuilt post-fix) |
| Composer Validate (`composer validate --strict`) | `valid` | `valid` | No `composer.json` edits | `0` | `.runtime/business-workflow-audit/baseline-composer-validate.log` |
| Stripe Status Guard (`./bin/stripe-test-status`) | Exit `141` (`DEF-10` SIGPIPE) | **Exit `0`** (clean report; Stripe CLI unauthenticated & `STRIPE_SECRET` missing) | Fixed | `0` | `.runtime/business-workflow-audit/final-stripe-status.log` |
| NPM Audit (`npm audit`) | `0 vulnerabilities` | `0 vulnerabilities` | Clean | `0` | `.runtime/business-workflow-audit/baseline-npm-audit.log` |
| Composer Security Audit (`composer audit`) | **FAILED — 8 advisories across 6 packages** | **FAILED — 8 advisories across 6 packages** *(unpatched; dependency edits require approval)* | Open (`BLK-02`) | `1` | `.runtime/business-workflow-audit/baseline-composer-audit.log` |

---

## 2. New Regression Tests Added (`tests/Feature/BusinessWorkflowAuditRegressionTest.php`)

7 targeted PHPUnit feature tests (`40` assertions) were added specifically to prevent regressions on defects discovered during this audit:

1. `test_corporate_stripe_status_view_links_to_company_portal_receipt_and_payment_routes` (`DEF-02`)
2. `test_throttled_public_and_company_routes_use_distinct_limiter_prefixes` (`DEF-03`)
3. `test_session_venue_or_schedule_update_dispatches_reschedule_notifications_for_company_cohorts` (`DEF-04`)
4. `test_stripe_payment_failure_dispatches_payment_failed_notification` (`DEF-05`)
5. `test_company_payment_view_displays_stored_cohort_rate_after_participant_withdrawal` (`DEF-06`)
6. `test_payment_csv_export_reports_zero_paid_amount_for_non_settled_payments` (`DEF-07`)
7. `test_completion_report_excludes_withdrawn_participants_and_receipt_uses_company_snapshot` (`DEF-08`)

---

## 3. Isolated Audit Sandbox Verification Runs (Separate from PHPUnit)

- **Phase A Real-Browser Playwright E2E + Filament + RBAC + 5 Viewports + 15-Screen `axe-core`:**
  - Log: `.runtime/business-workflow-audit/final-phase-a.log` & `e2e-results.json`
  - Result: **`67` checks executed -> `63` PASS, `2` PARTIAL (`IND-03`, `UX-THEME`), `1` BLOCKED (`IND-11`), `1` MISSING/FAILED (`TRN-02`)**
  - `axe-core` WCAG 2.1 AA: **`0` violations across all `15` audited screens (`354` rule passes)**
  - Uncaught JS `page_errors`: **`0`**
- **Phase B Real Multi-Process Concurrency, Webhooks, Withdrawals, Refunds, Certificates & Outbox:**
  - Log: `.runtime/business-workflow-audit/final-phase-b.log` & `backend-audit-results.json`
  - Result: **`44` checks executed -> `43` PASS, `1` PARTIAL (`REP-01`)**
- **Exact Final PHPUnit Command Output:**
  ```json
  {"tool":"phpunit","result":"passed","tests":609,"passed":609,"assertions":4210,"duration_ms":65389}
  ```
- **Exact Final Pint Command Output:**
  ```json
  {"tool":"pint","result":"passed"}
  ```
