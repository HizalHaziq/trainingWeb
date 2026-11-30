# Post-migration regression results

10 November 2026, Asia/Kuala_Lumpur. All results below were run during stabilization after the approved Symfony patch update.

| Check | Actual result |
| --- | --- |
| Composer strict validation | PASS |
| Composer installed platform requirements | PASS |
| Composer audit | PASS: zero advisories / abandoned packages |
| npm audit | PASS: zero vulnerabilities |
| Vite production build | PASS |
| Laravel Pint dirty files, agent format | PASS |
| Publishable source/report secret scan | PASS |
| Targeted authorization/proxy/security/Stripe tests | 84 passed / 350 assertions |
| Complete PHPUnit | **395 passed / 1,981 assertions; zero failures, errors or skips** |
| Python recovery/listener/status tests | **14 passed**, including two new listener guard regressions |
| Existing Phase 13 current-origin smoke | **170 checks passed** |
| Public page matrix: 16 surfaces × four widths × light/dark | **128 checks passed** |
| MIROS interaction checks | **27 passed** |
| Authenticated admin matrix: four widths | **64 checks passed** |
| Development admin and private media probes | **19 checks passed** |
| Fictional isolated training create/read/update/archive and reopened-editor check | **5 passed** |
| Existing browser accessibility/theme/keyboard suite | **9 tests passed** |
| Actual local invalid webhook signatures | HTTP 400 on development and staging |
| Original media references | 34/34 present |
| Original storage preservation | 531 files checked; zero changed/missing |
| Original business data | Zero changed business tables against the fresh baseline |

The browser groups total **413 checks**, plus nine accessibility tests. The previous 249-check recovery figure used a different scope. This run expanded four-width coverage and moved private download side effects to isolated copies. The live-origin Phase 13 suite omitted its twelve certificate/download checks against original staging; equivalent privacy/PDF probes ran on isolated data instead. No test was deleted or assertion weakened.

The initial legacy accessibility run had two failures caused by obsolete `.desktop-navigation` / `#mobile-navigation` selectors from before the MIROS redesign. Updated both tests to use the current named navigation, open the appropriate dropdown, and exercise the same visibility/Escape/navigation assertions. All nine tests passed afterward; no UI code changed.

An exploratory receipt probe incorrectly expected 404 for an anonymous receipt. The implemented contract redirects to registration verification with HTTP 302 and no PDF. The corrected final probe checks authorized HTTP 200 PDF and anonymous 302 to verification, matching the controller. Initial evidence is retained separately. A training archive assertion initially ran before its asynchronous save completed; reopening the editor and reading the database verified the persisted updated title, MYR 25.00 fee and archived status.

The old QA fixture setup also assumed a future session was bookable and a staging-specific certificate existed in development. Fixture selection was adapted to actual open/scheduled sessions and an existing development certificate in the disposable copy. No recovered record or production behavior was changed to accommodate setup assumptions.

PHPUnit used `company_training_testing` with its restricted testing account and the existing non-testing target guard. Browser writes, reservation expiry and PDF metadata changes used `company_training_postmigration_testing` / `company_training_postmigration_stage_testing`, isolated storage and safe mail. Read-only public/admin smoke used the actual development/staging/HTTPS origins.

Screenshots/results and logs are under `.runtime/post-migration-stabilization/browser/`; PHP results are in `phpunit.log` and `phpunit.xml`. The evidence folder is private/ignored. Local HTTPS uses the existing self-signed rehearsal certificate and explicitly ignores trust errors; this is not a public TLS certification claim.
