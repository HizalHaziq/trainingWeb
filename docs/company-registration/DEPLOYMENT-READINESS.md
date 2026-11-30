# MIROS Training Portal — Company Registration & Selection Deployment Readiness

**Document Date:** 23 November 2026  
**System:** MIROS Training Portal (`/home/hizal/trainingWeb`)  
**Release Candidate Verdict:** **READY FOR CONTROLLED MIGRATION & PRODUCTION DEPLOYMENT**

---

## 1. Pre-Deployment Checklist

| Readiness Item | Status | Verification Evidence |
|---|---|---|
| Protected databases (`company_training`, `company_training_staging`) untouched | **VERIFIED** | `92 / 92` table checksums identical to pre-change baseline (`.runtime/production-readiness/pre-change-db-fingerprint.txt`) |
| Pre-task source archive checkpoint created | **VERIFIED** | `.runtime/company-registration/backup/pre-company-workflow.tar` (`SHA-256: 154d867de9ae0820a0f05a688eb2e61ba917a36314aaa669d3990be8e0ee8118`) |
| Schema-aware backward compatibility (`Company::supportsExtendedVerificationSchema()`) | **VERIFIED** | Main local workstation server on `http://127.0.0.1:8000` operates cleanly against the unmigrated 8-column `company_training` database while migrated databases enable full verification & duplicate tracking |
| Additive migration rehearsed (`up` -> `down` -> `up`) on restored backup copy | **VERIFIED** | Rehearsed on `rc_company_migration_rehearsal` (`5/5` historical companies and `24/24` registrations preserved; rollback and re-migration clean) |
| Automated feature & regression test suite passing | **VERIFIED** | `537 / 537` PHPUnit tests passing (`3,069` assertions, including `20 / 20` new `CompanyRegistrationAndSelectionTest` tests with `206` assertions) |
| Frontend assets compiled (`npm run build`) | **VERIFIED** | `public/build/manifest.json` and hashed CSS/JS bundles built with Vite 8.3.5 |
| Code style & formatting (`pint`) | **VERIFIED** | `./bin/php vendor/bin/pint --dirty --format agent` passed with 0 issues |

---

## 2. Step-by-Step Production Promotion Runbook

When the MIROS system owner / database administrator approves promoting the database migration to the target environment:

1. **Create a Pre-Migration Database Backup:**
   ```bash
   ./deploy/scripts/backup-mysql.sh
   ```
2. **Pull / Deploy Application Code & Built Assets:**
   Ensure the updated PHP files, Blade views, migration `database/migrations/2026_11_23_120000_extend_companies_for_verification_and_duplicate_control.php`, and `public/build/` assets are deployed.
3. **Preview the Migration SQL:**
   ```bash
   ./bin/php artisan migrate --pretend
   ```
4. **Apply the Migration:**
   ```bash
   ./bin/php artisan migrate --force
   ```
5. **Clear & Rebuild Caches:**
   ```bash
   ./bin/php artisan optimize:clear
   ./bin/php artisan optimize
   ```
6. **Post-Migration Verification Check:**
   - Open `/admin/companies` as a MIROS administrator and confirm all historical organizations show **Verified** status (`Historical` source) and `Clear` duplicate status.
   - Open a public training registration page, select **Company sponsored**, and confirm searching for an existing verified company returns matches and allows selection.

---

## 3. Operational Guidelines for MIROS Training Secretariat Staff

1. **Reviewing New Company Submissions (`/admin/companies`):**
   - Filter by **Verification status: Pending verification** or **Potential duplicates**.
   - Check the submitted SSM registration number, contact person, billing email, and phone number.
   - Click **Verify** once the organization is confirmed. Once verified, the organization automatically becomes searchable in the public registration directory for future annual training cohorts.
2. **Handling Duplicate Submissions:**
   - If a registrant submitted a duplicate of an existing verified organization (flagged as **Possible duplicate**), click **Resolve duplicate** and choose the target verified organization.
   - All linked registrations and participants are automatically re-associated with the verified organization inside a database transaction, and the duplicate proposal is marked **Inactive**.
3. **Requesting Corrections or Rejecting Invalid Organizations:**
   - Use **Request correction** to record correction notes while keeping the record under review.
   - Use **Reject** if the organization is invalid; linked registrations and held seats are preserved with an administrative audit note so staff can contact the registrant or reassign the booking deliberately.
