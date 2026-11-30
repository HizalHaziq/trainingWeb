# Security audit

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

## Confirmed application findings

**AUD-001 P1:** a password literal in `tests/browser_accessibility.py:63` matches the private development administrator credential and verifies against that active account’s password hash. The published evidence contains only booleans, path and line. No credential appears in this report. Remove the source fallback and rotate the account with explicit approval in a repair phase. A legacy secret scan passing is insufficient; its pattern misses this default-value syntax. No unauthorized account use or breach was demonstrated.

**AUD-002 P1:** anonymous booking with a known existing participant email exposes the stored job title in the resulting confirmation. The reproduction used a unique fictional marker and supplied different profile values. Registration session gating does not establish ownership of the reused existing identity. Repair ownership binding and booking snapshots together.

**AUD-003 P1** is a business authorization/state integrity concern: a stale object can revive a rejected registration despite the normal action guard. It is not an arbitrary role bypass.

## Checked controls and limits

| Area | Observed evidence | Conclusion |
|---|---|---|
| Dependencies | Fresh Composer and npm audits each report zero advisories | Previously reported Symfony advisories are not present in the current audit. Five previously approved patch updates remain installed; no dependency change in this audit. |
| Authentication / password hashing | Normal Filament login, hashed stored passwords, rate limiting observed | No bypass found in sampled paths; active source credential exposure remains. |
| Roles / policies | Eight role probes plus existing action/policy tests | Expected allow/deny behavior passed; not universal penetration-test assurance. |
| CSRF | Actual POST without token returns 419 on original and audit server | Working on normal forms. Audit APP_ENV was full-audit, not testing, so browser requests retained real CSRF checks. |
| Payment callbacks | Unsigned Stripe webhook returns 400; locally signed/replayed event tests pass | Signature control works in tested cases; genuine external event remains blocked. |
| Input / SQL injection | Validated input, parameterized Eloquent/query builders, query/source review | No exploitable SQL injection demonstrated. No destructive fuzzing used. |
| XSS | Blade escaped output, sanitizer/upload tests and browser checks | No working XSS demonstrated; this is not a proof every future rich-text input is safe. |
| Uploads / public media | Safe image types/transforms, restricted paths, Brochures on private disk | Existing malicious/invalid upload tests pass; no arbitrary public executable upload demonstrated. |
| Downloads / certificate privacy | Customer/staff/email/signed-session authorization, masking, no-store/private responses | Existing protected download tests pass; profile confirmation exposure is separately confirmed. |
| Session handling | HttpOnly/SameSite configuration and signed-link/session flows reviewed | Plain local HTTP is a development limitation; production requires approved HTTPS and secure-cookie/proxy configuration. |
| Debug / errors | Local development mode; application bound to loopback | Do not publish this configuration. No externally exposed production debug endpoint was demonstrated. |
| Rate limits | Lookup limits and authentication limiter; unsigned callback validation | Normal throttling worked; do not clear it to force browser logins. |
| Logs / notifications | Private archives, outbox, no emails sent externally | Keep logs/backups out of public hosting. Outbox sent with log mail is not delivery proof. |

Past secret-exposure documentation is historical evidence. Revocation of any previously exposed external secret is unverified; no API keys, signing secrets, APP_KEYs, credentials, cookies, database dumps or signed access links are published in the evidence pack.

## Required security repair tests

Add high-value regressions after repair approval: anonymous existing-email cannot read existing profile data; unverified registration cannot bind another identity; stale reject/approve preserves terminal state; source secret scanning catches default-value literals without printing them. Re-run all permission, webhook, download and concurrency tests after those changes.

[Credential proof](evidence/credential-exposure.json) · [Privacy proof](evidence/privacy-reproduction.json) · [HTTP protections](evidence/http-security.json) · [Composer audit](evidence/composer-audit.json) · [npm audit](evidence/npm-audit.json)
