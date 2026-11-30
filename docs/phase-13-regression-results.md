# Phase 13 — Regression and verification results

Final checks: 2 November 2026, Asia/Kuala_Lumpur. Original local databases and persistent MySQL volume retained. Evidence is private under `.runtime/phase-13/`.

| Check | Actual result | Classification / evidence |
| --- | --- | --- |
| Pre-change PHPUnit baseline, 31 October | 366 passed / 1,884 assertions | PASS — `baseline-tests.log` |
| Final complete PHPUnit suite | **392 passed / 1,966 assertions**, 49.527 seconds | PASS — `full-tests-final.log`, `phpunit-final.xml` |
| Security/payment/certificate targeted run during remediation | 111 passed / 431 assertions | PASS at that intermediate revision — `security-tests.log` |
| Later storage/certificate/media targeted run | 49 passed / 156 assertions | PASS — `storage-security-tests.log` |
| Final local browser smoke | **182 checks passed, zero failed** | PASS — `browser/results.json`; development/staging/HTTPS, 390/1440 pixels |
| Recovery-script offline regression | 5 tests passed | PASS — `recovery-tool-tests.log` |
| Stripe listener guard offline regression | 5 tests passed; fake CLI only | PASS — `listener-guard-tests.log` |
| Laravel Pint dirty formatting | Passed; formatting fixes applied | PASS — `pint-dirty-final.log` |
| Composer strict validation | Valid | PASS — `composer-validate.log` |
| Composer audit | No advisories or abandoned packages reported | PASS — `composer-audit.json` |
| npm audit | Zero reported vulnerabilities | PASS — `npm-audit.json` |
| Vite production build | Passed; staged assets generated | PASS — `vite-build.log`; no dependency changes |
| Publishable source/report credential scan | No matches | PASS — `secret-scan-publishable.log`; heuristic guard, not universal DLP certification |
| Repeated binlog archival | 15 closed segments validated; active excluded | PASS — `binlog-shipping-final.log`, `binlog-shipping-repeat.log` |
| Corrected isolated PITR replay | Matching Oracle MySQL 8.4 reader unavailable | BLOCKED — `pitr-drill-final.log`; no unsafe shared-server replay |
| Fresh genuine replacement Stripe event/hosted checkout | Not executed; credentials contained | BLOCKED — owner revocation/replacement pending |
| Stale exposed signatures against actual development/staging HTTP endpoints | Both returned 400; financial and webhook tables unchanged | PASS — `stale-signature-final.json` |
| Final sensitive-file/health probes | 18 checks passed across all three services, including encoded traversal denial | PASS — `file-health-final.json` |
| Fresh private demonstration credential login | Passed over HTTPS after password reset | PASS — `demo-login-final.json` |
| Data/file preservation | No unexpected original business changes; **182 original storage files match backup** | PASS — `preservation-final.json`; intentional staging credential/runtime changes recorded |
| Company acceptance / public deployment / live payments | No human authorization provided; no deployment or real charge | BLOCKED for launch; live disabled |

The final suite adds 26 tests and 82 assertions relative to the verified baseline. Existing security expectations were changed only where confirmed defects required authorized access: certificate PDF download now authenticates authorized staff, and the pending Billplz return test authenticates the registration owner. New negative cases cover previously unprotected access. Tests were not weakened to obtain a green result.

## Behavior covered

The full suite includes authentication/reset/audit and role denials; Filament/Livewire authorization; upload/content/path protections; registration/company workflows and MySQL booking concurrency; server-calculated fees; reservation expiry; Stripe test checkout and webhook signature/amount/currency/idempotency/failure/refund behavior; private receipts; attendance and certificate eligibility/verification; reporting and exports.

Phase 13 adds direct/proxy header spoofing and rate-limit regressions, invalid proxy configuration, HTTPS favicon generation, certificate ownership/verified-email/expiring signatures, pending Billplz privacy, forged completion mutations, future completion finalization denial, all-step registration validation, privacy acknowledgement, formula-neutralized CSV data, staging seeder refusal same-filename storage isolation, and server-generated registration retry-key locking.

Browser checks cover public discovery/status/portfolio pages, authenticated administrative navigation, responsive reflow, JavaScript errors, HTTPS assets/session cookies, authorized fictional PDF downloads, anonymous denial and masked public certificate verification. Browser external requests are blocked. These are smoke checks, not exhaustive manual UAT or a new accessibility certification.

## Honest limits

Stripe SDK tests mock provider responses and use synthetic HMAC keys. They prove application behavior, not successful new external transactions. Historical Stripe settlement records were preserved, but post-replacement genuine verification remains blocked. Self-signed local HTTPS does not prove trusted production TLS, certificate renewal or ingress protection. Offline archival tests do not establish offsite recovery or operational RPO/RTO. No real participant notification, public deployment, live payment, production attack or human signature occurred.
