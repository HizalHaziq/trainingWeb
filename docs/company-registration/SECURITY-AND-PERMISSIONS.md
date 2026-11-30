# MIROS Training Portal — Company Registration Security & Permissions Architecture

**Document Date:** 23 November 2026  
**System:** MIROS Training Portal (`/home/hizal/trainingWeb`)  

---

## 1. Fundamental Authorization Boundary: Association vs. Management

A core security invariant of the MIROS Training Portal is the strict separation between **Company Association** (public registration workflow) and **Company Management Authorization** (staff and verified corporate administration):

| Action | Allowed for Public Registrant / Participant? | Required Permission / Gate | Enforcement Location |
|---|---|---|---|
| Search active, verified company names (`id`, `name` only) | **Yes** (rate-limited) | Public (throttled `45/min` per IP/client) | `CompanyDirectoryService::searchVerifiedCompanies()` |
| Select an existing **verified** company (`company_id`) for own booking | **Yes** | Server-side check `$company->isVerified()` | `PublicTrainingRegistration::selectExistingCompany()`, `BookingService::resolveSponsoringCompany()` |
| Propose a **new** company (`pending_verification`) for own booking | **Yes** | Duplicate check + validation rules | `PublicTrainingRegistration::validateCompanyStep()`, `BookingService::resolveSponsoringCompany()` |
| Select an unverified (`pending_verification`), `needs_correction`, `rejected`, or `inactive` company ID | **No (Blocked)** | Rejected with `BookingException` / validation error | `Company::scopeVerified()`, `BookingService::resolveSponsoringCompany()` |
| View existing company's private fields (SSM number, billing email, contact person, phone, billing address) via search | **No (Blocked)** | `companies.manage` (Filament staff only) | `CompanyDirectoryService::searchVerifiedCompanies()` selects only `['id', 'name']` |
| Edit an existing company's profile or overwrite its stored fields via registration form | **No (Blocked)** | `CompanyPolicy::update` (`companies.manage`) | `BookingService::resolveSponsoringCompany()` never updates existing `Company` rows |
| View other employees' registrations under the same company | **No (Blocked)** | Single-use email verification token for own email | `RegistrationStatusService::getRegistrationsForEmail()` |
| Approve, verify, reject, deactivate, or merge/resolve duplicate companies | **No (Blocked)** | `CompanyPolicy::verify` / `update` (`companies.manage`) | `CompanyResource`, `CompanyVerificationService` |
| Act as an organization-wide representative or coordinator | **No (Blocked)** | `CompanyPolicy::manageAsCompanyRepresentative` (`companies.manage`) | `app/Policies/CompanyPolicy.php` |

---

## 2. Public Directory Privacy & Enumeration Protection

1. **Minimal Public Projection:**
   - `CompanyDirectoryService::searchVerifiedCompanies()` queries `Company::query()->verified()` and projects **only** `id` and `name`.
   - It never returns `registration_number`, `canonical_registration_number`, `billing_email`, `contact_person`, `phone`, `billing_address`, `verification_status`, or internal notes.
2. **Minimum Query Threshold & Result Cap:**
   - Queries shorter than 2 characters return `[]`.
   - Results are capped at 8 verified matches ordered by exact/prefix relevance.
3. **Search & Submission Rate Limiting:**
   - Directory search is rate-limited via `RateLimiter` (`company-directory-search:{ip}`, 45 requests per 60 seconds). Exceeding the limit returns `[]` gracefully without throwing 500 errors.
   - Registration submission remains rate-limited at 10 submissions per 60 seconds per IP (`registration_submission:{ip}`).
4. **Neutral Duplicate Messages for Non-Verified Records:**
   - When a public submission collides with an existing **verified** company, the UI suggests selecting that verified company by its public name.
   - When a public submission collides with a `pending_verification`, `needs_correction`, `rejected`, or `inactive` record, the system returns a neutral review notice without disclosing internal rejection reasons, contact persons, billing emails, or phone numbers.

---

## 3. Protection Against Cross-Company & Intra-Company Data Leakage

1. **Colleague Isolation (`My Registrations`):**
   - When Employee A (`alice@alphatransport.example.test`) and Employee B (`bob@alphatransport.example.test`) both register under the same verified company (`Alpha Transport Sdn Bhd`, billing email `finance@alphatransport.example.test`), verifying `alice@alphatransport.example.test` returns **only** Alice's registration. Alice cannot see Bob's registration or certificates.
2. **Unverified Billing Email Spoofing Protection:**
   - In `RegistrationStatusService::requestVerificationLink()` and `RegistrationStatusService::getRegistrationsForEmail()`, the `orWhereHas('company', ...)` clause is scoped with `->verified()->where('billing_email', $normalizedEmail)`.
   - Consequently, an unverified (`pending_verification`), `rejected`, or `inactive` company submission cannot be used to trigger verification links or match registrations via a spoofed `billing_email`.

---

## 4. Parameter Tampering & Mass-Assignment Defenses

1. **Tampered `company_id` Rejection:**
   - Both `PublicTrainingRegistration::selectExistingCompany()` and `BookingService::resolveSponsoringCompany()` validate `company_id` against the database and enforce `$company->isVerified()`.
   - Passing a nonexistent ID (`999999`), negative/string value, or the ID of a `pending_verification`, `needs_correction`, `rejected`, or `inactive` company throws a `BookingException` / `ValidationException`.
2. **Step-Skipping Prevention:**
   - `PublicTrainingRegistration::submit()` re-runs `validateCurrentStep()` across Steps 1, 2, 3, and 4 sequentially before invoking `BookingService::book()`, preventing Livewire payload tampering from bypassing participant or company validation.
3. **Locked Livewire Properties:**
   - `$idempotencyKey` is protected with `#[Locked]` so clients cannot forge idempotency keys.
4. **Registration Approval Guard:**
   - `BookingService::approve()` locks both the session and the registration (with its linked `company`) inside a transaction and refuses to approve any registration whose linked company is `rejected` or `inactive`.

---

## 5. Audit Trail Coverage

Every sensitive company and registration lifecycle transition writes an immutable, append-only `AuditLog` record (`app/Models/AuditLog.php`):

| Audit Event Key | Trigger | Subject | Metadata Recorded |
|---|---|---|---|
| `company.selected_for_registration` | Registrant selects an existing verified company | `Company` | `company_name`, `verification_status` |
| `company.submitted_pending_verification` | Registrant submits a new company proposal | `Company` | `company_name`, `registration_number`, `duplicate_review_flag`, `duplicate_of_company_id`, `duplicate_reason` |
| `company.linked_to_pending_proposal` | Concurrent/second registration links to an existing pending proposal | `Company` | `company_name`, `reason_code` |
| `company.verified` | MIROS staff verifies a company | `Company` | `company_name`, `registration_number`, `previous_status`, `new_status`, `notes` |
| `company.corrections_requested` | MIROS staff marks a company `needs_correction` | `Company` | `company_name`, `previous_status`, `new_status`, `correction_notes` |
| `company.rejected` | MIROS staff rejects a company proposal | `Company` | `company_name`, `previous_status`, `new_status`, `reason`, `preserved_registrations_count` |
| `company.deactivated` | MIROS staff marks a company `inactive` | `Company` | `company_name`, `previous_status`, `new_status`, `reason` |
| `company.duplicate_resolved` | MIROS staff merges a duplicate proposal into a verified company | `Company` | `source_company_id`, `target_company_id`, `reassigned_registrations_count`, `reassigned_participants_count`, `notes` |
