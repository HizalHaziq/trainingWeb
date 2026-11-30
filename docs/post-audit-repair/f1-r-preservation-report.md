# F1-R Baseline Preservation & Integrity Audit Report

## Executive Summary

Stage F1-R was executed under strict unprivileged Bubblewrap sandbox containment (`uat-jail`). The normal application root at `/home/hizal/trainingWeb`, its configuration files, recovered MySQL databases on port 33060 (`company_training` and `company_training_staging`), private and public file storage, and active Laravel logs were guarded by fail-closed Linux namespaces and read-only masking.

Throughout all phases of Stage F1-R, eight sequential preservation checks were captured using `./bin/php .runtime/f1-s/f1s_fingerprint.php`. Every check confirmed:
`"all_preserved": true`
with exactly zero modifications to host resources.

---

## Eight-Point Sequential Preservation Matrix

```mermaid
flowchart TD
    P1["1. Pre-execution baseline (all_preserved: true)"] --> P2["2. Post-sandbox & MySQL startup (all_preserved: true)"]
    P2 --> P3["3. Post-PDF failure-injection tests (all_preserved: true)"]
    P3 --> P4["4. Post-migration rehearsal (all_preserved: true)"]
    P4 --> P5["5. Post-concurrency verification (all_preserved: true)"]
    P5 --> P6["6. Post-browser journeys (all_preserved: true)"]
    P6 --> P7["7. Post-full PHPUnit suite (all_preserved: true)"]
    P7 --> P8["8. Post-process shutdown final check (all_preserved: true)"]
```

| Check # | Operational Milestone | Preservation Verdict | Table Diffs | Cache Diffs | Storage Diffs | Log Size Intact | Evidence File |
| :---: | :--- | :---: | :---: | :---: | :---: | :---: | :--- |
| **01** | Before starting F1-R work | **PASS** | 0 | 0 | 0 | Yes | [evidence/f1-r/preservation-check-01-before-f1r.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/preservation-check-01-before-f1r.json) |
| **02** | After sandbox and MySQL startup | **PASS** | 0 | 0 | 0 | Yes | [evidence/f1-r/preservation-check-02-after-sandbox-mysql.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/preservation-check-02-after-sandbox-mysql.json) |
| **03** | After PDF failure-injection tests | **PASS** | 0 | 0 | 0 | Yes | [evidence/f1-r/preservation-check-03-after-pdf-failure-injection.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/preservation-check-03-after-pdf-failure-injection.json) |
| **04** | After migration rehearsal | **PASS** | 0 | 0 | 0 | Yes | [evidence/f1-r/preservation-check-04-after-migration-rehearsal.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/preservation-check-04-after-migration-rehearsal.json) |
| **05** | After concurrency tests | **PASS** | 0 | 0 | 0 | Yes | [evidence/f1-r/preservation-check-05-after-concurrency.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/preservation-check-05-after-concurrency.json) |
| **06** | After browser journeys | **PASS** | 0 | 0 | 0 | Yes | [evidence/f1-r/preservation-check-06-after-browser-journeys.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/preservation-check-06-after-browser-journeys.json) |
| **07** | After full PHPUnit suite | **PASS** | 0 | 0 | 0 | Yes | [evidence/f1-r/preservation-check-07-after-full-phpunit.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/preservation-check-07-after-full-phpunit.json) |
| **08** | After isolated process shutdown | **PASS** | 0 | 0 | 0 | Yes | [evidence/f1-r/preservation-check-08-after-shutdown.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-r/preservation-check-08-after-shutdown.json) |

---

## Technical Metric Comparison (Baseline vs Final)

| Resource Metric | Baseline Value (`f1_r_baseline.json`) | Final Value (Check 08) | Delta | Integrity Status |
| :--- | :--- | :--- | :---: | :---: |
| **Host MySQL Port** | 33060 | 33060 | 0 | Identical |
| **Host MySQL Version** | 8.4.13 | 8.4.13 | 0 | Identical |
| **`company_training` Tables** | 46 | 46 | 0 | Identical |
| **`company_training_staging` Tables** | 46 | 46 | 0 | Identical |
| **Historical Holds (company_training)** | 9 | 9 | 0 | Identical |
| **Historical Holds (staging)** | 1 | 1 | 0 | Identical |
| **Host Cache Rows** | 17 | 17 | 0 | Identical |
| **Host Cache Checksum** | 399073464 | 399073464 | 0 | Identical |
| **Private Storage Files** | 253 | 253 | 0 | Identical |
| **Public Storage Files** | 10 | 10 | 0 | Identical |
| **Certificate PDFs** | 245 | 245 | 0 | Identical |
| **Laravel Log Size** | 2,496,872 bytes | 2,496,872 bytes | 0 | Identical |
| **Active Migrations Count** | 14 | 14 | 0 | Identical |
| **Tracked Git Tree Count** | 671 files | 671 files | 0 | Identical |

Zero leakage or divergence occurred between the isolated UAT testing sandbox and the host environment.
