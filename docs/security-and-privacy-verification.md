# Security, Privacy & Phase 13 Environment Verification Report

**Audit Date:** 2026-11-30  
**Scope:** Multi-tenant isolation, authentication & authorization boundaries, rate limiting, Stripe webhook security, HTTPS/trusted proxy verification, secret containment, dependency security audit, and backup/DR permissions.

---

## 1. Application Security Verification Summary

| Check ID | Control Tested | Observed Evidence | Status |
|---|---|---|---|
| `COM-14` | Cross-company isolation | Company B attempting Company A URLs received: payment=`404`, invoice=`404`, receipt=`404`, employee=`403`, approval decision=`404` | `PASS` |
| `IND-21` | Cross-individual isolation | Individual B attempting Individual A booking/receipt/payment URLs received HTTP `302` and zero data disclosure | `PASS` |
| `SEC-CO-ADM` | Company-to-Admin isolation | Authenticated Company Portal user accessing `/admin` redirected with HTTP `302` | `PASS` |
| `SEC-RBAC` | Staff role separation | 3 staff roles verified across Filament routes & gates (`failures=[]`); `RegistrationStaff` denied `refunds.manage` (`WDR-14`) | `PASS` |
| `SEC-THROTTLE` | Distinct per-route rate limiting | After `DEF-03` fix, all 10 throttled routes in `routes/web.php` use unique 3rd-argument prefixes, preventing cross-route IP throttle collisions | `PASS` |
| `PAY-18` / `PAY-25` | Webhook signature & live-mode guards | Invalid HMAC signatures returned HTTP `400`; `livemode=true` payloads returned HTTP `400`; all test payments tagged `environment='test'` | `PASS` |
| `SEC-HTTPS` | Reverse proxy HTTPS, assets & cookies | HTTPS proxy `https://127.0.0.1:8491` returned HTTP `200`, `asset_http_leaks=0`, Filament HTTPS login succeeded, `cookies=2`; `TrustProxies` trusted configuration verified | `PASS` |
| `SEC-DEPS` | Dependency vulnerability scan | `npm audit`: `0` vulnerabilities. **`composer audit`: FAILED (exit `1`) — 8 advisories across 6 packages** (details below) | `FAILED` |
| `SEC-STG-SYNC` | Staging schema parity & Phase 13 rotations | `company_training_staging` is 7 migrations behind dev; Staging (`8080`) & Local HTTPS (`8443`) offline; Phase 13 staging `APP_KEY` and local DB password rotations await owner maintenance authorization | `BLOCKED` |

---

## 2. Privacy & Private Document Storage

- **Public Certificate Verification Privacy:** Confirmed `CERT-2026-000003` public verification masks participant PII (e.g., `A**** F***** I*********`) and never exposes email, IC/passport, or internal IDs.
- **Private PDF Storage:** Generated receipts (`storage/app/audit_testing/private/receipts/RCP-*.pdf`) are stored outside `public/` with mode `0600` (`-rw-------`), served only through authorized controller endpoints (`ReceiptController`, `CompanyPaymentController`).
- **Sensitive Runtime & Config Permissions:** Verified `.runtime` (`0700`), `.env` (`0600`), `.env.staging` (`0600`), and Phase 12 SQL backups (`0600`).

---

## 3. Phase 13 Secret Containment Finding & Remediation (`DEF-01`, P0)

During audit inspection of runtime directories, residual copies of the previously flagged Phase 13 test secret key were detected in two scratch validation files under `.runtime/` (`.runtime/main-stripe-validation-app/.env` and `.runtime/stripe-test-app/.env`).

- **Remediation Executed (`DEF-01`):** Cleared `STRIPE_SECRET` from both residual `.runtime/*/.env` files, locked directory/file permissions (`0700` / `0600`), and re-scanned every `.env*` file across the repository and `.runtime/` confirming **0 remaining matches**.
- **Remaining Owner Action (`BLK-01`, `BLK-03`):** Upstream revocation of the legacy compromised Stripe test key/CLI session in the Stripe Dashboard, generation of a fresh test key pair + webhook secret, and authorized maintenance-window rotation of staging `APP_KEY` and local database credentials cannot be performed autonomously by the audit agent.

---

## 4. Composer Dependency Security Advisories (`BLK-02`, P0)

`composer audit` exited with code `1` reporting **8 advisories across 6 packages** (logged at `.runtime/business-workflow-audit/baseline-composer-audit.log`):

| Package | CVE / Advisory ID | Summary |
|---|---|---|
| `laravel/framework` | `CVE-2026-128083` (`PKSA-yxbx-3c9s-cjt9`, low) | Task Output Injection — Concurrency Process (`<13.40.0`) |
| `league/csv` | `PKSA-kwst-yd6p-pksp` | `CharsetConverter` DoS via unbounded buffering of invalid multibyte sequences |
| `symfony/html-sanitizer` | `CVE-2026-133756` (`PKSA-8dv1-1nwm-344v`) | `HtmlSanitizer` meta-refresh URL check incomplete fix |
| `symfony/http-kernel` | `CVE-2026-133743` (`PKSA-k1tg-4k6j-w4xf`) | Inline fragments untrusted forwarded header asset URL issue |
| `symfony/mailer` | `CVE-2026-133751` (`PKSA-vqxj-j8fm-1q3k`) | `require_tls` MitM bypass |
| `symfony/mailer` | `CVE-2026-133755` (`PKSA-9r8k-3vgs-8f3v`) | Trusts MitM-injected replies right after `STARTTLS` |
| `symfony/routing` | `CVE-2026-133746` (`PKSA-pbtx-4qgh-mmkh`) | `UrlGenerator` cross-host URL generation incomplete fix |
| `symfony/routing` | `CVE-2026-133754` (`PKSA-2vy6-qchn-f13r`) | `UrlGenerator` host placeholder cross-host redirect |

Per project governance, application dependencies were **not** modified without approval. Approve a targeted `composer update` patch cycle and re-run PHPUnit before staging/production promotion.

---

## 5. Backup & Disaster Recovery Verification

- **SHA-256 Backup Manifests:** `sha256sum -c .runtime/backups/phase-11/checksums.sha256` and `.runtime/backups/phase-12/checksums.sha256` both returned `OK`.
- **MySQL Binlog Archive Verification:** All **15/15** closed binlog segments under `.runtime/backups/binlog-archive/9c0de974-d289-11f1-8ef0-2e0eff2975bf/manifest.json` matched SHA-256 and exact byte counts (`failures=0`).
- **Scratch Restore Rehearsal:** Restored `.runtime/backups/phase-12/company_training_staging_phase12_pre_verification.sql` into disposable `company_training_scratch_dr_testing` in **1,006 ms** (`588` SQL statements, `46` tables restored cleanly), then dropped the scratch DB.
- **Open DR Limitation (`BLK-08`):** Backups and binlog archives remain local-only and unencrypted (`local_only: true, offsite: false, encrypted: false`). Production requires encrypted offsite backup shipping and a full-stack RTO/RPO drill.
