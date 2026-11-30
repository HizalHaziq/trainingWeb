# MIROS Training Portal — Company Registration & Selection Database Change Plan

**Document Date:** 23 November 2026  
**System:** MIROS Training Portal (`/home/hizal/trainingWeb`)  
**Migration File:** `database/migrations/2026_11_23_120000_extend_companies_for_verification_and_duplicate_control.php`  
**Target Stack:** Laravel 13.5.0 · PHP 8.5.13 · MySQL 8.4.13  

---

## 1. Executive Summary & Database Protection Policy

This database change plan introduces an **additive, backward-compatible, reversible** schema extension to support:
1. Searching and selecting **verified** sponsoring organizations during training registration.
2. Submitting **new** sponsoring organizations during registration with a `pending_verification` lifecycle.
3. Canonical registration-number (SSM) normalization, legal/core name normalization, and duplicate detection.
4. Immutable historical company snapshotting (`registrations.company_snapshot`) for recurring annual corporate training bookings.

### Protected Database Status
- **`company_training`** (`127.0.0.1:33060`): **UNTOUCHED** (`46` tables, `58` foreign keys, `92/92` table checksums across `company_training` and `company_training_staging` verified identical before and after implementation).
- **`company_training_staging`** (`127.0.0.1:33060`): **UNTOUCHED**.
- **Runtime Schema Awareness:** `Company::supportsExtendedVerificationSchema()` and `Registration::supportsCompanySnapshotSchema()` dynamically detect whether the migration has been applied on the active connection. Until an authorized administrator applies the migration during a scheduled maintenance window, the application runs cleanly against the unmigrated 8-column `companies` schema without `Column not found` errors.

---

## 2. Baseline Schema Inspection

Prior to this change, the `companies` table (defined in `database/migrations/2026_10_28_000200_create_registration_and_finance_foundation.php`) contained 8 columns:

| Column | Type | Nullable | Index / Constraint | Purpose |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | `PRIMARY KEY` | Surrogate primary key |
| `name` | `VARCHAR(255)` | No | — | Legal or display name of the sponsoring organization |
| `registration_number` | `VARCHAR(100)` | Yes | `UNIQUE (companies_registration_number_unique)` | Raw SSM / corporate registration number |
| `billing_email` | `VARCHAR(255)` | Yes | — | Finance / HR billing contact email |
| `contact_person` | `VARCHAR(255)` | Yes | — | Primary HR / training contact person |
| `billing_address` | `TEXT` | Yes | — | Postal or billing address |
| `phone` | `VARCHAR(32)` | Yes | — | Organization telephone number |
| `created_at` / `updated_at` | `TIMESTAMP` | Yes | — | Standard Eloquent timestamps |

The `registrations` table linked to `companies` via `company_id` (`BIGINT UNSIGNED NULL`, `ON DELETE SET NULL`).

---

## 3. Additive Schema Changes (`2026_11_23_120000_extend_companies_for_verification_and_duplicate_control.php`)

### 3.1 Additions to `companies`

| New Column | Type | Nullable | Default | Index / Foreign Key | Purpose |
|---|---|---|---|---|---|
| `verification_status` | `VARCHAR(32)` | No | `'verified'` | `INDEX companies_verification_status_idx` | Lifecycle state: `pending_verification`, `verified`, `needs_correction`, `rejected`, `inactive` |
| `canonical_registration_number` | `VARCHAR(100)` | Yes | `NULL` | `UNIQUE companies_canonical_reg_number_unique` | Canonicalized SSM token (e.g. `202101012345` from `202101012345 (123456-X)`) |
| `normalized_name` | `VARCHAR(255)` | Yes | `NULL` | `INDEX companies_normalized_name_idx` | Uppercase, punctuation-stripped name with standardized legal suffixes (`SDN BHD`, `BHD`, `PLT`) |
| `core_normalized_name` | `VARCHAR(255)` | Yes | `NULL` | `INDEX companies_core_normalized_name_idx` | Normalized name with trailing legal entity suffix removed (`ABC LOGISTICS`) |
| `submission_source` | `VARCHAR(32)` | No | `'staff'` | `INDEX companies_submission_source_idx` | Origin: `public_registration`, `staff`, or `historical` |
| `duplicate_of_company_id` | `BIGINT UNSIGNED` | Yes | `NULL` | `FK -> companies(id) ON DELETE SET NULL` | Points to the matched existing company for possible/resolved duplicates |
| `duplicate_review_flag` | `TINYINT(1)` | No | `0` | `INDEX companies_duplicate_review_flag_idx` | Flags uncertain/possible duplicates in the Filament review queue |
| `duplicate_review_notes` | `TEXT` | Yes | `NULL` | — | Automated duplicate signal explanation and staff resolution notes |
| `verified_at` | `TIMESTAMP` | Yes | `NULL` | — | Timestamp when MIROS staff verified the organization |
| `verified_by` | `BIGINT UNSIGNED` | Yes | `NULL` | `FK -> users(id) ON DELETE SET NULL` | Staff user ID who verified the organization |
| `rejection_reason` | `TEXT` | Yes | `NULL` | — | Staff reason recorded when an organization submission is rejected |
| `correction_notes` | `TEXT` | Yes | `NULL` | — | Staff instructions recorded when `needs_correction` is requested |

### 3.2 Additions to `registrations`

| New Column | Type | Nullable | Default | Placement | Purpose |
|---|---|---|---|---|---|
| `company_snapshot` | `JSON` | Yes | `NULL` | After `company_id` | Captures an immutable snapshot of company identity (`company_id`, `name`, `registration_number`, `billing_email`, `contact_person`, `billing_address`, `phone`, `verification_status`, `captured_at`) at booking time so future edits to a company's contact person or name never alter historical registration records |

---

## 4. Historical Data Backfill & Collision Handling

During `up()`, the migration iterates through all existing `companies` rows ordered by `id`:
1. Marks existing rows `verification_status = 'verified'`, `submission_source = 'historical'`, and `verified_at = created_at ?? now()`.
2. Computes `canonical_registration_number`, `normalized_name`, and `core_normalized_name` using `CompanyDirectoryService`.
3. **Safe Collision Guard:** If two historical rows happen to share the same canonical registration number, the earliest row receives `canonical_registration_number` while the later row leaves `canonical_registration_number = NULL`, sets `duplicate_of_company_id` to the earlier company's ID, and sets `duplicate_review_flag = 1` with explanatory notes so the migration never fails on legacy data.

---

## 5. Rehearsal Evidence on Restored Backup Copy (`rc_company_migration_rehearsal`)

The migration was rehearsed on an isolated disposable schema (`rc_company_migration_rehearsal`) on the socket-only QA MySQL 8.4.13 instance (`.runtime/next-sprint/run/mysql.sock`) populated from the verified backup of `company_training`:

- **Pre-migration counts:** `5` companies, `24` registrations.
- **Forward migration (`up()`):** Completed in `353.72 ms`. All 5 historical companies were preserved as `verified` (`submission_source = 'historical'`) with canonical and normalized fields backfilled:
  - `#1 Example Manufacturing (Fictional)` -> `canonical=SYNTHETIC001`, `norm=EXAMPLE MANUFACTURING FICTIONAL`, `core=EXAMPLE MANUFACTURING FICTIONAL`
  - `#2 Borneo Engineering Solutions` -> `canonical=202401998877`, `norm=BORNEO ENGINEERING SOLUTIONS`, `core=BORNEO ENGINEERING SOLUTIONS`
  - `#3 Acme Engineering Sdn Bhd` -> `canonical=202401099887`, `norm=ACME ENGINEERING SDN BHD`, `core=ACME ENGINEERING`
  - `#4 PetroChem Engineering Sdn Bhd` -> `canonical=202401778899`, `norm=PETROCHEM ENGINEERING SDN BHD`, `core=PETROCHEM ENGINEERING`
  - `#5 Mega Petrochemical Engineering Sdn Bhd` -> `canonical=201801029384`, `norm=MEGA PETROCHEMICAL ENGINEERING SDN BHD`, `core=MEGA PETROCHEMICAL ENGINEERING`
- **Post-migration registrations count:** `24` (`100%` preserved).
- **Rollback (`down()`):** Cleanly dropped foreign keys (`duplicate_of_company_id`, `verified_by`), removed all 12 added columns on `companies`, and removed `company_snapshot` on `registrations` (`has_verification_status=false, has_company_snapshot=false`).
- **Re-application (`up()`):** Re-applied cleanly (`verified_companies=5`), after which `rc_company_migration_rehearsal` was dropped.

---

## 6. Controlled Production Promotion & Rollback Procedure

### 6.1 Apply Migration (During Authorized Maintenance Window)
```bash
# 1. Take a verified logical backup first
./deploy/scripts/backup-mysql.sh

# 2. Preview pending SQL statements
./bin/php artisan migrate --pretend

# 3. Apply the additive migration
./bin/php artisan migrate --force
```

### 6.2 Rollback Migration (If Required)
```bash
./bin/php artisan migrate:rollback --step=1 --force
```
Because the application models check `Company::supportsExtendedVerificationSchema()` and `Registration::supportsCompanySnapshotSchema()`, rolling back the migration immediately restores compatibility with the 8-column `companies` schema without code rollback.
