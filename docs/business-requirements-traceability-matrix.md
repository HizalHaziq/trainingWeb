# Business Requirements Traceability Matrix

**Audit Date:** 2026-11-30  
**Scope:** End-to-end mapping from Approved Business Policies (Prompt Section 2) and Detailed Verification Scenarios (Sections 6–26) to implementation files, executed tests, evidence logs, and verified status.

---

## 1. Status Legend

| Status | Meaning |
|---|---|
| `PASS` | Implemented and independently verified with observable evidence in isolated audit sandbox and/or automated regression suite. |
| `PARTIAL` | Partially implemented or satisfied via an alternate design; explicit gap or policy decision documented. |
| `BLOCKED` | Application logic present, but full live verification is blocked by an external operational dependency (e.g., cleared Stripe test credentials, offline/lagging staging, no external SMTP). |
| `FAILED` | Verification executed and failed a required check (e.g., `composer audit` advisories, missing Attendance gate). |
| `NOT TESTED` | Out of current policy scope (`N/A` pending business policy). |

---

## 2. Approved Core Business Policy Matrix

| Req ID | Approved Business Policy | Implementation Source | Verification IDs | Status | Evidence Reference |
|---|---|---|---|---|---|
| `POL-01` | Individual accounts supported | `app/Http/Controllers/IndividualPortalController.php`, `app/Services/IndividualAuthService.php` | `IND-01`, `IND-02`, `IND-03` | `PARTIAL` | Passwordless one-time email sign-in link works end-to-end (`e2e-results.json`); no password/reset UI by design. |
| `POL-02` | Company accounts supported | `app/Http/Controllers/CompanyAuthController.php`, `app/Models/Company.php`, `app/Models/CompanyUser.php` | `COM-01`, `COM-03`, `COM-07`..`COM-15` | `PASS` | Pending/suspended blocked, verified Company A login & RBAC verified (`e2e-results.json`). |
| `POL-03` | Individual payment via Stripe | `app/Services/Payment/StripePaymentService.php`, `app/Http/Controllers/PublicPaymentController.php` | `IND-11`, `IND-24`, `PAY-25`, `PAY-28` | `BLOCKED` | Local signed webhook, failed payment, late expiry & `environment=test` pass; external hosted Stripe Checkout blocked (`STRIPE_SECRET` cleared). |
| `POL-04` | Company payment via Stripe only | `app/Http/Controllers/Company/CompanyPaymentController.php`, `config/payment.php` | `PAY-07`..`PAY-25`, `PAY-EXT-01`, `PAY-EXT-02` | `BLOCKED` | Only Stripe test checkout/webhook path exists for companies (no FPX/manual bank bypass); external Checkout blocked by missing `STRIPE_SECRET` and `COMPANY_STRIPE_TEST_CHECKOUT=false`. |
| `POL-05` | Mandatory company approval before payment (no staff bypass) | `app/Services/BookingService.php`, `app/Http/Controllers/Company/CompanyApprovalController.php`, `app/Filament/Resources/Registrations/RegistrationResource.php` | `APP-04`..`APP-17` | `PASS` | Pre-approval payment POST returns `403`; unauthorized Booking Officer approval returns `403`; staff bypass prevented. |
| `POL-06` | Company group size min 1, max 20 (frontend & backend) | `resources/views/company/trainings/register.blade.php`, `app/Services/Company/CompanyRegistrationService.php` | `GRP-01`..`GRP-07`, `GRP-14`, `GRP-15` | `PASS` | 1, 5, 20 pass; 0 and 21 rejected UI + crafted POST; insufficient seats create 0 partial records (`05-company-21-blocked.png`). |
| `POL-07` | Company invoice after approval (unique number, immutable snapshot, PDF) | `app/Services/Company/CompanyInvoiceService.php`, `app/Models/CompanyInvoice.php`, `resources/views/pdf/company-invoice.blade.php` | `INV-01`..`INV-03`, `INV-11`, `INV-13` | `PASS` | `INV-01M8N3KNA0ST5PGD4154GXWP98` (2,175 B PDF) & `INV-01M8N3KPK4MR1T9045R2MXWMJD`; `403` before approval; none on rejection. |
| `POL-08` | Payment receipt after verified settlement | `app/Services/Payment/ReceiptService.php`, `app/Http/Controllers/ReceiptController.php`, `app/Http/Controllers/Company/CompanyPaymentController.php` | `IND-17`, `PAY-11`, `PAY-17`, `DEF-02`, `DEF-08` | `PASS` | Private PDF receipts (`RCP-20261130-E0KAD`, `M4UUM`, `O3WH3`, `MSXBS`); `DEF-02` & `DEF-08` fixed and verified. |
| `POL-09` | New public company registrations routed through verified Company Portal | `app/Livewire/PublicRegistrationWizard.php`, `resources/views/livewire/public-registration-wizard.blade.php` | `PUB-08`, `PUB-09`, `PUB-10` | `PASS` | Legacy public company radio removed; crafted `sponsorship=company` redirects to Company Portal (`02-public-wizard-step3.png`). |
| `POL-10` | Historical company registrations preserved | `app/Models/Registration.php`, `app/Http/Controllers/Company/CompanyTrainingController.php` | `COM-16`, Pre/Post DB fingerprint | `PASS` | `REG-HISTORICAL-AUDIT-001` visible in portal & Filament; 0-byte diff across 98 tables in `company_training` & `company_training_staging`. |
| `POL-11` | Participant withdrawal: staff-approved seat release (+1) without automatic Stripe refund | `app/Services/ParticipantWithdrawalService.php`, `app/Http/Controllers/Company/CompanyParticipantWithdrawalController.php` | `WDR-01`, `WDR-04`, `WDR-06`, `WDR-09`..`WDR-11`, `WDR-18`, `CAP-10` | `PASS` | Seat held until staff approval (23 -> 24); original paid invoice & payment preserved; 0 automatic refunds; repeat approval blocked; withdrawn participant excluded from certificates & completion reports (`DEF-08`). |
| `POL-12` | Refund decisions restricted to Finance only | `app/Services/Payment/RefundService.php`, `app/Policies/RefundPolicy.php`, `app/Providers/AppServiceProvider.php` (`Gate::define('refunds.manage')`) | `WDR-13`, `WDR-14`, `WDR-16` | `PASS` | RegistrationStaff blocked by `refunds.manage`; Finance Officer approved `REF-01M8N3P2YN0EPVY9PEKZ1EHKW9` (RM 500.00); over-refund rejected. |
| `POL-13` | Stripe test mode only (never live) | `config/payment.php`, `app/Services/Payment/StripePaymentService.php`, `bin/stripe-test-listen` | `PAY-25`, Python `test_stripe_listener_guard.py` | `PASS` | `livemode=true` webhooks rejected (`400`); live keys rejected by guard; `STRIPE_LIVE_ENABLED=false`. |

---

## 3. Detailed Functional Domain Traceability

| Domain | Scenario IDs | Planned | Executed | Passed | Partial | Failed | Blocked | Not Tested | Primary Report |
|---|---|---:|---:|---:|---:|---:|---:|---:|---|
| Public website | `PUB-01`..`PUB-10`, `PUB-12`..`PUB-15` | 14 | 14 | 14 | 0 | 0 | 0 | 0 | `docs/individual-customer-e2e-test-report.md` |
| Individual customer | `IND-01`..`IND-03`, `IND-07`..`IND-11`, `IND-17`, `IND-19`..`IND-23` | 14 | 14 | 12 | 1 | 0 | 1 | 0 | `docs/individual-customer-e2e-test-report.md` |
| Company accounts | `COM-01`, `COM-03`, `COM-07`, `COM-09`..`COM-13`, `COM-15`, `COM-16` | 10 | 10 | 10 | 0 | 0 | 0 | 0 | `docs/company-customer-e2e-test-report.md` |
| Company registration | `GRP-01`, `GRP-02`, `GRP-04`..`GRP-07`, `GRP-14`, `GRP-15` | 8 | 8 | 8 | 0 | 0 | 0 | 0 | `docs/company-customer-e2e-test-report.md` |
| Company approval | `APP-04`..`APP-06`, `APP-09`, `APP-10`, `APP-12`, `APP-17` | 7 | 7 | 7 | 0 | 0 | 0 | 0 | `docs/company-approval-invoice-payment-report.md` |
| Invoices | `INV-01`..`INV-03`, `INV-11`, `INV-13` | 5 | 5 | 5 | 0 | 0 | 0 | 0 | `docs/company-approval-invoice-payment-report.md` |
| Stripe payments | `PAY-07`..`PAY-11`, `PAY-16`..`PAY-20`, `PAY-25`, `IND-24`, `PAY-EXT-01`, `PAY-EXT-02` | 14 | 14 | 12 | 0 | 0 | 2 | 0 | `docs/stripe-test-mode-verification.md` |
| Capacity | `CAP-04`, `CAP-10`..`CAP-12`, `IND-25`, `PAY-28` | 6 | 6 | 6 | 0 | 0 | 0 | 0 | `docs/booking-capacity-concurrency-report.md` |
| Withdrawals/refunds | `WDR-01`, `WDR-04`, `WDR-06`, `WDR-09`..`WDR-11`, `WDR-13`, `WDR-14`, `WDR-16`, `WDR-18` | 10 | 10 | 10 | 0 | 0 | 0 | 0 | `docs/participant-withdrawal-refund-test-report.md` |
| Participant replacements | `REP-01` | 1 | 1 | 0 | 1 | 0 | 0 | 0 | `docs/participant-withdrawal-refund-test-report.md` |
| Training operations | `TRN-02`, `TRN-12`, `TRN-13`, `TRN-15`, `TRN-17`..`TRN-20`, `OPS-01`, `OPS-04`, `OPS-11`, `OPS-13`, `OPS-16` | 13 | 12 | 11 | 0 | 1 | 0 | 1 | `docs/business-workflow-verification-report.md` |
| Administration | `ADM-ROUTES` (18 Filament pages) | 1 | 1 | 1 | 0 | 0 | 0 | 0 | `docs/admin-role-permission-audit.md` |
| Security | `SEC-THROTTLE`, `COM-14`, `SEC-CO-ADM`, `SEC-RBAC`, `SEC-HTTPS`, `SEC-DEPS`, `SEC-STG-SYNC` | 7 | 7 | 5 | 0 | 1 | 1 | 0 | `docs/security-and-privacy-verification.md` |
| Notifications | `PAY-12`, `PAY-13`, `NOTIF-PAYF`, `NOTIF-OUTBOX`, `NOTIF-EXT-SMTP` | 5 | 5 | 4 | 0 | 0 | 1 | 0 | `docs/business-workflow-verification-report.md` |
| Responsive/accessibility | `UX-RESP` (5 viewports + 15-screen `axe-core`), `UX-THEME` | 2 | 2 | 1 | 1 | 0 | 0 | 0 | `docs/responsive-accessibility-audit.md` |
| **TOTAL** | **117 Business UAT Scenarios** | **117** | **116** | **106** | **3** | **2** | **5** | **1** | **Reconciles: 106+3+2+5 = 116; 116+1 = 117** |

> **Separate Automated Suite Counts:** PHPUnit (`609/609 passed, 4,210 assertions`) and Python Tooling (`25/25 passed`) are tracked separately in `docs/final-regression-test-results.md` and are NOT double-counted in the 117 business UAT scenarios above.
