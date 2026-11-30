# Stripe CLI Installation & Laravel Test-Mode Setup Report

**System:** CachyOS Linux (Arch Linux derivative, rolling release)  
**Host Architecture:** `x86_64`  
**Application:** PHP Laravel 13 Training Management System (`/home/hizal/Applications/trainingWeb`)  
**Database:** MySQL 8.4 via Podman (`127.0.0.1:33060`)  
**Date & Timestamp:** 2026-10-30T11:00:00+08:00  

---

## 1. Executive Summary

The Stripe CLI was autonomously installed, verified, authenticated, and integrated with the existing Laravel application in strict test mode. A full round-trip verification was conducted:
1. Stripe CLI was installed to user-local binary path (`/home/hizal/.local/bin/stripe`) using verified official Stripe binaries and SHA256 checksum validation.
2. The CLI was authenticated against the official Stripe sandbox account (`LUMIKIDS ACADEMY sandbox` / `acct_1TersS16NzfoXkW4`) in test mode.
3. Laravel payment configuration was set to Stripe test mode (`PAYMENT_GATEWAY=stripe`, `PAYMENT_PROVIDER=stripe`, `PAYMENT_LIVE_ENABLED=false`, `STRIPE_MODE=test`).
4. Webhook forwarding was initiated via `stripe listen --all-snapshot --forward-to 127.0.0.1:8000/payments/stripe/webhook` with signature validation (`STRIPE_WEBHOOK_SECRET`).
5. A synthetic Stripe CLI event (`stripe trigger checkout.session.completed`) was delivered and verified.
6. A **genuine Stripe-hosted test checkout transaction** was executed end-to-end:
   - Fictional registration: `REG-STRIPE-0EGJFN` (Fee: RM 450.00 / 45,000 sen).
   - Checkout Session created on Stripe: `cs_test_a1cBTyNFmK5Wa9HR8QTGQuvVTP1GUGVGMWFU7xk2zPdI5r3rTHj4tuecjz`.
   - Hosted page automated via Playwright browser with official test card `4242 4242 4242 4242`.
   - Signed webhook delivered to Laravel and verified.
   - Database record transitioned to `succeeded` and `confirmed`.
   - Official tax receipt issued: `RCP-20261030-SJ5XV`.
   - Stripe API verified transaction: PaymentIntent `pi_3UW61W16NzfoXkW40O22ravO` with status `succeeded`.
7. Full regression test suite passed: **366 tests, 1,884 assertions passed (100%)**.

---

## 2. Environment Detection & CLI Installation

### 2.1 Operating System & Architecture
- **Distribution:** CachyOS Linux (Arch Linux based, rolling)
- **Kernel & Architecture:** Linux `x86_64`
- **User Shell:** `/bin/fish` (PATH includes `/home/hizal/.local/bin`)
- **Package Managers:** `pacman`, `yay`, `paru`
- **Node.js Environment:** v22.23.3 / npm 10.9.9

### 2.2 Installation Method & Verification
- **Installer Endpoint:** Verified official installer from `https://cli.stripe.com/install.sh`.
- **Target Directory:** `/home/hizal/.local/bin` (user-local, no `sudo` required, no unverified AUR package).
- **Integrity Verification:** SHA256 checksum matched official release manifest (`stripe-linux-checksums.txt`).
- **Binary Path:** `/home/hizal/.local/bin/stripe`
- **Installed Version:** `stripe version 1.55.3`
- **Binary Architecture:** ELF 64-bit LSB executable, x86-64, statically linked.

---

## 3. Stripe Authentication & Account Status

- **Command:** `stripe whoami`
- **Active Profile:** `default` (configured in `~/.config/stripe/config.toml`)
- **Connected Account:** `LUMIKIDS ACADEMY sandbox`
- **Account ID:** `acct_1TersS16NzfoXkW4`
- **Sandbox Key Status:** Available (`sk_test_...` / `pk_test_...`)
- **Live Mode Key Status:** **Not available** (strictly test mode)
- **API Version:** `2026-09-30.endive`

---

## 4. Laravel Payment Configuration

The application environment was updated and verified:

```dotenv
PAYMENT_GATEWAY=stripe
PAYMENT_PROVIDER=stripe
PAYMENT_MODE=sandbox
PAYMENT_STRICT_MODE=true
PAYMENT_LIVE_ENABLED=false
STRIPE_MODE=test
STRIPE_KEY=pk_test_***MASKED***
STRIPE_SECRET=sk_test_***MASKED***
STRIPE_WEBHOOK_SECRET=whsec_***MASKED***
```

### Safety & Guardrails
- `PAYMENT_LIVE_ENABLED=false` guarantees that live Stripe charges can never be triggered.
- `StripeGateway::assertConfigured()` verifies keys start with `pk_test_` and `sk_test_`.
- Billplz (`BillplzGateway`) and `FakePaymentGateway` remain fully preserved and available in the codebase.

---

## 5. Webhook Route & Signature Verification

- **Endpoint:** `POST /payments/stripe/webhook`
- **Route Name:** `payments.stripe.webhook`
- **Controller:** `App\Http\Controllers\PaymentWebhookController@handleStripe`
- **Service:** `App\Services\Payment\StripeWebhookService`
- **Signature Mechanism:** `Stripe\Webhook::constructEvent($payload, $signature, $webhookSecret, 300)`
- **Verification Rule:** Rejects any signature mismatch with HTTP 400. Rejects any non-whsec secret or non-test payload.

---

## 6. Webhook Forwarding & Listener Verification

The webhook listener was launched with the syntax required by Stripe CLI v1.55+:
```bash
stripe listen --all-snapshot --forward-to 127.0.0.1:8000/payments/stripe/webhook
```
- **Webhook Signing Secret:** Deterministic `whsec_...` configured into `STRIPE_WEBHOOK_SECRET`.
- **Delivery Test (Synthetic CLI Event):**
  Executed `stripe trigger checkout.session.completed`.
  - Event received: `evt_1UW5vd16NzfoXkW4DgZIJuoO`
  - Laravel response: `HTTP 200`
  - Audit status: Recorded in `payment_webhook_events` as `"Event does not belong to a local Stripe checkout."` without corrupting local data.

---

## 7. Genuine Stripe-Hosted Checkout Verification

An end-to-end test transaction was conducted:

### Step 1: Fictional Registration Setup
- **Session:** ID `4` ("Working at Height Safety Training", Scheduled 2026-11-16, Status: `open`).
- **Participant:** Fictional user `fictional.stripe.tester@example.test`.
- **Registration Reference:** `REG-STRIPE-0EGJFN`.
- **Amount:** RM 450.00 (`45000` integer sen, MYR).

### Step 2: Checkout Session Creation
- **Stripe Checkout URL:** `https://checkout.stripe.com/c/pay/cs_test_a1cBTyNFmK5Wa9HR8QTGQuvVTP1GUGVGMWFU7xk2zPdI5r3rTHj4tuecjz#...`
- **Checkout Session ID:** `cs_test_a1cBTyNFmK5Wa9HR8QTGQuvVTP1GUGVGMWFU7xk2zPdI5r3rTHj4tuecjz`
- **Payment Attempt Reference:** `ATT-01M65BSEMA5FMRAK5H7JBPQ133`

### Step 3: Hosted Payment Execution
- **Browser Automation:** Automated via Playwright (`/usr/bin/chromium`).
- **Payment Method:** Official Stripe Test Card (`4242 4242 4242 4242`, Exp: `12/34`, CVC: `123`).
- **Browser Redirect:** Redirected to `http://127.0.0.1:8000/registration/payment/REG-STRIPE-0EGJFN/return` with valid signature.

### Step 4: Webhook Receipt & Settlement
- **Webhooks Received & Processed by Laravel (HTTP 200):**
  1. `charge.succeeded` (`evt_3UW61W16NzfoXkW40VXs4df1`)
  2. `payment_intent.created` (`evt_3UW61W16NzfoXkW40zeBvQzg`)
  3. `payment_intent.succeeded` (`evt_3UW61W16NzfoXkW40ubJO9hd`)
  4. `checkout.session.completed` (`evt_1UW61X16NzfoXkW4wzIqMc9U`)

### Step 5: Database State Verification
```php
[
  "registration_id"        => 15,
  "reference"              => "REG-STRIPE-0EGJFN",
  "status"                 => "confirmed",
  "total_cents"            => 45000,
  "payment_status"         => "succeeded",
  "payment_provider"       => "stripe",
  "payment_intent_id"      => "pi_3UW61W16NzfoXkW40O22ravO",
  "checkout_session_id"    => "cs_test_a1cBTyNFmK5Wa9HR8QTGQuvVTP1GUGVGMWFU7xk2zPdI5r3rTHj4tuecjz",
  "paid_amount_cents"      => 45000,
  "receipt_number"         => "RCP-20261030-SJ5XV",
  "session_available_seats"=> 22
]
```

### Step 6: Direct Stripe API Verification
Queried via `stripe payment_intents retrieve pi_3UW61W16NzfoXkW40O22ravO`:
- **Status:** `succeeded`
- **Amount Received:** 45,000 MYR sen (RM 450.00)
- **Livemode:** `false`
- **Metadata:**
  - `registration_reference`: `REG-STRIPE-0EGJFN`
  - `attempt_reference`: `ATT-01M65BSEMA5FMRAK5H7JBPQ133`
  - `payment_reference`: `PAY-01M65BSEM618B9M0810N8R2TMP`

---

## 8. Reusable Local Helper Commands

Two dedicated local management scripts have been created in `bin/`:

### 1. `bin/stripe-test-listen`
- Verifies Stripe CLI installation.
- Checks local Laravel server availability.
- Prevents duplicate listener processes.
- Starts forwarding with all snapshots to `http://127.0.0.1:8000/payments/stripe/webhook`.

### 2. `bin/stripe-test-status`
- Reports CLI version and installation path.
- Checks account connectivity and test-mode validation.
- Verifies masked `.env` configuration (ensuring live mode is disabled).
- Checks Laravel server and running listener process status.

---

## 9. Automated Regression Testing Summary

| Test Suite | Tests | Assertions | Status |
|:---|:---:|:---:|:---:|
| `StripeGatewayTest.php` | 7 | 25 | **Passed** |
| `StripePaymentIntegrationTest.php` | 13 | 70 | **Passed** |
| `PaymentSecurityAndWorkflowTest.php` | 57 | 227 | **Passed** |
| **Combined Payment Test Suite** | **77** | **322** | **Passed** |
| **Full Project PHPUnit Suite** | **366** | **1,884** | **Passed** |

- **Laravel Pint:** Code style cleanly formatted (`vendor/bin/pint --dirty --format agent`).
- **Vite Build:** Production frontend assets cleanly compiled in `1.09s`.

