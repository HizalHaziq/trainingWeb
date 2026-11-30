# Stripe Production Activation Checklist & Financial Go-Live Guide

**Project:** Company Training Registration & Management System  
**Gateway Integration:** Stripe PHP SDK v22 / Stripe Hosted Checkout  
**Currency:** Malaysian Ringgit (MYR)  
**Evaluation Date:** October 31, 2026  
**Document Classification:** Financial Systems & Payment Gateway Onboarding  

---

## 1. Executive Notice & Strict Safety Controls

> **CRITICAL DIRECTIVE:** The application currently operates strictly in **Stripe Test Mode** (`PAYMENT_LIVE_ENABLED=false`, `STRIPE_MODE=test`).  
> Live payment processing must NEVER be enabled until all merchant verification, banking, webhook, and legal requirements listed in this checklist have received formal sign-off from the Company Finance Director and Operations Supervisor.

```
================================================================================
                    PAYMENT GATEWAY STATUS AUDIT
================================================================================
 Current Local Operating Mode : STRIPE TEST MODE (Sandbox)
 Verified Test Transactions    : Successful (Card: 4242...4242, RM 450.00 settled)
 Signed Webhook Forwarding     : Verified via Stripe CLI (checkout.session.completed)
 Live Transaction Switch       : LOCKED (PAYMENT_LIVE_ENABLED=false)
 Production Credentials Loaded : NONE (Sanitized placeholders only)
================================================================================
```

---

## 2. Phase-by-Phase Production Activation Roadmap

```mermaid
flowchart TD
    A["Phase 1: Corporate Merchant Verification (SSM & Bank)"] --> B["Phase 2: Stripe Dashboard Production Configuration"]
    B --> C["Phase 3: Production Webhook Endpoint Registration"]
    C --> D["Phase 4: Production .env Deployment & Secret Storage"]
    D --> E["Phase 5: Single Real-Transaction Smoke Test (RM 1.00)"]
    E --> F["Phase 6: Formal Go-Live Authorization & Switch"]
```

---

## 3. Detailed Activation Checklist

### Phase 1: Corporate Merchant Onboarding & Bank Account Verification
To process payments in Malaysian Ringgit (MYR), the corporate entity must complete business identity verification in the Stripe Dashboard:
- [ ] **Corporate Registration (SSM):** Upload valid Suruhanjaya Syarikat Malaysia (SSM) e-Info / Certificate of Incorporation (Form 9 / Section 14 & 15).
- [ ] **Tax & Identity Documents:** Provide corporate Tax Identification Number (TIN) and Director identification (MyKad NRIC front and back).
- [ ] **Corporate Bank Account:** Register the company's Malaysian commercial bank account (Maybank, CIMB, Public Bank, etc.) in the exact corporate legal entity name.
- [ ] **Settlement Schedule Agreement:** Confirm payout schedule with Stripe Malaysia (standard rolling T+2 or T+3 business days payout).

---

### Phase 2: Stripe Dashboard Payment Methods Configuration
In the Stripe Dashboard under **Settings > Payment Methods**:
- [ ] **Cards (Credit / Debit):** Enable Visa, Mastercard, and American Express with 3D Secure 2 (3DS2) mandatory enforcement.
- [ ] **FPX Online Banking:** Enable FPX to allow direct bank transfers across all major Malaysian financial institutions.
- [ ] **Mobile Wallets:** Enable Apple Pay and Google Pay for frictionless mobile checkout.
- [ ] **Currency Lock:** Confirm default settlement currency is locked to **MYR (Malaysian Ringgit)**.

---

### Phase 3: Production Webhook Endpoint Registration
A public HTTPS webhook endpoint is required for asynchronous settlement:
- [ ] **Webhook Endpoint URL:** Register the official production URL in **Stripe Dashboard > Developers > Webhooks**:
  ```
  https://training.company.com/payments/stripe/webhook
  ```
- [ ] **Subscribed Event Types:** Select the exact events handled by the application:
  - `checkout.session.completed` (Triggers registration confirmation and receipt generation)
  - `payment_intent.succeeded` (Verifies final fund capture)
  - `payment_intent.payment_failed` (Logs payment abandonment or card rejection)
  - `charge.refunded` (Synchronizes refunds initiated from the dashboard)
- [ ] **Signing Secret Extraction:** Copy the generated production Webhook Signing Secret (`whsec_...`) and store it securely in the corporate password vault.

---

### Phase 4: Production Credentials & Safe Configuration
On the production server, update the production `.env` file with live credentials:
- [ ] Populate `STRIPE_KEY=pk_live_...`
- [ ] Populate `STRIPE_SECRET=sk_live_...`
- [ ] Populate `STRIPE_WEBHOOK_SECRET=whsec_...`
- [ ] Set `STRIPE_MODE=live`
- [ ] Keep `PAYMENT_LIVE_ENABLED=false` until Phase 5 smoke testing is scheduled.

---

### Phase 5: Controlled Smoke Test Drill (RM 1.00 Test Charge)
Before opening the site to the public:
1. Temporarily enable live mode for a designated 15-minute maintenance window:
   ```env
   PAYMENT_LIVE_ENABLED=true
   ```
2. Run `php artisan config:clear && php artisan config:cache`.
3. Create a private test training session priced at **RM 1.00**.
4. The Finance Officer registers using a real corporate credit card or FPX account.
5. Verify that:
   - The browser redirects to `checkout.stripe.com` with real banking verification (SMS OTP / bank app approval).
   - Upon successful payment, the browser returns to `/registration/payment/{ref}/return`.
   - The webhook arrives and is processed with HTTP 200 within 5 seconds.
   - The registration status transitions from `pending` to `confirmed`.
   - The official PDF receipt (`RCP-...`) downloads correctly with RM 1.00 and valid receipt timestamp.
   - The payment appears in the Filament administrative payments list (`/admin/payments`).
6. Issue a refund of the RM 1.00 transaction via `/admin/payments` and confirm the refund reaches the bank account.

---

### Phase 6: Financial Reconciliation & Governance Runbook
- [ ] **Automated Daily Reconciliation:** Verify that the scheduled command `php artisan payments:reconcile` runs nightly at **02:00 AM** to detect any orphaned or unsettled sessions.
- [ ] **Separation of Duties:** Ensure only designated Finance Staff (`uat.financestaff@example.test`) and Super Administrators possess permissions to view financial transaction logs or issue refunds.
- [ ] **Monthly Settlement Audit:** Establish monthly ledger matching between Stripe payout reports and internal receipts generated by the application.

---

## 4. Formal Go-Live Sign-Off Record

*(To be signed by corporate authorities prior to setting `PAYMENT_LIVE_ENABLED=true` in production)*

```
================================================================================
              STRIPE LIVE PAYMENT AUTHORIZATION SIGN-OFF
================================================================================

Company Legal Name      : ____________________________________________________

Finance Director Name   : ____________________________________________________

Operations Manager Name : ____________________________________________________

Stripe Account ID       : acct________________________________________________

Bank Account Verified   : [  ] YES   [  ] NO

Decision:
  [  ] AUTHORIZED — Live payment processing may be enabled in production.
  [  ] NOT AUTHORIZED — Testing or verification incomplete.


Finance Director Signature: ______________________    Date: ____________________

Operations Manager Signature: ____________________    Date: ____________________
================================================================================
```

