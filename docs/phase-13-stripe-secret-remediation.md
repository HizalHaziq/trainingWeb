# Phase 13 — Credential exposure and Stripe containment

Reviewed 2 November 2026, Asia/Kuala_Lumpur. **Containment: PASS. Upstream revocation/replacement: BLOCKED — account owner pending.** The owner explicitly instructed continued containment while rotation remains pending.

## Verification on 30 November 2026

The development Stripe test API credential matched the incident fingerprint and was present in the private local configuration. It was removed, and the environment file was verified to retain owner-only permissions. The separate development signing configuration was preserved because it differed from the incident fingerprint. Staging had no API or signing credential configured. No listener or Checkout Session was started.

The local credential scan passed across the covered source, deployment templates, and reports. A separate check across three reachable checkpoint commits found zero Stripe credential-shaped matches in the checked reports and scripts. The Stripe account owner still needs to confirm upstream revocation and provision replacements before a fresh authentic sandbox delivery can be verified.

## Findings and actions

| Credential | Evidence before remediation | Current handling | Remaining action |
| --- | --- | --- | --- |
| Stripe CLI webhook signing secret | Exact active value in Phase 12 final/payment reports; both local environments used it | Redacted reports; cleared both environment settings; stopped only the identified staging listener | Owner must revoke the affected CLI authorization and obtain a genuinely different test listener secret |
| Stripe test API secret key | Exact active value in Phase 11 Stripe verification report | Redacted report; cleared both local environment settings | Revoke exposed test API key in the correct Stripe test account and privately install replacement |
| Staging APP_KEY | Exact active value in Phase 11 staging architecture report | Redacted report; key deliberately unchanged | Execute the dedicated migration plan below |
| Local MySQL application/root passwords | Recovery scripts contained actual credentials | Removed literals; scripts use private configuration and environment forwarding, not password arguments | Coordinated rotation of the exposed local database credentials; do not recreate the volume |
| Shared fictional staging password | Legacy browser scripts contained a reusable password | Removed literals; reset all five affected fictional accounts through Laravel's password broker, generated unique private passwords, invalidated affected staging sessions | Authorized presenter obtains credentials privately; review access before any broader staging use |

No live Stripe keys were used or changed. No real charge or notification was sent. APP_KEY was not rotated. Original audit/webhook history was retained.

The pre-change exact-value comparison is recorded privately in `.runtime/phase-13/credential-exposure-assessment.json`. It reports locations and credential types, without values. Current publishable-source scanning passes. The four original credential-bearing reports were corrected, and Phase 12 transaction/account references and fictional learner identity were redacted while preserving fees, status changes and timestamps.

## Correct Stripe mechanism

The exposed signing secret matches the **CLI listener** forwarding to staging port 8080. It is not evidence of a Dashboard endpoint secret. Both ordinary `listen --print-secret` and a different device name returned the same exposed value. Restarting or renaming a listener is therefore not a rotation.

Stripe distinguishes [CLI local testing](https://docs.stripe.com/webhooks#local-listener) from [registered webhook endpoints](https://docs.stripe.com/webhooks). Its [CLI reference](https://github.com/stripe/stripe-cli/wiki/listen-command) explicitly states that listener secrets persist across restarts. Dashboard secret rolling applies to the specific registered endpoint; substituting that secret into a CLI forwarder is incorrect.

Owner procedure:

1. In the correct Stripe **test** account, identify and revoke the exposed test API key and affected CLI authorization. Confirm which authorization/key was compromised; do not revoke unrelated business integrations.
2. Reauthorize the CLI privately. Retrieve its signing secret into a restricted local file or secret store, without console capture, chat, Markdown, shell history or screenshots. If Stripe still returns the compromised secret, leave local acceptance disabled and ask Stripe support/account administration for the supported invalidation path. Do not declare rotation successful.
3. Privately configure the replacement test API key and matching listener signing secret in staging only. Require an exact inequality check against the quarantined compromised value. Keep development acceptance disabled or give it an independently isolated test account/listener.
4. The wrapper checks the local staging configuration; it is not an attestation of which process serves a port. Verify the running server resolves the staging database before proceeding. Start one listener forwarding only to `127.0.0.1:8080/payments/stripe/webhook`. Use the redacting wrapper; never add `--live` or a development forwarding destination.
5. Deliver a genuine test event, verify matching staging audit/payment state, reject a signature made with the old key, repeat the event to verify idempotency, and confirm development has no resulting audit/payment changes. Re-run hosted test checkout only if necessary; no new real payment is permitted.

## Verification and limitations

**PASS:** actual local HTTP requests signed with the compromised value return 400 on development and staging after containment. Automated fixture-key replacement tests reject old signatures without payment/audit changes, accept the replacement fixture signature, and process duplicate success exactly once with one receipt. Other tests cover MYR amounts, capacity, failure, expiry, refunds and authorization.

**BLOCKED:** a genuine replacement-key Stripe event and post-rotation hosted transaction have not been executed. A locally generated test signature is not a genuine Stripe delivery. Historical staging contains one Stripe test settlement and one sandbox receipt; that supports retained historical evidence, not current external verification.

## Staging APP_KEY migration plan — not executed

Restrict staging to loopback. Back up the staging database, private files and configuration with verified checksums. Inventory all encrypted values, including `training_sessions.online_join_details`, encrypted cookies/session configuration and signed URLs. Test decrypt/re-encrypt migration on a disposable staging copy, using restricted old/new keys and preserving application data. Generate the new key privately; invalidate staging sessions/remember tokens, replace affected signed links, and clear only the relevant staging caches. Do not leave the compromised key in `APP_PREVIOUS_KEYS`, which would continue accepting it. Verify login, reset links, downloads and encrypted fields before reopening staging. Coordinate service reloads and verify health. Retain rollback material securely; rollback must not silently re-enable a compromised trust boundary. Obtain a dedicated maintenance authorization before execution.

## Git, logs and retained evidence

Affected reports and recovery scripts are untracked in this checkout and absent from its reachable checkpoint history. No Git remote is configured. This does **not** prove they were never copied or shared. No history rewrite or force-push was performed. An owner must establish external sharing and, if necessary, authorize coordinated history remediation after revocation.

Two private agent-session logs contain exact credential occurrences. They were permission-restricted and retained, not rewritten. Chat/tool output already transmitted cannot be recalled by editing Markdown. Original backup archives also deliberately retain sensitive configuration and data; they remain ignored and private. Apply the company's incident retention/access policy before sharing or disposing of evidence.
