# Stage 2D Controlled UAT Plan & Executable Test Catalogue (`Approval G2`)

**Date:** 2026-11-13  
**Authorization Status:** **AWAITING COMPANY APPROVAL (`Approval G2`) — PREPARATION ONLY**  
**Test Data Constraint:** Fictional participants (`@uat-example.test`) and fictional organizations ONLY; **zero real participant PII, zero live cards, and zero customer emails.**

---

## 1. Existing Roles & UAT Participant Mapping (No New Accounts Invented)

Mapped strictly to existing implemented roles in [config/training.php](file:///home/hizal/trainingWeb/config/training.php) (`super_administrator=2`, `training_administrator=1`, `registration_staff=1`, `finance_staff=1`, `participant=10` in baseline seeding):

| UAT Business Actor | Mapped System Role / Auth Model | Authorized Permissions Actually Verified in `config/training.php` |
|---|---|---|
| **Training Administrator** | `training_administrator` (`TrainingAdministrator`) or `super_administrator` (`SuperAdministrator`) | `trainings.manage`, `sessions.manage`, `attendance.manage`, `certificates.manage` (only `SuperAdministrator` additionally holds `settings.manage`, `registrations.manage`, `payments.*`, `reports.export`, `audit.view`) |
| **Company Representative** | Public unauthenticated web flow / `/registration/status` magic-link session | Submit `company`-sponsored multi-participant registrations; view own registration confirmation/status cleanly |
| **Individual Participant** | Public unauthenticated web flow / `/my-certificates` magic-link | Submit `self`-sponsored registrations, initiate payment, look up status via magic link, verify/download own certificates & feedback |
| **Attendance Officer** | `registration_staff` (`RegistrationStaff`) or `training_administrator` | `attendance.view`, `attendance.manage` (QR check-in, manual status updates, print roster; `overrideAttendanceAction` on completed sessions logged cleanly) |
| **Finance Reviewer** | `finance_staff` (`FinanceStaff`) or `super_administrator` | `payments.view`, `payments.reconcile`, `refunds.manage`, `reports.export` (denied trainings/certificates mutations) |
| **Certificate Recipient** | Public `/my-certificates` & `/verify-certificate/{verificationToken}` | Verify masked holder name, inspect status badges, download private PDF (`certificates.download`) |
| **Management Reviewer** | `super_administrator` (`SuperAdministrator`) + Read-only executive review | Full access to `reports.export`, `audit.view`, `settings.manage`, `Dashboard`, and UAT evidence packets |

---

## 2. Complete Executable UAT Catalogue (`UAT-01` through `UAT-16`)

### `UAT-01` — Public Training Discovery
- **Prerequisites:** UAT DB seeded with fictional published courses; asset build present.
- **Responsible Role:** Public Visitor / Individual Participant.
- **Test Data:** Active fictional programme & open session fixture.
- **Exact Actions:** Browse `/`, open `/trainings`, apply category/keyword filters, open `/trainings/{slug}`, inspect available session dates, fees, and per-programme instructions.
- **Expected Results:** Zero horizontal overflow across mobile (`390px`) and desktop (`1440px`); `>= 44×44` px interactive controls; real remaining seats displayed accurately.
- **Evidence Required:** Browser URL log + viewport screenshots (`0` console/HTTP `>=400` errors).
- **Pass/Fail Criteria:** Pass if search/filter results and session availability match UAT DB state cleanly.
- **Known Blockers:** Fictional demo data until **Approval G1**.
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-02` — Individual Registration
- **Prerequisites:** Open session capacity `>= 1` seat.
- **Responsible Role:** Individual Participant (unauthenticated).
- **Test Data:** Fictional attendee (`Siti UAT Indiv`, `siti-indiv@uat-example.test`, synthetic ID/phone).
- **Exact Actions:** Visit `/trainings/{slug}/register/{session}`, complete Step 1–Step 3 (`sponsorship = self`), tick consent checkboxes, click `Submit Registration`.
- **Expected Results:** Redirects to `/registration/confirmation/{reference}` (`awaiting_payment`), creates 15-min `SeatReservation` (`held`), displays full `submitted_full_name` (`Siti UAT Indiv`) cleanly.
- **Evidence Required:** Confirmation screenshot + `REG-*` reference code.
- **Pass/Fail Criteria:** Seat capacity decrements by `1`; full submitted name renders; no server `500`.
- **Known Blockers:** None in code (payment leg tested cleanly in `UAT-11`).
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-03` — Group / Company Registration
- **Prerequisites:** Open session capacity `>= 2` seats.
- **Responsible Role:** Company Representative.
- **Test Data:** Fictional company (`UAT Safety Sdn Bhd`) + `2` fictional attendees (`uat-grp1@uat-example.test`, `uat-grp2@uat-example.test`).
- **Exact Actions:** Visit `/trainings/{slug}/register/{session}`, select `seat_count = 2`, choose `company` sponsorship, enter billing contact & 2 participants, submit.
- **Expected Results:** Status transitions cleanly to `awaiting_approval`; holds `2` seats for `48h` (`company_approval_hold_hours`); calculates `2 × fee_cents`.
- **Evidence Required:** Confirmation screenshot showing `2` submitted participant rows.
- **Pass/Fail Criteria:** Exact seat count held; total fee accurate (`2 × unit`).
- **Known Blockers:** None (`INV-002` uploads/pro-forma invoices remain out of scope).
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-04` — Admin Publication
- **Prerequisites:** Authenticated `TrainingAdministrator` (`certificates.manage`, `trainings.manage`).
- **Responsible Role:** Training Administrator.
- **Test Data:** New draft course `"UAT Draft Fire Drill (Fictional)"` + future open session.
- **Exact Actions:** Create draft at `/admin/trainings/create`, attach `Open` session, verify hidden from anonymous `/trainings`, then publish training and re-check `/trainings`.
- **Expected Results:** Draft returns HTTP 404 or absent publicly until status = `Published` and `published_at <= now()`.
- **Evidence Required:** Before/after catalogue listing screenshots.
- **Pass/Fail Criteria:** Draft strictly private; published programme immediately searchable publicly.
- **Known Blockers:** None.
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-05` — Registration Decisions
- **Prerequisites:** `awaiting_approval` group booking (`UAT-03`) + 2 open admin tabs simulating concurrent review.
- **Responsible Role:** `RegistrationStaff` / Management Reviewer (`SuperAdministrator`).
- **Test Data:** `UAT-03` booking + second pending booking to reject.
- **Exact Actions:** Reject second tab in Filament `/admin/registrations/{record}`, then attempt `Approve` in the stale first tab; separately approve fresh `UAT-03` booking.
- **Expected Results:** Stale approval refuses revival (`AUD-003`) with reload warning; fresh approval transitions `UAT-03` cleanly to `confirmed` and commits `SeatReservation` (`committed`, `expires_at = null`); `FinanceStaff` cannot approve (`403`).
- **Evidence Required:** UI error alert on stale tab + DB `audit_logs` & `seat_reservations` evidence.
- **Pass/Fail Criteria:** Stale revival blocked; non-authorized roles denied cleanly.
- **Known Blockers:** None.
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-06` — Attendance
- **Prerequisites:** Confirmed participant in an active UAT session; separate `Completed` historical session fixture.
- **Responsible Role:** Attendance Officer (`RegistrationStaff` or `TrainingAdministrator`).
- **Test Data:** Confirmed participant (`UAT-05`) + `Completed` fixture.
- **Exact Actions:** Open `/admin/attendance`, check in attendee (QR single-use token or manual `Present`), lock session, unlock with valid reason (`>= 5` chars), test `Completed` session verifies `Unlock session` button absent (`Completed session locked (Override required)`), execute per-row audited `Override`.
- **Expected Results:** Single-use QR token rejects replay; completed session refuses bulk unlock (`AUD-008`); per-row override records entry in `attendance_histories` + `audit_logs`.
- **Evidence Required:** Roster screenshot + print/CSV check + `audit_logs` entry.
- **Pass/Fail Criteria:** Completed bulk unlock unavailable; override reason `< 5` chars rejected.
- **Known Blockers:** Physical hardware camera operation outside browser desktop (`QA manual mobile check recommended`).
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-07` — Completion
- **Prerequisites:** Unfinalized non-assessed session initially opened BEFORE marking attendance (`AUD-004` sequence), then attendance marked `Present` (`100%`) and financial clearance verified.
- **Responsible Role:** Training Administrator (`TrainingAdministrator`).
- **Test Data:** Non-assessed fictional cohort (`has_assessment = false`).
- **Exact Actions:** Open `/admin/completions` early (`not_started`), go mark attendance `Present`, return to `/admin/completions` and click `Synchronize`.
- **Expected Results:** Explicit sync updates `attendance_percentage = 100.00`, `status = Completed`, `is_eligible_for_certificate = true`, unlocking `Issue Certificate` (`AUD-004` fix verified).
- **Evidence Required:** Before/after completion table screenshots.
- **Pass/Fail Criteria:** Progression works without permanent lock bug.
- **Known Blockers:** Assessed courses tested only after **F1** (`UAT-08`).
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-08` — Assessment
- **Prerequisites:** **Approval F1** signed off AND integrated into codebase; test course with `has_assessment = true` and explicit `passing_score` (`e.g. 75.00`).
- **Responsible Role:** Training Administrator (`TrainingAdministrator`) & Second Reviewer (`SuperAdministrator` if Option A chosen).
- **Test Data:** Fictional candidate at failing (`60.00`), boundary (`75.00`), and reassessment/amendment scores.
- **Exact Actions:** Attempt null `passing_score` (must block), enter draft score (`submitted`), attempt unauthorized role entry (`FinanceStaff` denied), verify dual-control / approval step, inspect `/verify-certificate/{token}` to confirm numeric score never leaks.
- **Expected Results:** Matches F1 policy Q1–Q12 cleanly.
- **Evidence Required:** Approved policy sign-off + PHPUnit/E2E acceptance screenshots + audit log extract.
- **Pass/Fail Criteria:** Passing issues eligibility; fail/unapproved blocks; `60.00%` silent default absent.
- **Known Blockers:** **BLOCKED — AWAITING APPROVAL F1** (`Stage 2D`: cannot pass/execute in normal runtime until F1 approved and integrated).
- **Sign-Off:** `[ ] PASS  [ ] BLOCKED (F1)  | Reviewer: __________ | Date: __________`

### `UAT-09` — Certificates (First-Time Issuance & Verification)
- **Prerequisites:** Eligible completed participant from `UAT-07`.
- **Responsible Role:** Training Administrator (`issue`) -> Certificate Recipient (`verify`/`download`).
- **Test Data:** Eligible UAT participant (`Siti UAT Indiv`).
- **Exact Actions:** Issue certificate from `/admin/completions`, verify row appears in `/admin/certificates`, view private PDF download as admin & via `/my-certificates`, scan/visit `/verify-certificate/{verificationToken}` anonymously, test reissue refusal message cleanly.
- **Expected Results:** Unique `CERT-*` + UUID generated; anonymous verify displays `Valid`, masked holder name (`S*** U** I****`), training title, dates, `0` NRIC/scores exposed; `/my-certificates` unauthorized access blocked.
- **Evidence Required:** Masked verification screenshot + private PDF header verification.
- **Pass/Fail Criteria:** Verification accurate; PDF stored outside `public/`; existing refusal message protects against overwrite.
- **Known Blockers:** Versioned reissue tested only in `UAT-10`.
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-10` — Certificate Reissue (Versioned)
- **Prerequisites:** **Approval F2** (migration verified on UAT schema) AND **Approval F3** (version-aware runtime integrated) + issued `v1` certificate from `UAT-09`.
- **Responsible Role:** Training Administrator (`certificates.manage`) -> Certificate Recipient.
- **Test Data:** Existing `v1` certificate from `UAT-09` (`reissue_reason = "Corrected spelling in surname for UAT verification"`).
- **Exact Actions:** Execute reissue in Filament certificate modal, inspect original `v1` verification link AND new `v2` verification link, inspect `v1.pdf` SHA-256 unchanged, test revocation of `v2` (`Superseded` vs `Revoked` distinct).
- **Expected Results:** Old `v1` URL shows amber **`Superseded`** notice linking to `v2`; `v2` shows **`Valid` (`Version 2`)**; original `v1` PDF byte-identical; `v1` history preserved cleanly on revoked `v2`.
- **Evidence Required:** Both public verification screenshots + SHA-256 diff check + `audit_logs`.
- **Pass/Fail Criteria:** Zero overwritten tokens/numbers/PDFs; concurrent stale request rejected cleanly.
- **Known Blockers:** **BLOCKED — AWAITING APPROVAL F2 & F3**.
- **Sign-Off:** `[ ] PASS  [ ] BLOCKED (F2/F3)  | Reviewer: __________ | Date: __________`

### `UAT-11` — Stripe TEST
- **Prerequisites:** **Approval A** granted (`STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` set in isolated `.env.uat`, `stripe listen` active against UAT endpoint, `PAYMENT_LIVE_ENABLED=false`).
- **Responsible Role:** Individual Participant (`checkout`) + Finance Reviewer (`/admin/payments`).
- **Test Data:** `UAT-02` registration (`RM 350.00`), Stripe test success (`4242...`) + decline card + expired checkout + authorized UAT Stripe test refund.
- **Exact Actions:** Click `Pay Now`, complete checkout on `checkout.stripe.com`, verify webhook return (`200`), download test receipt (`RCP-*`), inspect `/admin/payments` and `Dashboard` `FinanceOverview`, run `RefundService::executeStripeRefund()` test case.
- **Expected Results:** Registration auto-confirms after signed Stripe webhook (not merely browser return URL); `FinanceOverview` counts under **`Stripe test settlements`**, zero under `Confirmed live revenue`; test receipt shows `TEST RECEIPT — NOT VALID FOR PAYMENT`.
- **Evidence Required:** Redacted Stripe Dashboard event IDs + receipt PDF + FinanceOverview screenshot.
- **Pass/Fail Criteria:** Full hosted Stripe TEST payment, decline, expiry, duplicate replay, and refund verified end-to-end.
- **Known Blockers:** **BLOCKED — AWAITING APPROVAL A**.
- **Sign-Off:** `[ ] PASS  [ ] BLOCKED (A)  | Reviewer: __________ | Date: __________`

### `UAT-12` — Email
- **Prerequisites:** **Approval B** granted (sandbox SMTP/Mailpit active + allowlisted QA emails configured in `.env.uat`, outbound firewall verified).
- **Responsible Role:** Individual Participant + Training Administrator (`notifications:retry`).
- **Test Data:** Allowlisted QA recipient address (`uat-qa@<approved-domain>`).
- **Exact Actions:** Trigger `registration_received`, `status_verification` lookup link (`/registration/status`), `payment_received`, `registration_confirmed`, `certificate_issued`; click delivered magic link; simulate temporary SMTP failure then recover via `notifications:retry`.
- **Expected Results:** All tested emails arrive in sandbox inbox cleanly with HTML-escaped data, working links pointing to UAT `APP_URL`, and `notification_outbox` transitions `failed -> sent` after retry. Zero external sends to non-allowlisted emails.
- **Evidence Required:** Sandbox inbox screenshots + `notification_outbox` trace.
- **Pass/Fail Criteria:** Inbox arrival + valid magic link (`< 30 min` valid, post-expiry blocked) + retry recovery.
- **Known Blockers:** **BLOCKED — AWAITING APPROVAL B**.
- **Sign-Off:** `[ ] PASS  [ ] BLOCKED (B)  | Reviewer: __________ | Date: __________`

### `UAT-13` — Reports
- **Prerequisites:** Confirmed UAT bookings, payments (`stripe:test` / `simulated`), attendance, and certificates seeded in UAT DB.
- **Responsible Role:** Finance Reviewer (`finance_staff`) & Management Reviewer (`super_administrator`).
- **Test Data:** Multi-session UAT date range (`>= 2` programmes).
- **Exact Actions:** Open `/admin/reports`, apply training/date/status filters, compare summary totals against `/admin/payments` and `FinanceOverview`, export CSVs, check `TrainingAdministrator` denied (`403`).
- **Expected Results:** Filtered CSV headers & rows match displayed screen metrics and exclude cancelled/unsettled noise; `TrainingAdministrator` lacks `reports.export`.
- **Evidence Required:** Screen screenshot vs exported CSV checksum/reconciliation sheet.
- **Pass/Fail Criteria:** Zero total discrepancies across screen, CSV, and underlying DB rows.
- **Known Blockers:** None.
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-14` — Settings
- **Prerequisites:** Authenticated `SuperAdministrator` (`settings.manage`) on isolated UAT instance.
- **Responsible Role:** Management Reviewer (`SuperAdministrator`).
- **Test Data:** Fictional UAT guidance string (`UAT_TEST_GUIDANCE_Bring ID badge`) and fictional contact string + empty/XSS test string (`<script>alert(1)</script>`).
- **Exact Actions:** Edit `company.registration_instructions` and `company.contact_info` at `/admin/website-settings`, inspect `/`, `/trainings/{slug}/register/{session}`, `/registration/confirmation/{ref}`, and `/registration/status`. Verify `TrainingAdministrator` cannot view/edit `/admin/website-settings` (`AUD-009`).
- **Expected Results:** Both fields save, render HTML-escaped cleanly (`<script>` shown as literal text, never executed), and empty fields omit helper boxes cleanly.
- **Evidence Required:** Public page screenshots across all 4 destinations + empty-field screenshot.
- **Pass/Fail Criteria:** Full display parity + XSS immunity + role protection.
- **Known Blockers:** Must not test on production DB before UAT.
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-15` — Security / Privacy
- **Prerequisites:** UAT DB containing a protected historical participant (`job_title = 'PROTECTED_EXECUTIVE_ROLE'`, `email = 'protected@uat-example.test'`).
- **Responsible Role:** Management Reviewer / QA Security Verifier.
- **Test Data:** Anonymous registration re-using `protected@uat-example.test` with new fictional name/title + low-privilege `FinanceStaff` / `RegistrationStaff` test logins.
- **Exact Actions:** Submit anonymous registration (`AUD-002`/`AUD-006`); attempt cross-role access (`/admin/website-settings` as `FinanceStaff`, `/admin/certificates` reissue as `RegistrationStaff`, unsigned webhook POST to `/payments/stripe/webhook`, direct URL access to confirmation/payment from fresh anonymous browser).
- **Expected Results:** Protected `job_title` never appears (`AUD-002`); newly submitted `full_name` shown (`AUD-006`); role violations return `403`; unsigned webhook returns HTTP `400`; anonymous confirmation/payment redirects to `/registration/status`.
- **Evidence Required:** Screenshots + HTTP status log (`403` / `400` / `302`).
- **Pass/Fail Criteria:** Zero PII leaks, zero horizontal privilege bypasses, `0` CSRF/XSS openings.
- **Known Blockers:** None.
- **Sign-Off:** `[ ] PASS  [ ] FAIL  | Reviewer: __________ | Date: __________`

### `UAT-16` — Operational Recovery & Scheduler Review
- **Prerequisites:** UAT backup dump (`company_training_uat`), UAT scheduler dry run (after **Approval C** for UAT timer OR isolated CLI rehearsal), and read-only recovery review docs (**Approval D** if comparing old volume).
- **Responsible Role:** Operations / DevOps Reviewer + Management Reviewer.
- **Test Data:** Expiring fictional `awaiting_payment` UAT hold (`expires_at < now()`) vs `confirmed` UAT hold (`expires_at < now()`), pre-UAT encrypted SQL dump.
- **Exact Actions:** Restore UAT backup into scratch verification schema and verify table counts/SHA-256 (`AUD-014` procedure); execute `bin/php artisan schedule:run` cleanly in UAT; verify expiring hold releases cleanly while confirmed booking stays intact; confirm **no writes hit `company_training` or `company_training_staging`**.
- **Expected Results:** Backup restores cleanly without errors; `reservations:expire` is idempotent; `notifications:retry` respects lock; recovery freshness limitation explicitly accepted OR verified per **Approval D**.
- **Evidence Required:** Restore verification log + scheduler log + preservation fingerprint check.
- **Pass/Fail Criteria:** Verified clean restore + zero corruption + documented freshness status.
- **Known Blockers:** Old-disk comparison sub-check **BLOCKED** pending **Approval D**; persistent host timer **BLOCKED** pending **Approval C**.
- **Sign-Off:** `[ ] PASS  [ ] PARTIAL (D/C PENDING)  | Reviewer: __________ | Date: __________`
