# Participant Withdrawal, Refund Separation & Replacement Test Report

**Audit Date:** 2026-11-30  
**Environment:** Isolated Audit Sandbox (`company_training_audit_testing`, MySQL 8.4.13) + PHPUnit 12 Regression Suite  
**Test Subject Cohort:** Settled 5-participant corporate booking `REG-01M8N3KDS61KCC6613R7RCQQTN` (`INV-01M8N3KNA0ST5PGD4154GXWP98`, `PAY-01M8N3P1Z4EYMT4C220Z2SRQCR`, `RM 2,500.00`, Session #1)

---

## 1. Participant Withdrawal & Seat-Release Verification (`WDR-01`..`WDR-18`)

| Check ID | Approved Business Rule | Observed Behavior & Evidence | Status |
|---|---|---|---|
| `WDR-01` | Withdrawal request must NOT prematurely release seat | After company submitted withdrawal request for 1 of 5 participants, Session #1 remained at `23` available seats (not released prior to staff approval) | `PASS` |
| `WDR-04` | Staff-approved withdrawal preserves participant audit history | Staff approved withdrawal; `registration_participants` row preserved (not deleted) with `withdrawn_at=2026-11-30 02:14:02` | `PASS` |
| `WDR-06` | Exact +1 seat release upon approval | Session #1 available seats incremented `23 -> 24`; `registrations.seat_count` updated `5 -> 4` (matching 4 active, 1 withdrawn participants) | `PASS` |
| `WDR-09` | Original corporate invoice preserved intact | `INV-01M8N3KNA0ST5PGD4154GXWP98` remained `quantity=5`, `total_cents=250000`, `status='paid'` | `PASS` |
| `WDR-10` | Original settled payment preserved intact | `PAY-01M8N3P1Z4EYMT4C220Z2SRQCR` remained `status='succeeded'`, `paid_amount_cents=250000` | `PASS` |
| `WDR-11` | Zero automatic Stripe refunds | Approving withdrawal triggered `0` refund records and `0` Stripe Refund API calls | `PASS` |
| `CAP-10` | Idempotent / repeated withdrawal approval blocked | Re-approving the already-withdrawn participant was rejected; `seat_count` stayed `4` and Session #1 seats did not double-increment | `PASS` |
| `WDR-18` | Withdrawn participant ineligible for certificates | `CertificateEligibilityService` blocked issuance for the withdrawn participant; reconciliation verified `0` active certificates on withdrawn participants | `PASS` |

---

## 2. Finance-Only Refund Authorization (`WDR-13`, `WDR-14`, `WDR-16`)

| Check ID | Authorization / Financial Control | Observed Behavior & Evidence | Status |
|---|---|---|---|
| `WDR-14` | Non-Finance staff blocked from refunds | `RegistrationStaff` user denied by `Gate::allows('refunds.manage')` (`false`) and `RefundPolicy` when attempting to create/authorize a refund | `PASS` |
| `WDR-13` | Finance Officer manual partial refund | Finance Officer authorized partial refund `REF-01M8N3P2YN0EPVY9PEKZ1EHKW9` for `50,000` sen (`RM 500.00`, 1 withdrawn seat) against `PAY-01M8N3P1Z4EYMT4C220Z2SRQCR` (`status='approved'`) | `PASS` |
| `WDR-16` | Over-refund / duplicate full refund prevented | Subsequent attempt to refund more than remaining settled balance (`RM 2,000.00`) rejected by `RefundService` settled-amount guard | `PASS` |

---

## 3. Related Defects Discovered & Remediated

1. **`DEF-06` (P2 — Fixed & Retested):** `resources/views/company/trainings/payment.blade.php` previously divided preserved `total_cents` (`RM 2,500.00`) by active `seat_count` (`4`), falsely showing `4 × RM 625.00`. Updated to read the immutable cohort rate (`$invoice?->unit_cents ?? $firstParticipant?->fee_cents`) and clearly display `5 × RM 500.00 stored cohort rate` with active/withdrawn participant counts when withdrawals exist. Covered by `BusinessWorkflowAuditRegressionTest`.
2. **`DEF-08` (P2 — Fixed & Retested):** `app/Services/ReportService.php::getTrainingCompletionSummary()` previously counted withdrawn `registration_participants` in denominator totals. Updated with `->whereNull('withdrawn_at')` and covered by `BusinessWorkflowAuditRegressionTest`.

---

## 4. Participant Replacement / Employee Substitution (`REP-01`)

| Check ID | Scope | Observed State | Status |
|---|---|---|---|
| `REP-01` | Corporate employee substitution | Backend endpoint `POST /company/registrations/{reference}/substitute` and `CompanyRegistrationService::substituteEmployee()` exist, **but** feature flag `TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION` defaults to `false`. There is currently **no Company Portal UI form**, no MIROS staff review gate, no replacement confirmation email, and substituting during `awaiting_payment` does not re-trigger company approval (`APP-20` governance consideration). | `PARTIAL` |

**Action Required:** Obtain business policy confirmation on whether employee substitution is required for launch (and if so, define re-approval, staff-review, and cutoff-window rules before enabling the feature flag and building the UI).
