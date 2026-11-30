# Stripe test reconnection

10 November 2026, Asia/Kuala_Lumpur. **Authentication and external reconnection: BLOCKED pending account-owner action.** Local safeguards and automated tests pass.

Stripe CLI 1.55.9 is installed at `/home/hizal/.local/bin/stripe`. Actual `whoami` output reports `Authenticated: false`. The requested official browser pairing flow was started and polled, but its device code expired without completed authorization. The user was then given the direct terminal login command. No authentication was bypassed and no browser profile credentials were extracted.

```bash
/home/hizal/.local/bin/stripe login
/home/hizal/.local/bin/stripe whoami
```

Authorize the intended test/sandbox account in your own browser, then confirm its expected account name/account ID before connecting application payments. A positive intent to authorize is not evidence that login completed. Stripe CLI versions after 1.50 require account Administrator/IAM Admin permission to enable CLI access under Settings → Team and security → MCP and CLI access. See the [official CLI documentation](https://docs.stripe.com/cli).

## Exact application settings

The existing `config/payment.php` selects `PAYMENT_PROVIDER` when nonempty, otherwise `PAYMENT_GATEWAY`. Stripe uses:

| Setting | Purpose |
| --- | --- |
| `STRIPE_MODE=test` | Application test-mode restriction |
| `STRIPE_KEY` | Publishable test key, prefix `pk_test_` |
| `STRIPE_SECRET` | Server API secret, prefix `sk_test_`, required by the existing gateway |
| `STRIPE_WEBHOOK_SECRET` | Matching listener's signing secret, prefix `whsec_` |
| `PAYMENT_LIVE_ENABLED=false` | Live-payment feature remains disabled |
| `EXTERNAL_PAYMENTS_ENABLED` | Existing master switch for external checkout |

Original development/staging API-secret and webhook-secret values remain empty. The gateway explicitly rejects non-test API keys and provider objects whose `livemode` is not false. Its existing Stripe PHP SDK remains 22.0.1. OAuth CLI authentication does not automatically populate Laravel's API-secret configuration.

After authenticating and verifying the account, create/rotate a fresh test secret on the correct sandbox's [API keys page](https://dashboard.stripe.com/apikeys). Configure it locally in the chosen isolated test environment using your editor; never paste it into chat or reports. The existing implementation requires `sk_test_`; restricted/OAuth tokens are not accepted as substitutes without a separately reviewed integration change. See [Stripe's key documentation](https://docs.stripe.com/keys).

A publishable key, secret API key, Dashboard endpoint signing secret and CLI listener signing secret are different values. Obtain the listener secret using the same test API key that the application uses, capture it privately, compare its fingerprint with the existing incident denylist and configure it only for the matching environment. Do not reuse exposed secrets or copy old CLI authentication from the mounted disk. Upstream revocation remains the account owner's responsibility.

Environment files are ignored by Git and permission restricted. Original keys/passwords were preserved. No test secret is reproduced in this report.

## Listener verification

`bin/stripe-test-listen` still permits only `.env.staging`, `company_training_staging`, test mode and the route `http://127.0.0.1:8080/payments/stripe/webhook`. Development forwarding through this helper is explicitly rejected. This maintains separation rather than delivering one event to both environments.

The helper now also checks actual CLI authentication, binds the subprocess to the configured application test key, finds the user-local CLI and prevents duplicate project listeners with a lock. It retains signing-secret matching, exposed-credential fingerprint rejection and output redaction. Seven fake-CLI guard tests pass; the full offline Python suite passes 14 tests.

```bash
./bin/stripe-test-status
./bin/stripe-test-listen
```

With current missing credentials, the real helper correctly refuses to start. No real listener is running. Real invalid-signature HTTP requests returned 400 on both development and staging without changing business records. Genuine signed Stripe forwarding and account ownership remain unverified until the owner completes login and fresh local configuration.
