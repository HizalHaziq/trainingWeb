# Stage 2D Old Database Recovery Request & Safety Plan (`Approval D — AUD-014`)

**Date:** 2026-11-13  
**Review Status:** **BLOCKED — AWAITING OWNER AUTHORIZATION (`Approval D`)**  
**Workspace Action Taken:** Strictly read-only evidence & block-device inspection; `/dev/sda2` remained unmounted and untouched.

---

## 1. Current Verified Recovery Baseline

Direct inspection on `2026-11-13` confirmed:
- Active `./bin/recovery-db` hosts `company_training` (`46` tables; max business `updated_at`: `2026-10-30 16:02:42`) and `company_training_staging` (`46` tables; max business `updated_at`: `2026-10-31 23:12:43`).
- Local archive directory `.runtime/post-migration-stabilization/backups/` passes `sha256sum -c SHA256SUMS` on `8` files (`company_training.sql` `534,725` bytes, `company_training_staging.sql` `193,597` bytes, etc.), while **`old-mysql-volume.tar` is `0` bytes**.
- Host storage check (`lsblk`, `ls /mnt /media`) shows `/dev/sda2` (`465.3G`, Btrfs) and `/dev/nvme0n1p3` (`552.4G`, NTFS) are **unmounted**, and no external backup media is mounted.
- Prior audit documentation ([recovery-freshness.json](file:///home/hizal/trainingWeb/docs/full-system-audit/evidence/recovery-freshness.json) and [new-computer-recovery-report.md](file:///home/hizal/trainingWeb/docs/new-computer-recovery-report.md)) identifies the historical source volume path as `@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data`.

**Limitations Statement:** Neither missing records nor complete current freshness can be proven or ruled out until an authorized read-only copy of the old MySQL volume is acquired and compared in isolation.

---

## 2. Authorized Read-Only Acquisition & Comparison Procedure (`Approval D`)

| Step | Control Requirement | Exact Safeguard |
|---|---|---|
| 1. Disk Identity Verification | Verify exact block device UUID/label/partition layout of `/dev/sda2` (`465.3G` Btrfs) or supplied physical backup drive before mounting | Compare partition UUID against owner-confirmed old workstation disk serial; abort on mismatch |
| 2. Strictly Read-Only Access | Operator mounts the specific partition/subvolume (`@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data` ONLY) strictly read-only | `mount -o ro,noexec,nosuid,nodev,subvol=@home` -> verify `ro` in `mount`; **zero access to personal Documents/Downloads/SSH/browser profiles** |
| 3. Copy Scope & Destination | Copy only the `trainingweb-mysql/_data` MySQL datadir (not `.runtime/post-migration-stabilization/backups/` which stays untouched) | Copy into owner-restricted `0700` staging path (e.g., `.runtime/stage-2d-old-mysql-ro/`) encrypted at rest / restricted permissions |
| 4. SHA-256 & Version Verification | Verify `sha256sum` manifest of copied `.ibd`/`ibdata1`/`#ib_16384_0.dblwr` and binlog/redo files; verify source MySQL version compatibility against local MySQL `8.4.13` (`datadir` upgrade check cleanly inside isolated container/instance) | Reject corrupted/partial copies; unmount source disk immediately after verified copy |
| 5. Isolated Restore | Boot a temporary read-only MySQL 8.4 instance pointing solely at the copy (on separate port e.g. `33069`), dump logically (`mysqldump`), and load into fresh isolated schema `company_training_old_compare` | **Never merge into or touch `company_training` or `company_training_staging`** |
| 6. Read-Only Diff & Privacy | Compare schema/migrations, `46` table row counts, `MAX(updated_at)`/`MAX(id)`, missing PK IDs, `registrations`/`payments`/`certificates`/`attendance_records` FK links, and storage file paths | **Redact all PII** (names, emails, NRIC, phones) in output discrepancy report; destroy `company_training_old_compare` and temporary datadir copy upon decision sign-off |

---

## 3. Exact Owner Decisions Needed

- **D1 — Proceed with old-disk read-only acquisition?** Authorize operator mount & narrow copy of `@home/hizal/.local/share/containers/storage/volumes/trainingweb-mysql/_data` into isolated comparison storage, **OR**
- **D2 — Formally waive old-disk recovery freshness check:** Acknowledge in writing that `company_training` (`2026-10-30`) and `company_training_staging` (`2026-10-31`) contain demonstration/pre-migration fixtures and that a clean company DB will be initialized for production (making old-disk recovery unnecessary).
