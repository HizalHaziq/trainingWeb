# User roles and permissions

## Actual roles

| User category | Identity and scope |
| --- | --- |
| Public visitor | Unauthenticated visitor. May optionally become an applicant through the public wizard or file a company request. |
| Individual participant | Business identity in `participants` and `registration_participants`. Public registration can resolve or create an internal `users` owner by the primary email. For new unauthenticated owners the system generates a random password. There is no participant dashboard or password sign-up route. |
| Participant role | Persisted Spatie `participant` role on the `web` guard with zero role permissions. Company users can carry this role while deriving portal authority from their coordinator relationship. |
| Primary company coordinator | `primary_coordinator` on a company-user relationship. Can manage the employee roster, train/register staff, download company certificates, edit the company profile and request/suspend other coordinators. Can restore former employees inside the company. |
| Company coordinator | `coordinator`. Can maintain the roster, book training and download sponsored certificates. |
| Certificate viewer | `certificate_viewer`. Can download authorized certificates. Server routes also allow read access to the company dashboard, roster/details, training/history and profile. Can manage their own password and MFA. |
| MIROS registration staff | `registration_staff`. Review and manage bookings, participants, companies and coordinator access, read programmes and sessions, and export permitted reports. |
| MIROS training administrator | `training_administrator`. Manage programmes, categories, sessions, venues, instructors and banners. Review completion and manage certificates. Can view scoped reports. |
| MIROS finance staff | `finance_staff`. View payments, reconcile them, manage refunds and export permitted reports. Their default role lacks registration-resource access. |
| MIROS super administrator | `super_administrator`. Broad configured permissions including staff, website settings and audit. Business checks, approval gates and record restrictions continue to apply. |

[StaffRole](../../app/Enums/StaffRole.php#L5) · [CompanyCoordinatorRole abilities](../../app/Enums/CompanyCoordinatorRole.php#L20) · [RolePermissionSeeder::run](../../database/seeders/RolePermissionSeeder.php#L12) · [Guard configuration](../../config/auth.php#L40) · [Approval middleware](../../app/Http/Middleware/AuthenticateCompanyCoordinator.php#L16)

## Permission matrix

**A** Allowed. **D** Denied for that role. **C** Conditional. **N** No dedicated implementation for that actor/channel. **I** Inactive on the inspected database. This table shows main-schema capabilities. On staging, replace C/A for portal sign-in, account submission, associated portal actions and online tracking with I. Main role names and grants were verified by read-only SQL. Current grants matched the seeded matrix except residual legacy attendance grants on registration, training and super administrators. No direct per-user grants were observed. Retired routes and workflows remain absent. [Configured permission matrix](../../config/training.php#L21) · [Runtime status](10-ACTIVATION-AND-RUNTIME-STATUS.md)

| Action | Visitor | Applicant / participant | Primary | Coordinator | Cert viewer | Registration | Training admin | Finance | Super admin |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| View public programmes | A | A | A | A | A | A | A | A | A |
| View public schedule | A | A | A | A | A | A | A | A | A |
| Register individually using public wizard | C | C | C | C | C | C | C | C | C |
| Submit a public sponsorship declaration | C | C | C | C | C | C | C | C | C |
| Request first company account on public form | C | C | C | C | C | C | C | C | C |
| Sign in to Company Portal | D | D | C | C | C | D | D | D | D |
| Add or edit roster employee | D | D | C | C | D | D | D | D | D |
| Remove/archive or import roster employees | D | D | C | C | D | D | D | D | D |
| Restore a former employee via explicit action | D | D | C | D | D | C | D | D | C |
| Register multiple employees from roster | D | D | C | C | D | D | D | D | D |
| View company training history | D | D | C | C | C | C | D | D | C |
| Download an issued certificate | D | C | C | C | C | D | C | D | C |
| Verify a certificate publicly with its token | C | C | C | C | C | C | C | C | C |
| Manage company coordinators | D | D | C | D | D | C | D | D | C |
| Verify companies | D | D | D | D | D | C | D | D | C |
| Approve/reject registration | D | D | D | D | D | C | D | D | C |
| Create a programme or training session | D | D | D | D | D | D | C | D | C |
| Edit training schedules or session states | D | D | D | D | D | D | C | D | C |
| Administer payments and refunds | D | D | D | D | D | D | D | C | C |
| Pay using dedicated company workspace | N | N | N | N | N | N | N | N | N |
| Review completion, issue or upload a certificate | D | D | D | D | D | D | C | D | C |
| View reports | D | D | D | D | D | C | C | C | C |
| Export reports | D | D | D | D | D | C | D | C | C |
| Manage MIROS staff accounts | D | D | D | D | D | D | D | D | C |
| Access audit logs | D | D | D | D | D | D | D | D | C |
| Edit website banners | D | D | D | D | D | D | C | D | C |
| Change website settings | D | D | D | D | D | D | D | D | C |

Public rows apply when acting through the public process. Booking requires an eligible date and capacity, and company account application requires a new login and duplicate review. An existing approved company session redirects account registration to the dashboard. Staff roles confer no company access by themselves. There is no separate instructor, venue operator or attendance-clerk authentication role. [Public routes](../../routes/web.php#L22) · [Company auth routes](../../routes/web.php#L71) · [CompanyAuthController::showRegister](../../app/Http/Controllers/CompanyPortal/CompanyAuthController.php#L144)

Company actions require the active verified tenant and an approved coordinator with MFA completed when enabled. Route middleware enforces write abilities. Controllers independently constrain employee and coordinator IDs. Staff company management is via Filament. The employee relation manager provides staff restoration. Other roster actions in the matrix refer to company-side workflows. All three company roles can read employees, including former rows. The roster add service also reactivates matching former relationships under roster-write authority. See the [permission discrepancy](12-OPEN-ISSUES-AND-RECOMMENDATIONS.md). [Company routes](../../routes/web.php#L89) · [Ability middleware](../../app/Http/Middleware/EnsureCompanyCoordinatorAbility.php#L12) · [EmployeesRelationManager](../../app/Filament/Resources/Companies/RelationManagers/EmployeesRelationManager.php)

Certificate downloads are scoped to verified individual access, authorized company sponsorship, signed access where applicable or authorized staff view. The report page checks the permission of each report. Registration staff can read registrations, session counts, company sponsorship, cancellations and capacity. Training admins can see capacity and completions. Finance can see pending payments and programme popularity. Super administrators reach every defined report. Registration tracking recovery requires both registration update authority and individual eligibility. [ReportService::definitions and exportReportCsv](../../app/Services/ReportService.php#L26) · [RegistrationPolicy](../../app/Policies/RegistrationPolicy.php) · [ParticipantCertificateController::download](../../app/Http/Controllers/ParticipantCertificateController.php#L128)

Filament authenticates through `web` and requires an active, verified user with `admin.access`. The four staff roles carry this grant in the main database. Policies and action callbacks add domain permissions. Deactivation and staff-access revisions invalidate ongoing staff access. Sensitive staff management and financial/certificate actions require specific permissions plus applicable validation and state gates. [User::canAccessPanel](../../app/Models/User.php#L25) · [AppServiceProvider::boot](../../app/Providers/AppServiceProvider.php#L44) · [RequireCurrentStaffAccess::handle](../../app/Http/Middleware/RequireCurrentStaffAccess.php#L20) · [AuthorizationTest](../../tests/Feature/AuthorizationTest.php) · [StaffAdministrationTest](../../tests/Feature/StaffAdministrationTest.php)
