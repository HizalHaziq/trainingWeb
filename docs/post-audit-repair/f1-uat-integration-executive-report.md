# F1 isolated UAT integration — executive report

Date: 13 November 2026 (Asia/Kuala_Lumpur). Overall status: **PARTIALLY VERIFIED — BLOCKED**.

The actual Laravel/Filament application was copied into `.runtime/f1-uat-app/`. Assessment backend, workflow schema, and real Filament completion actions were implemented there. The normal application's source, routes, migrations, environment key, administrator credentials, business records, original PDFs, and public/private assets were preserved. **The complete preservation requirement failed:** the normal development database cache table changed and the original Laravel log received one appended exception. Testing stopped on discovery. No repair, cache restoration, log truncation, deployment, operational activation, certificate versioning, external payments/mail, or scheduler installation was performed.

The UAT application used independent copied dependencies, storage, application key, sessions/cache, fictional data, and a separate MySQL 8.4.13 process/datadir on port 33061. Application credentials had grants only on that process's disposable UAT/testing schemas; those credentials could not authenticate on the recovered server. Both UAT HTTP and database processes were stopped. The application-level storage guard proved too late to prevent exception logging under an intentionally invalid storage configuration. A passing configuration check therefore does not establish safe failure behavior.

## Actual acceptance status

| Requirement | Actual status | Evidence |
|---|---|---|
| Real Filament assessment UI integrated | PARTIALLY VERIFIED: source and successful Livewire lifecycle test; no completed browser journey or screenshots | [Workflow report](f1-uat-filament-workflows.md), [browser report](f1-uat-browser-evidence.md) |
| Authorized score entry | PARTIALLY VERIFIED: Training Administrator and Super Administrator exercised in service/Livewire tests | [Test results](f1-uat-test-results.md) |
| Two-person approval | PARTIALLY VERIFIED: server and real Livewire component tests pass; two-account Chromium journey incomplete | [Test results](f1-uat-test-results.md) |
| Self-approval denied | PARTIALLY VERIFIED: service approval/rejection and forged Livewire approval refused without mutation; browser incomplete | [Focused results](evidence/f1-uat/phpunit-focused-pass.json), [latest summary](evidence/f1-uat/phpunit-incomplete-runs-summary.json) |
| Missing passing score blocked | PARTIALLY VERIFIED: null/out-of-range entry, approval, eligibility and training form checks pass | [Test results](f1-uat-test-results.md) |
| Silent 60% fallback removed in UAT | PARTIALLY VERIFIED: service fallback and form default removed; normal source deliberately retains original behavior | [Implementation](f1-uat-implementation.md) |
| Approved failing score blocks certificate | PARTIALLY VERIFIED: 74.99 versus 75.00 and 0.00 tests pass; browser incomplete | [Test results](f1-uat-test-results.md) |
| Non-assessed training preserved | PARTIALLY VERIFIED: focused issuance tests pass; browser incomplete | [Focused results](evidence/f1-uat/phpunit-focused-pass.json) |
| Score amendments audited | PARTIALLY VERIFIED: old/new scores, reason, reset and independent reapproval tests pass | [Test results](f1-uat-test-results.md) |
| First-time certificate issuance works | PARTIALLY VERIFIED: protected PDF/verification checks pass; full browser flow incomplete; orphan PDF overwrite risk unresolved | [Implementation](f1-uat-implementation.md), [test results](f1-uat-test-results.md) |
| Certificate reissue remains disabled | PARTIALLY VERIFIED: existing certificate refusal and unchanged identity/PDF tests pass | [Implementation](f1-uat-implementation.md) |
| Original business data preserved | PARTIALLY VERIFIED: business tables, PDFs, assets, accounts unchanged; overall preservation FAILED for original cache and log | [Preservation report](f1-uat-preservation-report.md) |
| Stage 2A certificate schema inactive | PARTIALLY VERIFIED: certificate-versioning migration not installed; schema rehearsal confirms inactive | [Schema review](f1-uat-schema-review.md) |
| External services not activated | PARTIALLY VERIFIED: array mail, simulated payment, HTTP/Stripe egress guards; no external provider credentials | [Preservation report](f1-uat-preservation-report.md) |

## Verification limits and disposition

A focused run passed **67 tests / 231 assertions** (38 new assessment tests plus 29 existing certificate/evaluation tests). After five additional real Filament tests were added, the last assessment run was **43 tests: 42 passed, 1 failed / 173 assertions**. The failure concerns visible validation-message rendering; its regex validation assertion passed. These overlapping runs must not be added together. A full-suite attempt during source integration was not a valid final baseline: 458 tests, 455 passed, 3 failed, 2,477 assertions. No successful final full suite, concurrency execution, eight browser journeys, mobile accessibility acceptance, or final complete formatting check exists. Composer and npm audits returned no vulnerabilities; Vite built with unresolved static-asset warnings.

Provisional rules were implemented conservatively, including independent entrant/submitter review, one attempt, exact percentage validation, explicit thresholds, finalized attendance, audited amendments, and no unapproved-Boolean or assessment exemption bypass. Only covered branches are verified; unexecuted boundary/concurrency tests are explicitly listed in the test report.

**Ready for formal company UAT sign-off: NO.** Resolve the preservation incident and safety boundary, complete UI validation/browser/concurrency/full regression evidence, and address inherited PDF-write limitations first. Future promotion files and sequence are proposed in [the promotion plan](f1-uat-promotion-plan.md); it was not executed.

**BLOCKED — FORMAL COMPANY F1 POLICY APPROVAL REQUIRED** for any normal operational activation. This task supplied isolated implementation authorization only. Production deployment: **NOT AUTHORIZED; none performed**. Certificate versioning remains under F2/F3.
