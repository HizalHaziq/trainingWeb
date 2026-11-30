# 02 — Security, Participant Identity & Cross-Company Privacy

---

## 1. Four Strictly Separated Domain Boundaries

To ensure that an employee changing employers (for example, Ahmad moving from **ABC Logistics** in 2026 to **XYZ Transport** in 2027) never exposes previous-employer records, the portal enforces four distinct entities:

1. **Participant Identity (`participants`):** Holds a participant profile (`full_name`, `email`, `phone`, `id_number`, `job_title`, optional originating `company_id`).
2. **Company Employment Relationship (`company_employees`):** Links one `company_id` to one `participant_id` with company-owned attributes (`work_email`, `work_phone`, `job_title`, `department`, `employee_code`, `status` = `active` | `former`, `started_at`, `ended_at`, removal/restoration actors and reasons).
3. **Training Sponsorship (`registrations` & `registration_participants`):** Records `sponsorship` (`company` | `self`), sponsoring `company_id`, immutable `company_name_snapshot` / `company_reg_no_snapshot`, and per-seat `fee_cents`.
4. **Certificate Entitlement (`certificates`):** Anchored to `registration_participant_id` with immutable issuance `snapshot` (`participant_name`, `company_name` populated **only** when `registration.sponsorship === 'company'`, `training_title`, `session_dates`, `pdf_sha256`).

---

## 2. Elimination of Cross-Employer Automatic Identity Merging

- **Previous Risk:** `CompanyEmployeeService::resolveOrCreateGlobalParticipant()` previously searched the global `participants` table by `id_number` or `email` when a company added an employee or imported a CSV, linking the new employer to an existing participant row created by another company or public booking.
- **Hardened Behaviour (`app/Services/CompanyEmployeeService.php`):**
  - Adding an employee (`addEmployee` or `importCsv`) now checks duplicates **only within the acting company's own `company_employees` roster** (`CompanyEmployee::forCompany($company->id)`).
  - New company roster entries create a dedicated `Participant` profile scoped to that roster entry (`company_id = $company->id`) and record `company_employee.added` with `reused_global_participant = false` (`CompanyEmployee::rosterProfileOrigin()`).
  - Neither public applicants nor company coordinators can probe whether a person, email, or IC/passport exists under another employer.
  - **Ambiguous Legacy Links Guarded:** `CompanyEmployee::hasRosterProfile()` and `canEditRosterIdentity()` check whether the linked `Participant` originated with this roster entry and has no foreign employments or non-company registrations. If a legacy link is shared/ambiguous, directory views (`displayName()`, `displayEmail()`, `displayPhone()`, `displayJobTitle()`) read only the company's own `company_employees` columns, block cross-tenant identity edits (`edit.blade.php`), and require MIROS verification before new roster booking (`CompanyPortalBookingService::registerEmployees()`).
  - **Staff Identity Review (`app/Filament/Resources/Participants/ParticipantResource.php`):** Authorized MIROS staff (`participants.manage`) have a `Review possible match` (`review_identity`) action on flagged duplicate participants to record `distinct` or `unresolved` findings in `audit_logs` (`participant.identity_reviewed`) without destructively merging historical records.

---

## 3. End-to-End Tenant Isolation Enforcement

Every Company Portal controller and service enforces tenant ownership server-side (never via UI hiding alone):

- **Dashboard (`CompanyDashboardController`):** Counts only `company_employees` where `company_id = $company->id` and registrations/certificates where `registrations.company_id = $company->id` and `sponsorship = 'company'`.
- **Employee Directory & Details (`CompanyEmployeeController`):** Route actions verify `(int) $employee->company_id === (int) $company->id` (`403` on cross-company ID tampering); search filters only query `participant.full_name` when `rosterProfileOrigin` belongs to the same company.
- **Training History & Payment Details (`CompanyTrainingController`):** Queries require `where('company_id', $company->id)->where('sponsorship', 'company')`; cross-company booking reference requests return `404` / `403`.
- **Single PDF & Bulk ZIP Downloads (`CompanyCertificateAccessService`):**
  - `authorizedCertificatesQuery(Company $company)` requires `registrationParticipant.registration` with `company_id = $company->id` and `sponsorship = 'company'`.
  - `downloadSingle()` re-fetches `CompanyCoordinator` from the database, checks `hasActivePortalAccess()` and `canDownloadCertificates()`, blocks revoked certificates, and verifies sponsor ownership (`403` on tampering).
  - `downloadZip()` validates every requested certificate ID as an atomic set — if **any** requested ID belongs to another company, is self-sponsored, or is revoked, the entire request is aborted with `403`. Missing or SHA-256-mismatched PDFs abort the bundle cleanly rather than silently omitting files.

---

## 4. Former Employee Archiving & Consistent Restoration Authorization

- **Delete Employee Archiving (`CompanyEmployeeService::removeEmployee`):**
  - Confirmation modal on `/company/employees` warns the coordinator and offers **Download Certificates** for qualifying company-sponsored certificates before archiving.
  - Confirming removal transitions `company_employees.status` from `active` to `former`, records `ended_at`, `removed_by_user_id`, `removal_reason`, and writes `company_employee.removed` to `audit_logs`.
  - Global `Participant`, `Registration`, `Payment`, `TrainingCompletionRecord`, and `Certificate` rows remain untouched.
  - Former employees cannot be edited or selected for new training cohorts. The former employer retains access **only** to historical certificates from registrations it sponsored; it never gains access to future training sponsored by a new employer.
- **Unified Restoration Authorization (`CompanyEmployeeService::restoreEmployee`):**
  - **Fixed Audit Discrepancy:** Previously, `addEmployee()` and `importCsv()` silently reactivated a matching `former` employee for ordinary `Coordinator` accounts, bypassing the `PrimaryCoordinator` / MIROS staff restriction on explicit restoration.
  - Now `addEmployee()` (and CSV import) refuses to reactivate a `former` row, instructing the user to request restoration through the Primary Coordinator or MIROS staff.
  - Every restoration path — Company Portal (`POST /company/employees/{employee}/restore`), Filament (`EmployeesRelationManager` `restore_employee`), and direct calls to `CompanyEmployeeService::restoreEmployee()` — enforces:
    1. Actor either holds `companies.manage` (MIROS Registration Staff / Super Administrator) **or** is an active locked `PrimaryCoordinator` (`canManageCoordinators()`) of that exact verified company.
    2. A non-empty `reason` (`1–500` characters) recorded in `audit_logs` (`company_employee.restored`).
