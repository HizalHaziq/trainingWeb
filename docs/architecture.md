# Phase 1 architecture

## Runtime and boundaries

Laravel owns routing, validation, authentication, authorization and database operations. Filament supplies the Blade/Livewire/Alpine staff interface. Node/npm only compile Tailwind/Vite frontend assets. The local server and MySQL port bind to `127.0.0.1`.

Composer is pinned to a PHP 8.3 platform for dependency resolution, while this host runs PHP 8.5. The lockfile fixes the installed dependency versions. The same 40-test suite passed on both host PHP 8.5.12 and Ubuntu 24.04 container PHP 8.3.6 against MySQL 8.4.13.

There is no participant-facing authentication or registration UI in Phase 1. Staff authentication uses Laravel's `web` guard and password broker through Filament. Accounts are provisioned from a trusted console; public staff registration is absent. Permissions for future modules establish backend boundaries, but those modules are not implemented or exposed yet.

## Data relationships

```mermaid
erDiagram
    TRAINING_CATEGORIES ||--o{ TRAININGS : groups
    TRAININGS ||--o{ TRAINING_SESSIONS : schedules
    TRAININGS ||--o{ TRAINING_IMAGES : illustrates
    TRAININGS |o--o{ BANNERS : promotes
    VENUES |o--o{ TRAINING_SESSIONS : hosts
    INSTRUCTORS |o--o{ TRAINING_SESSIONS : instructs
    USERS ||--o{ REGISTRATIONS : submits
    USERS |o--o| PARTICIPANTS : identifies
    COMPANIES |o--o{ PARTICIPANTS : employs
    COMPANIES |o--o{ REGISTRATIONS : sponsors
    TRAINING_SESSIONS ||--o{ REGISTRATIONS : receives
    REGISTRATIONS ||--o{ REGISTRATION_PARTICIPANTS : contains
    PARTICIPANTS ||--o{ REGISTRATION_PARTICIPANTS : attends
    REGISTRATIONS ||--o{ PAYMENTS : requests
    PAYMENTS ||--o{ PAYMENT_TRANSACTIONS : records
    PAYMENTS ||--o{ REFUNDS : refunds
    PAYMENTS ||--o| RECEIPTS : receipts
    REGISTRATION_PARTICIPANTS ||--o| ATTENDANCE_RECORDS : records
    REGISTRATION_PARTICIPANTS ||--o| CERTIFICATES : certifies
```

Spatie's `roles`, `permissions`, `role_has_permissions`, `model_has_roles` and `model_has_permissions` implement role assignments. Laravel's sessions, cache, jobs, password reset tokens and notification tables supply framework infrastructure. `site_settings` and `audit_logs` are separate supporting records.

Foreign keys prevent orphan registrations and financial records. MySQL CHECK constraints enforce positive capacities/durations, coherent session/deadline/banner dates, promotional prices no greater than the base price, nonzero seat counts, company sponsorship details and positive refund amounts. Unique indexes enforce slugs, generated identifiers, registration/payment references, provider payment/event identifiers and receipt/certificate numbers.

Session date/times use UTC in storage; the IANA timezone is retained for future scheduling workflows. Dashboard dates display `Asia/Kuala_Lumpur`. MYR fees are integer sen, avoiding floating point storage. Online joining details use Laravel encryption and are hidden from model serialization. Personal identification numbers are not collected in the foundation.

The financial, attendance and certificate tables are **schema foundations only**. No callback handler, charge, reconciliation, refund, receipt PDF or certificate service exists yet. Duplicate event indexes support future idempotency; they do not by themselves implement callback verification or payment state transitions.

## Role matrix

The authoritative matrix is `config/training.php`, synchronized by `RolePermissionSeeder`.

| Role | Phase 1 dashboard visibility | Future module permissions |
| --- | --- | --- |
| Super Administrator | All sections | All enumerated permissions, including staff/settings/audit |
| Training Administrator | Programme statistics and upcoming sessions | Programmes, categories, sessions, venues, instructors, banners, attendance, certificates |
| Registration Staff | Programme and registration statistics, schedules, recent registrations and chart | Registration/participant/company management, attendance, report export |
| Finance Staff | Payment statistics and confirmed revenue | Payment viewing/reconciliation, refunds, report export |
| Participant | No staff panel access | No staff permissions; ownership checks arrive with Phase 4 |

Staff must be active and verified. The model's `FilamentUser` implementation applies this rule in every environment. The permission check and policy base also deny inactive/unverified accounts. There is no unconditional super-administrator authorization bypass; permissions remain explicit.

Filament's persistent authentication middleware runs on subsequent Livewire requests. Widget classes authorize their own mounts, so manually requesting a hidden component does not reveal financial or registration data. Dashboard sections contain only the records needed by that role. Model policies deny generic financial-record editing and hard deletion; future reconciliation/refund services must authorize their named operations.

## Security scope

Laravel supplies password hashing, CSRF protection, query binding, escaped Blade output, session rotation and password broker tokens. Added controls include account/IP login throttles, a generic password-reset response, encrypted sessions, response security headers and no-cache headers for staff/Livewire responses. Avatars are local SVGs rather than a third-party service that receives staff names.

Audit events record only event type, user/subject identifiers and limited metadata. Models reject edits/deletion of audit records. This is not database-level tamper proofing: the local migration-capable account can modify SQL directly. Production runtime grants and external log retention must close that boundary.

File upload handlers are not present in Phase 1. Their validation/optimization and authorized downloads are Phase 3 work. Payment authenticity, concurrency-safe booking and state transitions are Phase 4/6 work; do not infer those behaviors from the schema or factories.

## Verification approach

Feature tests run against MySQL 8 using a separate database account and transaction rollback. An early application guard rejects unsafe test database configuration. Tests exercise real CHECK/foreign-key/unique constraints, Filament/Livewire authentication and rendering, Laravel policies, widget authorization, password reset tokens, command validation, synthetic seeder repeatability, encryption and dashboard calculations. No SQLite substitution is used.
