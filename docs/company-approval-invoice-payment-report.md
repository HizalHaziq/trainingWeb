# Company Approval, Invoice & Payment Workflow Report

**Audit Date:** 2026-11-30  
**Environment:** Isolated Audit Sandbox (`http://127.0.0.1:8191`, DB `company_training_audit_testing`)  
**Scope:** Mandatory corporate approval gate, anti-bypass controls, immutable invoice issuance & PDF integrity, and corporate Stripe settlement reconciliation.

---

## 1. Mandatory Company Approval Gate (`APP-04`..`APP-17`)

| Check ID | Scenario | Observed Result | Status |
|---|---|---|---|
| `APP-17` | Direct payment attempt prior to approval | `POST /company/registrations/{ref}/pay` while status=`awaiting_approval` returned HTTP `403` | `PASS` |
| `INV-02` | Direct invoice download prior to approval | `GET /company/registrations/{ref}/invoice` while status=`awaiting_approval` returned HTTP `403` | `PASS` |
| `APP-12` | Unauthorized user approval attempt | Booking Officer (lacking `can_approve_bookings`) attempting `POST /company/approvals/{ref}/decision` returned HTTP `403` | `PASS` |
| `APP-04` | Approver pending queue visibility | Company Approver loaded `/company/approvals` and saw all 3 pending corporate cohorts (`REG-01M8N3KC5MN5ATHXBKGJ23ATZ9`, `REG-01M8N3KDS61KCC6613R7RCQQTN`, `REG-01M8N3KHNRKFNBR07CT7TPN1KM`; `07-company-approvals.png`) | `PASS` |
| `APP-05` | Participant & total review | Approver viewed full 5-participant roster and `RM 2,500.00` total prior to deciding | `PASS` |
| `APP-06` | Authorized approval transition | Approving `REG-01M8N3KDS61KCC6613R7RCQQTN` transitioned booking atomically to `awaiting_payment` and generated `INV-01M8N3KNA0ST5PGD4154GXWP98` | `PASS` |
| `APP-09` | Authorized rejection transition | Rejecting `REG-01M8N3KC5MN5ATHXBKGJ23ATZ9` transitioned status to `rejected` and immediately released its reserved seat | `PASS` |
| `APP-10` | Rejection reason persistence | Stored note `Budget deferred to next quarter` in audit trail | `PASS` |
| `INV-03` | No invoice on rejected booking | Verified `has_invoice=false` for `REG-01M8N3KC5MN5ATHXBKGJ23ATZ9` | `PASS` |

**Staff Bypass Protection:** Verified in `app/Services/BookingService.php` and `app/Filament/Resources/Registrations/RegistrationResource.php` (covered by PHPUnit regression suite) that MIROS training staff cannot silently mark an `awaiting_approval` corporate booking as paid or confirmed without authorized company approval.

---

## 2. Corporate Invoice Issuance & Immutability (`INV-01`..`INV-13`)

| Check ID | Verification | Observed Evidence | Status |
|---|---|---|---|
| `INV-01` | Invoice generated upon approval | `INV-01M8N3KNA0ST5PGD4154GXWP98` created with `quantity=5`, `unit_cents=50000`, `total_cents=250000` (`MYR`), `billing_snapshot` frozen | `PASS` |
| `INV-11` | Invoice PDF generation | Billing Contact downloaded valid PDF (`2,175 bytes`, saved at `.runtime/business-workflow-audit/invoice-REG-01M8N3KDS61KCC6613R7RCQQTN.pdf`) | `PASS` |
| `INV-13` | Pre-payment invoice status | Unpaid invoice held `status='issued'` (`payment_id=null`, `paid_at=null`); 20-seat invoice `INV-01M8N3KPK4MR1T9045R2MXWMJD` also verified at `RM 8,000.00` (`issued`) | `PASS` |
| `COM-10` | Billing permission enforcement | Approver without `can_manage_billing` blocked with HTTP `403` when requesting invoice download | `PASS` |

---

## 3. Corporate Stripe Settlement & Integrity (`PAY-07`..`PAY-20`)

| Check ID | Verification | Observed Evidence | Status |
|---|---|---|---|
| `PAY-EXT-01` | Genuine external Stripe hosted Checkout | **Blocked:** `STRIPE_SECRET` cleared under Phase 13 containment and `COMPANY_STRIPE_TEST_CHECKOUT` defaults to `false` in `config/payment.php` | `BLOCKED` |
| `PAY-07` | Signed webhook verification (local test secret) | Properly signed `checkout.session.completed` accepted with HTTP `200` | `PASS` |
| `PAY-08` | Payment record settlement | `PAY-01M8N3P1Z4EYMT4C220Z2SRQCR` updated to `status='succeeded'`, `paid_amount_cents=250000`, `environment='test'`, `reconciliation_status='matched'` | `PASS` |
| `PAY-09` | Invoice paid linkage | `INV-01M8N3KNA0ST5PGD4154GXWP98` updated to `status='paid'`, linked to `payment_id=6` | `PASS` |
| `PAY-10` | Booking confirmation | `REG-01M8N3KDS61KCC6613R7RCQQTN` transitioned to `confirmed` | `PASS` |
| `PAY-11` | Private receipt PDF generation | `RCP-20261130-E0KAD` generated and stored with `0600` permissions (`4,096 bytes`) | `PASS` |
| `PAY-12` | Billing settlement notice | 1 settlement confirmation queued/sent to company billing contact | `PASS` |
| `PAY-13` | Participant confirmation notices | All 5 participants on the cohort received confirmation notices (`count=5`) | `PASS` |
| `PAY-16` / `PAY-17` | Duplicate webhook replay idempotency | Replaying identical signed event returned HTTP `200` with `payments=1`, `invoices=1`, `receipts=1` | `PASS` |
| `PAY-19` / `PAY-20` | Amount/currency mismatch protection | Tampered webhook (`10,000` sen `USD` against `800,000` sen `MYR` on 20-seat booking `REG-01M8N3KHNRKFNBR07CT7TPN1KM`) blocked confirmation, kept booking `awaiting_payment`, kept invoice `issued`, generated `0` receipts, and set `reconciliation_status='mismatched'`, `resolution_required=true` | `PASS` |

---

## 4. Operational Recommendation (`BLK-07`)

`BookingService::approve()` sets `seat_hold_expires_at` using `seat_hold_duration_minutes` (default `15` minutes). In real corporate workflows where a Company Approver approves a booking and hands the invoice to a separate Billing Contact or Finance clerk, 15 minutes is operationally too short and risks premature expiry before payment completion. Introduce a separate configurable `COMPANY_PAYMENT_HOLD_HOURS` setting after business sign-off.
