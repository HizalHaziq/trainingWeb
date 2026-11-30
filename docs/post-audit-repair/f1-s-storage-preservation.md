# Stage F1-S Storage, Source & Configuration Preservation Report

**Verified Timestamp (UTC):** `2026-11-13T00:58:20+00:00` (baseline `2026-11-13T00:41:55+00:00`)  
**Evidence Files:** [preservation-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/preservation-summary.json), [log-discrepancy-metadata.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/log-discrepancy-metadata.json).

---

## 1. Original Storage & Historical PDFs (`100%` Preserved)

| Storage Asset | Verified Count | Diffs (Baseline -> Final) | Breakdown / Notes |
|---|---:|---:|---|
| `/home/hizal/trainingWeb/storage/app/private` | `253` files | **`0`** | `certificates/`: `6` PDFs; `receipts/`: `237` PDFs; `trainings/`: `1` PDF; `livewire-tmp/`: `8` files (`6` JSON, `1` PDF, `1` WebP); `(root)`: `1` `.gitignore`. (`245` total `.pdf` files across `private/`). Matches pre-F1 count (`253`). |
| `/home/hizal/trainingWeb/storage/app/public` | `10` files | **`0`** | `100%` SHA-256 match across pre-F1, F1-S baseline, and F1-S final. |

---

## 2. Application Logs (`storage/logs/laravel.log`)

- **Baseline -> Final Stage F1-S Diffs:** **`0` (`laravel_log_unchanged: true`)**.
- **Size & Hash:** `2,496,872` bytes; SHA-256 `614be1e2d259d9380272bed3c680547f6b0273c4ea82fc2932da51056d4aa19e`.
- **Non-Destructive Status:** The `+1,892`-byte (`13`-line) `2026-11-13 00:24:52 UTC` append from Incident B remains intact and untouched, and bytes `0..2,494,979` retain SHA-256 `59545f4a29c7bb2e063ae035255c769ccdc22a6a02accffc4aabfb4ff0cd353c` (`0` tampering).

---

## 3. Original `.env*` Files & Key Hashes

All `13` workspace `.env*` files matched pre-test SHA-256 digests (`env_diffs: 0`). Selected key host files verified identical to pre-F1 digests:

| File | Bytes | File SHA-256 | `APP_KEY` SHA-256 Prefix (First 16 Hex Chars) |
|---|---:|---|---|
| `.env` | `2,169` | `e9f2a28158f56e9618c42366b1c61db7abcd7f9779376321f13e76faa744a97d` | `3d8a18d70fc9c5ba...` (matches pre-F1) |
| `.env.staging` | `2,434` | `64e162e1f22f2159af308b22121c2695aec062733511f18451109d854c3eb6d2` | `14323711ba3c04ba...` |
| `.env.testing` | `1,374` | `39884ade0f22a78291f2bdb0b3dca254477236e829d0db4feeb631cc6076cc2e` | `eb9479df681f39b2...` |

*(Isolated `.runtime/f1-uat-app/.env` and `.runtime/f1-uat-app/.env.testing` use distinct UAT `APP_KEY` values, `LARAVEL_STORAGE_PATH=/uat/app/storage`, `UAT_ISOLATED_ENV=f1-uat-bwrap-v2`, `DB_PORT=33061`, `DB_USERNAME=f1_uat`, and length-`0` payment/mail credentials.)*

---

## 4. Source Code, Migrations, Stage 2A Proposals & Prior F1-UAT Reports

- **`active_migrations` (`/home/hizal/trainingWeb/database/migrations/`):** `14` files, filename SHA-256 `939a81df68820a8d33008261c7be9539f2cfb0cf92752c941439b9d135a058fd` (`0` diffs; untouched since pre-F1).
- **`tracked_tree` (`671` files across `app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `tests/`, `storage/logs`, `storage/framework`, root manifests, `evidence/stage-2a-proposals/`, and historical `docs/post-audit-repair/f1-uat*`):** **`0` diffs (`tracked_tree_diffs: 0`)**.
- **Lingering UAT Processes:** Verified **none running** (`mysqld` `PID 4298` on `127.0.0.1:33060` is the sole running project MySQL daemon).
