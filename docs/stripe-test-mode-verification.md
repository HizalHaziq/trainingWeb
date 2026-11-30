# Stripe Test-Mode Verification Report

**Audit Date:** 2026-11-30  
**Stripe CLI Version:** `1.55.9` (`/home/hizal/.local/bin/stripe`)  
**Tooling Check (`./bin/stripe-test-status`, post-`DEF-10` fix):** Exit `0` (`.runtime/business-workflow-audit/final-stripe-status.log`)

---

## 1. Current Stripe Configuration & External Blocker (`BLK-01`)

| Setting / Check | Development (`.env`) | Staging (`.env.staging`) | Status |
|---|---|---|---|
| `PAYMENT_PROVIDER` | `stripe` | `stripe` | Configured |
| `STRIPE_MODE` | `test` | `test` | Test-mode locked |
| `STRIPE_LIVE_ENABLED` | `false` | `false` | Live mode blocked |
| `STRIPE_KEY` (publishable) | Configured (`pk_test_*`) | Configured (`pk_test_*`) | Present |
| `STRIPE_SECRET` | **Empty (cleared under Phase 13 containment)** | **Empty (cleared under Phase 13 containment)** | **BLOCKED** |
| `STRIPE_WEBHOOK_SECRET` | Configured (local test) | **Empty** | **BLOCKED on staging** |
| `COMPANY_STRIPE_TEST_CHECKOUT` | Default `false` (`config/payment.php`) | Default `false` | Must be explicitly enabled for corporate test Checkout |
| Stripe CLI Authentication (`stripe whoami`) | `Not authenticated` | `Not authenticated` | **BLOCKED** |

**Honest Verdict on External Stripe Verification:**
- **Genuine external Stripe hosted Checkout Session creation (`IND-11`, `PAY-EXT-01`)** and **live Stripe CLI `stripe listen` webhook forwarding (`PAY-EXT-02`)** are **`BLOCKED`** — they could NOT be executed against Stripe's external test API because the legacy compromised test key was properly purged and fresh rotated test credentials have not yet been installed by the Stripe account owner.
- **Live mode activation:** **STRICTLY BLOCKED & NOT AUTHORISED** (`STRIPE_LIVE_ENABLED=false`, rejected by application code and `bin/stripe-test-listen` guard).

---

## 2. Verified Local Signed-Webhook & Payment State-Machine Matrix (`PAY-07`..`PAY-28`)

Using a controlled local test webhook signing secret inside the isolated audit sandbox (`company_training_audit_testing`), all 12 internal Stripe payment, signature, idempotency, mismatch, expiry, and failure-handling checks **PASSED**:

| Booking Ref | Invoice Ref | Amount | Currency | Mode | Payment Ref & Status | Webhook Verification | Receipt | Reconciliation |
|---|---|---:|:---:|:---:|---|---|---|---|
| `REG-01M8N3JQKEZVZ886JMCAS8PPG6` *(Ind A)* | N/A | RM 500.00 | `MYR` | `test` | `PAY-01M8N3JQKKVK2PHBXMKQ1DZWBR` (`pending`) | External Checkout `BLOCKED` (`STRIPE_SECRET` empty) | None (unpaid) | `unreconciled` (expected) |
| `REG-01M8N3KDS61KCC6613R7RCQQTN` *(Co A, 5 seats)* | `INV-01M8N3KNA0ST5PGD4154GXWP98` (`paid`) | RM 2,500.00 | `MYR` | `test` | `PAY-01M8N3P1Z4EYMT4C220Z2SRQCR` (`succeeded`) | Local signed HMAC verified (`HTTP 200`); duplicate replay idempotent (`HTTP 200`, 1 payment/invoice/receipt) | `RCP-20261130-E0KAD` (`4,096 B` PDF) | `matched` (later 1 seat withdrawn + RM 500.00 Finance refund `REF-01M8N3P2YN0EPVY9PEKZ1EHKW9`) |
| `REG-01M8N3KHNRKFNBR07CT7TPN1KM` *(Co A, 20 seats — Mismatch Test)* | `INV-01M8N3KPK4MR1T9045R2MXWMJD` (`issued`) | RM 8,000.00 expected vs 100.00 `USD` | `MYR` vs `USD` | `test` | `PAY-01M8N3P24MM565031N429AYMJC` (`succeeded`, paid=`10000`) | Tampered amount/currency detected; confirmation blocked; booking kept `awaiting_payment`, invoice kept `issued` | None (`0` generated) | `mismatched` + `resolution_required=true` |
| `REG-01M8N3P2BV51WK44KZDRVZRRTF` *(Expired Hold Late Webhook)* | N/A | RM 500.00 | `MYR` | `test` | `PAY-01M8N3P2MAEM1V3EAVCNVSVMN8` (`succeeded`) | Late payment after expiry did NOT oversell Session #7 (`1/1`); booking stayed `cancelled` | `RCP-20261130-MSXBS` (`3,956 B` PDF) | `requires_resolution` + `resolution_required=true` |
| `REG-01M8N3P2V6HTDD1WNHXD2QYYKX` *(Failed Payment)* | N/A | RM 500.00 | `MYR` | `test` | `PAY-01M8N3P2WE674DBG5CWWP1QKR5` (`failed`) | Payment failure transition kept booking `awaiting_payment` & sent failure notice (`NOTIF-PAYF`, `DEF-05`) | None | `unreconciled` |
| *(Tampered signature test)* | N/A | N/A | N/A | `test` | Rejected | Invalid Stripe signature returned HTTP `400` (`PAY-18`) | None | Rejected cleanly |
| *(Live-mode payload test)* | N/A | N/A | N/A | `live` | Rejected | `livemode=true` payload returned HTTP `400` (`PAY-25`) | None | Rejected cleanly |

---

## 3. Defects Fixed in Stripe Flow & Tooling

- **`DEF-01` (P0):** Purged residual compromised `STRIPE_SECRET` values from `.runtime/main-stripe-validation-app/.env` and `.runtime/stripe-test-app/.env`.
- **`DEF-02` (P1):** Fixed `resources/views/public/stripe-payment-status.blade.php` so corporate bookings returning from Stripe status link to `company.registrations.receipt` and `company.registrations.payment` instead of public routes that abort `404`.
- **`DEF-05` (P2):** Wired `NotificationService::sendPaymentFailed()` inside `StripePaymentService` when a payment transitions to `Failed`.
- **`DEF-10` (P3):** Fixed SIGPIPE exit `141` in `bin/stripe-test-status` (`head -n 1` -> `sed -n '1p'`); verified clean exit `0`.

## 4. Exact Steps Required to Unblock Live Test-Mode E2E

1. Account owner revokes the Phase 13 legacy test key and CLI session in Stripe Dashboard (Test Mode).
2. Account owner generates fresh `pk_test_*` / `sk_test_*` test keys and installs them into `.env` and `.env.staging` (mode `0600`).
3. Account owner runs `stripe login` and `./bin/stripe-test-listen` (strictly targeting staging after staging migrations catch up).
4. Set `COMPANY_STRIPE_TEST_CHECKOUT=true` in staging `.env.staging` and execute 1 individual (`4242...`) and 1 approved corporate (`4242...`) test-card Checkout transaction end-to-end.
