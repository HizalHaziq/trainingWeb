# Stage F1-S Remaining Approvals & Admin-Privilege Actions

**Status:** All unprivileged Stage F1-S controls are implemented and verified. Any privilege-requiring OS user creation, Stage F1 UAT resumption, schema promotion, or production policy changes remain **NOT AUTHORIZED** and await explicit stakeholder / system-administrator approval.

---

## 1. Approval Boundary Summary

| Item | Current Status | Blocking Approval / Decision Needed |
|---|---|---|
| **ADM-01 — Optional Dedicated Unprivileged OS User (`f1uat`) for Kernel UID Separation** | **AWAITING ADMIN PRIVILEGE / APPROVAL** | Decide whether F1 UAT may resume under verified unprivileged `bwrap` confinement (`uat-jail` + `UatPreBootstrapGuard`) alone, or requires an OS administrator to create a separate system UID (`sudo`) owning the UAT runtime while restricting `/home/hizal/trainingWeb` from that UID. |
| **UAT-RESUME-01 — Resume Stage F1 Assessment & Browser UAT (`AUD-005`)** | **PAUSED / BLOCKED** | Explicit authorization to exit Stage F1-S freeze, boot ephemeral `mysqld` `33061` inside `uat-jail`, run remaining isolated PHPUnit + Playwright UAT (`8` journeys), and evaluate [f1-s-resume-uat-checklist.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-s-resume-uat-checklist.md). |
| **AUD-005 — Assessment Management Promotion (`company_training_staging` / `company_training`)** | **NOT AUTHORIZED** | Formal sign-off after F1 isolated UAT passes completely. |
| **AUD-007 — Certificate Versioning Schema Migration** | **SEPARATE SCHEMA APPROVAL REQUIRED** | Remains untouched and excluded from F1 / F1-S scope. |
| **AUD-010 — Historical Reservation Reconciliation** | **SEPARATE APPROVAL REQUIRED** | Remains untouched (`9` + `1` holds preserved). |

---

## 2. Exact Privileged Admin Commands (If Strict Cross-UID OS Separation Is Mandated)

These commands require `root` / `sudo` and were **NOT** executed during Stage F1-S:

```bash
# 1. Create a dedicated locked unprivileged UAT service user (no login shell, isolated home)
sudo useradd --system --user-group --create-home --home-dir /var/lib/f1uat --shell /usr/sbin/nologin f1uat

# 2. Ensure original repository, recovered mysql-data, storage, and .env* reject 'other' access
sudo chmod 0700 /home/hizal/trainingWeb /home/hizal/trainingWeb/.runtime/new-computer-recovery/mysql-data
sudo chmod 0750 /home/hizal/trainingWeb/storage
sudo chmod 0600 /home/hizal/trainingWeb/.env*

# 3. Provision separate UAT tree owned strictly by f1uat:f1uat (copied outside /home/hizal)
sudo install -d -o f1uat -g f1uat -m 0700 /srv/f1-uat /srv/f1-uat/app /srv/f1-uat/runtime /srv/f1-uat/mysql-data

# 4. Run future UAT strictly as user f1uat inside bwrap/systemd confinement:
#    sudo -u f1uat /usr/bin/bwrap ...
```

---

## 3. Incident Artifacts Disposition Decision

1. **Incident B (`storage/logs/laravel.log` `+1,892` bytes):** Preserved in place (`2,496,872` bytes). Decide post-programme whether to leave untouched for audit lineage or remove only the verified final `13`-line `[2026-11-13 00:24:52]` record via approved change control.
2. **Incident A (`company_training.cache` checksum `399073464`):** Preserved in place (`17` rows). Note that `company_training.cache` contains ordinary runtime framework/Boost/Roster/rate-limiter cache entries and was not artificially flushed.
