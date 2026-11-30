# Stripe test mode integration

Implemented and locally verified on **29 October 2026, Asia/Kuala_Lumpur**, in the existing Laravel application. **Real Stripe API, hosted Checkout, Stripe Dashboard and Stripe CLI delivery have not been verified.** The user confirmed that credentials are not available and requested implementation to proceed.

The original `.env` and selected gateway are unchanged. Stripe remains opt-in. Live Stripe payments/refunds are unsupported by this adapter, including when the application runs in production. No public deployment or tunnel was created.

## Results at a glance

| Check | Actual result |
| --- | --- |
| Fresh pre-change baseline | **302 tests / 1,579 assertions passed**, 27.925 seconds |
| Final full PHPUnit suite | **354 tests / 1,820 assertions passed**, 37.050 seconds |
| New Stripe regression cases | **52**, using the official SDK with deterministic HTTP transport responses and real MySQL |
| Browser verification | **36 checks**, plus three provider-filter/gateway checks; no unhandled JavaScript errors or missing assets |
| Responsive widths | **390, 768 and 1440 px** |
| Original business/security data | **37 tables match all original values and row counts** |
| Original financial records | Five payments, one receipt, zero attempts/refunds/transactions/webhook events retained unchanged |
| Dependency installed | Official **`stripe/stripe-php v22.0.1`**, Composer constraint `^22.0` |
| Other dependency versions | Unchanged; npm manifests/lockfile unchanged |
| SDK API version | **`2026-09-30.endive`**, the installed SDK default |
| Live Stripe transactions | None |
| Real Stripe test payment/session/event IDs | **None available**; all IDs in local verification are explicitly synthetic |
| Remaining external prerequisite | Stripe test credentials and an authenticated CLI/listener for the real hosted checkout demonstration |

The full suite includes the existing admin stability, payment security, booking, attendance, certificate and two-process MySQL last-seat registration tests. No training, attendance or certificate workflow was replaced. The new financial capacity tests use deterministic Stripe states; they are not a parallel Stripe webhook load test.

## Recovery and data preservation

Before source changes, the Git state was recorded and private source/storage/database backups were created in `.runtime/stripe-integration/`. The checkout was already untracked; no unrelated files were discarded or committed. Recovery artifacts include:

- `source-before.tar.gz`, `source-before-hashes.json`, `git-before.txt`.
- `storage-before.tar.gz`, `storage-before-hashes.json`.
- `database-before.sql`, `baseline-tests.log`.

The directory is private/ignored, and recovery archives/dumps have mode 0600. They are outside every public document root. No company database reset or company-data reseed was performed.

Read-only binary/null-safe comparisons check every original column value and row count in 37 business/security tables after the additive migration. All pass; new nullable Stripe columns do not alter historical values. Migrations, cache, sessions, jobs and access/audit activity are excluded from the unchanged-business-data claim because infrastructure verification may legitimately affect them. Results are in `preservation-results.json`.

Browser changes used a separate **`company_training_stripe_audit_testing`** database, private storage and fictional users/registrations. PHPUnit used the existing guarded **`company_training_testing`** database. Test mail used the array mailer. 88 original stored files match their SHA-256 hashes and original file inventory; extra test-generated files are retained privately rather than deleting or replacing original files. The final storage verification is recorded in `storage-preservation.json`.

## Configuration and activation

Configuration follows the existing `config/payment.php` convention. `PAYMENT_PROVIDER`, when nonempty, takes precedence over the existing `PAYMENT_GATEWAY`; leaving it empty retains the existing gateway selection. The application's original `.env` was not edited.

Configure these privately, never in a committed file or chat:

```dotenv
STRIPE_MODE=test
STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=
PAYMENT_LIVE_ENABLED=false
```

`STRIPE_SECRET` must be a standard `sk_test_` secret. `STRIPE_KEY` is optional for server-side hosted Checkout, but if provided must start with `pk_test_`. This adapter does not accept restricted-key variants. The webhook secret must be the signing secret for the local CLI listener or intended endpoint. A publishable key alone cannot create Checkout Sessions.

**Only after valid test configuration and the listener are ready**, explicitly select:

```dotenv
PAYMENT_PROVIDER=stripe
```

The existing external-payments feature flag must also allow checkout. `STRIPE_MODE=live`, live keys and live objects are rejected; `PAYMENT_LIVE_ENABLED=true` does not enable live Stripe support. Empty/invalid credentials produce useful customer/admin feedback without exposing the key. No automatic provider switch was made.

After configuration changes, clear cached configuration and restart the local server as needed:

```bash
./bin/local-db start
./bin/php artisan migrate --no-interaction
./bin/php artisan config:clear --no-interaction
./bin/php artisan serve --host=127.0.0.1 --port=8000
```

The migration is already applied to the local development database.

## Adapter and Checkout design

`StripeGateway` implements the existing `PaymentGatewayInterface`; Billplz and fake adapters remain present. Optional DTO fields represent Checkout Session and PaymentIntent identifiers independently. Stripe records leave Billplz bill fields empty. The existing `PaymentService` dispatches Stripe checkout to `StripeCheckoutService` while retaining the other provider flows.

The official SDK creates hosted Checkout with:

- Payment mode and **card only**. Stripe FPX and other local methods are not enabled.
- Server-side MYR amounts in integer sen; actual registration participant count.
- The existing training title, internal registration/payment/attempt references, and no NRIC, participant name or email in metadata.
- Matching reference metadata on the Session and PaymentIntent, plus `client_reference_id`.
- Signed internal success/cancel URLs. A return URL is an access capability, not proof of payment.
- An idempotency key derived from the persisted attempt reference.

A cache lock serializes rapid checkout clicks; MySQL session/registration locks recheck eligibility and capacity. An initiated attempt is reused even if its URL is not yet available. The creation snapshot retains the same title, quantity, signed URLs and expiration for retries after an uncertain API failure, avoiding a changed payload with the same idempotency key. Definitive API rejections mark the unpayable attempt/payment failed. An uncertain response retains its reference for retry. Paid, refunded and manual-review registrations cannot start another charge, including after a provider switch.

The adapter enforces an application MYR minimum of **200 sen** and a conservative application ceiling of **99,999,999 sen**. It preserves the exact integer total when allocating a non-divisible amount across participants. The ceiling is an application policy, not a claim that every Stripe account/network has that universal maximum. Stripe documents currency-dependent minimums and network/account limits; actual merchant-account acceptance remains unverified without credentials. See [Stripe currency rules](https://docs.stripe.com/currencies).

Only HTTPS URLs on `checkout.stripe.com` are accepted as hosted checkout redirects. Custom Checkout domains require a separately reviewed extension.

## Seat holds and delayed payment

Stripe documents a Checkout Session expiration window of **30 minutes to 24 hours**. This integration requests **31 minutes**, stores that separately as `provider_expires_at`, and retains the existing individual 15-minute booking hold. It does not change an approved company registration with an indefinite hold into a timed individual hold. See [Checkout Session expiration](https://docs.stripe.com/api/checkout/sessions/create).

The existing every-minute `reservations:expire` command also expires/reconciles stale Stripe sessions. It preserves the existing booking expiration rules. If Stripe expiration cannot be verified, the attempt retains a retry message; the application does not extend seats merely because hosted checkout is still reachable.

Verified settlement always locks the training session and registration and recalculates other occupied seats. It confirms only when the registration/session remain eligible, references and amounts match, and capacity exists. Expired holds can be fulfilled if capacity remains available and the registration has not been cancelled. Scheduler-cancelled, cancelled/rejected, unavailable or over-capacity bookings do not silently reactivate.

A successful provider payment is retained even when booking fulfillment fails. The payment remains succeeded, the actual received amount is recorded, the registration is flagged for resolution, and active/verified staff with `payments.reconcile` receive a database notification. No seat is oversold. Matching receipts can acknowledge funds received without claiming a confirmed seat. Refund/rescheduling decisions remain staff work through the existing financial/registration workflows.

## Webhook security and state transitions

POST **`/payments/stripe/webhook`** uses Stripe's official `Webhook::constructEvent` with the raw request body, `Stripe-Signature` header, configured signing secret and 300-second tolerance. It does not use Billplz HMAC parsing. CSRF exemption is scoped to this route; the pre-existing Billplz exemption remains separate. Checkout POST still requires CSRF.

Verified events must be test events; live event/object states are refused. Persisted webhook data contains event/type/object identifiers, creation time and a body hash rather than raw billing/card/customer details. A nullable unique `(provider, provider_event_id)` key makes delivery idempotent without changing old Billplz events.

Handled snapshot event types:

- `checkout.session.completed`.
- `checkout.session.async_payment_succeeded` and `checkout.session.async_payment_failed`.
- `checkout.session.expired`.
- `payment_intent.payment_failed`.
- `refund.created`, `refund.updated`, `refund.failed`, `charge.refund.updated`.

Unknown/unrelated events are recorded without financial transitions. Refund discovery uses the refund's authoritative PaymentIntent association and can verify the original Checkout before processing an out-of-order refund event.

Processing retrieves authoritative Stripe Session/PaymentIntent/refund state through the SDK. **An unpaid completed Session is not settlement.** Both a paid Session and succeeded PaymentIntent are required. Exact expected/received amount, currency, Session identity, internal references and PaymentIntent metadata are compared before confirming seats. See [Stripe fulfillment guidance](https://docs.stripe.com/checkout/fulfillment) and [webhook guidance](https://docs.stripe.com/webhooks).

| Verified condition | Internal result |
| --- | --- |
| Unpaid/processing checkout | Pending; no receipt or booking confirmation |
| Failed card state | Failed payment feedback; an active hosted checkout can be retried |
| Verified expired checkout | Expired attempt/cancelled unpaid payment; existing booking policy remains authoritative |
| Matching paid Session and succeeded intent, capacity available | Succeeded payment, committed seats, confirmed registration, private test receipt |
| Successful payment with amount/currency/reference mismatch | Received payment preserved, mismatched reconciliation, manual resolution; no false receipt or seat confirmation |
| Successful payment after cancellation or without capacity | Received payment preserved; requires resolution; no reactivation/overselling |
| Duplicate or older delivery | No duplicate settlement/receipt or downgrade of a settled payment |
| Provider unavailable / safe application fails | HTTP 503, event remains retryable; no assumed settlement |
| Invalid signature/environment | HTTP 400; no financial transition |

`PaymentTransaction` uses an operation identifier derived from the PaymentIntent to prevent multiple ledger entries for the same successful intent. Actual Stripe event IDs are retained separately in `payment_webhook_events` and settlement audit metadata. This distinguishes payment operations from individual delivery events.

Billplz callbacks and reconciliation explicitly resolve the Billplz adapter even when Stripe is selected globally; regression tests cover this dispatch behavior.

## Customer views and administration

The existing public layout, Filament theme and design tokens are retained. The return route renders processing, successful, failed, cancelled, under-review and seat-expired views based on internal state. Every Stripe customer view displays:

**STRIPE TEST MODE — NO REAL MONEY CHARGED**

Cancellation is informational: a browser cancel URL does not reverse a verified payment or cancel a booking. A later verified payment is still processed. Refunded payments display an additional refund notice. Manual refresh avoids an endless browser polling loop. The checkout button has loading/disabled/error recovery behavior. Hold deadlines display literal MYT correctly; registration references wrap safely on mobile.

`/admin/payments` adds Stripe/provider and test-environment filters, separate Session/Intent identifiers, MYT provider timestamps, review reason and refund provider status/ID. Attempt/refund relation-manager tabs remain native Filament components. Receipt downloads require customer access or finance permission; Registration Staff do not gain receipt access merely by viewing registrations. Financial export, gateway verification and refund actions enforce their finance abilities server-side.

The broken pre-existing receipt helper and gateway DTO handling in finance actions were corrected. The gateway action now uses reconciliation, rather than directly marking a booking paid without the shared checks.

The finance dashboard separates **Stripe test settlements** from **confirmed live revenue**. Sandbox/fake/simulated receipts are watermarked. Operational popularity totals retain their existing registration-fee calculation but are labelled as fees including test bookings, rather than real cash revenue. Two existing dashboard/authorization tests were updated for this deliberate label/live-data distinction; their status and permission coverage remains intact.

## Receipts and refunds

`ReceiptService` is reused. It refuses unverified/pending Stripe payments and mismatched amounts/currency, stores PDFs on the private local disk, includes the existing training/session/billing information and provider identifier, and uses provider payment time when available. Tests verify amount, registration association, identifier, sandbox flag and watermark. The actual synthetic PDF was also extracted/rendered: training, billing party, session date, amount, payment date, registration and provider reference match its database record; the diagonal test watermark was visually verified (`receipt-content-check.json`, `test-receipt-preview.png`). Owner and authorized finance downloads pass; unrelated participants and Registration Staff are denied.

Refunds reuse the existing approval/history models and `refunds.manage` permission. Submission to Stripe uses the refund's persisted idempotency key. Approved/processing/succeeded allocations reserve refundable balance, including discovered external Stripe refunds, preventing over-refunding. Original settlement/currency must match before API submission.

Provider `pending`/`requires_action` responses remain approved and awaiting disbursement. Only verified `succeeded` completes a refund; failed/canceled responses are recorded as failed. Stripe refunds cannot be marked manually disbursed. Webhooks and reconciliation query current provider state, so an old event does not downgrade a completed refund. See [Stripe refund statuses](https://docs.stripe.com/api/refunds/object).

A refund made outside local approval is retained in payment metadata with its verified identifier, amount and state, and flagged for finance review. It does not fabricate an approving staff member in the existing non-null authorization column. This evidence is reconciled again on subsequent runs. Such refunds need an internal accounting decision; they are not silently treated as locally approved.

## Reconciliation and migration

`payments:reconcile` dispatches by each stored provider. Stripe comparison uses the stored Checkout Session, current PaymentIntent, exact amount/currency/references, registration capacity/status and refund state. It recovers missing callbacks through the same settlement path. Mismatches and unavailable provider checks are reported separately. The command returns a failure exit code when provider verification needs retry rather than claiming complete success. Billplz/fake paths remain available.

Additive migration:

`database/migrations/2026_10_29_072138_add_stripe_test_identifiers_to_payment_infrastructure.php`

Adds nullable Session/Intent/provider timestamp fields to payments, nullable Session/Intent/provider-expiry fields to attempts, nullable unique provider event IDs to webhook events and provider status/verification time to refunds. Existing amounts, provider references, states and relationships are retained. No new financial tables or database engine change were required. `down()` removes the added indexes/columns; backing up is necessary before any rollback once new Stripe records exist.

## Verification and artifacts

All logs, structured browser results, screenshots, backups and credentials are private/ignored under `.runtime/stripe-integration/`.

| Executed check | Result / evidence |
| --- | --- |
| Full suite before changes | 302 passed / 1,579 assertions; `baseline-tests.log` |
| Final full suite | 354 passed / 1,820 assertions; `full-tests.log` |
| New SDK/integration subset | 52 passed / 241 assertions; `stripe-tests.log` |
| Existing authorization/dashboard subset after intended label change | 13 passed / 51 assertions; `dashboard-tests.log` |
| Composer validation and installed platform requirements | Passed; `composer-validate.log`, `platform.log` |
| Pint on changed PHP files and required dirty pass | Passed; `pint*.log` |
| Vite production build and Blade view cache | Passed; `build.log`, `view-cache.log` |
| Route inspection | Stripe webhook and cancel routes added; existing paths retained; `routes-final.json` |
| Browser states / checkout / finance | 36 completed checks; `browser-results.json`, `browser.log` |
| Provider filters and missing-configuration gateway action | Three additional checks; `finance-extra.json` |
| Local signed webhook transport | Correctly signed synthetic snapshot: HTTP 200; unsigned: HTTP 400; checkout missing CSRF: HTTP 419 |
| Database preservation | 37 original tables pass; `preservation-results.json` |
| Stored-file preservation | SHA-256/inventory verification in `storage-preservation.json` |

The 52 new cases cover missing/invalid/live credentials and live objects, amount/currency/quantity limits, metadata privacy, exact integer totals, stable idempotency, repeated clicks, bad/stale signatures, unpaid completion, async success/failure, duplicate/out-of-order events, missing webhook recovery, API outage/retry, expired holds, full capacity, post-cancellation payments, authorization/receipt access, pending/succeeded/failed/external refunds, duplicate/over-refund prevention, Billplz coexistence, company hold policy and historical-row integrity. MySQL is used; the SDK HTTP transport is mocked. No mocked API result is represented as a real Stripe transaction.

Browser verification used fictional database states and no Stripe API secret. It exercised actual Laravel/Filament rendering/actions, downloads, filters, loading/error recovery, native relation tabs and HTTP middleware at all three requested widths. A missing-credential gateway check deliberately leaves the synthetic finance record flagged. The browser receipt/refund fixture uses `cs_test_browser_1` / `pi_browser_1`; those are **not IDs issued by Stripe**. The direct signed HTTP event is also a local fixture, not a Stripe CLI event.

Representative screenshots:

- [Mobile checkout](../.runtime/stripe-integration/390-checkout.png).
- [Mobile processing](../.runtime/stripe-integration/390-processing.png), [successful](../.runtime/stripe-integration/390-successful.png), [failed](../.runtime/stripe-integration/390-failed.png), [cancelled](../.runtime/stripe-integration/390-cancelled.png), [under review](../.runtime/stripe-integration/390-review.png) and [expired seat](../.runtime/stripe-integration/390-seat_expired.png).
- [Tablet checkout](../.runtime/stripe-integration/768-checkout.png).
- [Desktop payment details and refunds](../.runtime/stripe-integration/1440-finance-payment-details.png).
- [Finance dashboard](../.runtime/stripe-integration/1440-finance-dashboard.png).
- [Rendered synthetic test receipt](../.runtime/stripe-integration/test-receipt-preview.png).

Impeccable source detection reports **zero findings** in the touched customer payment views after correcting the inherited 11 px sizes. Screenshots were inspected. Hallmark cannot lint Blade source directly, so it was run against captured rendered HTML. Its raw result is **nine FAIL, two REFLEX and four WARN** findings, not a clean pass. They include the user-required em dash in the test notice, missing external CSS context, generated Livewire styles, inherited footer text/heading hierarchy and false image-slot detections on SVG icons. They were not hidden by changing vendor CSS, clipping page content or removing the required notice. Hallmark's optional Puppeteer renderer was not run; real Chromium verification was performed independently. This is not a full accessibility certification.

## Real hosted Stripe checkout: still pending

There are **no real Stripe Checkout screenshots, test-payment IDs, Dashboard transactions or CLI delivery logs** to report. The CLI is not installed/authenticated in this environment, and no test API key or real signing secret was supplied. The local browser fixtures and SDK mocks do not replace that demonstration.

When credentials are available:

1. Install/authenticate the official [Stripe CLI](https://docs.stripe.com/stripe-cli) and use the intended test/sandbox account.
2. Keep Laravel running locally and start forwarding only the webhook endpoint:

   ```bash
   stripe login
   stripe listen --forward-to http://127.0.0.1:8000/payments/stripe/webhook
   ```

3. Store the listener's signing secret privately in `STRIPE_WEBHOOK_SECRET`, configure the test secret, then explicitly select Stripe. Configure snapshot events; SDK API calls use the installed version noted above. No public tunnel or admin exposure is necessary.
4. Create a **new fictional unpaid registration** through the normal booking flow. Do not reuse the synthetic browser Session/Intent identifiers with the real Stripe API.
5. Use the app's Pay Now action to obtain the genuine hosted URL. Complete it with an [official Stripe test card](https://docs.stripe.com/testing), such as `4242 4242 4242 4242`, a future expiry and any three-digit test CVC. Never use real card data.
6. Record the actual `cs_test_…`, PaymentIntent and `evt_…` IDs; verify CLI delivery, MySQL settlement, capacity/seat commit, private watermarked receipt and the Stripe test Dashboard.
7. Exercise decline, cancellation, delayed/replayed delivery, test refund and reconciliation with the real provider. Verify the account's available card methods and amount/settlement constraints before broadening payment methods.

## Remaining issues and readiness

The implementation's functional checks, full regression suite and build pass. Raw design-lint findings and the dependency advisory remain as recorded above. **The integration is not yet proven end to end against Stripe, and it is not approved for live payments or public production launch.** Real API/account configuration, hosted card interaction, CLI forwarding, real test refunds and Dashboard confirmation remain pending. External SMTP, physical printing, new cross-version PHP/Ubuntu execution and parallel Stripe webhook load testing were not performed in this task.

Composer audit also reports the **pre-existing medium `symfony/mime v7.4.19` advisory**, [CVE-2026-45070](https://symfony.com/cve-2026-45070). Stripe installation did not change that package. No exploitability exemption is asserted here; it remains a separate dependency remediation item. `composer-audit.json` records the result.

The temporary browser server is stopped after verification. Its isolated database/storage and private artifacts remain for review. The development MySQL service and original local Laravel server remain available. Existing finance pages are at [http://127.0.0.1:8000/admin/payments](http://127.0.0.1:8000/admin/payments), resolved through Laravel Boost. The application continues using its original selected provider until explicitly configured otherwise.

## Files changed

Modified (31):

- `.env.example`
- `app/Console/Commands/ExpireReservations.php`
- `app/Console/Commands/ReconcilePaymentsCommand.php`
- `app/DTOs/Payment/BillCreationRequest.php`
- `app/DTOs/Payment/GatewayBillResult.php`
- `app/Filament/Resources/Payments/PaymentResource.php`
- `app/Filament/Resources/Payments/RelationManagers/PaymentAttemptsRelationManager.php`
- `app/Filament/Resources/Payments/RelationManagers/RefundsRelationManager.php`
- `app/Filament/Widgets/FinanceOverview.php`
- `app/Http/Controllers/PaymentCheckoutController.php`
- `app/Http/Controllers/PaymentWebhookController.php`
- `app/Models/Payment.php`
- `app/Models/PaymentAttempt.php`
- `app/Models/PaymentWebhookEvent.php`
- `app/Models/Refund.php`
- `app/Services/Payment/PaymentGatewayManager.php`
- `app/Services/Payment/PaymentReconciliationService.php`
- `app/Services/Payment/PaymentService.php`
- `app/Services/Payment/PaymentWebhookService.php`
- `app/Services/Payment/ReceiptService.php`
- `app/Services/Payment/RefundService.php`
- `app/Services/ReportService.php`
- `bootstrap/app.php`
- `composer.json`
- `composer.lock`
- `config/payment.php`
- `resources/views/filament/pages/reports-page.blade.php`
- `resources/views/public/payment-checkout.blade.php`
- `routes/web.php`
- `tests/Feature/AuthorizationTest.php`
- `tests/Feature/DashboardTest.php`

Added (12):

- `app/Notifications/StripePaymentReviewNotification.php`
- `app/Services/Payment/StripeCheckoutService.php`
- `app/Services/Payment/StripeGateway.php`
- `app/Services/Payment/StripePaymentService.php`
- `app/Services/Payment/StripeWebhookService.php`
- `database/migrations/2026_10_29_072138_add_stripe_test_identifiers_to_payment_infrastructure.php`
- `docs/stripe-test-mode-integration.md`
- `resources/views/components/stripe-test-notice.blade.php`
- `resources/views/public/stripe-payment-status.blade.php`
- `tests/Feature/StripeGatewayTest.php`
- `tests/Feature/StripePaymentIntegrationTest.php`
- `tests/Feature/StripeTestCase.php`
