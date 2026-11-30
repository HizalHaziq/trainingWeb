# Stripe test-mode restoration

30 November 2026, Malaysia time. Both local profiles select test mode with live payments disabled. Each has a test publishable key configured and no test API secret. The staging signing secret is empty. Development has a configured signing secret whose fingerprint differs from the known incident secret. Stripe CLI 1.55.9 reported unauthenticated. There was no current genuine test Checkout or Stripe webhook delivery.

| Credential | Purpose | Current evidence |
|---|---|---|
| Test API secret | Server authentication to create and retrieve Stripe test objects | Exposed key absent in development and staging. Upstream revocation awaits owner confirmation. |
| CLI listener signing secret | Authenticates webhook deliveries forwarded by the local CLI | The Phase 13 incident involved a CLI listener secret. Staging signing configuration is empty. The owner must confirm CLI authorization revocation and provision a different listener secret. |
| Dashboard endpoint signing secret | Authenticates deliveries from one registered Stripe webhook endpoint | The incident evidence identifies the CLI credential. Dashboard endpoint rotation is tracked individually if the owner finds an affected registered endpoint. |

[Stripe API key management](https://docs.stripe.com/keys) and [Stripe webhook endpoint and signature documentation](https://docs.stripe.com/events/manage-webhook-endpoints)

The Stripe account owner needs to verify the correct test account and revoke the exposed test API key and affected CLI authorization. Provision replacements privately using owner-only local configuration. If the CLI still returns the original listener secret after reauthorization, the owner needs Stripe account support to invalidate it. Configure the fresh matching CLI signing secret in staging and confirm the new fingerprints differ from the stored incident fingerprints.

Before enabling Checkout, verify that the app process serving port 8080 uses `company_training_staging`, confirm both live guards, and enable staging external payments and corporate test Checkout. Use `bin/stripe-test-listen` for one local staging listener. It verifies the CLI signing secret and refuses known incident fingerprints. Keep development's listener separate, with a separate sandbox if forwarding is needed there.

Two genuine hosted test payments remain required. Record redacted Checkout Session, event, and PaymentIntent references and reconcile them to the individual booking or approved corporate booking, corporate invoice, payment, receipt, participant and capacity rows. Verify decline, cancellation, duplicate delivery and delayed delivery. Signed events with a fixture gateway passed locally for MYR amounts, idempotency, currency and amount mismatch, late settlement, and failure notifications. These fixtures establish the application behavior under those inputs. [Regression evidence](final-post-remediation-regression-results.md)
