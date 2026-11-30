# 04 — Company Account Lifecycle, Coordinator Roles & Access Revocation

---

## 1. Individually Attributable Coordinator Roles

Company accounts authenticate exclusively on the `'company'` guard (`config/auth.php`), separate from MIROS Filament staff (`'web'` guard). Shared company passwords are discouraged by supporting individually attributable `CompanyCoordinator` accounts under three existing roles (`App\Enums\CompanyCoordinatorRole`):

| Role | Roster Management | Training Booking & Payment View | Certificate Downloads | Coordinator Administration & Employee Restoration |
| :--- | :---: | :---: | :---: | :---: |
| **`PrimaryCoordinator`** | Yes | Yes | Yes | Yes |
| **`Coordinator`** | Yes | Yes | Yes | No |
| **`CertificateViewer`** | Read-only | Read-only history | Yes | No |

- Secondary coordinators created via the Company Portal or Filament `CoordinatorsRelationManager` can only be assigned `Coordinator` or `CertificateViewer` (`CompanyAccountService::addCoordinator()` rejects direct creation of a second `PrimaryCoordinator`).
- Finance-related visibility (`GET /company/registrations/{reference}/payment`) is scoped to coordinators with `register_training` authority (`PrimaryCoordinator` and `Coordinator`); `CertificateViewer` accounts receive `403 Forbidden`.

---

## 2. Primary Coordinator Succession (`transferPrimary`)

When a company's Primary Coordinator leaves the organization or changes roles:

- MIROS staff with `companies.manage` open `/admin/companies/{record}/edit` -> **Coordinators** -> **Replace departing primary coordinator** (`transfer_primary`) on an approved secondary coordinator, or invoke `CompanyAccountService::transferPrimary()`.
- Inside a database transaction (`DB::transaction(..., 5)`):
  1. Locks the `Company` and both `CompanyCoordinator` records in deterministic ID order.
  2. Verifies the incoming coordinator belongs to the same verified company, has active approved portal access, and is not already primary, while the departing record is the current primary coordinator.
  3. Promotes the incoming coordinator (`is_primary = true`, `role = PrimaryCoordinator`), demotes the departing coordinator (`is_primary = false`, `role = Coordinator`), suspends the departing coordinator with `remember_token` rotation, and writes `company_account.primary_transferred` + `company_account.suspended` to `audit_logs` with the verified reason.

---

## 3. Immediate Session & Remember-Me Revocation (`accessRevision`)

- **Session Revision Enforcement:**
  - `CompanyCoordinator::accessRevision()` computes the latest `audit_logs.id` across `company_account.suspended`, `company_account.rejected`, `company_account.staff_assisted_recovery`, and `company_account.password_changed`.
  - On sign-in (`CompanyAuthController::login()`), `company_portal_access_revision` is stored in the session.
  - On every authenticated Company Portal request (`AuthenticateCompanyCoordinator::handle()`), if `$user->is_active` is false, the coordinator/company is no longer approved/verified, **or** `$coordinator->accessRevision()` no longer matches the session's `company_portal_access_revision`, the guard immediately logs out, clears MFA session state, rotates CSRF token, and redirects to `/company/login`.
  - Even if a suspended coordinator is later re-approved by MIROS staff, any pre-suspension browser session remains invalidated and requires a fresh sign-in (`CompanyPortalTest::test_reapproval_requires_an_independent_sign_in_after_suspension`).
- **Remember-Me & Password Change Hardening:**
  - Password updates (`CompanyAccountController::updatePassword()`), coordinator suspension (`suspendCoordinator`), coordinator rejection (`rejectCoordinator`), and staff-assisted recovery (`staffResetCoordinatorAccess`) all lock the `User` row and rotate `remember_token` (`Str::random(60)`).

---

## 4. Account Status Clarity, TOTP MFA & Staff-Assisted Recovery

- **Clear Login Status Feedback (`CompanyAuthController::login`):** Distinct, accurate messages inform applicants whether their account is **Pending Approval**, **Not Approved (Rejected)**, **Restricted / Needs Correction**, or **Inactive**, without leaking private details on unauthenticated public forms.
- **TOTP MFA:** Coordinators can enable/confirm RFC 6238 TOTP MFA with encrypted secrets and one-time hashed recovery codes; disabling MFA requires current password verification.
- **Staff-Assisted Recovery (`/company/recovery`):** Logs a rate-limited `CompanyRecoveryRequest` without sending unverified password-reset links. MIROS staff verify identity via registered corporate callback before issuing a temporary password (and optional MFA reset), invalidating prior sessions via `accessRevision()`.
