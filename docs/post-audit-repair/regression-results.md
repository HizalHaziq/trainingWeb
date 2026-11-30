# Stage 1 regression results

12 November 2026 · `/home/hizal/trainingWeb` · Targeted Stage 1 repair. Original audit evidence is preserved. No recovered schema migration, historical business-data repair, external customer email, live payment, provider activation or public deployment was performed.

## Baseline and final collections

| Collection | Before / final actual result | Evidence |
|---|---|---|
| Full application PHPUnit baseline | 395 passed, 1,981 assertions | [baseline](evidence/phpunit-baseline.txt) |
| New initial targeted reproduction collection | 27 ran: 18 failed, 9 passed; zero errors after fixture correction | [sanitized summary](evidence/reproduction-summary.json) |
| Additional stale-dialog reproduction | Both cases failed before dialog-state fix | same summary; raw failure output retained privately |
| Final full application suite | **435 passed, 2,147 assertions; zero failures/errors/skips** | [summary](evidence/phpunit-final.txt), [JUnit](evidence/phpunit-final.xml) |
| Separate versioning proposal | 9 passed, 29 assertions | [summary](evidence/versioning-proposal.txt) |
| Python security tools | 9 passed | [output](evidence/security-after.txt) |
| Public page/theme/axe/reflow matrix | 128 passed | [results](evidence/browser-results.json) |
| Public interaction checks | 27 passed | [results](evidence/interaction-results.json) |
| Existing accessibility browser suite with explicit private credentials | 9 passed | [output](evidence/browser-accessibility.txt) |
| Admin responsive/rendering checks | 64 passed | [results](evidence/admin-matrix.json) |
| Browser role probes | 8 passed | [results](evidence/role-access.json) |
| Targeted privacy/completion/PDF/verification/safe-reissue checks | 8 passed after isolation correction | [results](evidence/stage1-journeys.json) |
| Additional real confirmation-dialog checks | 4 passed, including two-tab stale rejection | [results](evidence/registration-decisions.json) |
| Approved original account rotation | Login, three authorized pages, logout; old credential rejected, other accounts unchanged | [results](evidence/rotation.json) |
| Composer audit / npm audit | Zero current advisories/vulnerabilities | [Composer](evidence/composer-audit.json), [npm](evidence/npm-audit.json) |
| Vite build, isolated output | PASS; no replacement of original public/build | [output](evidence/build.txt) |
| Pint dirty/scoped formatting | PASS after formatting targeted changed PHP files | [output](evidence/pint-final.json) |
| Current secret scan | PASS | [output](evidence/secret-scan.txt) |

The historical 236-browser collection is reproduced (128+27+9+64+8); twelve targeted repair checks and five rotation checks are reported separately because coverage overlaps. Proposal/Python counts are separate from the 435 application tests. The original eight whole-site journeys were not all re-executed as a new eight-journey certification; relevant registration/admin/certificate paths were rerun. The previously failing certificate journey now passes; genuine Stripe-hosted TEST checkout is still **BLOCKED**, not counted as success.

## New regression coverage

Six new PHPUnit files add **40 cases**: registration privacy (6), transitions/Livewire dialogs (11), completion (14), certificate safety (2), real MySQL administrative concurrency (4), and signed payment/decision interleavings (3). The existing weak reissue test was strengthened for identity preservation at the explicit schema gate; no source test was skipped, disabled or deleted.

The four MySQL administrative races use independent processes and a reviewed-state barrier; the old simultaneous last-seat booking test also passes. Locally signed Stripe interleavings retain one transaction/receipt and correct terminal/review states. These are local/mocked tests, not genuine provider-hosted payment evidence.

## Failure accounting and test-harness corrections

Failures were used to establish defects, not concealed. Raw failure logs remain private because they can contain HTML/session tokens or model attributes. Published summaries contain test names/counts and fictional screenshots only.

- Initial new past-session fixture inherited a future deadline and correctly hit sessions_deadline_valid. Corrected the fixture before the final pre-fix 27-case reproduction; no application constraint was removed.
- Initial preservation assertions compared a newly created model with a freshly loaded row containing database defaults. Corrected baseline reads with fresh(); did not weaken value-preservation expectations. The 18 initial failures are test outcomes, not 18 independent defects.
- The scanner originally missed the original environment-default pattern; new tests reproduced this. Expanded patterns briefly flagged password broker/token-table **names**, which are not credentials. Added a negative test and refined sensitive-key matching rather than changing application config.
- Filament 5 mounted action tests use setActionData() followed by callMountedAction(); an initial unsupported named parameter was corrected against installed source before recording the genuine two failing stale-dialog cases.
- New concurrency fixtures initially lacked the company required by the real database check, then cleanup used soft deletion for Training. Corrected fixture/isolated cleanup; final four process races pass. No business database was involved.
- Prototype rollback preflight initially violated strict GROUP BY and a JSON object comparison depended on key order. Corrected before final proposal tests and successful down/up rehearsal.
- An initial browser role harness had only two credential roles. Added explicit private existing staging-copy credentials for the remaining roles; final eight checks pass. No hidden admin was created.
- **Storage incident:** the HTTP environment override did not establish the intended Laravel storage globals. One test PDF overwrote an original file. The fingerprint check caught it, exact backup content was restored, explicit storage-path/database assertions were added to the private router, and the affected journey was rerun. All 803 original storage fingerprints now match; zero new original storage files. [Details](evidence/storage-isolation-correction.json).

## Isolation, preservation and limits

Final application PHPUnit uses the pre-existing restricted training_test account and dedicated company_training_testing schema, required by the existing hardcoded concurrency subprocess. Browser writes use company_training_stage1_browser_testing; the prototype uses a different dedicated versioning schema. Original databases are never migrated/freshened/wiped. Mail is array, provider clients are mocked/stray requests prevented, and browser external payments remain disabled. The private browser router now verifies its configured DB and storage roots for every request.

Fresh SQL backups of both originals were restored into separate disposable schemas and all table digests verified. [Backups](evidence/backups.json). Source/config/audit/storage fingerprints and all 92 original table digests were checked again. Only targeted source/test files changed, plus the approved original administrator credential state and normal audit/cache/session activity. No original historical registration, payment, participant, completion or certificate row changed. [Final preservation](evidence/preservation.json).

No actual Stripe account/checkout/refund, external mail delivery, production deployment, physical QR-camera scan, company grading policy or latest old-volume recovery was verified by this stage. No successful local test is represented as those external acceptances.
