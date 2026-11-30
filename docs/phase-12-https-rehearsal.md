> **Phase 13 correction — 2 November 2026:** This is historical Phase 12 evidence, not current security or launch approval. Credential exposure, proxy trust, shared storage and recovery-script defects were found and remediated or blocked. Current Stripe credentials are contained; independent corrected PITR and company authorization remain pending. Use the [Phase 13 final assessment](phase-13-final-report.md). Public launch remains **NO-GO**.

# Phase 12 — Local HTTPS Reverse Proxy & Session Rehearsal
## Company Training Registration & Management System
**Execution Date:** 2026-10-31  
**Architecture:** Python TLS Reverse Proxy (`https://127.0.0.1:8443`) terminating SSL and proxying to Staging (`http://127.0.0.1:8080`)  
**Security Standard:** Transport Layer Security (TLS 1.3 / TLS 1.2), Secure Cookies, Strict Security Headers  
**Status:** **REHEARSAL PASSED WITH LOCAL DIFFERENCES DOCUMENTED**  

---

## 1. Rehearsal Architecture & Setup

To validate production HTTPS readiness without deploying to a public server or purchasing domains, a local production-grade reverse proxy was established:

1. **Cryptographic Certificate Generation:**
   ```bash
   openssl req -x509 -newkey rsa:2048 -keyout .runtime/https-rehearsal/server.key \
       -out .runtime/https-rehearsal/server.crt -days 365 -nodes -subj "/CN=127.0.0.1"
   ```
2. **Reverse Proxy Daemon:**
   Authored [`bin/https-reverse-proxy.py`](file:///home/hizal/Applications/trainingWeb/bin/https-reverse-proxy.py):
   - Listens on `127.0.0.1:8443` over TLS.
   - Forwards traffic to `http://127.0.0.1:8080` (Staging).
   - Injects proxy headers:
     - `X-Forwarded-Proto: https`
     - `X-Forwarded-Host: 127.0.0.1:8443`
     - `X-Forwarded-Port: 8443`
     - `X-Forwarded-For: 127.0.0.1`
3. **Application Trusted Proxies Configuration:**
   Updated `bootstrap/app.php` to include:
   ```php
   $middleware->trustProxies(at: '*');
   ```
   This ensures Laravel recognizes `X-Forwarded-Proto` and treats the request as fully secure (`$request->isSecure() === true`).

---

## 2. Verification Test Results

### 2.1 TLS Handshake & Health Probe
```bash
curl -k -i https://127.0.0.1:8443/up
```
- **Response:** `HTTP/1.1 200 OK`
- **Latency:** 16 ms
- **Result:** **PASS**

### 2.2 HTTPS URL Generation & Mixed Content Audit
Audited HTML output from `https://127.0.0.1:8443/`:
- Asset stylesheets: `https://127.0.0.1:8443/build/assets/app-...css`
- JavaScript bundles: `https://127.0.0.1:8443/build/assets/app-...js`
- Favicon & fonts: `https://127.0.0.1:8443/fonts/source-sans-3.woff2`
- Internal links: `https://127.0.0.1:8443/trainings`, `https://127.0.0.1:8443/admin/login`
- **Finding:** 100% of generated URLs use the `https://` scheme. Zero mixed-content warnings.
- **Result:** **PASS**

### 2.3 Secure Cookie Policies
Audited response headers from `https://127.0.0.1:8443/`:
```text
Set-Cookie: company_training_staging_session=...; expires=...; Max-Age=7200; path=/; secure; httponly; samesite=lax
Set-Cookie: XSRF-TOKEN=...; expires=...; Max-Age=7200; path=/; secure; samesite=lax
```
- `secure`: Flag present (browser only sends cookie over encrypted TLS).
- `httponly`: Flag present on session cookie (blocks client-side XSS cookie theft).
- `samesite=lax`: Enforced (mitigates CSRF vulnerabilities).
- **Result:** **PASS**

### 2.4 Browser Session & Filament Authentication
Executed via automated Chromium browser test with `ignore_https_errors=True`:
1. Navigated to `https://127.0.0.1:8443/admin/login`.
2. Authenticated as `staging.superadmin@example.test`.
3. Livewire submitted credentials to `https://127.0.0.1:8443/livewire-23fc240c/update` (HTTP 200).
4. Redirected to `https://127.0.0.1:8443/admin`.
5. Navigated across admin sections:
   - `/admin/payments` (HTTP 200)
   - `/admin/trainings` (HTTP 200)
6. Session remained authenticated across all transitions.
- Screenshot captured: [`.runtime/phase-12/screenshots/https_rehearsal_admin_dashboard.png`](file:///home/hizal/Applications/trainingWeb/.runtime/phase-12/screenshots/https_rehearsal_admin_dashboard.png)
- Screenshot captured: [`.runtime/phase-12/screenshots/https_rehearsal_admin_payments.png`](file:///home/hizal/Applications/trainingWeb/.runtime/phase-12/screenshots/https_rehearsal_admin_payments.png)
- **Result:** **PASS**

### 2.5 Security Headers Verification
Audited via `curl -k -I https://127.0.0.1:8443/`:
- `X-Content-Type-Options: nosniff` (MIME sniffing disabled).
- `X-Frame-Options: SAMEORIGIN` (Clickjacking protection enabled).
- `Referrer-Policy: strict-origin-when-cross-origin` (Privacy protection enforced).
- `Permissions-Policy: camera=(), microphone=(), geolocation=()` (Restricted hardware APIs).
- **Result:** **PASS**

### 2.6 Secret & Configuration Protection
- `GET https://127.0.0.1:8443/.env` → **HTTP 404 Not Found**
- `GET https://127.0.0.1:8443/.git` → **HTTP 404 Not Found**
- `GET https://127.0.0.1:8443/.runtime` → **HTTP 404 Not Found**
- **Result:** **PASS**

---

## 3. Production Differences & Disclosure

While the local rehearsal demonstrated that Laravel, Livewire, Filament, and secure cookies operate correctly over TLS, the following differences distinguish this rehearsal from public production:

| Aspect | Local Rehearsal | Production Cloud Target |
|---|---|---|
| **TLS Certificate** | Self-signed development certificate (`/CN=127.0.0.1`) | Trusted Certificate Authority (Let's Encrypt / DigiCert) |
| **Port** | Loopback port `8443` | Standard HTTPS port `443` |
| **HSTS Header** | Not enforced on loopback to prevent local browser lockouts | `Strict-Transport-Security: max-age=31536000; includeSubDomains` |
| **HTTP to HTTPS Redirect** | Handled manually on proxy | Nginx / Caddy automatic 301 Permanent Redirect on port 80 |
| **Certificate Renewal** | Manual openssl command | Automated cron / Certbot daemon renewal every 60 days |

---

## 4. Rehearsal Verdict

**HTTPS REHEARSAL: PASS (Local Differences Documented)**
The application generates correct HTTPS URLs, maintains secure cookies, handles Livewire and Filament requests over TLS, and enforces security headers without defects.

