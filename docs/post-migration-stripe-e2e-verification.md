# Stripe hosted test checkout verification

10 November 2026, Asia/Kuala_Lumpur. **Genuine hosted TEST checkout: BLOCKED. No external payment success is claimed.**

The actual prerequisites remain incomplete: CLI profile unauthenticated, account identity not confirmed, fresh server test API key missing, matching CLI signing secret missing. The browser pairing attempt expired before completion. No live mode, real card, external charge or Stripe resource write was performed.

## Evidence classifications

| Verification | Actual evidence | Status |
| --- | --- | --- |
| SDK checkout API contract | Mocked Stripe SDK requests in the passing suite | PASS, mocked |
| Signature validation / duplicate events / payment transitions / receipts | Locally signed fixture webhooks and database assertions | PASS, local fixtures |
| Actual local invalid webhook requests | HTTP 400 on ports 8000 and 8080 | PASS, actual local HTTP |
| Listener authentication/key/duplicate/redaction restrictions | Seven fake-CLI guard tests | PASS, offline fake CLI |
| Public checkout initiation under disabled external payments | Remained safely within the isolated QA app | PASS, contained browser check |
| Stripe-hosted checkout, real test card and genuine event forwarding | Not executed | BLOCKED |

The full PHPUnit suite includes **53 Stripe cases / 249 assertions**. These are not substitutes for genuine external payment evidence.

## Remaining genuine test procedure

After owner authorization and fresh safe configuration, verify account identity and keep exactly one listener for the selected staging environment. Use a fresh fictional registration and clearly marked fictional training/session in an isolated staging dataset. Do not use or overwrite recovered historical registrations.

Record the MYR fee, hosted Checkout Session, `livemode=false`, and actual signed webhook delivery. Use only Stripe's [official test card](https://docs.stripe.com/testing), with a future expiry and test CVC. Then verify the database payment succeeded, registration confirmed, reservation committed without overbooking, one private receipt generated and finance metrics reflect that fictional transaction. Replay the genuine event to verify idempotency and send an invalid signature to verify no additional payment/receipt change. Compare development business fingerprints to confirm no cross-environment writes.

These external steps remain unexecuted and must retain BLOCKED status until observed. The account owner should complete terminal `stripe login`, confirm the expected account and configure fresh test secrets privately; no credentials should be sent in chat.
