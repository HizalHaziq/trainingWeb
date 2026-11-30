# Phase 13 — Security hardening, acceptance and launch assessment

Completed local implementation and verification on **2 November 2026**, Asia/Kuala_Lumpur; initial investigation began 31 October. **Public launch remains NO-GO.** Company acceptance has not been granted.

## Workspace verification on 30 November 2026

This checkout contains all nine Phase 13 reports and subsequent MIROS release-readiness, operational workflow, and admin registration updates. The results below apply to this checkout. The earlier results remain in the historical sections.

- **Local regressions passed.** The PHPUnit suite passed 593 tests and 4,085 assertions against a disposable, socket-only Oracle MySQL 8.4.13 instance. The Python suite passed 25 tests. Targeted Pint formatting, Composer strict validation, and the Vite production build passed. npm reported zero vulnerabilities.
- **Browser rehearsal passed.** Chromium passed 174 checks at 390 and 1440 pixels across disposable development, staging, and local HTTPS endpoints. Staff login, admin navigation, secure session cookies, authorized certificate download, anonymous download denial, and masked certificate verification passed. The rehearsal programme was visible in staging and returned 404 in development.
- **Development Stripe containment was restored.** The configured test API credential matched the previously recorded incident fingerprint. It was removed from the private development environment file. Staging had neither a Stripe API key nor a webhook signing secret configured. Upstream revocation and a fresh Stripe sandbox delivery remain pending. [Credential remediation](phase-13-stripe-secret-remediation.md)
- **Release and verification safeguards were tightened.** The PHP test guard checks the database and driver Laravel resolves after applying the connection URL. The credential scanner now covers deployment files and environment templates and reports only locations. The placeholder-only production environment template is eligible for version control, and the local runtime directory is owner-only.
- **Local point-in-time recovery passed.** A native Oracle MySQL 8.4.13 rehearsal verified that a separate server could restore the backup and replay only the intended transaction. The Podman wrapper, offsite recovery, and operational RPO and RTO remain unverified. [Disaster recovery evidence](phase-13-disaster-recovery-readiness.md)

The locked Composer audit returned **eight advisories in six packages**. Dependency changes require approval.

| Package | Advisory IDs |
| --- | --- |
| `laravel/framework` | CVE-2026-128083 |
| `league/csv` | PKSA-kwst-yd6p-pksp |
| `symfony/html-sanitizer` | CVE-2026-133756 |
| `symfony/http-kernel` | CVE-2026-133743 |
| `symfony/mailer` | CVE-2026-133751, CVE-2026-133755 |
| `symfony/routing` | CVE-2026-133746, CVE-2026-133754 |

**Launch decision remains NO-GO.** Close the dependency findings and credential incident, verify the approved staging and backup arrangements, and obtain written MIROS acceptance. Live payments require separate Finance authorization. The recovered development and staging databases were outside the verification environment.

## Readiness verdicts

| Area | Verdict | Evidence / reason |
| --- | --- | --- |
| SECURITY | **FAIL** | Source fixes pass, but exposed upstream credentials, active leaked staging APP_KEY and database credential rotation remain unresolved |
| APPLICATION | **READY WITH CONDITIONS** | Local supervised review supported by 392 passing tests and 182 passing browser checks; credential incident and human UAT remain conditions |
| STRIPE | **TEST MODE PARTIALLY VERIFIED** | Simulated security/lifecycle tests pass and historical test settlement retained; fresh genuine replacement-key event blocked |
| DISASTER RECOVERY | **PARTIALLY VERIFIED** | Closed-log integrity/guardrails verified; corrected independent replay blocked and offsite recovery not verified |
| COMPANY ACCEPTANCE | **PENDING** | Approval fields deliberately unsigned |
| PUBLIC LAUNCH | **NO-GO** | Mandatory security, operations, payment verification and human authorization gates incomplete |

## Implemented security changes

Credential investigation confirmed the active CLI signing secret in two Phase 12 reports, the active Stripe test API key and staging APP_KEY in Phase 11 reports, actual database credentials in recovery scripts, and a reusable fictional staging password in legacy browser artifacts. Reports were redacted; original evidence/backups were retained privately. Stripe signing/API settings were cleared in development and staging; the affected staging listener was stopped. Five existing fictional staging passwords were reset to unique private values using Laravel's password broker, and affected staging sessions were invalidated. No APP_KEY was rotated.

The Stripe listener wrapper now fails closed with missing/compromised credentials, verifies the CLI secret against the private configured replacement, forwards only to staging, and redacts credential-shaped output. Status output no longer prints CLI key/account detail. **Clearing settings is containment, not upstream revocation.** The owner explicitly elected continued containment with rotation pending.

Wildcard proxy trust was replaced with explicit IP/CIDR configuration and a no-trust default. Development ignores spoofed forwarding headers; the local TLS rehearsal trusts only its configured loopback proxy. Forwarded host/port are ignored. Production proxy/origin/Host configuration is still a launch gate. The rehearsal proxy sanitizes headers, and Filament's favicon now resolves after proxy scheme detection.

Confirmed application defects were repaired: unauthenticated sequential-number certificate downloads, unprotected pending Billplz return details, unauthorized completion mutations, final registration submission trusting the current wizard step, and spreadsheet formula injection across CSV exports. Private certificate links are scoped and expire; masked public verification remains available. No permission or business rule was weakened.

Environment verification found shared storage despite separate databases. A newly created fictional staging certificate collided with an existing development filename. Staging was moved to separate private/public roots and its own public-only link; the original development PDF was restored from the verified backup. Final verification confirms **all 182 original storage files match their original hashes**. A regression proves same-named writes cannot cross the environment roots.

The unsafe legacy recovery drill was replaced. It is never rerun against the shared original server. Shipping validates closed immutable segments and excludes the active log; a new independent-container drill bounds replay by position and refuses an incompatible reader. The available MariaDB reader cannot satisfy the MySQL 8.4 prerequisite, so successful corrected replay remains blocked.

## Data, environment and service integrity

| Item | Result |
| --- | --- |
| Verified pre-change backup | PASS — private source/configuration/storage archive, both consistent database dumps and checksums; fresh resumption backups also retained |
| Original company records | PASS — no unexpected changes/deletions in either database; credential resets and ephemeral session/cache changes separately recorded |
| Demonstration additions | PASS — clearly labelled staging-only programme, corporate approval example, free ended practice session, attendance/completion/certificate; repeat seed preserves existing examples |
| Database isolation | PASS — development `company_training`; staging `company_training_staging`; tests require a dedicated `_testing` database |
| Filesystem isolation | PASS after remediation — development retains existing roots; staging uses `storage/app/staging/{private,public}` |
| Migrations | PASS — existing migrations applied; no Phase 13 migration or destructive reset |
| Development health | PASS — homepage, catalogue, login and `/up` returned 200 on loopback port 8000 |
| Staging health | PASS — same checks returned 200 on port 8080; staff workflows covered by browser smoke |
| HTTPS health | PASS locally — port 8443, HTTPS asset URLs, secure/HttpOnly/SameSite=Lax staging sessions, login/navigation and private PDF checks |
| Payment environment | PASS containment — Stripe mode test, live disabled, signing/API credentials removed from local use; fresh checkout intentionally unavailable |
| Service handling | Existing database volume preserved. Proxy-only reload followed by health checks; on resumption, cleanly stopped existing services were started after diagnosis |

No public deployment, hosting purchase, live charge, production key edit, real participant notification, history rewrite or forged signature occurred. No application dependencies were added or changed. Original encrypted staging fields and APP_KEY remain unchanged pending the dedicated plan.

## Actual verification

**392 PHPUnit tests / 1,966 assertions passed**, compared with the independently rerun baseline of 366 / 1,884. **182 browser checks passed** across development, staging and HTTPS at phone/desktop widths. Five recovery guard tests and five offline listener guard tests passed. Pint, strict Composer validation, Composer audit, npm audit, production Vite build and publishable credential scanning passed. Fifteen closed binlog segments passed repeat validation.

Detailed commands, evidence filenames, coverage and limitations are in [regression results](phase-13-regression-results.md). A passing dependency audit does not override the unresolved credential incident.

## Remaining defects and blocked work

- **BLOCKED:** owner revocation of exposed Stripe API/CLI authorization and installation/verification of genuinely different test credentials. Old signed local requests are rejected; genuine post-replacement acceptance has not been tested.
- **BLOCKED:** dedicated staging APP_KEY migration and coordinated rotation of exposed local database passwords. A safe key migration plan is prepared; automatic rotation was explicitly prohibited.
- **BLOCKED:** corrected independent PITR replay requires an approved Oracle MySQL 8.4 `mysqlbinlog`; offsite encryption/delivery, retrieval, monitoring and full-stack restore remain unverified.
- **BLOCKED:** company hosting/domain/email/merchant/policy/ownership/access/maintenance decisions and actual supervisor acceptance/signatures.
- **PARTIALLY VERIFIED:** production ingress, secure log/evidence retention and real older-administrator usability. No production topology or human observations were invented.

No known failing local application regression remains. This does not assert the absence of undiscovered vulnerabilities.

## Deliverables and next steps

1. [Credential remediation and key migration plan](phase-13-stripe-secret-remediation.md)
2. [Trusted proxy hardening](phase-13-trusted-proxy-hardening.md)
3. [Focused application security assessment](phase-13-security-audit.md)
4. [Disaster recovery readiness](phase-13-disaster-recovery-readiness.md)
5. [Supervisor demonstration readiness](phase-13-supervisor-demo-readiness.md)
6. [Company approval pack and sixteen-decision register](phase-13-company-approval-pack.md)
7. [Go/No-Go checklist and exact Phase 14 prerequisites](phase-13-go-no-go-checklist.md)
8. [Regression results](phase-13-regression-results.md)

The Phase 12 demonstration/acceptance/deployment documents and administrative manual are updated with current limitations and navigation. Earlier technical claims are retained as historical evidence with correction notices. The company must close the listed gates and issue explicit authorization before any deployment; live payments require a separate authorization.

## Files modified

The private [complete file manifest](../.runtime/phase-13/modified-files.json) records paths relative to the pre-change archive. Main changes:

- `bootstrap/app.php`, `config/security.php`, new `TrustApprovedProxies` middleware, `.env.example` and private local environment settings.
- Certificate/payment controllers, certificate email, completion page/view, registration Livewire component, Filament panel provider and public verification link.
- New `SafeCsv` helper; CSV exporters for registrations, payments, participants, companies, certificates, evaluations, attendance and reports.
- `config/filesystems.php`, `.gitignore`, staging storage namespace/public link; original PDF restored to backup content.
- Recovery shell entry points/new Python implementation, guarded Stripe listener/status tools and report credential scanner.
- Phase 13 staging-only demonstration seeder; PHP security/proxy/certificate/payment tests; Python browser, recovery and listener guard tests.
- Nine Phase 13 reports; credential redactions/corrections in earlier reports; reviewed company acceptance documents and admin manual.

Backups, raw execution logs, private credentials, screenshots and diagnostic identifiers remain ignored and restricted. The checkout has no configured Git remote, and affected leaked files were not in reachable checkpoint history; external sharing remains an owner investigation. Nothing was committed, pushed or deployed by this phase.
