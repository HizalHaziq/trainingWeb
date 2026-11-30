# Database Migration, Preservation & Backup Plan — MIROS Training Portal

**Application:** MIROS Training Portal  
**Database Engine:** MySQL `8.4 LTS` (`8.4.13` verified) · InnoDB · `utf8mb4` / `utf8mb4_unicode_ci` · UTC (`+00:00`)  
**Document Date:** 23 November 2026

---

## 1. Protection of Existing Recovered Databases

The workstation hosts two protected recovered MySQL 8.4 databases on `127.0.0.1:33060`:

| Database | Tables | Foreign Keys | Applied Migrations | Key Historical Row Counts (Read-Only Audit, 23 Nov 2026) | Disposition |
| --- | ---: | ---: | ---: | --- | --- |
| `company_training` | 46 | 58 | 14 | 5 roles, 31 permissions, 18 users, 9 trainings, 17 sessions, 24 registrations, 14 participants, 26 payments, 8 receipts, 6 certificates, 228 audit logs, 52 notification outbox rows | **PROTECTED ARCHIVE — NEVER overwrite, truncate, reseed, or casually repurpose as production** |
| `company_training_staging` | 46 | 58 | 14 | 5 roles, 31 permissions, 8 users, 3 trainings, 4 sessions, 5 registrations, 4 participants, 6 payments, 1 receipt, 1 certificate, 50 audit logs, 8 notification outbox rows | **PROTECTED ARCHIVE — NEVER overwrite, truncate, reseed, or migrate without explicit approval** |

### Storage & Database Consistency Audit (23 November 2026)

Read-only verification of `company_training` against `storage/app/private/`:
- **Certificates:** 6 database records -> **0 missing files on disk** (6 PDFs present).
- **Brochures:** 1 database record -> **0 missing files on disk** (1 PDF present).
- **Receipts:** 8 database records -> **0 missing files on disk**; however, `storage/app/private/receipts/` contains **237 total PDFs** (229 historical/earlier test receipt PDFs retained from earlier development/testing phases).
- **Staging Namespace:** `storage/app/staging/private/` cleanly isolates 1 certificate PDF and 1 receipt PDF.

**Key Architectural Conclusion:** Because `company_training` and `storage/app/private/` contain historical test/development artifacts alongside valid records, **production MUST start with a clean production database (`miros_training_production`) and a clean private/public storage directory**, unless MIROS System Owner issues a formally approved, row-by-row selective historical migration plan.

---

## 2. Verified Backup & Isolated Restore Rehearsal Evidence (23 November 2026)

### 2.1 Recovered Databases Backup & Checksum-Exact Restore Verification

1. Executed non-destructive logical backup via `./bin/recovery-db backup` (`mysqldump --single-transaction --routines --triggers --events --hex-blob --set-gtid-purged=OFF --no-tablespaces`):
   - Private owner-only location (`0700` / `0600`): `.runtime/new-computer-recovery/backups/20261123-110616-80152/`
   - `company_training.sql` (`422,697` bytes) — `SHA256SUMS` check: **OK**
   - `company_training_staging.sql` (`191,584` bytes) — `SHA256SUMS` check: **OK**
2. Restored both SQL backups into isolated disposable schemas (`rc_restore_verify_main`, `rc_restore_verify_staging`) on the socket-only QA MySQL 8.4 instance (`.runtime/next-sprint/run/mysql.sock`) and compared every table's row count and `CHECKSUM TABLE ... EXTENDED` against the live recovered DB fingerprint:
   - `company_training` -> `rc_restore_verify_main`: **46 tables, 58 FKs, 14 migrations, 46/46 extended checksum matches (100%)**
   - `company_training_staging` -> `rc_restore_verify_staging`: **46 tables, 58 FKs, 14 migrations, 46/46 extended checksum matches (100%)**
   - Both temporary verification schemas dropped cleanly after verification.

### 2.2 Production Backup & Restore Script Verification

Executed [`deploy/scripts/backup-portal.sh`](../../deploy/scripts/backup-portal.sh) and [`deploy/scripts/verify-restore.sh`](../../deploy/scripts/verify-restore.sh) end-to-end against an isolated disposable schema (`rc_script_src_tmp` -> `rc_script_restore_tmp`):
- Consistent gzip-compressed dump + storage archive + `SHA256SUMS` generated cleanly.
- `verify-restore.sh` validated `SHA256SUMS`, storage tar archive readability, restored into disposable schema (`tables=46, foreign_keys=58, migrations=14`), and dropped temporary schema automatically via `EXIT` trap.

---

## 3. Approved Production Schema & Exact Migration Order (14 Migrations)

Validated cleanly on 23 November 2026 against an empty disposable MySQL 8.4 schema (`rc_clean_prod_rehearsal`) under `APP_ENV=production APP_DEBUG=false`:

| Order | Migration File | Purpose |
| ---: | --- | --- |
| 1 | `0001_01_01_000000_create_users_table` | `users`, `password_reset_tokens`, `sessions` |
| 2 | `0001_01_01_000001_create_cache_table` | `cache`, `cache_locks` |
| 3 | `0001_01_01_000002_create_jobs_table` | `jobs`, `job_batches`, `failed_jobs` |
| 4 | `2026_10_28_000100_create_training_foundation` | `training_categories`, `venues`, `instructors`, `trainings`, `training_sessions`, `training_images` |
| 5 | `2026_10_28_000200_create_registration_and_finance_foundation` | `companies`, `participants`, `registrations`, `registration_participants`, `payments`, `receipts`, `refunds` |
| 6 | `2026_10_28_000300_create_content_and_audit_foundation` | `banners`, `site_settings`, `audit_logs`, `notification_outbox` |
| 7 | `2026_10_28_044000_create_permission_tables` | Spatie RBAC (`permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`) |
| 8 | `2026_10_28_062430_add_public_catalogue_fields_to_trainings_and_banners` | Public catalogue & banner metadata |
| 9 | `2026_10_28_073004_extend_training_management_for_phase_three` | Media cleanup candidates & training fields |
| 10 | `2026_10_28_080000_create_phase_four_registration_and_reservation_tables` | `seat_reservations`, `registration_status_histories`, `registration_verification_tokens` |
| 11 | `2026_10_28_123722_create_phase_five_operations_and_attendance_tables` | `attendance_records`, `attendance_audit_logs`, check-in tokens |
| 12 | `2026_10_29_004458_create_phase_six_payment_infrastructure_tables` | `payment_attempts`, `payment_transactions`, `payment_webhook_events` |
| 13 | `2026_10_29_013905_create_phase_seven_certificates_and_evaluations_tables` | `training_completion_records`, `certificates`, `certificate_verification_logs`, `training_evaluations` |
| 14 | `2026_10_29_072138_add_stripe_test_identifiers_to_payment_infrastructure` | Stripe Checkout/PaymentIntent correlation columns |

**Clean Production Initialization Result Verified:**
- `php artisan migrate --force --no-interaction`: **14 migrations applied -> 46 tables, 58 foreign keys**.
- `php artisan db:seed --class=RolePermissionSeeder --force --no-interaction`: **5 roles, 31 permissions, 0 fictional users/trainings/registrations/payments/certificates**.
- `php artisan migrate:fresh --force`: **PROHIBITED** automatically by `DB::prohibitDestructiveCommands($this->app->isProduction())`.

---

## 4. Gated Schema Extensions (Excluded From Initial Production Release)

Two isolated schema rehearsal packages exist in [`docs/next-sprint/COMBINED-REHEARSAL.patch`](../next-sprint/COMBINED-REHEARSAL.patch) and [`docs/next-sprint/SCHEMA-PROMOTION.md`](../next-sprint/SCHEMA-PROMOTION.md):

1. **Certificate Versioning & Reissue (`2026_11_12_150101_stage2a_prepare_certificate_version_history.php`)**
2. **Advanced F1 Assessment Workflow (`2026_11_13_001741_add_f1_assessment_workflow_to_training_completion_records.php`)**

**Status:** Neither migration exists in `database/migrations/` on main; both remain **strictly gated** pending MIROS policy approval (certificate numbering/superseding policy and pass/fail/reassessment governance). Verified `git apply --check docs/next-sprint/COMBINED-REHEARSAL.patch` continues to pass cleanly (`PASS`).

---

## 5. Historical Data Migration Decision

| Option | Description | Recommendation |
| --- | --- | --- |
| **Option A — Clean Production Database (Recommended)** | Initialize empty `miros_training_production`, seed `RolePermissionSeeder` only, provision real MIROS staff accounts via `app:create-staff`, and enter official MIROS training programmes/venues/instructors cleanly. Keep recovered `company_training` archived offline. | **Recommended Default.** Guarantees zero fictional test participants, zero sandbox Stripe transactions, and clean 1:1 storage alignment. |
| **Option B — Selective Curated Data Import** | Export ONLY approved non-test master catalogues (categories, venues, instructors, approved training descriptions) via reviewed SQL/import script; exclude all test users, test registrations, sandbox payments, and test receipts. | Requires explicit written approval and record-by-record sign-off from MIROS System Owner before execution. |

---

## 6. Production Backup, Encryption & Recovery Schedule

1. **Daily Automated Encrypted Backup:** Schedule [`deploy/scripts/backup-portal.sh`](../../deploy/scripts/backup-portal.sh) daily via root systemd timer / cron with `--encrypt-tool age` (or `gpg`) using owner-only `/etc/miros-training-portal/backup-mysql.cnf` (`0600`).
2. **Consistent Scope:** Each backup bundles **both** the MySQL 8.4 logical dump (`--single-transaction`) **and** `shared/storage/app` (private certificates, receipts, brochures + public media) with `SHA256SUMS`.
3. **Off-Server Transfer:** Ship encrypted backup bundles off the web/DB host to MIROS enterprise backup storage or separate encrypted off-site vault (never store the decryption private key on the production web server).
4. **Retention & Restore Drills:** Retain daily encrypted backups per MIROS IT retention policy (e.g., 30 daily + 12 monthly once approved) and execute monthly automated isolated restore verification using [`deploy/scripts/verify-restore.sh`](../../deploy/scripts/verify-restore.sh) on a non-production server.
5. **Optional PITR Upgrade:** If MIROS System Owner approves an RPO tighter than 24 hours, enable MySQL 8.4 binary logging (`log_bin`, `binlog_format=ROW`, `binlog_expire_logs_seconds`) and encrypted off-server closed-segment binlog shipping (reference existing verified pattern in `bin/ship-mysql-binlogs.sh`).
