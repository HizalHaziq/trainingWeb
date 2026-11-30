# UAT-RESUME-01: Environment Preservation & Baseline Comparison Report

**Verified Timestamp (UTC):** `2026-11-13T01:58:52Z` (Pre-test baseline captured `2026-11-13T01:14:15Z`)  
**Comparison Tool:** [.runtime/f1-s/f1s_fingerprint.php](file:///home/hizal/trainingWeb/.runtime/f1-s/f1s_fingerprint.php)  
**Baseline Artifact:** [evidence/uat-resume-01/post-test-baseline.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/post-test-baseline.json)  
**Comparison Result:** [evidence/uat-resume-01/preservation-final-comparison.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/uat-resume-01/preservation-final-comparison.json)  
**Preservation Verdict:** **100% PRESERVED / ZERO HOST TAMPERING**  

---

## 1. Executive Preservation Proof

Every monitored host resource—including recovered MySQL databases on port `33060`, session and cache tables, certificate PDFs, private storage assets, and application logs—was fingerprinted before any UAT activity and compared immediately following all browser journeys, concurrency tests, and full PHPUnit execution.

```json
{
    "all_preserved": true,
    "company_training_diff_tables": [],
    "company_training_staging_diff_tables": [],
    "cache_diffs_count": 0,
    "storage_private_diffs": 0,
    "storage_public_diffs": 0,
    "certificate_pdf_diffs": 0,
    "env_diffs": 0,
    "tracked_tree_diffs": 0,
    "laravel_log_unchanged": true,
    "active_migrations_unchanged": true
}
```

---

## 2. Monitored Assets & Verified Metrics

| Monitored Host Resource | Baseline (Pre-UAT) | Final (Post-UAT) | Variance | Integrity Status |
|---|---:|---:|---:|:---:|
| **Recovered Database Instance** | MySQL `8.4.13` (Port `33060`) | MySQL `8.4.13` (Port `33060`) | 0 | **UNTOUCHED** |
| **`company_training` Tables** | 46 tables | 46 tables | 0 | **IDENTICAL** |
| **`company_training_staging` Tables** | 46 tables | 46 tables | 0 | **IDENTICAL** |
| **Historical Held Reservations** | 9 (`company_training`) | 9 (`company_training`) | 0 | **PRESERVED** |
| **Staging Held Reservations** | 1 (`company_training_staging`) | 1 (`company_training_staging`) | 0 | **PRESERVED** |
| **`company_training.cache` Rows** | 17 rows | 17 rows | 0 | **UNTOUCHED** |
| **`company_training.cache` Checksum** | `399073464` | `399073464` | 0 | **BIT-FOR-BIT IDENTICAL** |
| **Private Storage Files (`storage/app/private`)** | 253 files | 253 files | 0 | **PRESERVED** |
| **Public Storage Files (`storage/app/public`)** | 10 files | 10 files | 0 | **PRESERVED** |
| **Historical Certificate PDFs** | 245 PDFs | 245 PDFs | 0 | **PRESERVED** |
| **Host `laravel.log` Size** | 2,496,872 bytes | 2,496,872 bytes | 0 bytes | **ZERO LOG BYPASS** |
| **Host `laravel.log` SHA-256** | `614be1e2d259d9380272bed...` | `614be1e2d259d9380272bed...` | 0 | **BIT-FOR-BIT IDENTICAL** |
| **Active Host Migrations** | 14 migrations | 14 migrations | 0 | **UNMIGRATED** |
| **Tracked Git Source Files** | 671 files | 671 files | 0 | **UNCHANGED** |
| **Host `.env*` Files** | 13 files | 13 files | 0 | **IDENTICAL** |

---

## 3. Preservation Incident Historical Status

The earlier preservation incident of 13 November 2026 (Incident B, which added 1,892 bytes to `storage/logs/laravel.log` during unconfined artisan execution) remains documented and intact.

During this authorized **UAT-RESUME-01** phase:
- Zero additional bytes were appended to `storage/logs/laravel.log`.
- All UAT logs were strictly confined to `/uat/app/storage/logs/laravel.log` (located on disk at `.runtime/f1-uat-app/storage/logs/laravel.log`).
- All UAT database operations targeted only `company_training_f1_uat` and `company_training_testing` on port `33061`.
- No host commands, `sudo`, or external permissions were altered.
