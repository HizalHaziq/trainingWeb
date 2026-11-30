# Stage F1-S Database Preservation Report

**Verified Timestamp (UTC):** `2026-11-13T00:58:20+00:00` (baseline `2026-11-13T00:41:55+00:00`)  
**Tooling Used:** Strictly read-only [.runtime/f1-s/f1s_fingerprint.php](file:///home/hizal/trainingWeb/.runtime/f1-s/f1s_fingerprint.php) executing `SET TRANSACTION READ ONLY` raw PDO transactions (`ROLLBACK` on exit) over `127.0.0.1:33060`.  
**Evidence Files:** [preservation-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/preservation-summary.json), [cache-metadata.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/cache-metadata.json).

---

## 1. Host Recovered MySQL Instance Identity

| Field | Baseline (`00:41:55 UTC`) | Final (`00:58:20 UTC`) | Match |
|---|---|---|---|
| Hostname | `hizal-9006` | `hizal-9006` | `true` |
| TCP Port | `33060` | `33060` | `true` |
| Data Directory | `/home/hizal/trainingWeb/.runtime/new-computer-recovery/mysql-data/` | Identical | `true` |
| MySQL Version | `8.4.13` | `8.4.13` | `true` |

---

## 2. Schema & Row Integrity Verification (`company_training` & `company_training_staging`)

| Database | Tables Verified | Table Schema/Row/Checksum Diffs | Historical `held` Seat Reservations | Applied Migrations | `users` Table Digest (SHA-256) | `cache` Rows / Checksum | `sessions` Rows / Checksum |
|---|---:|---:|---:|---:|---|---:|---:|
| `company_training` | `46` | **`0`** (`[]`) | **`9`** (unchanged) | **`14`** (unchanged) | `4c0e3004ebd3f014f589c23572b486d509b2693259a4751d9d28e73b5f490052` | `17` / `399073464` | `20` / `286319430` |
| `company_training_staging` | `46` | **`0`** (`[]`) | **`1`** (unchanged) | **`14`** (unchanged) | `ffa633c8b8756f1add4f13a9f145e716462c754ff6444bdfda3c951e0e12625f` | `9` / `1953392606` | `5` / `85872185` |

---

## 3. Longitudinal Comparison Against Pre-F1 Baseline

- **`company_training_staging`:** `100%` identical (`46` tables, `0` diffs, `1` held reservation, `14` migrations) across pre-F1 legacy baseline (`00:16:58 UTC`), legacy final (`00:26:16 UTC`), and Stage F1-S (`00:58:20 UTC`).
- **`company_training`:** `45` of `46` tables are `100%` unchanged since pre-F1 legacy baseline (`00:16:58 UTC`), including all historical `seat_reservations` (`9` holds), `users`, `certificates`, `certificate_sequences`, `registrations`, `payments`, `audit_logs`, `sessions` (`20` rows), and `migrations` (`14` rows).
- **`company_training.cache` (Incident A Discrepancy Preserved Non-Destructively):** Retained unmodified at `17` rows, `CHECKSUM TABLE cache = 399073464` (shifted during the `[00:16:58, 00:26:16] UTC` window from `2712338478`; unchanged since `00:26:16 UTC`). Neither flushed nor tampered with during Stage F1-S.
- **No Unapproved F1 Assessment Tables on Recovered DBs:** Both recovered schemas remain strictly at `14` applied migrations (`assessment_*` tables remain isolated strictly in UAT `.runtime/f1-uat/`).
