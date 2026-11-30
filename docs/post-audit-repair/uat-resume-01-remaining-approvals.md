# UAT-RESUME-01: Remaining Approvals & Promotion Readiness Review

**Current Phase Completed:** UAT-RESUME-01 (Isolated Bubblewrap Assessment UAT)  
**Overall System Status:** **DEVELOPMENT COMPLETE IN ISOLATION / PRODUCTION ACTIVATION AWAITING APPROVAL**  
**Approval Gates Remaining:** 5 Formal Decision Gates  

---

## 1. Executive Status by Audit Finding

| Issue ID | Description | Current Isolated Status | Production / Host Activation Status | Remaining Gate / Approval Required |
|---|---|---|---|---|
| **AUD-005** | Assessment Management Subsystem | **VERIFIED IN ISOLATED UAT** (All 8 journeys, concurrency, full regression pass) | **INACTIVE** (Not merged into host source or recovered DB) | **Approval F1-Host:** Formal business sign-off on 75% passing score, 2-person review cost, and promotion authorization |
| **AUD-007** | Certificate Reissue & Versioning | **PROTOTYPED IN ISOLATION** (Inactive in normal app) | **INACTIVE** (Schema versioning disabled) | **Approval F2/F3:** Schema migration approval for `certificate_versions` and reissue business rules |
| **AUD-010** | Historical Held Reservations | **ANALYSED** (10 historical orphaned holds identified) | **INACTIVE** (No records altered or deleted) | **Approval D:** Business decision on historical reservation reconciliation vs retention |
| **AUD-011** | Stripe Payment Integration | **TESTED IN ISOLATION** (Webhook signature & payload verified) | **TEST-MODE ONLY** (Live payments disabled) | **Approval E1:** Business authorization to connect production Stripe account and live webhook keys |
| **AUD-012** | External Email Delivery | **LOCAL ARRAY/LOG ONLY** | **INACTIVE** (External SMTP/API disabled) | **Approval E2:** Business authorization to configure production mail provider (Postmark/Resend/SES) |

---

## 2. Explicit Approval Packages Required Before Next Steps

### Gate 1: Formal Company Assessment Policy Approval (Approval F1-Host)
- **Scope:** Authorizes promoting the tested assessment codebase from `.runtime/f1-uat-app/` into `/home/hizal/trainingWeb/`.
- **Decisions Required from Company Stakeholders:**
  1. Confirm default per-programme passing threshold (e.g. 70.00% vs 75.00%).
  2. Confirm operational acceptance of two-person administrative review (no self-approval) versus potential staff overhead.
  3. Confirm that numeric scores must remain confidential and omitted from public verification QR pages.
  4. Authorize running migration `2026_11_13_000001_add_assessment_workflow_to_training_completions.php` on recovered database `company_training`.

### Gate 2: Certificate Versioning & Reissue Schema Approval (Approval F2 / AUD-007)
- **Scope:** Authorizes schema changes for certificate version tracking.
- **Current State:** Reissue and replacement remain disabled. Initial issuance only is operational.
- **Decision Required:** Formal approval of `certificate_versions` audit table before applying schema migrations to recovered database.

### Gate 3: Production Infrastructure & Integration Approvals (Approvals E1, E2, E3)
- **Stripe Live Activation (E1):** Requires real banking details and webhook secret registration.
- **Production Mail Delivery (E2):** Requires verified sending domain (SPF/DKIM/DMARC) and transactional API keys.
- **Persistent Laravel Scheduler (E3):** Requires systemd or cron configuration on production host.

---

## 3. Safe Promotion Plan (If Authorized)

When and only when **Approval F1-Host** is explicitly granted by the system owner:
1. Create a fresh verified backup of `company_training` and `company_training_staging` using `./bin/recovery-db backup`.
2. Cherry-pick / copy the validated assessment files from `.runtime/f1-uat-app/` into `/home/hizal/trainingWeb/`:
   - `app/Services/AssessmentService.php`
   - `app/Services/CertificatePdfService.php`
   - `app/Services/CertificateEligibilityService.php`
   - `app/Filament/Pages/ManageTrainingCompletions.php`
   - `resources/views/filament/pages/assessment-management.blade.php`
   - `resources/views/filament/pages/manage-completions.blade.php`
   - `database/migrations/2026_11_13_000001_add_assessment_workflow_to_training_completions.php`
3. Execute `php artisan migrate --force` on the host MySQL instance.
4. Execute `npm run build` to compile frontend assets.
5. Execute `vendor/bin/phpunit` on the host to verify full regression.
