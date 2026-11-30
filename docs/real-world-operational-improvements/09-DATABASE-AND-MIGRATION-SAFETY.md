# 09 — Database & Migration Safety, Rehearsals & Data Preservation

---

## 1. Protected Databases & Safety Controls

Protected databases (`127.0.0.1:33060`):
- **`company_training`:** Main workstation database (`50` tables, `18 / 18` migrations applied; `5` companies, `18` users, `25` registrations, `6` certificates).
- **`company_training_staging`:** Protected staging database (`46` tables, `14` migrations applied; `268` rows).

### Non-Negotiable Safety Procedures Executed
1. **Verified SQL Backups & Source Checkpoints:**
   - Pre-operational baseline archive: `/home/hizal/trainingWeb/.runtime/operational-20261125-1Lxxsv/baseline/` (`company_training.sql`, `company_training_staging.sql`, `files.tgz`, `source.tgz`, `SHA256SUMS`).
   - Post-Codex / resume source checkpoint: `/home/hizal/trainingWeb/.runtime/post-codex-resume-checkpoint-20261125/main-after-codex.tar.gz` (`SHA256: d460a8751ad26fbac1d6d045887d9f4c61d4a2bdb3212a3341db3c6d0649cae4`).
   - Earlier recovery backups: `/home/hizal/trainingWeb/.runtime/new-computer-recovery/backups/20261125-100905-53029/`.
2. **Strict Isolation of Write-Based Testing:**
   - All PHPUnit tests ran exclusively against disposable MySQL database `company_training_testing` on an isolated Unix-socket MySQL 8.4 instance (`--skip-networking`), guarded by `Tests\TestCase::createApplication()` which aborts immediately unless `APP_ENV=testing`, database name ends in `_testing`, and `local`/`public` filesystem disks point outside `storage/app`.
   - All authenticated Playwright browser tests ran against a separate disposable database (`miros_ops_browser_20261125` / `ops_browser`) with isolated `LARAVEL_STORAGE_PATH`, `MAIL_MAILER=array`, `EXTERNAL_PAYMENTS_ENABLED=false`, and `PAYMENT_LIVE_ENABLED=false`.
3. **Zero Unapproved Schema Changes Introduced:**
   - All operational improvements in Sprints A–E were implemented cleanly on top of the existing `18`-migration schema without adding unapproved tables or destructive DDL.
   - Deferred certificate-versioning DDL remains **unapplied** pending MIROS policy approval.

---

## 2. Isolated Restore, Foreign-Key & Certificate File Integrity Verification

Validated against isolated restores (`restored_company_training` and `restored_company_training_staging`) and isolated staging migration rehearsal (`ops_migration_testing`):

- **Staging Migration Rehearsal (`staging-rehearsal.log`):**
  - Restored `company_training_staging` schema + `migrations` ledger into disposable `ops_migration_testing` and executed `php artisan migrate --force --no-interaction`:
    1. `2026_11_23_120000_extend_companies_for_verification_and_duplicate_control` — `DONE`
    2. `2026_11_23_180000_create_company_portal_tables` — `DONE`
    3. `2026_11_23_180100_extend_certificates_for_manual_upload_and_source` — `DONE`
    4. `2026_11_23_230802_create_registration_access_credentials_table` — `DONE`
- **Referential & File Integrity Audit (`integrity.txt` & storage diffs):**
  - `restored_company_training`: `73` foreign-key columns checked · **`0` orphan references** · `6` private certificate PDFs present (`0` missing, `0` hash mismatches).
  - `restored_company_training_staging`: `58` foreign-key columns checked · **`0` orphan references** · `1` private certificate PDF present (`0` missing, `0` hash mismatches).
  - Private/public/staging storage diffs before vs after sprint verification: **`0` bytes changed** (`storage-private.diff`, `storage-public.diff`, `storage-staging.diff` all `0` bytes).
- **Protected Database Row-Count Hash Verification:**
  - Zero business rows added, modified, or deleted in `company_training` or `company_training_staging` during operational hardening.

---

## 3. Rollback Procedure

1. **Code-Only Rollback (Zero DB Downtime):**
   - Because Sprints A–E introduced **zero** new database migrations on `company_training`, rolling back any code change requires only restoring the target files from `/home/hizal/trainingWeb/.runtime/operational-20261125-1Lxxsv/baseline/src` (or `post-codex-resume-checkpoint-20261125/main-after-codex.tar.gz`), rebuilding Vite assets (`npm run build`), and clearing Laravel caches (`./bin/php artisan optimize:clear`).
2. **Database Quarantine Restore (Disaster Recovery):**
   - Provision an empty quarantine schema, import the matching single-transaction `.sql` dump + `files.tgz` private storage archive, verify `0` orphan foreign keys and certificate SHA-256 hashes, and switch traffic only after explicit MIROS IT approval.
