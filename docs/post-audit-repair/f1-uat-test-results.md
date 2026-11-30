# F1 isolated UAT — actual test results

Date: 13 November 2026 (Asia/Kuala_Lumpur). Status: **PARTIALLY VERIFIED — BLOCKED**. Write-based testing stopped on preservation discrepancies; the isolated server/database were shut down.

All executed PHP application tests used the copied application's MySQL `company_training_testing` on independent port 33061, not the identically named database on the recovered server. The browser schema was `company_training_f1_uat`, also on 33061. Original application tests were not run against either recovered business schema.

| Execution | Actual result | Evidence |
|---|---|---|
| Initial full-suite attempt during editing | 458 tests, 455 passed, 3 failed, 2,477 assertions; NOT a successful baseline or final regression | [Sanitized summary](evidence/f1-uat/phpunit-incomplete-runs-summary.json) |
| Isolation config correction checks | 23 tests passed, 105 assertions | [Exact passing log](evidence/f1-uat/phpunit-isolation-config-pass.json) |
| Assessment plus existing certificate/evaluation suite | 67 tests passed, 231 assertions; 38 assessment + 29 existing tests | [Exact passing log](evidence/f1-uat/phpunit-focused-pass.json) |
| Last assessment run, after five additional Filament tests | 43 tests, 42 passed, 1 failed, 173 assertions | [Sanitized summary](evidence/f1-uat/phpunit-incomplete-runs-summary.json) |
| Full final suite and named privacy/registration concurrency/attendance/auth regressions | BLOCKED; not completed after integration | No passing final log |
| New simultaneous assessment approval test | BLOCKED; authored and syntax checked, never executed | `F1AssessmentConcurrencyTest.php` in UAT copy |
| New policy boundary tests | BLOCKED; 13 cases authored and syntax checked, never executed | `F1AssessmentPolicyBoundaryTest.php` in UAT copy |
| Real Chromium journeys/mobile accessibility/logout/stale browser tests | BLOCKED; no completed journeys | [Browser evidence](f1-uat-browser-evidence.md) |
| Composer security audit | Exit 0, advisories [], abandoned [] | [Audit](evidence/f1-uat/composer-audit.json) |
| npm security audit | Exit 0, all vulnerability severity counts 0 | [Audit](evidence/f1-uat/npm-audit.json) |
| Vite build | Exit 0; warnings for two font paths and institutional-pattern.svg unresolved at build time | [Build log](evidence/f1-uat/vite-build.log) |
| Laravel Pint | Backend/UI files formatted during implementation; final complete pass including root-authored tests NOT completed after stop | Not full formatting acceptance |

The runs overlap; do not sum their test/assertion counts. Previous prototype totals (14 tests/186 assertions and 25 browser checks) are historical evidence only and do not prove this integration.

## Covered passing behavior

The focused tests cover malformed/out-of-range/precision score rejection; exact 0.00, 74.99, 75.00 and 100.00 boundaries; missing/out-of-range thresholds; draft/submission approval gates; self-approval and self-rejection; rejection/correction/resubmission with attempt one; meaningful amendment reasons; old/new amendment audit; independent reapproval; unauthorized registration/finance/participant roles; forged registration-staff Livewire action HTTP403; anonymous login redirect; ended/finalized/present attendance gates; partial/missing/future attendance refusal; stale revision refusal; unapproved Boolean/exemption refusal; first certificate private PDF generation and public redaction; safe reissue refusal; post-certificate amendment refusal; non-assessed issuance; and programme-form required threshold preservation.

In the last assessment run, real Filament component tests also passed save->submit->second actor approval, stale open approval modal refusal, self-approval forgery without audit mutation, and cross-session participant refusal.

One existing UAT certificate test fixture was changed to enter, submit and independently approve its passing score before retaining its original positive eligibility assertions. It now additionally asserts that unapproved submission is ineligible. No original test file or original security control was edited.

## Failed and incomplete verification

The latest failed test is `F1AssessmentIntegrationTest::test_real_filament_score_form_rejects_invalid_precision`: `assertHasFormErrors(['score' => 'regex'])` passed, but the subsequent `assertSee` of the custom message failed in root rendered HTML. Native Filament action modal hosting exists through the inherited page component; missing host is not established. Whether the message renders in the browser modal partial remains unresolved because browser testing stopped. The failure was not removed, weakened, or labeled passed.

The initial full run overlapped incomplete code and a scaffold test: one missing model relationship and two isolated configuration mismatches caused its three failures. The demo flag and environment handling were corrected in the UAT copy and related config tests passed, but no later successful full regression exists. Early narrow runs also failed before the new migration schema was finalized; only the independent disposable test database was rebuilt. Those setup failures remain in `.runtime/f1-uat/` and are not acceptance evidence.

Still unexecuted: true parallel approval serialization, all mutation-role boundaries, manual completion review preservation, threshold drift before/after approval, entrant/submitter anti-laundering, locked/attempt-state compatibility, all eight browser journeys, mobile keyboard/accessibility, final broad regression, and final formatting. File-level exclusive/no-overwrite PDF safety is an unresolved inherited issue described in [implementation](f1-uat-implementation.md).
