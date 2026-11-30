# Approval F1 — System & Data Preservation Report

**Verification Tool:** [fingerprint.php](file:///home/hizal/trainingWeb/.runtime/stage-2c/fingerprint.php)  
**Pre-F1 Baseline:** `.runtime/stage-2a/f1-baseline.json`  
**Post-F1 Comparison:** `.runtime/stage-2a/f1-preservation-final.json`

---

## 1. Database & Filesystem Integrity Results

| Protected Asset | Baseline | Post-F1 Verification | Diffs | Status |
|---|---|---|---|---|
| **`company_training` (46 tables)** | Captured SHA-256 table checksums & row counts | `46` tables verified | **`0` table diffs** (`[]`) | **PRESERVED** |
| **`company_training_staging` (46 tables)** | Captured SHA-256 table checksums & row counts | `46` tables verified | **`0` table diffs** (`[]`) | **PRESERVED** |
| **`storage/app/private`** | `253` files hashed | `253` files hashed | **`0` diffs** | **PRESERVED** |
| **`storage/app/public`** | `10` files hashed | `10` files hashed | **`0` diffs** | **PRESERVED** |
| **Active App / Routes / Config / Views / `.env*`** | Monitored via fingerprint & `find -newermt` | `0` files modified after `07:55:00` | **`0` diffs** (`[]`) | **PRESERVED** |
| **`database/migrations/`** | `14` active migration files | `14` active migration files | **`0` diffs** (`true`) | **PRESERVED** |
| **`APP_KEY` & Active Users Digest** | `2` SuperAdmin, `1` TrainingAdmin, `1` RegStaff, `1` FinStaff, `10` Participants | Identical SHA-256 digest (`true`) | **`0` account/password edits** | **PRESERVED** |
| **Laravel Active Application Log** | `2,494,980` bytes | `2,494,980` bytes | **`0` bytes written** | **PRESERVED** |

---

## 2. Confirmation of Isolated Footprint

Only files intentionally scoped to the isolated Stage 2A / F1 workspace changed during this phase:
- Prototype code & isolated tests in [docs/post-audit-repair/evidence/stage-2a-proposals/](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2a-proposals/)
- Isolated runtime harness, screenshots, and QA fixtures (`0600` JSON outside versioned docs) in `.runtime/stage-2a/` and [docs/post-audit-repair/evidence/f1-screenshots/](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-screenshots/)
- Post-audit Approval F1 reports (`f1-*.md`) in `docs/post-audit-repair/`

All isolated data mutations executed exclusively inside disposable database `company_training_stage2a_testing` (enforced by fail-closed `assertDisposableDatabase()` guards) and `.runtime/stage-2a/{storage,browser-storage}`.
