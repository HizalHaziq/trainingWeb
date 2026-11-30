# Payments and Stripe audit

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

## Three separate verification levels

| Level | Result | What was established |
|---|---|---|
| Automated / mocked payment lifecycle | PASS | Included in 395-test suite; provider adapters, retries/idempotency, failures/cancellation/expiry, refund contracts, amount checks, receipts and reconciliation behavior tested with controlled responses. |
| Locally signed webhook tests | PASS | Existing Stripe tests exercise real signature verification using local test signing material, duplicates/replay and state handling. Unsigned actual HTTP webhook returns 400 on both original and audit servers. |
| Genuine Stripe-hosted TEST checkout → Stripe event → registration confirmation → receipt | **BLOCKED** | No authenticated CLI/test account or configured API/signing secret. External payments disabled and owner explicitly deferred reconnection. |

These levels are not equivalent. **Stripe is implemented locally but not proven genuinely functional against a Stripe test account.** No external checkout/session/payment/refund was created during this audit. No live mode was enabled. Existing local test fixtures and mocked successes are not evidence of bank/provider settlement.

## Implementation review

`app/Services/Payments/StripeGateway.php` is test-only and rejects live configuration/objects. `PaymentWebhookController` verifies gateway signatures; processed provider event IDs and payment state guards support replay/idempotency protection. Return redirects are not trusted as sole payment proof. Receipt files are private with explicit customer/staff/signed access checks in `PaymentCheckoutController`.

Current Stripe CLI `whoami` output: default profile, **Authenticated false**. Presence checks were performed without printing keys; missing current API/signing values remain prerequisites. Past documented secret incidents are historical and do not prove those old credentials were revoked. No revocation was attempted in this audit.

Billplz is an **intentional supported adapter**, with its own callback signature/configuration and tests. Its references are not dead code solely because Stripe was added. A real Billplz sandbox transaction was also not performed. Owner must choose the intended operational provider(s).

Finance/reporting CSV filtering passed; original receipt-to-payment/registration checks found zero mismatches. Historical stale reservation rows exist, but no payment corruption, double charge or compromised webhook was demonstrated.

## Acceptance required after owner approval

AUD-011: authenticate the intended test/sandbox account privately, verify account identity, configure test credentials/signing secret privately, forward signed webhook to the intended local environment, complete hosted test checkout, confirm exact payment/registration/receipt associations, then test replay, declined/canceled/expired sessions and refund/reconciliation. Keep all live safeguards. This is a proposed future task, not authorization to activate Stripe now.

[CLI status](evidence/stripe-status.txt) · [HTTP security](evidence/http-security.json) · [Suite results](evidence/phpunit-final.xml)
