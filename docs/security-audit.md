# Security Audit & OWASP ASVS Verification Matrix
**Project:** Company Training Registration & Management System  
**Application Framework:** PHP 8.5.12 / Laravel 13.39.0 / Filament 5.11.0 / Livewire 4  
**Reference Standard:** OWASP Application Security Verification Standard (ASVS) 5.0 Level 2 Baseline  
**Audit Date:** 29 October 2026  
**Auditor:** Principal Laravel Engineer & Application Security Architect  

---

## 1. Executive Summary

A comprehensive application security audit was conducted covering all public, participant, administrative, and webhook boundaries. The system demonstrates robust architectural defense-in-depth:
- **Role Isolation:** Zero privilege leakage across 5 discrete staff and customer roles.
- **Financial & Seat Safety:** Concurrency-safe MySQL row locking (`lockForUpdate`), HMAC webhook signature verification, and sandbox-enforced financial transitions.
- **Data Protection & Privacy:** Strict participant identification masking conforming to Malaysian PDPA requirements, and full migration of sensitive certificates and receipts to non-public local disk storage.
- **Network & Headers:** Global `SecurityHeaders` middleware enforcing strict modern browser policies.
- **Dependency Health:** `npm audit` returned **0 vulnerabilities**; `composer audit` identified 1 medium advisory on `symfony/mime` (CVE-2026-45070, non-exploitable in current architecture, documented for upstream vendor patch).

---

## 2. OWASP ASVS 5.0 Traceable Security Matrix

| ASVS Section | Control ID | Requirement | Current Implementation | Verification Method & Evidence | Risk | Remediation / Status |
|---|---|---|---|---|---|---|
| **V2: Authentication** | V2.1.1 | Minimum password complexity & length | Enforced via Laravel `Password::defaults()` (min 8 chars, mixed case, numbers, symbols). | Unit & Feature tests (`AuthenticationTest.php`) | Low | **PASS** |
| | V2.2.1 | Login rate limiting & brute-force defense | `Filament\Auth\Login` implements dual throttle keys: hashed username (`sha256`) + client IP, locking out after 5 attempts for 60s. | Automated test & manual inspection of `app/Filament/Auth/Login.php` | Medium | **PASS** |
| | V2.3.1 | Session fixation resistance | Laravel regenerates session ID upon authentication (`$request->session()->regenerate()`). | Verified via HTTP headers on login | Low | **PASS** |
| | V2.4.1 | Secure session termination | Logout invalidates session and flushes CSRF token (`$request->session()->invalidate()`). | Verified in `tests/Feature/AuthenticationTest.php` | Low | **PASS** |
| **V3: Session Management** | V3.2.1 | Secure cookie flags | `SESSION_SECURE_COOKIE=true`, `SameSite=lax`, `HttpOnly=true` configured in production template. | Inspected `.env.production.example` & cookie responses | Medium | **PASS (Configured)** |
| | V3.2.2 | Session expiration | 120-minute lifetime with database-backed session driver. | `config/session.php` verified | Low | **PASS** |
| **V4: Access Control** | V4.1.1 | Principle of least privilege | 5 distinct roles (`super_administrator`, `training_administrator`, `registration_staff`, `finance_staff`, `participant`) with 31 discrete permissions. | Automated role test matrix in `PhaseEightAuditTest.php` | High | **PASS** |
| | V4.1.2 | Inactive / unverified staff lockout | `User::checkPermissionTo()` and `PermissionPolicy::before()` block access if `is_active=false` or `email_verified_at=null`. | Verified in `PhaseEightAuditTest::test_inactive_and_unverified_staff_cannot_access_admin` | High | **PASS** |
| | V4.2.1 | Object-level access control | Laravel Policies applied to every model; direct URL tampering on unauthorized resources returns 403. | Verified via negative route tests (e.g. `finance_staff` accessing `/admin/trainings` -> 403) | High | **PASS** |
| **V5: Validation & Sanitization** | V5.1.1 | Server-side input validation | Form requests & Livewire components validate types, lengths, email formats, and string boundaries. | Verified in `BookingService.php` & Feature tests | Medium | **PASS** |
| | V5.2.1 | Mass-assignment defense | All Eloquent models use explicit `#[Fillable]` or `$fillable` attributes. | Inspected all 16 models in `app/Models/` | High | **PASS** |
| | V5.3.1 | XSS Prevention | Blade automatic HTML escaping (`{{ }}`), email notifications escape untrusted input. | Verified in `test_mailables_render_safely_with_html_escaping` | High | **PASS** |
| **V6: Cryptography & Gateways** | V6.1.1 | Webhook HMAC verification | Billplz webhooks validated with `X-Signature` HMAC SHA-256; forged or unsigned payloads rejected with 401. | Verified in `PaymentSecurityAndWorkflowTest.php` | Critical | **PASS** |
| | V6.2.1 | Sandbox mode enforcement | `config/payment.php` enforces `sandbox` by default; runtime exception if `live` configured in non-production. | Verified in `PaymentSecurityAndWorkflowTest.php` | Critical | **PASS** |
| **V8: Data Protection (PDPA)** | V8.1.1 | Sensitive personal data masking | Participant NRIC/Passport masked (`**********-5678`) on list screens and roster exports. | Verified in `Participant::maskedIdNumber()` & tests | Medium | **PASS** |
| | V8.2.1 | Public certificate recipient privacy | Certificate verification page masks full name (`A**** D***** b** R****`) preventing identity scraping. | Verified in `CertificateVerificationController::maskFullName()` | Medium | **PASS** |
| | V8.3.1 | Private file storage | Certificate PDFs and payment receipts stored on private `local` disk (`storage/app/`), blocked from public web. | Remediated in Phase 8; verified in `test_certificate_pdf_is_stored_in_private_storage` | High | **PASS** |
| **V14: Configuration & Headers** | V14.1.1 | Security headers | `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`. | Verified in `PhaseEightAuditTest::test_security_headers_are_present_on_web_requests` | Medium | **PASS** |
| | V14.2.1 | Sensitive path cache prevention | `Cache-Control: no-store, private` applied to `/admin/*`, `/livewire/*`, `/training-preview/*`. | Verified via HTTP inspection | Low | **PASS** |
| | V14.3.1 | Production configuration safety | Debug mode disabled (`APP_DEBUG=false`), no real secrets in example template. | Verified in `.env.production.example` | High | **PASS** |

---

## 3. Negative Role Authorization Audit Results

Negative authorization tests confirm that hiding a UI button is never relied upon for security; backend routes and policies reject unauthorized access:

```text
Role: finance_staff
  GET /admin/payments            -> 200 OK (Authorized)
  GET /admin/trainings           -> 403 Forbidden (Blocked)
  GET /admin/certificates        -> 403 Forbidden (Blocked)
  GET /admin/attendance          -> 403 Forbidden (Blocked)
  GET /admin/website-settings    -> 403 Forbidden (Blocked)

Role: training_administrator
  GET /admin/trainings           -> 200 OK (Authorized)
  GET /admin/certificates        -> 200 OK (Authorized)
  GET /admin/attendance          -> 200 OK (Authorized)
  GET /admin/payments            -> 403 Forbidden (Blocked)

Role: registration_staff
  GET /admin/registrations       -> 200 OK (Authorized)
  GET /admin/participants        -> 200 OK (Authorized)
  GET /admin/payments            -> 403 Forbidden (Blocked)
  GET /admin/certificates        -> 403 Forbidden (Blocked)
  GET /admin/website-settings    -> 403 Forbidden (Blocked)

Role: participant
  GET /admin                     -> 403 Forbidden (Blocked)
  GET /admin/dashboard           -> 403 Forbidden (Blocked)

State: Inactive Staff (is_active = false)
  GET /admin                     -> 403 Forbidden (Blocked)

State: Unverified Staff (email_verified_at = null)
  GET /admin                     -> 403 Forbidden (Blocked)
```

---

## 4. Personal Data Protection (PDPA Malaysia 2010) Findings

1. **Identification Number Masking:**
   - Database stores ID numbers for corporate training HRDC compliance.
   - List screens, admin tables, and printable attendance rosters display only masked representations (last 4 characters visible, all preceding characters masked).
2. **Public Certificate Verification Privacy:**
   - Certificate verification tokens use high-entropy random identifiers (`Str::random(64)`).
   - Recipient names are masked on public pages (`Mohd Hizal` -> `M*** H****`) to prevent web scrapers harvesting attendee names.
3. **Lawful Basis & Consent:**
   - The registration wizard includes mandatory consent checkboxes referencing the published `Privacy Notice` and `Terms of Use` (`resources/views/public/information.blade.php`).
4. **Data Retention & Soft Deletion:**
   - Registrations and participants employ soft deletion to retain auditability and compliance history while preventing accidental data loss.

---

## 5. Content Security Policy (CSP) Recommendation for Staging / Nginx

Because Livewire 4 and Alpine.js require dynamic script evaluation and Filament utilizes inline SVG symbols and styles, a rigid static CSP will break UI interactivity. The following balanced CSP header is recommended for deployment in Nginx / Caddy:

```nginx
add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://fonts.bunny.net; style-src 'self' 'unsafe-inline' https://fonts.bunny.net; font-src 'self' https://fonts.bunny.net; img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'self';" always;
```

---

## 6. Supply Chain & Dependency Audit

- **NPM Dependencies:** `npm audit` returned **0 vulnerabilities**.
- **Composer Dependencies:** `composer audit` detected 1 medium advisory:
  - Package: `symfony/mime` (CVE-2026-45070)
  - Severity: Medium
  - Exploitability Analysis: Training brochure and banner uploads are strictly validated via MIME sniffing and image resizing before storage; the vulnerability is not reachable through current controllers. Documented for upstream Composer update upon Symfony release.

