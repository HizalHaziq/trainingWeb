# F1 UAT real-browser evidence

Status: **BLOCKED**. No complete browser acceptance journey is claimed.

Date: 2026-11-13, Asia/Kuala_Lumpur. The attempted browser target was the real isolated Laravel/Filament application in `.runtime/f1-uat-app`, served on loopback port `8031`, with the disposable `company_training_f1_uat` database on the independent MySQL server at port `33061`.

## Actual completed preparation and observations

- A guarded factory fixture script created four explicitly fictional staff accounts (two authorized assessment administrators, Registration Staff and Finance Staff) and eight synthetic course/session/participant scenarios: passing, failing, missing threshold, non-assessed, amendment, partial attendance, unfinalized attendance and concurrent review.
- Credentials were written only to private runtime metadata with mode `0600`; they are not included in this report or shared evidence. Real participant PII was not cloned.
- Chromium was launched using the installed Playwright Python package. The login screen was opened and synthetic Admin A credentials were submitted.
- The first inspection attempt navigated before the asynchronous login flow settled and ended with `Page.goto: net::ERR_ABORTED`. This is an incomplete smoke attempt, not a demonstrated assessment failure.
- A second attempt added a login URL wait. Server request logs show requests to the administration dashboard, Training completions and Livewire update endpoint. Execution was interrupted before the script returned its component/modal assertions or saved a screenshot.
- No assessment draft, approval, rejection, amendment, certificate issue or public verification browser journey completed. No two-account browser approval, mobile viewport or keyboard assertion completed.

## Acceptance journeys

| Requested journey | Actual status | Evidence limitation |
|---|---|---|
| 1. Passing score → Admin B approval → certificate PDF → public verification | **BLOCKED** | Fixture exists; browser journey not completed |
| 2. Approved failing score blocks issue action | **BLOCKED** | Fixture exists; browser journey not completed |
| 3. Self-approval denied | **BLOCKED** | Backend/component coverage exists separately; no completed browser assertion |
| 4. Missing passing threshold warning and blocked issue | **BLOCKED** | Fixture exists; browser journey not completed |
| 5. Audited amendment and independent reapproval | **BLOCKED** | Fixture exists; browser journey not completed |
| 6. Non-assessed course initial certificate | **BLOCKED** | Fixture exists; browser journey not completed |
| 7. Unauthorized staff forged assessment action | **BLOCKED** | Component/service coverage exists separately; no completed browser assertion |
| 8. Mobile 390px readable and keyboard accessible | **BLOCKED** | New responsive source present; no viewport or keyboard verification |
| Stale simultaneous approvals and logout/session boundaries | **BLOCKED** | No completed browser assertion |

Completed browser journeys: **0 of 8**. Completed browser acceptance assertions saved to a result artifact: **0**. Screenshots produced by this integration run: **0**. Browser console/page/5xx counts were not collected to completion and cannot be represented as zero errors.

## Runtime artifacts and stop reason

The non-public `.runtime/f1-uat` directory contains `seed-browser.php`, private `browser-fixtures.json`, and `browser-server.log`. The logs show attempted real application access but do not prove any browser acceptance journey. Previous prototype screenshots/results are excluded from this integration's evidence.

An isolation negative-path check rejected an original-storage path, but its exception handler appended to the original application log. Under the request's preservation rule, all mutating tests and browser work stopped. The UAT application server, browser workers and disposable MySQL process were terminated; they were not restarted to complete evidence. The original log was not truncated or silently repaired.

The unresolved component error-message rendering check is documented in `f1-uat-filament-workflows.md`. Formal company F1 approval, resolution/review of the preservation discrepancy, a safe authorization to resume, completion of all real browser journeys and a clean final regression are still required. No deployment occurred.
