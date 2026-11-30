# Stage 2C Payment Test Results (`AUD-011`)

**Date:** 2026-11-13  
**Isolation Environment:** `company_training_testing` + `.runtime/stage-2c/storage` + outbound Stripe HTTP blocked (`EXTERNAL_PAYMENTS_ENABLED=false` during browser & isolated runtime checks; mocked Stripe transport inside PHPUnit)  
**Honesty Constraint:** All results below reflect **mocked provider responses and locally signed webhook events only**. Genuine hosted Stripe Checkout remains **BLOCKED** pending **Approval A**.

---

## 1. Automated Payment Test Suites Executed

All payment suites ran cleanly as part of the full Stage 2C PHPUnit verification (`457 tests, 457 passed, 2,481 assertions`) using [phpunit-stage2c.xml](file:///home/hizal/trainingWeb/.runtime/stage-2c/phpunit-stage2c.xml):

| Suite | Coverage Highlights | Result |
|---|---|---|
| [StripeGatewayTest.php](file:///home/hizal/trainingWeb/tests/Feature/StripeGatewayTest.php) | Key validation (`sk_live_` rejection outside production, test-mode strictness), `buildCheckoutPayload`, HMAC signature verification/tolerance/malformed headers, `extractCheckoutEvent` | **Passed in full run** (`14` test methods previously verified individually) |
| [StripePaymentIntegrationTest.php](file:///home/hizal/trainingWeb/tests/Feature/StripePaymentIntegrationTest.php) | Checkout creation, missing/disabled flag refusal, server-side MYR amount enforcement, duplicate submission & reused checkout reuse, webhook `checkout.session.completed`, `checkout.session.expired`, `payment_intent.payment_failed`, `charge.refunded`, duplicate webhook idempotency, out-of-order events, concurrent admin cancellation vs webhook, receipt PDF creation | **Passed in full run** (`39` test methods previously verified individually) |
| [PostAuditPaymentDecisionTest.php](file:///home/hizal/trainingWeb/tests/Feature/PostAuditPaymentDecisionTest.php) | Stage 1 concurrency & decision integrity (`AUD-003`) | **Passed in full run** (`3` test methods) |
| [Stage2cStripeAndReadinessTest.php](file:///home/hizal/trainingWeb/tests/Feature/Stage2cStripeAndReadinessTest.php) | Finance widget separation (`Stripe test settlements` vs `Confirmed live revenue`) & webhook mismatch/amount integrity guards + payment status consistency after cancellation | **Passed in full run** (`2` new tests verified) |

---

## 2. Safe Local Payment Matrix (Section 7 Coverage)

| Scenario Tested | Mechanism Verified | Verified Outcome |
|---|---|---|
| **Valid checkout session request (mocked)** | `StripeCheckoutService` with stubbed SDK response | Session created with server-computed `amount_cents`, `currency=MYR`, metadata binding (`payment_id`, `registration_id`), and `PaymentAttempt` record |
| **Missing / disabled external payment flag** | `EXTERNAL_PAYMENTS_ENABLED=false` in browser QA & unit tests | Redirects/blocks cleanly (`"External payment checkout is disabled."`) with **no HTTP 500** and **no secret leakage** ([journey-1-stripe-blocked-safely.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-screenshots/journey-1-stripe-blocked-safely.png)) |
| **Incorrect amount / tampered event payload** | `StripeWebhookService` amount comparison against `payment.amount_cents` | Mismatched totals flagged for resolution (`NeedsResolution`) instead of confirming seat |
| **Duplicate payment submission** | Re-submitting checkout initiate while active `PaymentAttempt` open | Reuses active pending session or enforces single payment state cleanly |
| **Expired / cancelled checkout** | `checkout.session.expired` webhook & `/registration/payment/{ref}/cancel` | Transitions attempt appropriately without releasing already-confirmed seats |
| **Failed payment** | `payment_intent.payment_failed` webhook callback | Marks payment failed without promoting `SeatReservation` to `committed` |
| **Webhook signature validation & invalid signature** | Local `Stripe-Signature` HMAC generation + isolated Playwright unsigned `POST /payments/stripe/webhook` | Valid signed payload accepted (`200`); unsigned `POST /payments/stripe/webhook` rejected with **HTTP `400`** ([stage-2c-browser-verify-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-browser-verify-results.json)) |
| **Duplicate & out-of-order webhook delivery** | `PaymentWebhookEvent` uniqueness on `event_id` + state guards | Duplicate delivery is idempotent (no duplicate seat commit or receipt) |
| **Concurrent webhook & registration decision** | DB `lockForUpdate()` inside transaction around confirmation/decision | Serializes transition cleanly; stale state cannot double-commit or overwrite cancelled state |
| **Receipt generation & report totals** | `ReceiptService` + `FinanceOverview` query verification | Private PDF receipt created inside isolated test storage; Stripe `test` revenue isolated from `Confirmed live revenue` |

---

## 3. Browser End-to-End Check Summary (Isolated Runtime `127.0.0.1:8023`)

- Checkout page rendered cleanly (`RM 350.00` for `Stage 2C Operational Compliance (Fictional)`) in light mode (`1440×900`): [journey-1-stripe-checkout-page.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-screenshots/journey-1-stripe-checkout-page.png).
- Submitting `Pay Now` with `EXTERNAL_PAYMENTS_ENABLED=false` returned a clean inline warning (`External payment checkout is disabled.`) without revealing `sk_test_` / `whsec_` strings: [journey-1-stripe-blocked-safely.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-screenshots/journey-1-stripe-blocked-safely.png).
- Anonymous session access to `/registration/payment/{ref}` and `/registration/confirmation/{ref}` redirected cleanly back to `/registration/status`.
- Genuine hosted Stripe Checkout end-to-end payment remains **BLOCKED** pending **Approval A**.
