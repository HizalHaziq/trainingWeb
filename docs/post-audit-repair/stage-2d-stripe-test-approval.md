# Stage 2D Stripe TEST Account Approval Package (`Approval A — AUD-011`)

**Date:** 2026-11-13  
**Review Status:** **REVIEWED — BLOCKED PENDING OWNER APPROVAL (`Approval A`)**  
**External Account Connection:** **NOT AUTHORIZED (CLI unauthenticated; `STRIPE_SECRET` & `STRIPE_WEBHOOK_SECRET` empty in `.env` and `.env.staging`)**

---

## 1. Distinction of Verification Levels (Non-Equivalent)

| Verification Tier | What It Proves | Current Status |
|---|---|---|
| **1. Local mocked tests** | App config guards, key format rules, payload construction (`StripeGatewayTest`), receipt generation, report segregation | **LOCALLY VERIFIED** (using mocked SDK fixtures) |
| **2. Locally signed webhook tests** | `Stripe-Signature` HMAC validation, timestamp tolerance, idempotency (`PaymentWebhookEvent`), DB locking, HTTP `400` on unsigned POST | **LOCALLY VERIFIED** (using locally synthesized HMAC events) |
| **3. Genuine Stripe-hosted TEST checkout** | Real merchant account auth, outbound Checkout Session API, browser card entry on `checkout.stripe.com`, real Stripe-signed webhook delivery (`stripe listen`), live-server reconciliation & Stripe TEST refund API | **BLOCKED — AWAITING APPROVAL A** |

> Mocked and locally signed tests do **NOT** prove network connectivity, Stripe merchant account onboarding, webhook TLS/forwarding, or genuine Stripe API responses.

---

## 2. Current Payment Readiness & Identified Documentation Conflict

- **Implemented Modules Verified Locally:** [PaymentGatewayManager.php](file:///home/hizal/trainingWeb/app/Services/Payment/PaymentGatewayManager.php), [StripeGateway.php](file:///home/hizal/trainingWeb/app/Services/Payment/StripeGateway.php), [StripeCheckoutService.php](file:///home/hizal/trainingWeb/app/Services/Payment/StripeCheckoutService.php), [StripeWebhookService.php](file:///home/hizal/trainingWeb/app/Services/Payment/StripeWebhookService.php), [StripePaymentService.php](file:///home/hizal/trainingWeb/app/Services/Payment/StripePaymentService.php), [PaymentCheckoutController.php](file:///home/hizal/trainingWeb/app/Http/Controllers/PaymentCheckoutController.php), [PaymentWebhookController.php](file:///home/hizal/trainingWeb/app/Http/Controllers/PaymentWebhookController.php), [RefundService.php](file:///home/hizal/trainingWeb/app/Services/Payment/RefundService.php), [FinanceOverview.php](file:///home/hizal/trainingWeb/app/Filament/Widgets/FinanceOverview.php).
- **Stripe Refunds Architecture:** [RefundService.php](file:///home/hizal/trainingWeb/app/Services/Payment/RefundService.php#L97-L168) explicitly blocks manual disbursement (`markDisbursed` throws on `stripe`) and implements `executeStripeRefund()` restricted strictly to `provider='stripe', environment='test'`, plus webhook/API matching via `applyStripeRefund()`. External unmatched Stripe refunds flag `ReconciliationStatus::RequiresResolution`.
- **Config / Documentation Discrepancy Requiring Clarity:** [PRODUCT.md](file:///home/hizal/trainingWeb/PRODUCT.md#L52) cites `STRIPE_CHECKOUT_ENABLED=false`, whereas [config/payment.php](file:///home/hizal/trainingWeb/config/payment.php#L47) reads `EXTERNAL_PAYMENTS_ENABLED` (defaulting `true` if omitted!), and local `.env` sets `EXTERNAL_PAYMENTS_ENABLED=true` while blocking only via empty `STRIPE_SECRET`. Also `.bin/stripe-test-status` currently exits `141` (`SIGPIPE`) on `stripe version | head -n 1`. Both minor items should be normalized in UAT config (`EXTERNAL_PAYMENTS_ENABLED=false` until Approval A).

---

## 3. Explicit Approval A Request Package

| Parameter | Required Owner Input / Operational Safeguard |
|---|---|
| **Intended Stripe TEST Account** | Named Stripe Dashboard Sandbox / Test account belonging to the company or owner (verify `TEST` toggle ON; reject any `pk_live_` / `sk_live_` key). |
| **Authorized Account Owner** | Designated business/technical owner authorized to execute `stripe login` and manage restricted Stripe TEST API keys. |
| **Credential Storage Method** | Stored strictly in non-committed `.env.uat` (`0600` permissions) — never committed to Git, tests, screenshots, or reports. Required keys: `PAYMENT_LIVE_ENABLED=false`, `STRIPE_MODE=test`, `EXTERNAL_PAYMENTS_ENABLED=true`, `STRIPE_KEY=pk_test_...`, `STRIPE_SECRET=sk_test_...`, `STRIPE_WEBHOOK_SECRET=whsec_...`. |
| **CLI Authentication & Listener** | Run `stripe login` cleanly under owner supervision; run `./bin/stripe-test-listen` forwarding exclusively to `POST http://127.0.0.1:<uat_port>/payments/stripe/webhook` inside the dedicated UAT environment (never pointing at original `company_training`). |
| **Callback & Allowed URLs** | Local/UAT routes `/registration/payment/{reference}`, `/registration/payment/{reference}/return`, `/registration/payment/{reference}/cancel`, `/payments/stripe/webhook`. |
| **Fictional Data Constraint** | Only synthetic fictional training programmes and fictional participant/email records; **zero real participant records or live payment cards**. |
| **Allowed Test Flows & Card** | Use Stripe TEST cards (`4242...` success, decline test card for `payment_intent.payment_failed`, browser back/timeout for `checkout.session.expired`, and one controlled test refund via `RefundService::executeStripeRefund()` / Stripe CLI `charge.refunded`). |
| **Expected Webhook Events** | `checkout.session.completed`, `checkout.session.expired`, `payment_intent.payment_failed`, `charge.refunded` persisted in `payment_webhook_events` + `payment_transactions` + test receipt PDF with `TEST RECEIPT — NOT VALID FOR PAYMENT` watermark. |
| **Evidence Captured** | Redacted event IDs, HTTP `200`/`400` logs, UAT DB settlement/receipt confirmation, Finance widget test-vs-live verification (with secret keys omitted). |
| **Disconnect & Cleanup Procedure** | Terminate `./bin/stripe-test-listen`, revoke temporary forwarding webhook in Stripe Dashboard, run `stripe logout`, clear `STRIPE_SECRET` & `STRIPE_WEBHOOK_SECRET` from `.env`, set `EXTERNAL_PAYMENTS_ENABLED=false`, and verify `stripe whoami` reports unauthenticated. |
