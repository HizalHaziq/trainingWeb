# Company Customer End-to-End Test Report

**Audit Date:** 2026-11-30  
**Environment:** Isolated Audit Sandbox (`http://127.0.0.1:8191`, DB `company_training_audit_testing`, MySQL 8.4.13)  
**Test Companies & Personas:**
- **Company A (Verified):** *Meridian Safety Engineering Sdn Bhd* (`202401088001`) — Primary Admin, Booking Officer, Company Approver (no billing permission), Billing Contact (no approval/booking permission), 22 active fictional employees.
- **Company B (Verified, Isolated Tenant):** *Apex Fleet Transport Sdn Bhd* — Primary Admin, 3 active fictional employees.
- **Company C (Pending Unverified):** Blocked from login.
- **Suspended Company User:** Blocked from login.

---

## 1. Company Account & Portal Access Controls (`COM-01`..`COM-16`)

| Check ID | Verification Description | Observed Result | Status |
|---|---|---|---|
| `COM-01` | New company registration workflow | Submitting `/company/register` created pending verification company and redirected to `/company/register/pending` | `PASS` |
| `COM-13` | Pending unverified company login block | Pending company user rejected at `/company/login` with verification-required message | `PASS` |
| `COM-15` | Suspended company user block | Suspended user rejected at `/company/login` | `PASS` |
| `COM-03` | Verified Company Admin sign-in | Company A Primary Admin authenticated cleanly to `/company/dashboard` (`04-company-dashboard.png`) | `PASS` |
| `COM-12` | Dashboard overview & employee roster | Displayed *Meridian Safety Engineering Sdn Bhd* and `22` active employees accurately | `PASS` |
| `COM-16` | Historical corporate booking visibility | Pre-existing historical record `REG-HISTORICAL-AUDIT-001` (settled without new approval workflow) visible in Company A training history | `PASS` |
| `COM-07` | Coordinator permission management | Primary Admin updated granular approval, billing, and self-approval permissions via `/company/coordinators` | `PASS` |
| `COM-09` | Booking Officer privilege boundary | Booking Officer received HTTP `403` on `/company/coordinators` and `/company/approvals` | `PASS` |
| `COM-10` | Approver billing boundary | Approver without billing permission received HTTP `403` attempting to download invoice PDF | `PASS` |
| `COM-11` | Billing Contact booking/approval boundary | Billing Contact received HTTP `403` on `/company/approvals` and `/company/trainings/1/register` | `PASS` |
| `COM-14` | Cross-company tenant isolation | Company B received `404`/`403` on Company A's payment (`404`), invoice (`404`), receipt (`404`), employee record (`403`), and approval decision (`404`) | `PASS` |
| `SEC-CO-ADM` | Company-to-Admin boundary | Company user navigating to `/admin` redirected to staff login (HTTP `302`) | `PASS` |

---

## 2. Corporate Group Registration & 1–20 Policy Enforcement (`GRP-01`..`GRP-15`)

| Check ID | Group Size / Edge Case | Observed Result | Status |
|---|---|---|---|
| `GRP-01` | 1-participant corporate booking | Created `REG-01M8N3KC5MN5ATHXBKGJ23ATZ9` on Session #1 (`RM 500.00`, `awaiting_approval`) | `PASS` |
| `GRP-02` | 5-participant corporate booking | Created `REG-01M8N3KDS61KCC6613R7RCQQTN` on Session #1 (`RM 2,500.00`, `awaiting_approval`) | `PASS` |
| `GRP-04` | 20-participant maximum cohort | Created `REG-01M8N3KHNRKFNBR07CT7TPN1KM` on Session #2 (`RM 8,000.00`, `awaiting_approval`; `06-company-20-ready.png`) | `PASS` |
| `GRP-05` | 21-participant overflow blocked | Frontend disabled submit button and displayed `"Select no more than 20 employees for this session."` (`05-company-21-blocked.png`); crafted direct POST with 21 employee IDs rejected (HTTP `302`, `DB count=0`) | `PASS` |
| `GRP-06` | 0-participant submission blocked | Crafted POST with empty employee array rejected (HTTP `302`, `DB count=0`) | `PASS` |
| `GRP-07` | Exceeding remaining session seats | Submitting 3 employees on a 2-seat session rejected cleanly (HTTP `302`, `DB count=0`) | `PASS` |
| `GRP-15` | Atomic rejection (no partial cohort) | Zero partial `registrations` or `registration_participants` rows created on insufficient-seat failure | `PASS` |
| `GRP-14` | Filament admin inspection of 20-seat cohort | Filament `ViewRegistration` for `REG-01M8N3KHNRKFNBR07CT7TPN1KM` rendered all 20 participants cleanly (HTTP `200`, `10-admin-reg20.png`) | `PASS` |

---

## 3. Defects Found & Fixed in Company Portal Experience

- **`DEF-02` (P1 — Fixed & Retested):** `resources/views/public/stripe-payment-status.blade.php` linked receipt downloads to `receipts.download` (which aborts `404` for company-approval bookings) and return links to public registration status. Fixed to branch on `$registration->requiresCompanyApproval()` to use `company.registrations.receipt` and `company.registrations.payment`.
- **`DEF-06` (P2 — Fixed & Retested):** `resources/views/company/trainings/payment.blade.php` divided preserved `total_cents` by post-withdrawal `seat_count`, misstating unit cost after a participant withdrew (e.g., `4 × RM 625.00` instead of `5 × RM 500.00` stored cohort rate with active/withdrawn breakdown). Fixed to display stored invoice/participant cohort rate and cleanly styled invoice/receipt download buttons (`08-company-billing-invoice.png`).
- **`DEF-08` (P2 — Fixed & Retested):** `ReceiptService.php` used live `$reg?->company?->name` instead of immutable `$reg?->companyDisplayName()`. Fixed so historical receipts preserve the company name snapshot at booking time.
- **`DEF-09` (P2 — Fixed & Retested):** `resources/views/company/account/coordinators.blade.php` failed WCAG 2.1 AA color contrast (`text-slate-400` on white). Updated to `text-slate-600`; `axe-core` now reports **0 violations (22 passes)**.
- **`DEF-10` (P3 — Fixed & Retested):** Unlayered `base.css` inflated the Company Portal topbar `<h1>` to display size (`2.5rem`). Fixed in `resources/views/components/company-layout.blade.php` (`!text-base sm:!text-lg !leading-snug !max-w-none`); verified visually in `05-company-21-blocked.png`, `08-company-billing-invoice.png`, and `resp-company-pay-375x812.png`.

---

## 4. Open Items Affecting Corporate Customers

1. **External Stripe Hosted Checkout (`PAY-EXT-01`):** Blocked until fresh test-mode `STRIPE_SECRET` is configured and `COMPANY_STRIPE_TEST_CHECKOUT=true` is enabled for staging/UAT.
2. **Corporate Post-Approval Hold Duration (`BLK-07`):** `BookingService::approve()` currently reuses `seat_hold_duration_minutes` (15 minutes), which is very tight for corporate Approver-to-Billing handoff; recommend a dedicated configurable corporate payment window (e.g., 24–72 hours).
3. **Company Portal Theme Switcher (`UX-THEME`):** Company Portal currently renders fixed light mode without a Light/Dark toggle.
4. **Employee Substitution UI (`REP-01`):** Disabled by default (`TRAINING_ALLOW_EMPLOYEE_SUBSTITUTION=false`) with no Company Portal UI form.
