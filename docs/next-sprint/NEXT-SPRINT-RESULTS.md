# MIROS Training Portal — Next Sprint Results

**Project:** Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS)  
**Date:** 23 November 2026 · Malaysia time (MYT)

The current main portal passed fresh regression tests and read-only HTTP smoke checks on port 8000. A separate lecturer demonstration runs on port 8178 with clean fictional road-safety records, array mail, and external payments disabled. The combined F1 assessment and certificate-versioning candidate passed its isolated migration rehearsal (upgrade, clean pre-history rollback, reapply, and post-history rollback refusal) and full isolated test suite. Both gated schema features remain disabled in main pending organizational approval.

[Main portal](http://127.0.0.1:8000) · [Staff panel](http://127.0.0.1:8000/admin) · [Lecturer demo](http://127.0.0.1:8178)

---

## 1. Fixes implemented in this sprint

| Area | Confirmed problem | Fix implemented and regression coverage |
|---|---|---|
| **QR Attendance & Camera** | Staff could not switch cameras after granting permission, and camera disconnection could leave a stale preview open. | Added post-permission device enumeration and camera selector, active stream cleanup on switch, announced disconnect alert, and retry path while keeping manual code input available with loading state. |
| **QR Attendance Controls** | `Scan QR code` used `.btn-primary` (public-only CSS class) and rendered as unstyled plain text in the Filament admin workspace; `Stop camera` lacked secondary button affordance. | Styled `Scan QR code` with the MIROS admin gold primary button tokens (`--color-accent-fill` / `--color-accent-ink`, `min-h-11`) and `Stop camera` as a bordered secondary button. Covered by `AttendanceAndCheckinTest` and verified visually in `scanner-after.png`. |
| **Attendance Session Switching** | Switching sessions on `ManageAttendance` retained the previous scan result and manual token; missing session rendered a broken scanner block. | Cleared `scanResult` and `manualToken` in `updatedSessionId()`, released the camera track on session switch, and displayed clear guidance when no session is selected. |
| **Admin Notification Overlap** | Top-aligned Filament toast notifications (`.fi-no`) rendered at `top: 1rem`, overlapping the sticky `4rem` dark topbar Search input and User Menu on desktop and mobile. | Offset `.fi-panel-admin .fi-no.fi-vertical-align-start` cleanly below `--topbar-height` in `resources/css/filament/admin/theme.css`. Verified visually in `f1-assessment-browser.png` and `scanner-after.png`. |
| **Multi-Day / Post-Midnight Schedules** | Registration review, confirmation, secure status, payment checkout, and printable attendance roster could omit the end date when a session crossed midnight MYT or spanned multiple days. | Centralized `TrainingSession::displaySchedule()` and applied it consistently across `public-training-registration.blade.php`, `registration-confirmation.blade.php`, `registration-status.blade.php`, `payment-checkout.blade.php`, and `attendance-print.blade.php`. Added tests in `RegistrationStatusAndNotificationTest`, `StripePaymentAvailabilityTest`, and `AttendanceAndCheckinTest`. |
| **Public Checkout & Confirmation UX** | Confirmed registrations could show generic payment guidance; the unavailable-checkout notice rendered as a bare unstyled `<p>`; minor stray `r` class and punctuation typos existed on confirmation/review cards. | Tailored confirmation next steps to actual `awaiting_approval` / `awaiting_payment` / `confirmed` states, styled the unavailable-checkout notice as an accessible warning banner (`role="status"`), and cleaned confirmation/review markup and separators. |
| **Training Completions Accuracy & Safety** | Before syncing completion records, `manage-completions.blade.php` displayed `50.0%` attendance for `absent`/`excused` attendees instead of `0.0%`; `exempted` used unthemed `bg-purple-100`; action buttons lacked loading disables; empty session select had no fallback option. | Sourced displayed attendance percentage directly from `CertificateEligibilityService::evaluate()`, replaced unthemed purple with `--color-info-soft`/`--color-info`, added `wire:loading.attr="disabled"` to issuance/sync/invite buttons, and added empty-session `<option>` fallback. Covered by `CertificateAndEvaluationTest`. |
| **Operational Reports & Status Chart** | The pending-payments report mixed business and TEST totals and labeled rows as applications; unbroken ULID references pushed `Payment mode` off-screen at 1024 px; 6 of 9 reports lacked empty-state table guidance; Chart.js auto-skipped Y-axis status labels (`Confirmed`, `Awaiting Payment`, `Cancelled`) on `RegistrationActivity`. | Split `Pending business payments` and `Pending TEST payments`, added `Payment mode` badges (`TEST` / `Business`) and CSV column, enabled reference wrapping (`break-all`) so all 7 columns fit cleanly at 1024 px, added `@forelse` empty-state rows to all 9 reports, and set `y.ticks.autoSkip: false` in `RegistrationActivity`. Covered by `OperationalReportingAndSettingsTest` and `payment-report-after.png`. |
| **Staff Session Revocation** | A suspended staff member's previously issued file-backed session could become valid again after reactivation. | Added `RequireCurrentStaffAccess` middleware binding staff sessions to the latest `staff.access_changed` audit revision, refreshed revision on sign-in (`App\Filament\Auth\Login`), rotated remember tokens on access change, and clarified role/suspension helper copy in `UserResource`. Verified in `StaffAdministrationTest` and `staff-browser.py`. |
| **Certificate Versioning Rollback** | Rehearsed certificate-versioning reverse migration failed on MySQL 8.4 because dropping the new unique index left the existing `previous_certificate_id` foreign key without a supporting index. | Ensured the non-unique backing index exists before dropping the rehearsal unique constraint. Verified full up -> pre-history rollback -> reapply cycle and post-history rollback refusal in `company_training_combined_testing`. |
| **Demo & Delivery Polish** | Synthetic browser/demo fixtures used Faker Latin category names; `DEMO-GUIDE.md` contained a Codex-internal `rtk proxy` command prefix. | Replaced Faker categories with clean fictional `Road Safety Engineering` fixtures, seeded separated synthetic `TEST` and `Business` pending payment rows, and updated `DEMO-GUIDE.md` to invoke `.runtime/next-sprint/demo-shell` directly. |

---

## 2. Fresh PHPUnit, browser, and accessibility evidence

| Verification campaign | Passed | Failed / Errored | Skipped | Assertions / Coverage |
|---|---:|---:|---:|---|
| **Main PHPUnit suite** (disposable socket-only MySQL `company_training_testing`) | **512** | **0** | **0** | **2,816 assertions** (43.1 s) |
| **Combined F1 + Certificate Versioning PHPUnit suite** (`company_training_combined_testing`) | **575** | **0** | **0** | **3,104 assertions** (143.3 s) |
| **Main Playwright browser & WCAG A/AA campaign** (including focused retests) | **35** | **0 open** | **0** | 20 responsive + `axe-core` WCAG 2.0/2.1 A/AA checks (`390`, `768`, `1024`, `1440` px) + 15 functional workflow groups |
| **Isolated F1 assessment browser rehearsal** (`f1-browser.py`) | **1** | **0** | **0** | Draft entry, submission, same-actor approval denial, independent approval |
| **Main portal read-only HTTP smoke** (`http://127.0.0.1:8000`) | **5** | **0** | **0** | `/up`, `/`, `/trainings`, `/registration/status`, `/admin/login` (all HTTP `200`) |
| **Isolated lecturer demo HTTP smoke** (`http://127.0.0.1:8178`) | **2** | **0** | **0** | `/`, `/admin/login` (HTTP `200`, clean fictional `Road Safety Engineering` catalog) |

- **Code style & bundle:** Changed PHP files passed Laravel Pint (`vendor/bin/pint --dirty --format agent` -> `passed`); Vite 8.3.5 compiled production assets cleanly (`public/build/manifest.json`, `app-5Bhm_dX7.css`, `theme-CG8imyLO.css`, `app-D4GxJqVu.js`).
- **Browser retries documented transparently:** In the combined monolithic script run (`browser-qa.py`), the scanner step matched a lingering Filament toast outside `[x-data^=qrCheckinHandler]` and the subsequent login hit Filament's 5/min sign-in rate limit; the targeted re-runs (`scanner-retest.py`, `approval-hover-browser.py`, `finance-browser.py`, `staff-browser.py`, `pending-report.py`) passed 100% with zero open failures.
- **Historical coverage baseline:** The 23 November completion report recorded 40/48 (83%) implementation coverage and 37/48 (77%) fresh verification coverage across the 48-feature inventory. This sprint hardened, fixed defects in, and freshly reverified those workflows without inflating scores for unapproved gated features. [Previous feature matrix](../project-completion/FINAL-COMPLETION-REPORT.md#k-final-feature-matrix) · [Machine-readable evidence](test-evidence.json)

---

## 3. Before-and-after screenshots

All screenshots are genuine Playwright Chromium captures of running Laravel applications using disposable synthetic records.

| Surface | Before | After | Observed improvement |
|---|---|---|---|
| **Mobile attendance scanner (390 px)** | [Before](screenshots/scanner-before.png) | [After](screenshots/scanner-after.png) | Camera selector added, `Scan QR code` now renders as a gold primary button and `Stop camera` as a bordered secondary button, and Filament notifications appear cleanly below the dark topbar. |
| **Pending-payments report & status chart (1024 px)** | [Before](screenshots/payment-report-before.png) | [After](screenshots/payment-report-after.png) | Separate `Pending business payments` (`RM 150.00`) and `Pending TEST payments` (`RM 320.00`) totals, all 7 table columns including `Business` / `TEST` mode pills visible without horizontal scrolling, and all 7 Y-axis status labels visible on the `Registration status` bar chart. |

Additional verified captures: [Homepage (1440 px, clean fictional category)](screenshots/after-home.png) · [Staff login (390 px, preserved MIROS floating background)](screenshots/after-login-mobile.png) · [Isolated F1 independent assessment approval (1024 px, fixed toast position & gold buttons)](screenshots/f1-assessment-browser.png)

---

## 4. Updated feature verification matrix

| Workflow | Fresh verification evidence (this sprint) | Remaining approval / acceptance gate |
|---|---|---|
| **Home, catalogue, search & training details** | Playwright search, empty-state filter, course detail navigation, and 20 responsive + `axe-core` WCAG A/AA checks (`390–1440` px); port 8000 HTTP smoke. | Official MIROS branding assets, approved programme catalog, legal/privacy copy. |
| **Individual registration, confirmation & tracking** | Browser 4-step registration, confirmation next-step accuracy, single-use secure email link redemption & replay rejection; PHPUnit concurrency, validation, duplicate, and Malaysia multi-day schedule tests. | Staff-led UAT with approved representative scenarios. |
| **Company-sponsored registration & approvals** | Browser sponsored submission and Filament staff approval (`Confirmed` state); PHPUnit held-seat capacity, rejection, cancellation, and opt-in expiry cutover (`COMPANY_APPROVAL_EXPIRY_FROM` blank in main). | Policy decision on hold duration, future UTC cutover, and any historical row treatment. |
| **Payment checkout, Stripe TEST, receipts & refunds** | Browser unavailable-checkout banner, cancel return, guest receipt denial, authorized finance PDF download, and local TEST refund approval; 39+ PHPUnit Stripe/payment security tests covering MYR fee derivation, HMAC signatures, replay, retries, state/seat consistency, and simulated refunds. | Rotated `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, and isolated webhook receiver for fresh hosted Stripe TEST payment, refund, and settlement reconciliation. |
| **Attendance & QR camera check-in** | 390 px synthetic-camera Playwright test exercising fallback server decoder, replay rejection, camera switching (rear -> front), track disconnect alert + retry, permission denied fallback, manual input availability, and camera track cleanup on session switch; PHPUnit invalid, expired, wrong-session, and permission tests. | Physical hardware UAT on desktop Chromium, Android Chrome, and iOS Safari (including native `BarcodeDetector`). |
| **Training completions & initial certificates** | Browser certificate issuance, private PDF download, guest `404` denial, and masked public QR verification; PHPUnit durable staged PDF writes, corruption/write failure fail-closed behavior, concurrent issuance locks, revocation history, and unsynced `0.0%` absent attendance fix. | Training staff acceptance sign-off. |
| **Staff administration & audit history** | Browser and PHPUnit verification of staff provisioning, role assignment, suspension, reactivation, immediate invalidation of prior file and DB sessions, remember-token rotation, Super Administrator protection, privilege-escalation denial, and redacted audit projection. | Staff UAT and audit log retention policy. |
| **All nine operational reports & CSV export** | PHPUnit coverage of all 9 report calculations, Malaysia date boundaries, formula-injection-safe CSV exports, and dual permissions (`reports.export` + report view permission); browser CSV download and `Pending payments` TEST/business separation + Y-axis chart labels. | Finance & Registration UAT using authorized examples. |
| **Notifications, scheduler, queues & media cleanup** | PHPUnit verification using `array` mail and disposable sync jobs covering encrypted status links, outbox retry deduplication, expired-link refusal, seat-expiry cutover, payment reconciliation, media cleanup, and command overlap locks. | External SMTP sandbox approval, supervised scheduler/queue worker setup, and alert ownership. |
| **F1 assessment & certificate versioning (gated)** | Rebased `COMBINED-REHEARSAL.patch` (`git apply --check` passed cleanly on current main); 575 passing combined PHPUnit tests (3,104 assertions); fresh up -> rollback -> reapply migration rehearsal + post-history refusal; isolated F1 browser approval pass. | Formal DDL, threshold, reviewer, attempt, exemption, reissue reason, verification, and audit retention approvals. |
| **Lecturer demonstration environment** | Dedicated isolated portal running live on `http://127.0.0.1:8178` with separate MySQL schema, distinct key, private storage, array mail, external payments disabled, and clean fictional road-safety fixtures. | Optional live presentation dry-run. |

---

## 5. Payment & QR acceptance boundaries

- **Stripe TEST configuration:** Main `.env` is configured with `PAYMENT_PROVIDER=stripe`, `STRIPE_MODE=test`, `PAYMENT_MODE=sandbox`, `PAYMENT_LIVE_ENABLED=false`, and `pk_test_` / `sk_test_` / `whsec_` test keys. **Zero external Stripe API calls were made in this sprint**, and live payments remain disabled. The earlier RM 320.00 hosted checkout belongs to the prior isolated campaign. Fresh provider-backed hosted checkout, refund disbursement, and settlement reconciliation require rotated TEST credentials and an authorized isolated webhook receiver per [Operations and acceptance runbook](OPERATIONS-AND-UAT.md).
- **QR camera boundary:** Browser verification exercised the genuine PHP server fallback decoder (`AttendanceQrFrame`) and device switching/disconnect lifecycles via synthetic Chromium media streams at 390 px. Physical cameras, native `BarcodeDetector`, and mobile Safari permissions require hands-on execution using the manual checklist in [Operations and acceptance runbook](OPERATIONS-AND-UAT.md#physical-camera-acceptance).

---

## 6. Schema readiness, operations, lecturer demo & governance package

- **F1 Assessment & Certificate Versioning Readiness:** Full DDL impact, rollback repair, pre-history rollback proof, post-history refusal proof, and promotion checklist are in [SCHEMA-PROMOTION.md](SCHEMA-PROMOTION.md), backed by the verified patch [COMBINED-REHEARSAL.patch](COMBINED-REHEARSAL.patch). Neither migration was applied to `company_training` or `company_training_staging`.
- **Operations & Acceptance Runbook:** Scheduler, queue-worker, alerting, backup/restore rehearsal, deployment checklist, hosted Stripe TEST acceptance steps, and physical camera UAT checklist are in [OPERATIONS-AND-UAT.md](OPERATIONS-AND-UAT.md).
- **Lecturer Demonstration Walkthrough:** Step-by-step plain-English speaking guide using fictional data on `http://127.0.0.1:8178` (with synthetic credentials kept in owner-only `.runtime/next-sprint/run/demo-fixtures.json` mode `600`) is in [DEMO-GUIDE.md](DEMO-GUIDE.md).
- **Organizational Approval Package:** Single concise decision matrix covering all 10 pending governance approvals (sponsored expiry, F1 assessment, certificate reissue, merchant/receipt identity, email delivery, scheduler/queue, branding, privacy/legal, staff UAT, go-live) is in [ORGANIZATIONAL-DECISIONS.md](ORGANIZATIONAL-DECISIONS.md). No approval is assumed or claimed.

---

## 7. Database preservation & rollback evidence

- **Source baseline & rollback:** Pre-sprint owner-only archive `.runtime/next-sprint/baseline/workspace.tar` passed `sha256sum -c SHA256SUMS` (`workspace.tar: OK`). Complete changed-file inventory and rollback instructions are in [CHANGE-MANIFEST.md](CHANGE-MANIFEST.md).
- **Recovered databases (`company_training` and `company_training_staging`):**
  - All 92 recovered tables (`46` + `46`) were checksummed via `recovered-fingerprint.py`.
  - **Final verification pass (`recovered-before-pass2.json` -> `recovered-final-pass2.json`):** **92 of 92 tables matched 100% identically** (`0` diffs).
  - **Full sprint span (`recovered-before.json` -> `recovered-final-pass2.json`):** **91 of 92 tables matched identically** — zero business tables (registrations, participants, payments, receipts, attendance, completions, certificates, users) changed, zero `company_training_staging` tables changed, and zero migrations were applied. The sole difference was `company_training.cache` from an earlier local request prior to file-cache isolation; port 8000 now runs with `SESSION_DRIVER=file CACHE_STORE=file`.
  - All PHPUnit, migration rehearsal, Playwright browser, and lecturer demo writes executed solely against a `--skip-networking` socket-only MySQL instance where `company_training` and `company_training_staging` do not exist.
- **Git refs:** All project checkpoint refs and unborn `main` were preserved; only VS Code Codex's internal `refs/codex/turn-diffs/checkpoints/...` ref rotated at the end of its prior session.

---

## 8. Remaining blockers by priority

| Priority | Blocker | Type | Required action before public release |
|---|---|---|---|
| **P0** | Sponsored hold expiry cutover, F1 assessment policy/DDL, and certificate versioning policy/DDL | Organizational policy & schema | Review [ORGANIZATIONAL-DECISIONS.md](ORGANIZATIONAL-DECISIONS.md) and [SCHEMA-PROMOTION.md](SCHEMA-PROMOTION.md); keep candidate migrations off recovered databases until formally signed off. |
| **P0** | Fresh hosted Stripe TEST checkout, refund, and settlement reconciliation | Rotated credentials & sandbox webhook | Provision rotated TEST keys and an authorized isolated webhook receiver, then execute [OPERATIONS-AND-UAT.md](OPERATIONS-AND-UAT.md#hosted-stripe-test-acceptance). Live mode remains disabled pending separate sign-off. |
| **P1** | Physical camera, mobile Safari, assistive-technology, and role-based staff UAT | Hands-on acceptance testing | Execute the physical camera and staff checklists with Training, Registration, Finance, and Administration representatives. |
| **P1** | Outbound email sandbox, supervised scheduler/queue worker, and alerting ownership | Operations & infrastructure | Approve sender domain, finance alert recipient, cron/systemd supervisor, monitoring, and backup/restore owners before enabling continuous jobs or external SMTP. |
| **P1** | Official MIROS brand assets, live programme catalog, receipt/tax identity, and legal/privacy text | Content & governance | Supply approved institutional copy and legal notices and complete written go-live authorization. |

**Readiness verdict:** Ready for **supervised local UAT** and **lecturer presentation** (port `8000` for read-only review on recovered data; port `8178` for live synthetic interactive demo). Public deployment remains a **no-go** until P0/P1 gates above are formally signed off.
