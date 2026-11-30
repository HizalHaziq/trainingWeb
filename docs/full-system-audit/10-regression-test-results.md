# Regression results and verification limits

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

## Current results

| Check | Actual result | Evidence |
|---|---|---|
| Composer strict validation | PASS | [output](evidence/composer-validation.txt) |
| Composer security audit | PASS, zero current advisories | [JSON](evidence/composer-audit.json) |
| npm audit | PASS, zero vulnerabilities | [JSON](evidence/npm-audit.json) |
| Pint, non-modifying check | PASS | [JSON](evidence/pint-check.json) |
| Vite production build | PASS; output redirected inside audit evidence | [output](evidence/build.txt) |
| PHPUnit final complete suite | **395 passed; 1,981 assertions; 0 failed / errors / skipped** | [summary](evidence/phpunit-final.txt), [JUnit](evidence/phpunit-final.xml) |
| Public page/axe/theme/reflow matrix | **128 passed**: 16 surfaces × four widths × two themes | [results](evidence/browser-results.json) |
| Public interaction checks | **27 passed** | [results](evidence/interaction-results.json) |
| Existing accessibility browser suite | **9 tests passed** | [output](evidence/browser-accessibility.txt) |
| Role boundary probes | **8 passed** | [results](evidence/role-access.json) |
| Admin rendering/reflow matrix | **64 passed**: 16 surfaces × four widths | [results](evidence/admin-matrix.json) |
| Required browser journeys | **6 PASS, 1 FAIL, 1 BLOCKED** | [results](evidence/journeys.json) |
| Original-file/business-data preservation | PASS | [results](evidence/preservation.json) |
| Referenced media existence | 34 checked, zero missing | [results](evidence/media.json) |
| Existing backup SHA256 verification | Eight of eight matched | recovery-freshness.json; private source archives retained |

Browser check aggregate: **236 passed, zero failed** across the five matrix/suite rows (128+27+9+8+64). Journeys are counted separately because they overlap those checks: six passed, one failed, one blocked. Do not add journeys, PHPUnit assertions, dependency commands, or database rows into a misleading single test total.

Historical 395 tests/1,981 assertions is reproduced exactly. Historical “249 browser checks” came from a different collection/run; this audit uses 236 explicitly enumerated checks plus eight journeys. This is not a claim that thirteen old checks regressed or that every old script was rerun unchanged.

## Initial failures and harness corrections

No source test was disabled or edited.

1. Initial custom-database PHPUnit execution: 394 passed, one concurrency case failed. The worker inside `tests/Feature/RegistrationLifecycleAndConcurrencyTest.php:292–334` explicitly selects `company_training_testing`, while the newly restricted audit account had access only to the new audit schemas. This was an isolation-harness compatibility failure. Verified the pre-existing training_test account grants only its disposable testing schema, used an evidence-only XML configuration with that account/database, and reran the whole suite: 395 pass. No recovered business database was permitted.
2. Initial carousel interaction assumed banners in staging, but the cloned database had none. The fallback was valid. Added fictional banners only in the disposable copy, reran all 27 interactions, and separately verified fallback rendering.
3. Training/session browser harness initially selected a hidden/zero-height modal wrapper and then an ambiguous Create button. Correctly target the session fields and submit button; the browser created a session and published the programme. No app repair was required.
4. Admin matrix initially guessed `/admin/settings`; it returns 404 because the actual route is `/admin/website-settings`. Verified the route list and reran the four affected checks: all pass. No existing dead navigation link to the guessed route was found.
5. Approval harness initially looked for a dialog and Approve button; the confirmation is an **alertdialog** with **Confirm**. An immediate database read on modal-close preceded asynchronous completion. Subsequent database verification showed awaiting_payment / rejected. This was observation timing, not a failed business action.
6. Survey harness initially assumed radio inputs; the actual controls are star buttons. Used actual controls and verified anonymous feedback in admin.
7. Repeated isolated logins encountered normal authentication rate limiting. Reused a legitimately authenticated browser session rather than bypassing login or clearing the limiter.

Raw initial harness logs remain private under `.runtime/full-system-audit-20261112/private/`. Final published artifacts contain the corrected, enumerated outcomes. These harness failures are not included as application defects.

## Coverage and limits

The complete suite exercises concurrency, overselling, same-key retries, transaction rollback, reservation expiry, gateway fakes, webhook signing/replay/idempotency, amount checks, refunds, receipts, RBAC, upload restrictions, attendance token validation, certificate access, evaluations, reports, notifications, and media lifecycle. All passing tests verify their particular fixtures; the newly reproduced sequences show missing regression cases.

No genuine Stripe checkout, bank settlement, production mail delivery, physical QR-camera device scan, live gateway refund, or latest-old-volume comparison was verified. Staff CRUD/actions were source-reviewed and covered by existing tests; browser actions are itemized in the admin report. A successful page matrix does not certify every button on every record/state.

## Isolation and preservation

Browser writes used `company_training_audit_browser_20261112_testing`, a copied staging dataset plus fictional audit fixtures. The additional audit schema and test account are restricted to disposable test schemas; final PHPUnit used the existing dedicated `company_training_testing` account/schema because its subprocess is hardcoded there. Storage was redirected with `LARAVEL_STORAGE_PATH`; mail was array, external payments disabled, queues synchronous for browser actions. Original `.env*`, keys, accounts and source tests were not edited.

576 pre-existing file fingerprints are unchanged. All 92 original dev/staging table digests were rechecked: **zero business-table changes**; only development sessions changed through normal HTTP checks. All 531 files present in the pre-stabilization storage archive still exist and match their archived content. This is an archive comparison, not an invented audit-start storage snapshot.
