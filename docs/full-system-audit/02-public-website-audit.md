# Public website audit

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

The actual recovered development server was inspected. It remained on loopback port 8000; staging 8080 and local HTTPS 8443 were not running at audit start. Write journeys ran the same application code through a separate loopback audit server at 8010 with copied staging data. An unavailable optional staging process is not a missing application page.

## Route and control coverage

| Surface / route | Verification | Result / limitation |
|---|---|---|
| `/` | Homepage, navigation, carousel arrows/dots/pause, mobile menu, contact anchor, search | PASS; compact touch targets AUD-016. Empty-banner fallback also valid. |
| `/trainings` | Live search, empty result, category/query navigation, card links | PASS, four widths and both themes. |
| `/trainings/{slug}` | Details, sessions, fee, registration link, public visibility | PASS for published programmes; newly published fictional programme visible. |
| `/trainings/{slug}/brochure` | Private-disk download guard/source/tests | Implemented; not every original brochure manually downloaded. No missing referenced files. |
| `/training-preview/{training}` and brochure | Auth/policy guards reviewed/tested | Restricted preview; not a public bypass. |
| `/trainings/{slug}/register/{session}` | Wizard validation, review, consent, individual/group submit | Submission PASS; existing-email profile disclosure AUD-002. |
| `/registration/confirmation/{reference}` | Actual returned confirmation, access guards | PARTIAL: roster name blank AUD-006, existing profile disclosure AUD-002. |
| `/registration/status` and request/verify/clear | Page and CSRF, generic lookup response, signed/session flow in tests | UI/protections pass; actual access email blocked by mail configuration. |
| `/registration/payment/{reference}` pay/return/cancel | Controlled page, disabled checkout message, source/automated lifecycle | Local behavior verified; external Stripe journey BLOCKED. |
| `/receipt/{number}/download` | Auth/session/signed access and private file checks in tests | Receipt access implemented; new genuine Stripe receipt unverified. |
| `/verify-certificate/{token}` | Valid/invalid/revoked views, privacy masking tests and page matrix | Display works; reissue destroys old identity AUD-007. |
| `/my-certificates` request/verify and certificate downloads | Pages, identity checks and download tests | External verification email blocked; no anonymous unrestricted library found. |
| `/training-feedback/{token}` GET/POST | Real star-rating submission, anonymity, admin review | Journey 8 PASS; token/duplicate/eligibility validation in tests. |
| `/information/{page}` | Existing about/privacy/terms surfaces, demo notices, responsive rendering | Operational demo pages; legal/company content needs approval AUD-015. |
| `/trainings/{slug}/registration-coming-soon` | Intentional fallback route reviewed | Not evidence of unfinished active registration; current register flow exists. |
| Contact area | Existing homepage anchor, contact display | No separate contact form/service promised. Saved assistance text unused AUD-009. |

All 16 browser matrix surfaces have explicit [results](evidence/browser-results.json). This is not a claim that every possible slug or token was exhaustively crawled. No confirmed dead navigation link was found. The guessed admin settings URL in an early harness was corrected to the actual registered route.

## Real defects and nonfunctional controls

AUD-002 and AUD-006 affect successful confirmation content. AUD-009 affects two settings promises, not generic form submission. Tests of invalid fields and required consent returned usable validation feedback. No unexpected JavaScript exceptions or page-level horizontal overflow occurred in the final public matrix.

[Privacy reproduction](evidence/privacy-reproduction.json) · [fictional-only screenshot](evidence/screenshots/registration-existing-profile.png) · [interaction results](evidence/interaction-results.json)
