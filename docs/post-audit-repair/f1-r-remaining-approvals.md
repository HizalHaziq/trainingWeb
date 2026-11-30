# F1-R Remaining Company Approvals & Staging Promotion Prerequisites

## Executive Summary

Stage F1-R successfully repaired all targeted PDF storage resilience, POSIX race safety, notification ordering, and assessment migration defects **exclusively inside the disposable Bubblewrap UAT environment**.

Stage F1-R does **NOT** constitute operational ratification, company policy sign-off, database migration approval on recovered databases, certificate versioning authorization, or deployment clearance.

This document enumerates the five mandatory formal approval gates that remain strictly outside engineering authority and must be decided by company stakeholders before promoting changes into a named staging environment.

---

## The Five Mandatory Remaining Approval Boundaries

```mermaid
flowchart TD
    G1["Gate 1: Assessment Business Policy (F1.01 - F1.10)"]
    G2["Gate 2: Certificate Versioning Architecture (F2 / F3)"]
    G3["Gate 3: Recovered Database Migration (AUD-010 / AUD-014)"]
    G4["Gate 4: External Services Activation (Stripe / Live Mail)"]
    G5["Gate 5: Non-Production Promotion Clearance (Staging)"]
    
    G1 --> P["Formal Company Sign-Off & Promotion"]
    G2 --> P
    G3 --> P
    G4 --> P
    G5 --> P
```

### 1. Gate 1 — Business Assessment Policy Ratification (F1.01 through F1.10)
- **F1.01:** Ratify that course assessment is mandatory for courses with `has_assessment = 1`, and that non-assessed courses (`has_assessment = 0`) never require score entry.
- **F1.02:** Ratify that every course requiring assessment must define an explicit passing threshold between 0.00% and 100.00%, with no implicit 60% or 75% fallback.
- **F1.03:** Ratify that legacy boolean flags (`assessment_passed = 1`) without recorded numeric scores or two-person review are not approved as certified completions.
- **F1.04:** Ratify the single original assessment attempt rule (re-examinations require a separate session registration).
- **F1.05:** Ratify the strict two-person rule (score entrant cannot approve or reject own submission).
- **F1.06:** Ratify that attendance must be finalized and meet minimum course thresholds before score approval is authorized.
- **F1.07:** Ratify that audited score amendments require written justification and re-submission to an independent reviewer.
- **F1.08:** Ratify that public QR verification displays certificate validity and masked attendee name, but excludes numeric percentage scores.
- **F1.09:** Ratify role-based access restrictions (RegistrationStaff and FinanceStaff cannot access assessment scoring actions).
- **F1.10 (Foreign-Key Retention Strategy):** **Crucial open decision:** Company stakeholders must explicitly decide whether deleting an assessment actor user row:
  - Option A: Rejects the user deletion (`restrictOnDelete()` — current UAT test assumption).
  - Option B: Nullifies the actor ID while preserving timestamps (`nullOnDelete()` — verified in rehearsal).
  - Option C: Requires user soft-deletes (`deleted_at`) rather than hard SQL deletion.

### 2. Gate 2 — Certificate Versioning & Reissuance (AUD-007 / F2 / F3)
- In Stage F1-R, reissuing a certificate remains **completely blocked**:
  `BookingException("Certificate versioning requires an approved schema change. The existing certificate has been preserved.")`.
- Any requirement to support reissuing certificates (e.g. participant name correction or updated employer sponsorship) requires a separate formal schema design (e.g. `certificate_versions` table or `version` tracking) and explicit company approval.

### 3. Gate 3 — Recovered Database Migration (AUD-010 / AUD-014)
- Host recovered databases `company_training` and `company_training_staging` on port 33060 were preserved with zero modifications.
- Applying migration `2026_11_13_001741` to `company_training` requires a separate, scheduled maintenance window, full pre-migration cold backups, and dry-run rehearsal against staging.

### 4. Gate 4 — External Services Activation (AUD-011 / AUD-012)
- Stripe live keys and webhooks remain unconfigured and disabled; simulated payment mode remains active.
- Real SMTP email delivery remains disabled (`MAIL_MAILER=array`); notifications write strictly to `notification_outboxes`.
- Activating external Stripe or live email requires formal management sign-off and separate credential provisioning.

### 5. Gate 5 — Named Staging Promotion Clearance
Promoting the verified code from `.runtime/f1-uat-app/` into the normal repository (`/home/hizal/trainingWeb`) or any persistent staging environment requires:
- Approval of this F1-R remediation package.
- Resolution of the F1.10 foreign key policy decision.
- Execution of the pre-promotion rehearsal checklist.

---

## Technical Staging Promotion Prerequisites

Before executing any staging deployment:
1. **Repository Diff Review:** Review git diffs of `CertificatePdfService.php`, `CertificateEligibilityService.php`, `NotificationService.php`, and migration `2026_11_13_001741`.
2. **Migration Pre-Flight:** Confirm that target staging database has pre-migration backup snapshot captured.
3. **Storage Perms:** Ensure `storage/app/private/certificates/` and `certificates/.tmp/` have permissions `0775` and reside on the same filesystem mount to preserve POSIX hard-link guarantees.
4. **Environment Variables:** Verify that staging environment defines `FILESYSTEM_DISK=local` and does not enable live Stripe or external email without approval.
