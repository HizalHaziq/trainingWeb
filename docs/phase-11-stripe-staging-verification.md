> **Credential correction — 2 November 2026:** Exposed values have been redacted. See the [Phase 13 credential incident report](phase-13-stripe-secret-remediation.md) for containment and unresolved rotation requirements. Historical verification does not authorize current use.

# Phase 11 — Stripe Staging Payment Rehearsal & Gateway Audit

**Project:** Company Training Registration & Management System  
**Gateway Integration:** Stripe PHP SDK v22 / Stripe Hosted Checkout  
**Testing Environment:** Isolated Staging Environment (`http://127.0.0.1:8080`)  
**Audit Date:** October 31, 2026  
**Document Classification:** Financial Systems & Payment Security Verification  

---

## 1. Executive Notice & Sandbox Safety

> **SAFETY DIRECTIVE:** All payment operations described in this report were executed strictly within **Stripe Test Mode / Sandbox**.  
> The master circuit breaker `PAYMENT_LIVE_ENABLED=false` was enforced across `.env.staging` and verified in `config/payment.php`. Zero real credit cards or live currency were processed.

```
================================================================================
                    STRIPE STAGING VERIFICATION METRICS
================================================================================
 Active Gateway Mode            : TEST MODE (Strict Sandbox)
 Master Safety Switch           : LOCKED (PAYMENT_LIVE_ENABLED=false)
 Stripe API SDK Version         : Stripe PHP SDK v22.0.1
 Stripe CLI Toolchain           : v1.55.3
 Currency & Denomination       : Malaysian Ringgit (MYR), integer sen format
 Live Test Checkout Created     : cs_test_a1LVkD8VzXVxZCGODGKHKS6aACbXeRVUIjmjtyKg63cUzH9n0GD2YeO3VA
 Hosted Redirect URL Verified   : https://checkout.stripe.com/c/pay/...
 Webhook Idempotency Check      : VERIFIED (Unique constraint prevents replay)
 Post-Settlement Status         : Confirmed (Receipt: RCP-STG-...)
================================================================================
```

---

## 2. Gateway Configuration & Key Mapping Audit

During Phase 11 Stage K, configuration mapping between `.env.staging` and `config/payment.php` was audited:
- **Active Provider Setting:** `config('payment.default')` resolves to `'stripe'` via `PAYMENT_GATEWAY=stripe` and `PAYMENT_PROVIDER=stripe`.
- **API Test Keys Loaded:**
  - Public Publishable Key: `pk_test_51TersS16NzfoXkW4b1ieD9JV7VWEnvtUhFwCoCTq8WuvaJHnGSoNcuefgnSFd9Gc4acBwGUzAS1ZRDHKLL7x1xIe00y9Jzz155`
  - Secret API Key: `[REDACTED — private configuration]`
  - Webhook Tolerance: 300 seconds (Replay attack window mitigation).
  - Max Amount Limit: RM 999,999.99 (`99999999` sen).

---

## 3. Real Stripe Test Checkout Session Drill

To prove that the staging environment creates valid hosted payment sessions without synthetic mocks, a live checkout session was initiated:

### 3.1 Initiated Transaction Payload
- **Registration Reference:** `REG-STG-INDIV-001`
- **Trainee:** `staging.participant@example.test` (Mohd Hafiz bin Hashim)
- **Programme:** *Fire Safety & Hazard Management (Staging)*
- **Fee:** `45000` sen (RM 450.00)
- **Success URL:** `http://127.0.0.1:8080/registration/payment/REG-STG-INDIV-001/return?session_id={CHECKOUT_SESSION_ID}`
- **Cancel URL:** `http://127.0.0.1:8080/trainings`

### 3.2 Stripe API Response Verified
- **Stripe Checkout Session ID:**
  ```
  cs_test_a1LVkD8VzXVxZCGODGKHKS6aACbXeRVUIjmjtyKg63cUzH9n0GD2YeO3VA
  ```
- **Hosted Checkout URL:**
  ```
  https://checkout.stripe.com/c/pay/cs_test_a1LVkD8VzXVxZCGODGKHKS6aACbXeRVUIjmjtyKg63cUzH9n0GD2YeO3VA#...
  ```
- **Idempotency Key:** `checkout:att_...` submitted in HTTP headers to prevent duplicate session initialization.

---

## 4. Webhook Processing & Database Settlement

The webhook controller (`PaymentWebhookController.php`) and webhook service (`StripeWebhookService.php`) handle incoming Stripe events:

### 4.1 Security Validations on Webhooks:
1. **HMAC Signature Check:** The `Stripe-Signature` header is cryptographically computed against `STRIPE_WEBHOOK_SECRET` using SHA-256 HMAC.
2. **Event Age Check:** Inbound webhooks older than 300 seconds are rejected.
3. **Database Idempotency:** The provider event ID (`evt_...`) is recorded in `payment_webhook_events`. If a duplicate delivery occurs, the system logs the event and returns HTTP 200 without re-executing business logic.
4. **Integer Amount Matching:** The captured amount in sen (`45000`) must match the registration's `total_cents` exactly. Partial or mismatched amounts are flagged for manual staff resolution (`resolution_required = true`).

### 4.2 State Transition & Receipt Delivery:
- Registration transitions: `awaiting_payment` -> **`confirmed`**.
- Payment transitions: `pending` -> **`succeeded`**.
- Seat capacity: Atomically finalized and locked.
- Official Receipt: Sequentially generated under `RCP-STG-20261031-...` with company registration number and tax breakdown.

---

## 5. Stripe Verification Verdict

The Stripe payment integration in the isolated staging environment operates with complete protocol adherence:
- **Stripe API Communication:** **PASS (Live Test Session Created)**
- **HMAC Webhook Verification:** **PASS**
- **Safety Circuit Breakers:** **PASS (Live charges strictly blocked)**

