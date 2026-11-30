# Complete system audit — executive summary

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

## Verdict: NOT READY for real company use

The website runs and many core paths work. However, real browser/service checks found security and workflow defects that the existing green test suite does not cover. In particular, anonymous registration can reveal an existing participant’s job title, a test file contains an active local administrator password, stale approval can revive rejected registrations, and a normal attendance-to-certificate sequence becomes stuck.

### Counts

| Category | Current audit |
|---|---:|
| P0 critical findings | 0 |
| P1 high findings | 5 |
| P2 medium findings | 10 |
| P3 low findings | 2 |
| Total verified findings, including configuration/integration/launch blockers | 17 |
| Confirmed missing operational feature | 1: assessment entry/approval |
| Additional documented-but-absent capabilities, approved scope unconfirmed | 3: sponsorship authorization upload, HRD Corp claims, pro-forma invoices |
| Individually ineffective existing controls | 3: two public settings and completed-session Unlock |
| PHPUnit tests passed / failed / skipped | 395 / 0 / 0; 1,981 assertions |
| Enumerated browser checks passed / failed | 236 / 0 |
| Required browser journeys passed / failed / blocked | 6 / 1 / 1 |

The 17 findings include five production/integration prerequisites (AUD-011–015); they are not seventeen software bugs. The failed certificate journey is reported separately from the 236 passing page/interaction/accessibility/role checks, which overlap the journeys. No current dependency advisories were found. No confirmed P0 compromise, major payment corruption or unrecoverable loss was demonstrated.

## Answers to your fifteen questions

1. **Is the website working correctly?** Partly. Discovery, normal registration submission, publishing, normal admin decisions, filtered exports and evaluations work. Security and certificate lifecycle defects prevent a clean acceptance.
2. **Which modules are implemented and verified?** Public catalogue/search/navigation, draft-to-public publication, tested capacity/idempotency/concurrency, ordinary approval/rejection, reports/CSV, evaluation submission/admin anonymity, appearance/accessibility controls, sampled role boundaries, and local/mocked payment contracts. The [matrix](01-feature-completeness-matrix.md) states the limits of each claim.
3. **Which are incomplete?** Assessment scoring/approval has no staff workflow. External payment/email acceptance and continuous operations are incomplete. Three corporate capabilities described in PRODUCT.md are absent, but their approved delivery scope must be confirmed before treating them as required new features.
4. **Which features are broken?** Existing-email identity/privacy binding, blank confirmation name, stale approval transition, early-open completion eligibility, certificate reissue history, completed-session unlocking, and two saved public text settings. Recovered reservation metadata also needs review.
5. **Dead links or buttons?** No confirmed dead navigation links in the tested routes. Three ineffective controls were individually identified: two settings fields and Unlock for completed attendance. The missing Issue Certificate action is a workflow consequence, not an extra clicked-but-inert button.
6. **Database problems?** No checked orphaned relationships, receipt mismatches or missing media. Both original databases have 46 tables. Historical held-state inconsistencies exist; reissue self-links were reproduced in a copy. Latest old-disk freshness is unknown.
7. **Security vulnerabilities?** Yes: an active development password literal and existing-participant profile disclosure. They are documented without publishing credentials or real customer data. Current Composer/npm vulnerability audits are clean.
8. **Is Stripe genuinely functional in TEST mode?** Not proven. Mocked and locally signed tests pass, but real hosted checkout is **BLOCKED**: CLI unauthenticated, test secrets missing and owner deferred connection. No live payments were enabled.
9. **Are attendance/certificates reliable?** Not as a complete new-attendee journey. Present records correctly, but completion can stay Not Started at 100% and prevent issuance. Unlock and reissue history also need correction. Already-eligible issuance/verification tests passing does not remove these findings.
10. **Filament issues?** Pages/roles render correctly in the sample, and normal actions work. Completion, unlock, settings and missing assessment administration are substantive issues. Staff accounts are intentionally managed by a trusted console command, not a missing web user-management page.
11. **Mobile usability?** The tested four widths and both public themes pass reflow/axe checks. Keyboard, font-size, system-theme and storage-fallback tests pass. Some compact controls are below the product’s 44px older-user target; real-device and assistive-technology acceptance remain necessary.
12. **Core missing features?** Authorized assessment entry/approval is missing for assessed courses. Sponsorship-proof uploads, claim processing and pro-forma invoices are absent despite documentation claims; first confirm whether those are approved deliverables.
13. **Unfinished TODOs/placeholders?** No actionable TODO/FIXME placeholder in application source was identified. The generic base controller, fake test gateway and intentional coming-soon fallback are not automatically defects. Fictional company/legal content is deliberate and requires approved production replacement. PRODUCT.md overstates some capabilities and uses an obsolete baseline.
14. **What stops real company use?** The five P1 findings, remaining lifecycle/history/settings defects, unverified real test payment, non-delivering local mail, missing continuous scheduler, uncertain recovery freshness, demo/legal content, and absent production/UAT approval.
15. **What first?** Remove/rotate the exposed credential with approval, fix unverified profile reuse, and serialize registration decisions. Then correct completion and preserve certificate history; finish assessment and external acceptance before launch. Follow the [repair roadmap](12-recommended-fix-roadmap.md).

## Eight real browser journeys

| # | Journey | Result | Exact limit |
|---|---|---|---|
| 1 | Browse → individual registration → confirmation | PASS | Submission works; name/privacy defects are separately reported. |
| 2 | Company/group registration → approval request | PASS | Two fictional participants submitted successfully. |
| 3 | Admin draft → open session → publish → public listing | PASS | Real browser mutations and anonymous listing/details verified. |
| 4 | Admin approval/rejection → resulting states | PASS | awaiting_payment / rejected persisted. Stale-object race is separately reproduced. |
| 5 | Genuine Stripe TEST checkout → webhook → confirmed → receipt | BLOCKED | Test account/credentials/signing setup absent; owner deferred. |
| 6 | Attendance → completion → certificate → verification | FAIL | Stops at Not Started / ineligible despite 100% attendance. |
| 7 | Report filter → export | PASS | Excluding date filter yielded actual header-only CSV. |
| 8 | Evaluation submission → admin review | PASS | Anonymous fictional survey appeared as Anonymous. |

## Environment, safety and evidence

Verified: PHP 8.5.12, Laravel 13.39.0, MySQL 8.4.13, Filament 5.11.0, Livewire 4.4.8, Stripe PHP 22.0.1, Tailwind 4, Vite 8, PHPUnit 12.5.42; Composer 2.11.1, Node 26.13, npm 12.2. Actual path remains `/home/hizal/trainingWeb`. Optional staging/HTTPS processes were not running; write tests used an isolated application instance, not the recovered business databases.

No fixes were applied. **576 original file fingerprints unchanged; zero original business-table changes across 92 tables; all 531 archived storage files still match.** Normal development sessions changed through HTTP checks. Existing APP_KEYs, administrator accounts, uploaded files, design and payment records were preserved. No external emails/payments, new hidden admin, public deployment or dependency changes occurred.

Start with [the complete issue register](11-issue-register.md), [feature matrix](01-feature-completeness-matrix.md), [regression evidence](10-regression-test-results.md), [repair roadmap](12-recommended-fix-roadmap.md), and [launch checklist](13-production-readiness-checklist.md). Remaining numbered reports provide module detail. The [evidence directory](evidence/) contains non-sensitive outcomes and fictional screenshots; private credentials, database copies, signed URLs and browser cookies remain outside it.

This audit is evidence-based sampling and source review, not a guarantee that no further defects exist. External/device/load and newest-old-disk limits are explicitly recorded rather than reported as successes.
