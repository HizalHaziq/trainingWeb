> **Phase 13 correction — 2 November 2026:** This is historical Phase 12 evidence, not current security or launch approval. Credential exposure, proxy trust, shared storage and recovery-script defects were found and remediated or blocked. Current Stripe credentials are contained; independent corrected PITR and company authorization remain pending. Use the [Phase 13 final assessment](phase-13-final-report.md). Public launch remains **NO-GO**.

# Phase 12 — Stripe Staging End-to-End Payment Verification
## Company Training Registration & Management System
**Execution Date:** 2026-10-31  
**Environment:** Staging Rehearsal (`http://127.0.0.1:8080`) backed by MySQL DB `company_training_staging`  
**Payment Gateway Mode:** Stripe Sandbox (Test Mode Strictly — `PAYMENT_LIVE_ENABLED=false`)  
**Stripe Account:** `acct_[redacted]` (*private Stripe test account*)  
**Status:** **100% VERIFIED & CONFIRMED**  

---

## 1. Executive Summary

In Phase 12, the entire hosted online payment lifecycle was executed and verified specifically against the isolated staging environment.

A genuine test-mode registration was created, transitioned to Stripe's official hosted checkout page (`checkout.stripe.com`), settled using Stripe's official test card, and processed via signed Stripe webhooks forwarded exclusively to the staging server.

The staging database verified the cryptographic webhook signature, transitioned payment to `succeeded`, confirmed the registration, decremented seat capacity atomically, issued an official sequential tax receipt, updated the administrative finance dashboard, and confirmed settlement directly on Stripe's API.

---

## 2. End-to-End Transaction Record

| Parameter | Observed Value | Verification Method |
|---|---|---|
| **Learner Persona** | Fictional staging learner | Synthetic Staging Fixture |
| **Email Address** | `learner@example.test` | Verified in Staging DB |
| **Training Programme** | Fire Safety & Hazard Management (Staging) | Course ID: 2 (`trainings`) |
| **Scheduled Session** | Session ID: 1 (Starts: 2026-11-14) | Session ID: 1 (`training_sessions`) |
| **Course Fee** | **RM 450.00** (45,000 cents MYR) | Verified server-side recalculation |
| **Registration Ref** | `REG-[redacted]` | ULID Primary Reference |
| **Stripe Checkout Session** | `cs_test_[redacted]` | Stripe REST API v2026-05-27 |
| **Stripe Hosted URL** | `https://checkout.stripe.com/c/pay/cs_test_...` | Full URL with cryptographic hash fragment |
| **Payment Instrument** | Official Stripe Test Card: `4242 •••• •••• 4242` | Expiry `12/28`, CVC `123` |
| **Stripe Payment Intent** | `pi_[redacted]` | Confirmed on Stripe API |
| **Stripe Payment Status** | `paid` / `complete` | Stripe API response: `amount_total: 45000 MYR` |
| **Webhook Delivery** | Event: `evt_[redacted]` (`checkout.session.completed`) | Forwarded exclusively to port 8080 |
| **Webhook Signing Secret** | `[REDACTED — private configuration]` | Verified in `.env.staging` |
| **Signature Validation** | `signature_valid = 1`, `processed = 1`, `error = NULL` | Verified in `payment_webhook_events` |
| **Database Payment Ref** | `PAY-[redacted]` | Amount: RM 450.00, Status: `succeeded` |
| **Registration Status** | `confirmed` | Transitioned from `awaiting_payment` |
| **Seat Allocation** | Capacity: 25, Reserved/Confirmed: 3, Available: 22 | Verified in `training_sessions` |
| **Official Receipt** | `RCP-STG-20261031-MUQBL` | Amount: RM 450.00, `is_sandbox = 1` |
| **Finance Dashboard** | `Stripe Test Settlements: MYR 450.00` | Verified via `FinanceOverview` widget |

---

## 3. Step-by-Step Execution Evidence

### Step 1: Registration Creation in Staging
```sql
SELECT reference, seat_count, total_cents, currency, status 
FROM company_training_staging.registrations 
WHERE reference = 'REG-[redacted]';
```
*Result:* Status `awaiting_payment`, total fee `45000` cents (RM 450.00), seats `1`.

### Step 2: Genuine Checkout Session Creation
`PaymentService::initiateCheckout($reg, '127.0.0.1')` called Stripe API `v1/checkout/sessions`.
- Returned Checkout Session ID: `cs_test_[redacted]`
- Returned Hosted URL: `https://checkout.stripe.com/c/pay/cs_test_...#fidnandh...`

### Step 3: Browser Interaction on Stripe Hosted Page
Headless Chromium navigated to `checkout.stripe.com`, populated test card parameters, and submitted payment:
- Screenshot captured: [`.runtime/phase-12/screenshots/stripe_checkout_filled.png`](file:///home/hizal/Applications/trainingWeb/.runtime/phase-12/screenshots/stripe_checkout_filled.png)
- Stripe processed charge and redirected to: `http://127.0.0.1:8080/registration/payment/REG-[redacted]/return`
- Screenshot captured: [`.runtime/phase-12/screenshots/stripe_checkout_submitted.png`](file:///home/hizal/Applications/trainingWeb/.runtime/phase-12/screenshots/stripe_checkout_submitted.png)

### Step 4: Exclusive Webhook Delivery & Verification
Stripe CLI listener (`task-5690`) intercepted events and forwarded exclusively to `http://127.0.0.1:8080/payments/stripe/webhook`:
```text
2026-10-31 22:22:08   --> charge.succeeded [evt_[redacted]]
2026-10-31 22:22:08   --> payment_intent.succeeded [evt_[redacted]]
2026-10-31 22:22:08   --> checkout.session.completed [evt_[redacted]]
2026-10-31 22:22:09  <--  [200] POST http://127.0.0.1:8080/payments/stripe/webhook [evt_[redacted]]
```

### Step 5: Database State Verification
```sql
SELECT id, provider, provider_event_id, event_type, signature_valid, processed, processing_error 
FROM company_training_staging.payment_webhook_events 
WHERE provider_event_id = 'evt_[redacted]';
```
*Output:*
- `signature_valid: 1`
- `processed: 1`
- `processing_error: NULL`

```sql
SELECT id, number, payment_id, registration_id, total_cents, is_sandbox, issued_at 
FROM company_training_staging.receipts 
WHERE registration_id = 4;
```
*Output:*
- `number: RCP-STG-20261031-MUQBL`
- `total_cents: 45000`
- `is_sandbox: 1`

### Step 6: Direct Verification on Stripe Backend
Retrieved directly from Stripe API via `StripeGateway::checkout()`:
- `Stripe Session ID: cs_test_[redacted]`
- `Payment Status on Stripe: paid`
- `Status on Stripe: complete`
- `Payment Intent ID: pi_[redacted]`
- `Amount Total: 45000 MYR`

---

## 4. Verification Verdict

**STAGING PAYMENT: VERIFIED**
The payment flow has been verified end-to-end against real Stripe test APIs, genuine cryptographic webhooks, and the isolated staging database without touching development data or activating live payment mode.

