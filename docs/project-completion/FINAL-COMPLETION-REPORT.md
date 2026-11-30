# MIROS Training Portal final completion report

**Project**  
Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS)

**23 November 2026 · Malaysia time**

The current main application is running on port 8000. Registration, staff operations, QR attendance, first-time certificate issuance, and reporting passed fresh regression checks. The advanced assessment and certificate reissue workflows passed a combined rehearsal away from the recovered databases. Supervised local UAT can use the current main workflows with synthetic records. Public release still requires organizational approval, a fresh payment provider test, and operational preparation.

## A. Overall completion status

Implementation coverage is **40/48 points (83%)**, up from **37.5/48 (78%)** in the 23 November audit. Fresh verification coverage is **37/48 features (77%)**, compared with **31/48 (65%)** in the audit's historical evidence.

Each of the 48 features earns one implementation point when its workflow is available in main, half a point when partly available, and zero when absent, UI-only, rehearsed in isolation, or deferred. A workflow earns one verification point when current main code passed its functional checks for the full scope of that feature. For external payment operations, this requires provider-backed evidence from the current campaign. Browser and PHPUnit results for isolated code do not add points to main. Percentages are rounded to the nearest whole number. These are feature-coverage measures. Section J records the release decision.

| Area | Features | Implementation points | Freshly verified |
|---|---:|---:|---:|
| Public website | 5 | 5 | 5 |
| Registration and participant access | 7 | 5.5 | 5 |
| Administration | 7 | 7 | 7 |
| Training operations | 10 | 7.5 | 7 |
| Finance | 9 | 7 | 5 |
| Platform and operations | 7 | 5 | 5 |
| Branding and experience | 3 | 3 | 3 |
| **Total** | **48** | **40** | **37** |

## B. Completed work

- Restored the recovered MySQL service and main Laravel server from the current project directory. Verified Filament routes, runtime and file access, and rebuilt the Vite assets.
- Added a forward-only sponsored booking expiry option. Availability, booking, checkout, and payment settlement share the reservation rules. Registration pages explain whether an approval hold has a deadline. Paid, confirmed, and protected historical records stay out of the new expiry process.
- Completed authenticated staff attendance scanning. The browser reads a QR code directly when its native detector supports it. The fallback sends one bounded grayscale frame to the existing PHP QR library. Both go through the same session and token checks as manual entry. Staff can display a check-in badge, see the scan result, and stop the camera.
- Made first-time certificate issuance durable. A private staged file is written and checked before publication. The database transaction records the digest, and notification starts only after commit. The issuer serializes competing requests, preserves an existing PDF after an interrupted publication, and fails closed on a missing or corrupted file. Revocation adds a separate marked PDF and preserves the original.
- Added Filament pages for staff account provisioning, activation, deactivation, role assignment, and a read-only role permission reference. Sensitive changes are authorized and audited. The central audit history shows the actor, event, subject and time without exposing raw payloads. Deactivation invalidates existing database sessions and remembered login.
- Made assessed eligibility require an explicit threshold, and a valid score or an authorized exemption as applicable. Prepared the full F1 workflow in a disposable copy. Prepared version-aware certificate reissue separately. Main hides the former reissue control pending schema and retention approval. [Schema rehearsals](SCHEMA-REHEARSALS.md)
- Improved one-time participant access, safe outbox retries, and financial-review notifications. New outbox links are encrypted at rest, concurrent runs deduplicate, expired links cannot be retried, and the finance recipient comes from authorized configuration. Test receipts are labeled and no longer display invented company identifiers.
- Reviewed the nine reports. Registration totals now use the submitted date with a fallback for older rows. Capacity trends follow booking holds. The completion report counts completed or exempted attendees and valid certificates. Report viewing and exports enforce separate permissions, and exported text is formula-safe.
- Standardized the MIROS Training Portal name across public and staff pages, local configuration, PDFs, and notifications. Kept the gold, black, and charcoal design and the motion and reduced-motion controls. Saved website content remains editable by authorized staff. No new official logo, contact, identity, or course was invented. Updated installation, module, testing, backup, and operational documentation. [Project README](../../README.md)

## C. Bug fixes

| Original issue | Root cause | Resolution |
|---|---|---|
| Port 8000 offline | The main Laravel server and recovered MySQL process were stopped. Isolated previews had been used for earlier verification. | Started the recovered MySQL service and served the current main folder. Verified health, PHP routes, Filament assets, and a font over HTTP. |
| Sponsored seats could remain held past their deadline | The expiry scan and capacity predicates treated approval and payment holds differently. | Shared the capacity predicate. Added explicit cutover and expiry for eligible approval holds. Rechecked duplicates and capacity under a session lock. |
| Concurrent booking or payment might use stale seat counts | An aggregate could read an older MySQL transaction snapshot while another request committed the last seat. | Used locking reads for the seat rows on transactional allocation paths and asserted the final seat and registration states. |
| Assessed certificate could rely on 60% or a legacy pass flag | Eligibility had implicit pass criteria. | Require a valid configured threshold and eligible recorded evidence. The form requires a threshold for an assessed training. |
| Certificate record could reference a missing file, or simultaneous issuances collide | The path could be recorded before durable PDF publication, and an ordinary read inside a concurrent transaction could miss a just-committed certificate. | Verify staged bytes and flush before committing, publish without overwrite, and use a current read under the issuance lock. A retry allocates a different number if a prior interrupted publication already occupies the path. |
| Camera opened without checking anyone in | The previous control stopped at preview. | Decode QR from video, validate through the attendance service, and atomically consume the token and record attendance. |
| Reissue action appeared to be available | The Filament action exposed a service blocked by the existing one-certificate schema. | Hid the action in main and tested versioned behavior in disposable schemas. |
| Reused status links and duplicate or stale notifications | Token consumption and retry entry selection needed atomic checks. Some new link payloads could be read from the outbox. | Consume on a conditional update. Lock notification deduplication and retry per entry. Encrypt new link payloads and reject expired links. |
| Reports could show misleading dates and capacity | Registration-date reporting used row creation metadata, and capacity calculations were inconsistent. | Use submitted time with a legacy fallback and Malaysia calendar boundaries. Derive capacity from the booking rules and count valid completion artifacts explicitly. |
| Inconsistent portal and receipt identity | Old display name and placeholder identity fields were used in fallback content. | Set the portal name consistently, require configured identity data for optional details, and visibly identify sandbox receipts. |

## D. Integrated modules

The main workspace includes the public website and training catalogue, individual and organization-sponsored registration, secure participant lookup, staff dashboard and directories, training and session management, staff account controls, registration approvals, attendance and QR, completion and evaluation recording, private first-issue certificates, public certificate verification, TEST finance and refund controls, notification outbox, website settings, central audit history, and nine operational reports.

Full assessment review and certificate version history have rehearsed source and DDL packages. Timed sponsored expiry is deployed as an opt-in with a blank cutover. Participant accounts and public cancellation remain deferred. The current product specification uses secure email links and staff-managed cancellation. [Product specification](../../PRODUCT.md)

## E. Database safety

- Before editing, archived the source, Git history and working state, private environment files, uploads, receipts, certificates, and runtime storage. The owner-only archive passed a comparison and SHA-256 check. The original Git state had an unborn `main` branch and an empty index. Existing refs and recovered history were preserved.
- Made an offline physical copy of the recovered MySQL datadir. Compared it byte-for-byte before opening the original server and started an independent restore on a private socket. The restored server reported MySQL 8.4.13 with networking disabled, and both `company_training` and `company_training_staging` contained 46 tables and 58 foreign keys each.
- From the first read-only comparison after starting the recovered server, all **92 extended table checksums** matched after the main HTTP smoke checks and again at the end of this campaign. This includes cache, session, payment, and webhook tables. An earlier Stripe campaign had reported differences in operational tables before this work. The current comparison begins at this task's observed baseline.
- Applied zero migrations and zero bulk corrections to either recovered schema. Tests ran in separately granted MySQL schemas through a Unix socket in a network-isolated sandbox. They used private disposable storage, cache, sessions, logs, array mail, and synchronous test jobs. The recovered schemas were absent from the QA database server.
- The normal environment change was limited to the application display name. Ten other private environment files and 808 uploaded storage files and links matched the archive. Backup material remains private. Rollback is available by restoring approved source and assets from the verified archive and restarting main. Any database restore requires its own authorization and review. [Changed files](CHANGE-MANIFEST.md)

## F. Payment verification

The earlier isolated campaign recorded a genuine **RM320 Stripe TEST** payment, signed webhook settlement, committed seat, one receipt, and successful duplicate-event protection. It reported 491 passing tests and 2,701 assertions. That result is dated evidence from the earlier isolated copy.

The current integrated campaign ran the 39-case Stripe integration class with **208 assertions** and sandboxed provider doubles. Every case passed. Test records and simulated payment provider events were confined to the disposable environment.

| Outcome | Current evidence |
|---|---|
| Checkout | Server-derived fee, repeat-click attempt reuse, signed link access, and safe handling of missing test credentials. The browser verified the unavailable-checkout screen. Actual payment form entry on Stripe awaits the approved keys. |
| Successful payment | A synthetic signed webhook confirmed the booking, committed the seat, and produced one private PDF TEST receipt. A duplicate extant event did not repeat side effects. |
| Cancelled, abandoned, or expired | The browser reached the cancellation return. Abandonment and provider expiration tests preserved authoritative provider state, released eligible local holds, and prevented late settlement from reviving a cancelled booking. |
| Failed, retried, or mismatched | Verified failed card retry, remote outage, ambiguous request or retry, signed event replay, bad signatures, MYR amount and currency mismatch, and paid capacity conflict. Settled funds in conflict remained available to finance for review. |
| Receipt and reconciliation | Authorized finance browser download returned a PDF. Guest access was redirected. Tests checked ownership, one receipt per payment, recovery of missing webhooks, and separation of TEST totals. |
| Refund request and completion | Finance created and approved a local TEST refund in the browser. Simulated provider success completed the refund once. Pending or failed responses stayed pending or reconciled as appropriate. Current provider-backed Stripe TEST refund and settlement reconciliation await rotated credentials. |

There was no external Stripe transaction in this campaign. New provider tests need the authorized TEST publishable key, secret key, and signing secret through the project's approved private channel. Live processing stays outside this release.

## G. Testing evidence

| Campaign | Passed | Failed | Skipped | Assertions or coverage |
|---|---:|---:|---:|---|
| Main source PHPUnit on disposable MySQL | **504** | **0** | **0** | **2,775 assertions**, zero test errors |
| Main source browser campaign, including targeted retests | **33** | **0 open** | **0** | 20 responsive and axe checks plus 13 functional groups |
| F1 focused rehearsal | 57 | 0 | 0 | 246 assertions |
| F1 browser rehearsal | 1 | 0 | 0 | Draft, submit, same-actor denial, independent approval |
| Certificate versioning focused rehearsal | 3 | 0 | 0 | 25 assertions |
| Combined F1 and certificate versioning full rehearsal | **564** | **0** | **0** | **3,046 assertions**, zero test errors |
| Main read-only HTTP smoke | 8 | 0 | 0 | Public pages, guest admin/login, compiled CSS, and font |

The functional browser checks covered programme search and details, both registration paths, confirmation, one-time lookup, the staff dashboard and protected resources, registration approval, staff access restrictions, attendance check-in, a QR replay rejection, the camera-denied path, completion and certificate issuance, private downloads, public verification, checkout unavailability and cancel return, a finance refund request, CSV export, and login motion controls. Initial finance login hit the test runner's repeated-login throttle. The isolated finance retest passed the receipt and refund workflow. The responsive checks covered home, catalogue, training detail, registration, and staff login at **390, 768, 1024, and 1440 px**. All passed reflow and automated axe WCAG A/AA checks for the inspected pages. The camera test used a synthetic video stream and exercised the fallback decoder at 390 px. Physical-device, native detector and Safari UAT remain open.

The security and failure tests covered authentication and role checks, CSRF-protected payment requests, private file downloads, rate limits, signed webhooks, replay and expired tokens, booking and issuance concurrency with separate processes, invalid frames, storage failure, interrupted publication, database rollback, provider outages and retries, and scheduled command overlap, retry recovery and idempotency. Scheduler cases used disposable records. Notification delivery stayed in Laravel's array transport. Vite built the bundle, and changed PHP files passed Pint. Vite reported that one absolute font URL would resolve at runtime. The main server returned that asset with HTTP 200.

The combined rehearsal initially revealed an older copied set of support files, two tests that assumed legacy score entry, and child-process tests pointing to the main QA schema. Rebasing onto current main, adapting the score fixtures to independent review, and directing both workers to the combined socket schema closed those failures. The previous F1-R report's 527 tests, 2,854 assertions and eight browser journeys belong to the older isolated F1 environment. [Earlier F1 regression results](../post-audit-repair/f1-r-regression-results.md) · [Test evidence summary](test-evidence.json)

### Tools and skills applied

Versions confirmed locally before using package APIs were PHP 8.5.13, Laravel 13.39.0, MySQL 8.4.13, Filament 5.11.0, Livewire 4.4.8, Tailwind CSS 4.3.3, Vite 8.3.5, Stripe PHP 22.0.1, and PHPUnit 12.5.42. The existing chillerlan QR library was 5.0.5. Application dependencies were preserved.

| Installed skill | Applied to |
|---|---|
| `laravel-best-practices` | Laravel services, transactions, policies, validation, and input and output boundaries |
| `testing-best-practices` | PHPUnit scope, fixtures, meaningful assertions, and failure regression cases |
| `code-review-checklist` | Correctness, security boundaries, and concurrency review |
| `database-architect` | Keys, delete policies, isolated migration rehearsals, recovery and integrity checks |
| `impeccable` | Existing UI, public interactions and feedback, and accessible responsive checks |
| `tailwindcss-development` | Existing Tailwind theme and scanner and participant interfaces |
| `browser-automation` | Playwright workflows, synthetic fixtures and QR media, semantic controls, and screenshots |
| `verification-before-completion` | Verification of final source, local entry points, artifacts, and data preservation |

Filament and Livewire implementation guidance came from version-matched Laravel Boost documentation. The skill search found no dedicated Filament or Livewire skill.

## H. Before-and-after screenshots

The images are real browser captures of running Laravel applications in the isolated environment. Before captures use the pre-change workspace. After captures use current main code with fictional entries. Catalogue content in the two environments differs because the baseline was empty and the after images used synthetic fixtures.

| View | Before | After |
|---|---|---|
| Homepage, desktop | [Before](screenshots/before-home.png) | [After](screenshots/after-home.png) |
| Staff login, desktop | [Before](screenshots/before-login.png) | [After](screenshots/after-login.png) |
| Staff login, 390 px | [Before](screenshots/before-login-mobile.png) | [After](screenshots/after-login-mobile.png) |

![Current staff login at 390 px](screenshots/after-login-mobile.png)

[Staff dashboard](screenshots/after-dashboard.png) · [Mobile QR check-in](screenshots/after-attendance.png) · [Staff account administration](screenshots/after-staff.png) · [F1 isolated assessment approval](screenshots/f1-assessment-browser.png)

## I. Remaining blockers

| Type | Item | Status and next decision |
|---|---|---|
| Policy | Sponsored seat expiry | Approve new-booking hold duration and a future UTC cutover. Any correction to pre-cutover or historical records requires a separate approved plan. |
| Schema and policy | F1 assessment | Approve DDL and the targeted legacy assessment initialization, the programme-specific thresholds, permitted attempt count, review and exemption rules, and retention of actor references. |
| Schema and policy | Certificate reissue | Approve DDL, authorized roles, justified reasons, and treatment of superseded PDFs, public verification, and audit retention. Main keeps reissue hidden pending approval. |
| Credentials and provider | Current hosted Stripe TEST flow | Rotated TEST keys, signing secret, and an authorized isolated webhook receiver are needed for a real hosted checkout and provider-backed refund and reconciliation campaign. |
| Infrastructure | Operational delivery and monitoring | Approve the mail sandbox and authorized finance contact. Approve supervised scheduler and queue processes, monitoring, and logs before activating them on the normal environment. |
| Content and organization | Public programme, brand, legal and finance identity | MIROS must supply and approve programme content, identity assets, contact details, legal wording, and merchant and receipt identity before release. |
| UAT | Modern browser and hardware camera | The browser verified a synthetic fallback scan. Run the physical desktop and mobile device acceptance checks, including native detection when supported and Safari permission behavior. |
| Product scope | Participant accounts and public cancellation | Current approved workflows use secure participant links and staff cancellation. Enable a public cancellation workflow only after policy specifies ownership, deadlines, seat release, and refunds. |

No unresolved failure remained in the final main PHPUnit suite. The open items above are policy, environment, infrastructure, scope, and user acceptance requirements. Section F separates simulated payment evidence from external provider evidence.

## J. Deployment readiness

**Supervised local UAT** is technically ready for current main features with isolated synthetic data. Use the main build for local demonstration and the rehearsal packages for gated workflows. The local port is suitable for read-only demonstration on recovered data. The current checkout must be treated as pending external TEST verification.

**Public deployment** is a no-go pending organizational approval, provider verification, approved content, TLS and operational configuration, monitored delivery, tested backups, and formal user acceptance. Public hosting, live Stripe and persistent background services were not activated during this work. [Preparation instructions](../../README.md) · [Schema approval details](SCHEMA-REHEARSALS.md)

## K. Final feature matrix

| Module | Feature | Previous Status | Current Status | Verification | Remaining Work |
|---|---|---|---|---|---|
| Public | Homepage and public navigation | Available | Available | PHPUnit, browser and main smoke | Official assets and content |
| Public | Training catalogue, search and filters | Available | Available | PHPUnit, browser and main smoke | Approved catalogue entries |
| Public | Training schedules, fees and details | Available | Available | PHPUnit and browser | Approved programme data |
| Public | Brochure and media delivery | Available | Available | PHPUnit for links, files and public access | Approved brochures |
| Public | Help, contact and policy pages | Available with draft content | Available with editable content | PHPUnit for public pages and settings | Approved contact and legal text |
| Registration | Individual registration | Available | Available | PHPUnit and browser | Supervised UAT |
| Registration | Sponsored registration | Available | Available | PHPUnit and browser | Hold policy decision tracked separately |
| Registration | Booking participant details and validation | Available | Available | PHPUnit and browser | Supervised UAT |
| Registration | Review and booking confirmation | Available | Available | PHPUnit and browser | Supervised UAT |
| Registration | Secure participant status and certificate access | Available | Available with one-time token hardening | PHPUnit, browser and main smoke | Approved delivery service |
| Registration | Seat capacity and scheduled expiry | Partial, missing sponsored transition | Partial, verified opt-in cutover and allocation | PHPUnit concurrency and expiry; active policy pending | Approve cutover and any historical treatment |
| Registration | Participant account and self-service cancellation | Absent | Deferred by product scope | Secure link alternative verified | Approve new scope and cancellation policy if required |
| Administration | Staff login, dashboard and navigation | Available | Available | PHPUnit, browser and guest main smoke | Supervised UAT accounts |
| Administration | Staff accounts, activation and role assignments | Partial, provisioning and policies | Available in Filament with fixed role catalogue | PHPUnit authorization and browser | Approve any future role definitions |
| Administration | Training programmes and categories | Available | Available | PHPUnit and browser resource | Supervised UAT |
| Administration | Sessions, schedules, venues and instructors | Available | Available | PHPUnit and browser resource | Supervised UAT |
| Administration | Registration review, approvals and staff cancellation | Available | Available with shared booking rules | PHPUnit and browser approval | Supervised UAT |
| Administration | Participant and company directories | Available | Available | PHPUnit authorization and directory tests | Supervised UAT |
| Administration | Website settings and media management | Available | Available with neutral defaults | PHPUnit and browser resource | Authorized site content |
| Training | Attendance recording and session locking | Available | Available | PHPUnit and browser | Supervised UAT |
| Training | QR camera check-in | Preview only | Available with native and fallback decoding | PHPUnit and fallback browser scan including replay | Physical camera acceptance |
| Training | Training completion | Available | Available | PHPUnit and browser issue journey | Supervised UAT |
| Training | Training feedback and evaluation | Available | Available | PHPUnit | Approved feedback delivery |
| Training | Basic assessment eligibility | Partial with fallback and legacy flags | Partial with explicit score and threshold rules | PHPUnit for safe eligibility | Full workflow depends on schema approval |
| Training | F1 independent assessment review | Isolated F1-R | Rehearsed with current code | Isolated PHPUnit and browser | Approve assessment schema and policies |
| Training | First certificate issue and revocation | Available with PDF safety gap | Available with checked private storage and revocation history | PHPUnit concurrency, rollback and browser | Supervised UAT |
| Training | Private certificate PDF | Available | Available with digest checks | PHPUnit and browser guest denial and PDF | Supervised UAT |
| Training | Public certificate verification | Available | Available | PHPUnit and browser | Approve superseded behavior with versioning |
| Training | Certificate reissue and history | Misleading action, blocked service | Rehearsed, hidden in main | Isolated PHPUnit | Approve schema and retention policy |
| Finance | Hosted Stripe TEST checkout | Integrated, historical provider pass | Integrated | Current provider double checks and historical provider pass | Current hosted provider test |
| Finance | Signed settlement and capacity reconciliation | Available | Available with shared capacity checks | PHPUnit signed synthetic events | Provider end-to-end evidence tracked separately |
| Finance | Payment status, failure, cancellation and expiry | Available | Available | PHPUnit and browser cancel return | Provider end-to-end evidence tracked separately |
| Finance | Payment retries and webhook idempotency | Available | Available | PHPUnit provider retry and replay | Supervised UAT |
| Finance | Private receipts and finance download | Available | Available with marked TEST receipt | PHPUnit and browser | Approved receipt identity |
| Finance | Staff finance records and reconciliation | Available | Available | PHPUnit and browser finance access | Authorized finance contact and UAT |
| Finance | Refund approval and Stripe TEST disbursement | Partial provider verification | Implemented with local approval and provider completion path | Browser approval and PHPUnit provider doubles | Complete current provider-backed TEST refund |
| Finance | Legacy payment provider activation | Historical records retained | Deferred, historical records preserved | Preservation and provider-scoping tests | Owner decision if ever required |
| Finance | Stripe live payments | Deferred | Deferred | TEST mode and live-event rejection checks | Separate organizational authorization |
| Platform | Nine reports and permissioned CSV | Available | Available with corrected dates and totals | PHPUnit and browser CSV | Supervised UAT |
| Platform | Central audit history | Partial, event records only | Available with read-only metadata projection | PHPUnit and browser access restrictions | Approved retention |
| Platform | Notification templates, outbox and retry | Available with reliability gap | Available with deduplication and encrypted new links | PHPUnit array mail and command retries | External delivery tracked separately |
| Platform | Scheduled command behavior | Available | Available with covered cutover and retry behavior | PHPUnit expiry, cleanup, reconciliation and overlap | Supervised operation tracked separately |
| Platform | Authentication and security controls | Available | Available with verified protected workflows | PHPUnit and browser access checks | Deployment security review |
| Platform | External SMTP delivery | Deferred | Deferred | Internal array transport verified | Approve sandbox, sender and recipients |
| Platform | Persistent scheduler and queue workers | Deferred | Deferred | Commands and intervals verified | Define operational monitoring and approve activation |
| Experience | MIROS portal branding | Partial | Application branding complete | Browser and main smoke; PDF and template tests | Official branding and copy sign-off |
| Experience | Responsive and accessible layouts | Available | Available | Four viewport sizes and automated accessibility checks | Device and assistive-technology UAT |
| Experience | Floating staff login background | Available | Preserved | Browser floating, hover, pause and reduced motion | Device UAT |

## L. Main website status

Serving the current `/home/hizal/trainingWeb` workspace. Read-only HTTP checks confirmed home and training catalogue, staff authentication entry, secure status entry, health, and compiled assets. A guest request to the admin entry resolved to the staff login. Workflow verification used current code in the disposable environment to protect recovered records. No preview port is required for ordinary use. [Main portal](http://127.0.0.1:8000) · [Staff panel](http://127.0.0.1:8000/admin)

## M. Lecturer-friendly summary

I restored the MIROS Training Portal and improved the registration, staff management, attendance, and certificate workflows. Staff can scan QR codes to record attendance, manage approved staff roles, and view important activity. Participants can register for training, follow their booking using a secure link, and download a certificate once they qualify. The portal checks available places when people register at the same time and protects certificate files before it records them as issued.

The final main version passed **504 automated tests**. Browser testing covered phones, tablets, and desktop sizes. The two recovered databases were backed up and checked. Existing registration, payment, and certificate records were preserved. The advanced assessment and reissue features were tested separately until MIROS approves their rules and database changes. The portal is ready for a supervised local demonstration. An approved release still requires payment sandbox verification, official content, and operating approval.
