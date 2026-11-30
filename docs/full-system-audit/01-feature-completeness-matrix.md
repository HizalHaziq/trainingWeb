# Feature completeness matrix

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

“COMPLETE AND VERIFIED” is limited to the named capability and evidence; it never means production acceptance. Automated verification and browser verification are distinguished. No completion percentages are assigned.

| Module / capability | Status | Evidence and actual gap |
|---|---|---|
| Public homepage, catalogue, search, categories, course details, navigation | COMPLETE AND VERIFIED | 128 page/theme checks and 27 interactions; no failed tested links or JavaScript exceptions. |
| Draft training → session → publication | COMPLETE AND VERIFIED | Browser journey 3; published details and listing visible anonymously. |
| Programme editing, taxonomy, instructors, venues, gallery, brochures | IMPLEMENTED BUT NOT VERIFIED | Source/forms/policies and automated CRUD/upload tests reviewed; not every browser upload/edit/delete combination exercised. |
| Draft/archived/cancelled/expired booking exclusion | COMPLETE AND VERIFIED | Existing feature tests and route/service guards; isolated sessions only. |
| Individual and company/group form submission | PARTIALLY COMPLETE | Journeys 1/2 pass; profile disclosure and blank confirmation names, AUD-002/006. |
| Capacity, same-key idempotency, rollback, last-seat concurrency | COMPLETE AND VERIFIED | Final PHPUnit concurrency coverage passed; same-person separate-key policy unresolved, INV-001. |
| Normal admin approve/reject | PARTIALLY COMPLETE | Journey 4 passes; stale-state approval violation AUD-003. |
| Status / certificate email access links | BLOCKED BY EXTERNAL REQUIREMENT | Local signing/session protections tested; actual inbox delivery blocked by log mailer. |
| Reservation expiration | PARTIALLY COMPLETE | Commands/tests pass; stale recovered records and no continuous scheduler AUD-010/013. |
| Payment fake/local lifecycle, signatures, replay and receipts | COMPLETE AND VERIFIED | Automated/mocked and locally signed tests pass; not external checkout. |
| Genuine Stripe hosted TEST checkout | BLOCKED BY EXTERNAL REQUIREMENT | AUD-011; owner explicitly left Stripe blocked. |
| Stripe LIVE payments | NOT APPLICABLE | Deliberately unsupported/disabled in this test-only gateway; not silently enabled. |
| Billplz gateway | IMPLEMENTED BUT NOT VERIFIED | Intentionally supported adapter and callback tests; no actual sandbox transaction during this audit. |
| External refunds/reconciliation | BLOCKED BY EXTERNAL REQUIREMENT | Fake/provider-contract tests pass; actual external settlement not verified. |
| Attendance manual marking, tokens, validation, roster/export | PARTIALLY COMPLETE | Browser Present recorded and tests pass; completed-session unlock defect AUD-008. Physical camera operation unverified. |
| Automatic completion → certificate eligibility | BROKEN | Journey 6 fails after 100% attendance, AUD-004. |
| Assessment scoring / approval interface | NOT IMPLEMENTED | Required-assessment configuration and read-only display exist; staff score-entry path absent, AUD-005. |
| Certificate issuance/PDF/access/verification for already eligible records | PARTIALLY COMPLETE | Existing automated tests and verification page pass; broken preceding completion journey and reissue history AUD-004/007. |
| Certificate history / reissue | BROKEN | Same row overwritten and self-linked; old verification identity lost, AUD-007. |
| Evaluation submission / anonymous admin review | COMPLETE AND VERIFIED | Browser journey 8 and validation/duplicate/eligibility tests. |
| Reports, finance filters and CSV | COMPLETE AND VERIFIED | Journey 7 applies excluding date range and downloads header-only CSV; automated authorization and totals coverage. |
| Banner carousel / timed visibility | COMPLETE AND VERIFIED | Fictional banner controls, fallback, navigation, theme checks plus source/tests. |
| Website settings | PARTIALLY COMPLETE | Save succeeds; two advertised public text settings unused, AUD-009. Other settings remain operational. |
| Filament role authorization | COMPLETE AND VERIFIED | Eight explicit boundary probes and full policy/action tests. This does not cover all conceivable attacks. |
| Staff account / role administration through web UI | NOT APPLICABLE | Existing design uses trusted-console `app:create-staff` provisioning and fixed roles; no promised web CRUD assumed. |
| Notification templates/outbox/retry logic | PARTIALLY COMPLETE | Existing tests pass; delivery and continuous scheduling not established, AUD-012/013. |
| Recovery relationships / file references | COMPLETE AND VERIFIED | Two databases × 46 tables, 58 FKs each, no orphans; 34 media references found. Latest recovery freshness remains separate. |
| Latest old-computer data comparison | BLOCKED BY EXTERNAL REQUIREMENT | AUD-014; no completed privileged copy. |
| Company launch content / legal setup | PARTIALLY COMPLETE | Deliberate demo defaults need verified replacements, AUD-015. |
| Sponsorship authorization upload | NOT IMPLEMENTED | Mentioned in PRODUCT.md; approved delivery scope needs confirmation, INV-002. |
| HRD Corp claim processing | NOT IMPLEMENTED | No implemented claim workflow; approved scope needs confirmation, INV-002. |
| Pro-forma company invoicing | NOT IMPLEMENTED | Company billing fields and payment receipts exist; invoice lifecycle absent. Approved scope needs confirmation, INV-002. |
| General REST API/mobile app | NOT APPLICABLE | Actual system is web/Livewire/Filament with provider callbacks; no unsupported API product invented. |

Incomplete-feature count: **one confirmed missing operational workflow (assessment)**, plus **three documented but absent corporate capabilities whose approved scope is unconfirmed**. Other partial modules have defects/blockers listed separately; they are not counted again as new missing features.
