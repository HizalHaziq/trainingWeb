# Stage 2C Database Recovery Freshness Report (`AUD-014`)

**Date:** 2026-11-13  
**Issue:** `AUD-014 — Database recovery freshness verification`  
**Status:** **BLOCKED — AUTHORIZED LATEST OLD-DISK MYSQL SOURCE NOT ACCESSIBLE**

---

## 1. Recovery Artifacts & Disk Inventory Verified (Read-Only)

All checks below were executed strictly read-only without modifying recovered data or backups:

1. **Recovered Databases Running (`./bin/recovery-db` on `127.0.0.1:33060`):**
   - `company_training`: **`46` tables** (all `45` business/system tables unchanged during Stage 2C; `sessions` reflects normal manual browsing activity).
   - `company_training_staging`: **`46` tables** (`0` diffs across Stage 2C).
2. **Existing Local Backup Snapshot Directory (`.runtime/post-migration-stabilization/backups/`):**
   - Verified via `sha256sum -c SHA256SUMS`: all **8** checksummed files pass integrity (`company_training.sql` `534,725` bytes, `company_training_staging.sql` `193,597` bytes, `composer.json`, `composer.lock`, `package-lock.json`, `environment.tar.gz`, `storage.tar.gz`, `source.tar.gz`).
   - **Empty archive confirmed:** `old-mysql-volume.tar` is **`0` bytes** (`Nov 10 09:06`) and is **not** included in `SHA256SUMS`.
3. **Prior Recovery Evidence ([recovery-freshness.json](file:///home/hizal/trainingWeb/docs/full-system-audit/evidence/recovery-freshness.json) & [new-computer-recovery-report.md](file:///home/hizal/trainingWeb/docs/new-computer-recovery-report.md)):**
   - Documents that an older host volume `@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data` on `/dev/sda` was referenced during stabilization/audit, while local disk/mount inspection (`lsblk` + `ls /mnt /media`) shows `/dev/sda2` (`465.3G`, Btrfs) and `/dev/nvme0n1p3` (`552.4G`, NTFS) are **currently unmounted** and no external backup disk is attached under `/mnt` or `/media`.

---

## 2. Read-Only Maximum Timestamp Comparison Across Active Recovered Schemas

Direct read-only `MAX()` timestamp inspection inside MySQL:

| Table | `company_training` Max Timestamp | `company_training_staging` Max Timestamp |
|---|---|---|
| `registrations.updated_at` | `2026-10-30 16:02:36` | `2026-10-31 23:12:43` |
| `payments.updated_at` | `2026-10-30 16:02:36` | `2026-10-31 23:12:43` |
| `participants.updated_at` | `2026-10-30 15:58:41` | `2026-10-31 23:12:43` |
| `attendance_records.created_at` | `2026-10-30 16:02:42` | `2026-10-31 23:12:43` |
| `certificates.updated_at` | `2026-10-30 16:02:42` | `2026-11-10 07:07:36` |
| `audit_logs.created_at` | `2026-11-12 11:58:11` (post-recovery audit log) | `2026-11-10 09:11:40` |

**Interpretation:**
- `company_training` business records stop on **`2026-10-30 16:02:42`**, whereas `company_training_staging` includes additional synthetic/test records up to **`2026-10-31 23:12:43`** (plus `2026-11-10` migration/recovery entries).
- Without acquiring and mounting an authorized copy of the latest old-computer MySQL data directory (`Approval D`), **it cannot be certified that `company_training` is the newest historical snapshot**.

---

## 3. Exact Missing Prerequisite to Unblock Comparison

Require **Approval D** ([stage-2c-approval-requests.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/stage-2c-approval-requests.md#approval-d--old-database-acquisition)): operator authorization to read-only mount `/dev/sda2` (or supply an authorized signed archive from `@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data`), verify checksums, restore strictly into an isolated comparison schema (`company_training_old_compare`), and run read-only row/timestamp/relationship diffs without writing to `company_training`.
