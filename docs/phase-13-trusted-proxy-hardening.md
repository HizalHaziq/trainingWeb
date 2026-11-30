# Phase 13 — Trusted proxy hardening

Reviewed 2 November 2026. **Local configuration and regression: PASS. Production topology: BLOCKED / PENDING.**

Before: `bootstrap/app.php` globally trusted `*`, allowing any direct client to influence client IP, scheme, forwarded host and port. This could undermine IP-based rate limiting and generated URLs.

After: `TrustApprovedProxies` replaces the framework middleware. `config/security.php` reads a comma-separated `TRUSTED_PROXIES` list. The default is empty. Explicit IPv4/IPv6 addresses and restricted CIDRs are allowed; wildcards, `REMOTE_ADDR`, zero-prefix networks and invalid prefixes fail closed. The implementation avoids framework provider-host fallback to wildcard trust.

Only `X-Forwarded-For` and `X-Forwarded-Proto` are trusted from approved peers. Forwarded host, port and prefix do not determine application URLs. The immediate proxy must preserve the approved external Host header.

| Environment | Current trust | Behavior |
| --- | --- | --- |
| Development | Empty | Direct spoofed forwarded headers ignored |
| Local staging / HTTPS rehearsal | `127.0.0.1` | Trusts the specifically configured loopback proxy |
| Production | Empty unless explicitly configured | Trusts no proxy by default; launch blocked until approved edge configuration is known |

A process that can originate traffic from the trusted loopback address is within that local trust boundary. Both local application servers bind loopback. This configuration is not a public ingress design.

The local Python TLS proxy strips incoming forwarding headers, sets its own client IP/protocol, sends the fixed external Host `127.0.0.1:8443`, avoids duplicate response length headers, and returns a generic upstream failure. It remains a rehearsal tool, not a production server. Filament's favicon URL is evaluated after proxy middleware so HTTPS login does not load an HTTP favicon.

## Evidence

`TrustedProxySecurityTest` covers untrusted header spoofing, approved CIDR traffic, forwarded host/port rejection, provider-style hostname fallback, direct-client rate limiting despite rotating forwarded IPs, and five unsafe configurations. An HTTP-rendering regression covers the Filament favicon.

The final browser suite checks development, staging and self-signed HTTPS at 390/1440 pixels, including login and continued staff navigation. HTTPS checks cover secure/HttpOnly/SameSite=Lax staging sessions, HTTPS asset URLs, and private certificate access. Temporary proxy restart on 31 October was limited to the proxy and followed by 200 health checks on all three ports. On 2 November the existing database container and local services were started after confirming a clean prior shutdown; persistent volumes were retained.

## Production gate

Choose the provider and record actual proxy addresses/networks, sanitized headers, origin reachability, allowed Host names, secure cookies, TLS redirect/HSTS policy and rate-limiter behavior. Restrict the origin to approved ingress. For dynamic providers, validate their maintained address/service-identity mechanism and origin restrictions before adapting this policy; do not reintroduce wildcard trust merely to make HTTPS work. Default no-trust is safe but may yield HTTP links behind an unconfigured TLS proxy, so deployment is explicitly blocked until this is resolved.

Reference: [Laravel 13 trusted proxies and hosts](https://laravel.com/docs/13.x/requests#configuring-trusted-proxies). Native Host allowlisting at the production web server remains a launch requirement; this patch specifically removes forwarded-host trust.
