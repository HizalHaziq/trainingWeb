# MIROS Training Portal — Company Registration & Selection System Implementation Report

**Document Date:** 23 November 2026  
**Project:** MIROS Training Portal (`/home/hizal/trainingWeb`)  
**Official Title:** *Development of a Web-Based Training Registration and Management System for the Malaysian Institute of Road Safety Research (MIROS)*  
**Main Portal:** `http://127.0.0.1:8000` · **Admin Panel:** `http://127.0.0.1:8000/admin`  

---

## 1. Executive Summary

We have designed, implemented, rehearsed, and verified a production-grade **Company Selection and New Company Registration Workflow** inside the existing MIROS Training Portal.

When registering for a training session under **Company sponsored** arrangement (Step 3 of the registration wizard), users can now:
1. **Search and select an existing verified organization** from the MIROS directory via a fast, privacy-preserving, rate-limited autocomplete search (`Select an existing company`), or
2. **Submit a new organization** if theirs is not yet listed (`My company is not listed`), which creates the organization with `pending_verification` status, runs multi-tier duplicate detection (canonical SSM number, normalized legal name, core name, branch/subsidiary similarity, corporate email domain, and normalized phone), and holds training seats atomically while MIROS staff review both the organization and the booking.

---

## 2. Files Created & Modified

### 2.1 New Files Created
- `app/Enums/CompanyVerificationStatus.php` — Backed enum (`pending_verification`, `verified`, `needs_correction`, `rejected`, `inactive`) with Filament badge color, human-readable label, and public-selectability helpers.
- `database/migrations/2026_11_23_120000_extend_companies_for_verification_and_duplicate_control.php` — Additive, reversible migration adding verification, normalization, submission-source, and duplicate-tracking columns to `companies` (with historical backfill and collision handling) plus immutable `company_snapshot` JSON on `registrations`.
- `app/Services/CompanyDirectoryService.php` — Malaysian SSM canonicalization (`202101012345 (123456-X)` / `202101012345` / `123456X`), legal and core name normalization, rate-limited verified company search returning only `['id', 'name']`, and strong/possible duplicate detection.
- `app/Services/CompanyVerificationService.php` — Transactional staff workflows for `verify()`, `requestCorrections()`, `reject()` (preserving linked registrations and held seats), `deactivate()`, and `resolveDuplicate()` (re-associating registrations and participants into a verified target company with full audit trail).
- `tests/Feature/CompanyRegistrationAndSelectionTest.php` — 20-test (`206`-assertion) feature test suite covering all functional, duplicate-prevention, concurrency, recurring-annual-training, security/privacy, and Filament governance scenarios.

### 2.2 Existing Files Enhanced
- `app/Models/Company.php` — Added `supportsExtendedVerificationSchema()` runtime schema detection (so unmigrated 8-column databases continue working without `Column not found` errors), normalization saving hooks, verification status helpers (`isVerified()`, `isPendingVerification()`, `needsCorrection()`, `isRejected()`, `isInactive()`), query scopes (`verified()`, `eligibleForSelection()`, `pendingVerification()`, `potentialDuplicates()`), and `toRegistrationSnapshot()`.
- `app/Models/Registration.php` — Added `supportsCompanySnapshotSchema()` runtime detection, `company_snapshot` array cast, and historical snapshot helpers (`companyDisplayName()`, `companySnapshotAttribute()`).
- `app/Services/BookingService.php` — Extended `BookingService::book()` with `resolveSponsoringCompany()` supporting `company_id` (enforcing `$company->isVerified()`), `company_mode => 'new'` (enforcing strong duplicate blocking, possible duplicate flagging, and `UniqueConstraintViolationException` concurrent recovery), and `company_snapshot` capture; hardened `BookingService::approve()` to refuse approving registrations linked to `rejected` or `inactive` companies.
- `app/Services/RegistrationStatusService.php` — Scoped `orWhereHas('company', ...)` to `->verified()->where('billing_email', $normalizedEmail)` so unverified/rejected company submissions cannot spoof billing email lookups.
- `app/Policies/CompanyPolicy.php` — Added `verify()` and `manageAsCompanyRepresentative()` policy methods enforcing the strict boundary between public company association and staff company management.
- `app/Livewire/PublicTrainingRegistration.php` & `resources/views/livewire/public-training-registration.blade.php` — Added `companyMode` (`existing` | `new`), `companySearch`, `selectedCompanyId`, `duplicateWarning`, `acknowledgePossibleDuplicate`, accessible ARIA radiogroup/listbox/option markup, duplicate warning banner with one-click existing-company selection, and Step 4 verification status summary.
- `resources/views/public/registration-confirmation.blade.php` & `resources/views/public/registration-status.blade.php` — Added historical `companyDisplayName()` rendering and clear `Pending company verification` badges and next-steps guidance.
- `app/Filament/Resources/Companies/CompanyResource.php` & `app/Filament/Resources/Companies/Pages/EditCompany.php` — Added `Status`, `Source`, and `Duplicate check` table badges, `Verification status` and `Potential duplicates` filters, `Verification & duplicate review` form section with recent company audit trail, and policy-authorized `Verify`, `Request correction`, `Resolve duplicate`, `Reject`, and `Deactivate` actions.
- `database/factories/CompanyFactory.php` — Added `verified()`, `pendingVerification()`, `needsCorrection()`, `rejected()`, and `inactive()` factory states.

---

## 3. Recurring Annual Corporate Training Support

The system is architected for multi-year organizational usage:
1. **Year 1 (Initial Submission):** Organization is submitted during training registration as `pending_verification` (`submission_source = 'public_registration'`).
2. **MIROS Staff Review:** Staff verify the organization in `/admin/companies` (`verification_status = 'verified'`).
3. **Years 2, 3, ... (Recurring Cohorts):** Future employees or HR coordinators search and select the verified organization directly in Step 3 without creating duplicate rows.
4. **Historical Record Stability:** Every registration stores an immutable `company_snapshot` JSON payload at booking time, and every issued certificate stores its own `snapshot` JSON payload. Updating a company's HR contact person, billing email, phone, address, or legal name in a later year never alters historical registrations, receipts, or certificates.

---

## 4. Verification & Database Integrity Summary

- **PHPUnit Automated Suite:** `537 / 537` tests passed (`3,069` assertions, `0` failures).
- **Company Workflow Feature Suite:** `20 / 20` tests passed (`206` assertions, `0` failures).
- **Migration Rehearsal (`rc_company_migration_rehearsal`):** `up()` -> `down()` -> `up()` rehearsed on a restored backup copy of `company_training`; all `5` historical companies and `24` registrations preserved.
- **Protected Databases (`company_training` & `company_training_staging` on `127.0.0.1:33060`):** `92 / 92` table checksums verified unchanged against `.runtime/production-readiness/pre-change-db-fingerprint.txt`.
