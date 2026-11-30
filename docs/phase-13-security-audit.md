# Phase 13 — Focused application security assessment

Reviewed 2 November 2026. **Security verdict: FAIL pending exposed-credential remediation.** Local source fixes and regression checks pass. This is a focused source assessment with local testing, not a comprehensive independent penetration-test certification.

## Confirmed issues and disposition

| ID | Boundary / impact | Remediation | Status |
| --- | --- | --- | --- |
| S13-01 | Exposed Stripe CLI signing secret accepted by both environments | Redaction, remove local acceptance, stop affected listener, refuse compromised credentials in wrapper | PARTIALLY VERIFIED — upstream invalidation/replacement pending |
| S13-02 | Exposed Stripe API key, staging APP_KEY and database credentials | Remove Stripe key from use; redact reports; remove script literals; protect evidence | BLOCKED — owner revocation, APP_KEY migration and coordinated DB credential rotation pending |
| S13-03 | Sequential certificate number allowed unauthenticated full PDF retrieval | Owner/verified recipient/staff or scoped expiring signed URL required; unauthorized returns 404 before download side effects; verification page points to private portfolio | PASS |
| S13-04 | Pending Billplz browser return exposed registration/payment details without authorization | Authorize before all return branches; preserve pending state | PASS |
| S13-05 | Registration Staff could invoke completion synchronization/finalization/reopening/invitations through public Livewire methods | Server-side certificate-management checks, read-only page preserved, reopening reason validated, future-session finalization rejected | PASS |
| S13-06 | Altered wizard step skipped earlier participant/company/privacy validation | Final submit validates all four steps independently of supplied current step | PASS |
| S13-07 | User-controlled CSV cells could become spreadsheet formulas | Shared `SafeCsv` writer applied to every discovered application CSV exporter | PASS — tested common formula/control-character prefixes; spreadsheet-vendor behavior not exhaustively certified |
| S13-08 | Arbitrary proxy headers changed identity/scheme/host assumptions | Explicit approved addresses/networks; no-trust default; forwarded host/port ignored | PASS locally; production ingress pending |
| S13-09 | Shared staging/development storage allowed equal certificate numbers to overwrite development PDFs | Separate staging private/public roots and public link; original PDF restored from verified backup; same-filename regression | PASS |
| S13-10 | Legacy recovery replay could affect shared original databases; active binlog archives could be incomplete | Replace with read-only closed-log shipping and isolated replay design; fail closed without matching reader | PARTIALLY VERIFIED — corrected replay blocked by tool prerequisite |
| S13-12 | Fixture retry-key collision could reuse an unrelated booking | Fresh random fixture keys and explicit new-session ownership checks; public registration retry key locked against client modification | PASS source guards and client-tampering regression; no collision occurred in preserved staging records |
| S13-11 | Published reusable fictional staging credential | Five existing fictional accounts reset via Laravel password broker, unique private credentials, affected staging sessions invalidated | PASS |

Independent read-only reviewers inspected application boundaries and recovery scripts. A fresh reviewer rechecked the fixes and found no additional bypass in the reviewed source. Its signature-expiry observation was addressed by requiring an `expires` parameter, with permanent/expired/tampered URL regressions. Reviewers did not run external attacks or inspect credential values.

## Coverage and evidence

| Area | Controls inspected / exercised | Assessment |
| --- | --- | --- |
| Login, reset, sessions | Filament throttling, inactive/unverified role checks, broker reset, auth auditing, CSRF and cookie behavior | PASS local tests/browser; company access policy pending |
| Roles, Filament, Livewire | Permission policies, forged actions, completion mutation gates, read-only staff visibility | PASS |
| Individual/group/company booking | All-step input checks, server pricing, sponsorship approval, idempotency, locked capacity and expiry | PASS; MySQL concurrency regressions included |
| Checkout/webhooks/refunds | Owner/verified access, test-only gateway, raw-body signature, authoritative provider lookup, amount/currency/correlation, duplicate event locks, cumulative refund controls | PASS simulated tests; genuine replacement delivery BLOCKED |
| Receipts/certificates/PDFs | Private storage, owner/finance/certificate permissions, download denial, signed expiry, masked public verification, independent environment roots | PASS |
| Uploads/content | File signature/MIME/dimension/path validation, static PDF checks, sanitized rich content | PASS existing regression suite |
| CSV and reports | Export permissions; neutralized formula prefixes on every CSV writer | PASS |
| Logs and retention | Minimal Stripe event metadata; credentials removed from publishable reports and listener output; private evidence retained | PARTIALLY VERIFIED — Billplz raw payload retention, agent log custody and company retention schedule require decisions |
| Recovery and infrastructure | Closed-segment integrity, safe failure, topology assumptions and isolated replay boundary | PARTIALLY VERIFIED; see recovery report |

The full PHPUnit suite, targeted security tests, five recovery-script tests and browser suite provide the evidence recorded in [regression results](phase-13-regression-results.md). No destructive attack was made against original data or external services. No live payment was enabled.

## Important limits

Known exposed staging APP_KEY remains active because automatic rotation was explicitly prohibited. Clearing local Stripe settings does not revoke leaked credentials at Stripe. Database password changes require a coordinated plan for the existing persistent instance. These are launch blockers even with clean dependency audits.

Production edge/firewall/Host allowlisting, email delivery, monitoring, encrypted offsite backups, offsite restore, retention/deletion policy and human usability acceptance are not established. No exhaustive attack-class coverage, external penetration test, denial-of-service test, formal compliance assessment or production security certification is claimed.
