# Individual Customer End-to-End Test Report

**Audit Date:** 2026-11-30  
**Environment:** Isolated Audit Sandbox (`http://127.0.0.1:8191`, DB `company_training_audit_testing`, MySQL 8.4.13)  
**Test Personas Used:** Fictional Individual A (`ind.a@audit.example.test`), Fictional Individual B (`ind.b@audit.example.test`), Fictional Pre-Settled Individual (`REG-IND-ENDED-001`)  
**Evidence Logs:** `.runtime/business-workflow-audit/e2e-results.json`, `.runtime/business-workflow-audit/backend-audit-results.json`, `.runtime/business-workflow-audit/final-phase-a.log`, `.runtime/business-workflow-audit/final-phase-b.log`

---

## 1. Public Website & Catalogue Verification (`PUB-01`..`PUB-15`)

All 14 executed public website checks **PASSED** in real Chromium:

| Check ID | Verification Description | Observed Result | Status |
|---|---|---|---|
| `PUB-01` | Homepage load | HTTP `200`, title `Welcome to MIROS Training Portal · MIROS Training Portal` (`01-public-home-1366.png`) | `PASS` |
| `PUB-14` | Managed promotional banner | Active managed banner rendered on homepage | `PASS` |
| `PUB-02` | Core navigation & info routes | `/trainings`, `/schedule`, `/track-registration`, `/certificates/verify`, `/help`, `/privacy`, `/terms` all HTTP `200` | `PASS` |
| `PUB-12` | Contact info & legal pages | Contact details, privacy policy, and terms rendered (HTTP `200`) | `PASS` |
| `PUB-03` | Published vs Draft visibility | 2 published trainings displayed; draft training hidden from catalogue | `PASS` |
| `PUB-04` | Livewire search filter | Typing search term dynamically narrowed catalogue cards without full reload | `PASS` |
| `PUB-05` | Training detail page | Title, syllabus, and overview displayed cleanly | `PASS` |
| `PUB-06` | Session details & fee | Venue, dates, instructor, and fee `RM 500.00` rendered accurately | `PASS` |
| `PUB-07` | Remaining seat count | UI displayed `30` seats matching DB `TrainingSession::availableSeats()` | `PASS` |
| `PUB-13` | Brochure PDF download | Managed brochure downloaded HTTP `200`, `1,121 bytes`, valid `%PDF-` signature | `PASS` |
| `PUB-15` | Direct draft URL protection | Requesting draft slug returned HTTP `404` | `PASS` |
| `PUB-08` | Public individual pathway | Step 3 presents self-sponsored individual path (`02-public-wizard-step3.png`) | `PASS` |
| `PUB-09` | Company Portal redirection link | Step 3 displays explicit Company Portal link (`count=1`) | `PASS` |
| `PUB-10` | Legacy public company radio removed | Radio absent; forced Livewire submission with `sponsorship=company` redirects to Company Portal | `PASS` |

---

## 2. Individual Account, Registration & Dashboard Journey (`IND-01`..`IND-25`)

| Check ID | Step | Observed Behavior & Evidence | Status |
|---|---|---|---|
| `IND-01` | Account / sign-in link request | Requested one-time sign-in link for new email `ind.a@audit.example.test` via `/my-training/sign-in` | `PASS` |
| `IND-02` | Authenticated dashboard access | Consuming signed link authenticated session and landed on `/my-training` (`03-individual-dashboard.png`) | `PASS` |
| `IND-03` | Password reset / recovery | Individual portal uses passwordless one-time email sign-in links; re-requesting a link recovers access, but no password or password-reset form exists by design | `PARTIAL` |
| `IND-07` | Step 2 required field validation | Submitting empty required participant fields halted progression with inline validation errors | `PASS` |
| `IND-08` | Review step fee summary | Review step displayed exact `RM 500.00` fee before submission | `PASS` |
| `IND-09` | Registration creation | Created booking `REG-01M8N3JQKEZVZ886JMCAS8PPG6` with 1 participant (`total_cents=50000`) | `PASS` |
| `IND-10` | Seat hold window | `seat_hold_status='held'`, `expires_in=15m` | `PASS` |
| `IND-20` | Live seat decrement | Session #1 available seats decremented immediately from `30` to `29` | `PASS` |
| `IND-23` | No company approval gate | `status='awaiting_payment'`, `company_approval_required=false` | `PASS` |
| `IND-11` | Stripe Checkout initiation | Payment record `PAY-01M8N3JQKKVK2PHBXMKQ1DZWBR` created with `provider='stripe'`, `environment='test'`; live hosted Checkout Session blocked because `STRIPE_SECRET` is empty (Phase 13 containment); graceful user notice displayed | `BLOCKED` |
| `IND-19` | Booking visibility in dashboard | `REG-01M8N3JQKEZVZ886JMCAS8PPG6` visible on `/my-training` with status and actions | `PASS` |
| `IND-22` | Logout & route protection | Post-logout navigation to `/my-training` redirected to `/my-training/sign-in` | `PASS` |
| `IND-17` | Receipt PDF download | Settled individual booking `REG-IND-ENDED-001` downloaded `RCP-20261130-M4UUM` (HTTP `200`, `3,965 bytes`, valid `%PDF-`) | `PASS` |
| `IND-21` | Cross-individual isolation | Individual B could not view Individual A's booking; direct receipt & payment URLs returned HTTP `302` | `PASS` |
| `IND-24` | Failed Stripe payment handling | Payment failure on `REG-01M8N3P2V6HTDD1WNHXD2QYYKX` (`PAY-01M8N3P2WE674DBG5CWWP1QKR5`) marked payment `failed`, kept booking `awaiting_payment`, and dispatched failure notice (`NOTIF-PAYF`, remediated via `DEF-05`) | `PASS` |
| `IND-25` | Expired seat hold release | Expiring hold on `REG-01M8N3P2BV51WK44KZDRVZRRTF` cancelled booking and released seat (`available=1`) | `PASS` |

---

## 3. Post-Training Individual Lifecycle (Attendance, Evaluation, Completion, Certificate)

| Check ID | Lifecycle Stage | Observed Evidence | Status |
|---|---|---|---|
| `TRN-02` | Attendance & QR check-in | **Retired in prior scope change (2026-11-23).** `/admin/attendance` returns HTTP `404`; `AttendanceRecordPolicy::before()` denies all active writes while preserving historical rows. | `FAILED` *(Missing by prior scope removal)* |
| `TRN-18` | Ineligible certificate block | Attempt to issue certificate before assessment/completion/evaluation was blocked with explicit checklist reasons (`Knowledge Assessment`, `Training Completion`, `Course Feedback Evaluation`) | `PASS` |
| `TRN-19` | Course feedback evaluation | Submitted course evaluation for `REG-IND-ENDED-001` (`overall_rating=5`) cleanly | `PASS` |
| `TRN-20` | Evaluation analytics | Evaluation analytics computed `responses=1`, `avg_overall=5` | `PASS` |
| `TRN-12` | Authorized completion approval | Authorized staff recorded training completion approval | `PASS` |
| `TRN-13` | Certificate issuance | Issued `CERT-2026-000003` (verification token `de433937-...`, valid `10,397-byte` PDF) | `PASS` |

---

## 4. Defects Discovered & Remediated in Individual Journey

- **`DEF-03` (P1 — Fixed & Retested):** Multiple throttled public/portal routes lacked a unique 3rd prefix argument in `routes/web.php`, causing cross-route IP rate-limit collisions (HTTP `429` after 2 sign-in link requests). Fixed with distinct prefixes (`individual-sign-in`, `individual-confirm`, `waitlist-individual`, etc.); `SEC-THROTTLE` passed post-fix.
- **`DEF-05` (P2 — Fixed & Retested):** `StripePaymentService` did not dispatch `NotificationService::sendPaymentFailed()` when transitioning a payment to `Failed`. Wired post-commit notification dispatch; verified via `NOTIF-PAYF` and `BusinessWorkflowAuditRegressionTest`.

## 5. Remaining Limitations for Individual Customers

1. **Live Stripe Test Checkout (`IND-11`):** Blocked pending installation of fresh rotated test-mode `STRIPE_SECRET` credentials by the Stripe account owner.
2. **Passwordless Design (`IND-03`):** Confirm with stakeholders that one-time email sign-in links satisfy individual account access/recovery policy without traditional passwords.
3. **Attendance Module (`TRN-02`):** Confirm whether Attendance remains permanently excluded from the individual training lifecycle.
