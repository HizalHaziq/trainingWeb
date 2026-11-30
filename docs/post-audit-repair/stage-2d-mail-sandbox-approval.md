# Stage 2D Email Sandbox & Token-Privacy Approval Package (`Approval B — AUD-012`)

**Date:** 2026-11-13  
**Review Status:** **REVIEWED — EXTERNAL DELIVERY BLOCKED PENDING OWNER APPROVAL (`Approval B`)**  
**Local Transport State:** **LOCAL VERIFIED** (`14/14` notification types, retry `rebuildMailable()` repair, XSS escaping, `Cache::lock('notifications:retry', 600)`).

---

## 1. Current Mail Configuration & Security Findings

1. **Mail Driver & Synchronous Flow:** Both `.env` and `.env.staging` configure `MAIL_MAILER=log`. Search across the application confirmed `0` `ShouldQueue` jobs (`Mail::to()->send()` dispatches synchronously inside [NotificationService.php](file:///home/hizal/trainingWeb/app/Services/NotificationService.php)); `notification_outbox` in `company_training` shows `46` historical rows marked `sent`, proving only local transport acceptance.
2. **All `14` Outbox Types Covered:** After Stage 2C refactored `NotificationService::retryOutbox()` via `rebuildMailable()`, all `14` types (`registration_received`, `pending_payment_instructions`, `payment_received`, `payment_failed`, `payment_resolution_required`, `refund_processed`, `registration_confirmed`, `registration_cancelled`, `registration_rejected`, `certificate_issued`, `certificate_revoked`, `feedback_invitation`, `session_updated`, `status_verification`) render, isolate recipients, and retry cleanly inside isolated tests.
3. **Log Security & Token Leakage Risk Review (`storage/logs/laravel.log`):**
   - Because `.env` sets `MAIL_MAILER=log`, `storage/logs/laravel.log` (`2,491,224` bytes) currently contains **`2` logged plaintext `/registration/status/verify?token=...` magic-link URLs** (alongside historical HTML email payloads).
   - **Token Lifetime Mitigation ([config/training.php](file:///home/hizal/trainingWeb/config/training.php#L15)):** `verification_token_lifetime_minutes` is `30` minutes, limiting replay of older tokens, **however**, plaintext URLs, emails, and headers remain readable to anyone with host/log access unless transport switches away from `log` in UAT/production.
   - **Required Log Governance Rules (Preserving Historical Logs Until Approved):** Never ship dev/staging `storage/logs/*.log` to production; configure `.env.production` / `.env.uat` with `LOG_CHANNEL=daily` (`LOG_LEVEL=notice`, `LOG_DAILY_DAYS=30`) per [.env.production.example](file:///home/hizal/trainingWeb/.env.production.example), restrict `storage/logs/` mode to `0750`, never enable `MAIL_MAILER=log` or `failover` fallback-to-`log` in production unless magic-link/signed tokens are stripped or redacted cleanly. Historical logs on this dev machine remain untouched in Stage 2D.

---

## 2. Controlled External Email Sandbox Plan (`Approval B`)

| Control Item | Approval B Requirement / Options |
|---|---|
| **Supported Provider Options** | **Option B1 (Local Capture — Zero External Delivery):** Local `Mailpit` / `Mailhog` SMTP container bound to `127.0.0.1:1025` (captures every SMTP transaction & MIME body locally for visual HTML inspection without leaving the host).<br>**Option B2 (External Provider Sandbox):** Dedicated Mailtrap Sandbox / AWS SES Sandbox / approved corporate staging SMTP over TLS (`port 587`) targeting **strictly allowlisted internal QA addresses only**. *(Do NOT select or purchase a paid provider automatically.)* |
| **Approved Recipient Allowlist** | Explicit written list of owner/QA test emails (plus code-level recipient guard / `Mail::alwaysTo(...)` or allowlist check during UAT so **zero** emails can ever route to historical `company_training.participants` addresses). |
| **Credential Storage** | Non-committed `.env.uat` (`0600`) for `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION=tls`, `MAIL_FROM_ADDRESS`. |
| **Functional & Retry Validation Cases** | Test `status_verification` magic link (`APP_URL` click-through within `30` min + post-expiry rejection), `registration_received`, `registration_confirmed`, `payment_received`, `certificate_issued` link rendering, plus simulated SMTP credential failure -> `notification_outbox.status = 'failed'` -> `notifications:retry` recovery (`status = 'sent'`). |
| **Outbox Semantics & Monitoring** | Distinguish `sent` (SMTP 250 OK accepted by sandbox relay) vs inbox arrival screenshot/mailbox ID (`Mailpit` or provider message log); monitor `notification_outbox WHERE status = 'failed'` alerts. |
| **Disconnect & Cleanup Procedure** | Revoke SMTP sandbox API key / clear `MAIL_USERNAME`/`MAIL_PASSWORD`, stop local Mailpit container, purge disposable UAT mailbox/outbox fixtures, revert `MAIL_MAILER` safely. |
