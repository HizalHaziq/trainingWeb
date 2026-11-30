# Stage F1-P — Certificate PDF Inventory & Discrepancy Reconciliation

**Document ID:** `F1-P / Sections 8 & 9`  
**Scope:** Read-only reconciliation of certificate database rows (`company_training` & `company_training_staging`) against storage directories (`storage/app/private`, `storage/app/public`, `storage/app/staging/private`, `storage/app/staging/public`).  
**Safety Compliance:** Zero files modified, deleted, renamed, or regenerated. Zero private filenames, verification tokens, or participant PII included. Machine-readable summary written to [certificate-pdf-inventory-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-p/certificate-pdf-inventory-summary.json).

---

## 1. Executive Reconciliation Verdict

**DISCREPANCY DEFINITIVELY RESOLVED — ALL FOUR COUNTS MEASURE DIFFERENT POPULATIONS.**

- **`6`** = Actual historical certificate PDFs stored under `storage/app/private/certificates/*.pdf`, matching **6/6 issued certificate rows** in `company_training.certificates` (`0` missing, `0` unlinked).
- **`245`** = **All `.pdf` files across every subdirectory of `storage/app/private/` combined**: `6` certificate PDFs + `237` receipt PDFs (`storage/app/private/receipts/*.pdf`) + `1` training brochure PDF (`storage/app/private/trainings/*.pdf`) + `1` temporary Livewire PDF (`storage/app/private/livewire-tmp/*.pdf`).
- **`253`** = **All files of any extension under `storage/app/private/`**: `245` PDFs + `1` `.webp` + `6` `.json` files in `livewire-tmp/` + `1` `.gitignore` = `253`.
- **`1` (additional staging certificate)** = `company_training_staging` holds `1` issued certificate PDF cleanly separated under `storage/app/staging/private/certificates/*.pdf` (`10,497` bytes) via `.env.staging`'s `STORAGE_NAMESPACE=staging`.
- **`1 + 1` (orphaned legacy public PDFs)** = Two pre-Phase-8 orphaned certificate PDF copies (`10,494` bytes each, distinct SHA-256 prefix `a5756de31c51`, `mtime 2026-10-29 01:58:26 UTC`) remain untouched under `storage/app/public/certificates/` and `storage/app/staging/public/certificates/`.

### Root Cause of the Prior Misreporting

In `.runtime/f1-s/f1s_fingerprint.php` ([lines 151–157, 215](file:///home/hizal/trainingWeb/.runtime/f1-s/f1s_fingerprint.php#L151-L157)), the preservation tool scanned **all** files under `storage/app/private`, filtered every file ending in `.pdf` regardless of subdirectory (`certificates/`, `receipts/`, `trainings/`, `livewire-tmp/`), and named the JSON keys `certificate_pdf_count` (`$certPdfs`) — yielding `245`. Subsequent narrative wording in [uat-resume-01-preservation-report.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-preservation-report.md#L46) and [uat-resume-01-executive-report.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/uat-resume-01-executive-report.md#L27,L50) repeated `"245 PDFs"` / `"Historical Certificate PDFs: 245 PDFs"`. Those `245` PDFs remained 100% preserved, but `237` of them are payment receipts, not certificates.

---

## 2. Sanitized Certificate & Storage PDF Inventory Table

| Category | Relative Directory Pattern | File Count | PDF Count | Linked Certificate DB-Row Count | Distinct Verification Token Count | Distinct Certificate-Number Count | Potential Unlinked File Count | Potential Missing-File Count | Evidence Source | Confidence / Limitation |
|---|---|---:|---:|---:|---:|---:|---:|---:|---|---|
| **Production Issued Certificate PDFs** | `storage/app/private/certificates/*.pdf` | 6 | 6 | 6 (`company_training.certificates`) | 6 | 6 | 0 | 0 | Read-only MySQL (`33060`) + Python storage walk | **High** — `6/6` `status=valid`, `6/6` `training_completion_record_id` populated, `0` `previous_certificate_id`, `62,524` bytes total (`1` record has `download_count > 0`, `id=2` file mtime `2026-11-12 04:15:12Z`). |
| **Private Payment Receipt PDFs** | `storage/app/private/receipts/*.pdf` | 237 | 237 | 0 (`6` rows in `company_training.receipts`) | N/A | N/A | 231 receipt PDFs *(relative to `6` DB receipt rows)* | 0 | Read-only MySQL (`33060`) + Python storage walk | **High** — `237` receipts (`1,098,331` B) explain almost all of the `245` figure (`6+237+1+1`); `231` appear to be historical/pre-reset test artifacts. |
| **Private Training Brochure PDF** | `storage/app/private/trainings/*.pdf` | 1 | 1 | 0 (`1` brochure ref) | N/A | N/A | 0 | 0 | Python storage walk (`414` B) | **High** — Brochure PDF, included in `f1s_fingerprint.php`'s `.pdf` total (`245`). |
| **Livewire Temp Uploads** | `storage/app/private/livewire-tmp/*` | 8 | 1 | 0 | N/A | N/A | 8 *(temp artifacts)* | 0 | Python storage walk (`1 .pdf`, `1 .webp`, `6 .json`) | **High** — Leftover temporary Livewire upload staging files (`1` `.pdf` counted in `245`). |
| **Private Root Marker** | `storage/app/private/.gitignore` | 1 | 0 | 0 | N/A | N/A | 0 | 0 | Python storage walk | **High** — Explains `253 - 245 - 7 non-PDF temp files = 1` remaining file in `253`. |
| **Legacy Public Orphan Certificate PDF** | `storage/app/public/certificates/*.pdf` | 1 | 1 | 0 *(unreferenced)* | N/A | N/A | 1 | 0 | Python storage walk + SHA-256 comparison | **High** — Pre-Phase-8 `10,494` B PDF (`mtime 2026-10-29 01:58:26Z`, SHA-256 `a5756de31c51`); hash differs from private certificates. Left untouched. |
| **Public Non-PDF Assets** | `storage/app/public/{demo,instructors,trainings,.gitignore}` | 9 | 0 | N/A | N/A | N/A | N/A | N/A | Python storage walk | **High** — Public media images (`3 demo`, `1 instructor`, `4 training`) + `.gitignore`. Completes `storage/app/public` (`10` files). |
| **Staging Namespaced Certificate PDF** | `storage/app/staging/private/certificates/*.pdf` | 1 | 1 | 1 (`company_training_staging.certificates`) | 1 | 1 | 0 | 0 | `.env.staging` + [filesystems.php:3-8](file:///home/hizal/trainingWeb/config/filesystems.php#L3-L8) + storage walk + DB query | **High** — `.env.staging` maps `STORAGE_NAMESPACE=staging` to `storage/app/staging/private/` (`10,497` B, SHA-256 `ef8d8282b2c1`). Matches `1/1` staging row (`download_count > 0`). Same relative DB `file_path` string exists in `company_training` (requires separate namespace to avoid collision). |
| **Staging Receipt PDF & Marker** | `storage/app/staging/private/{receipts,.gitignore}` | 2 | 1 | 0 (`1` row in `company_training_staging.receipts`) | N/A | N/A | 0 | 0 | Python storage walk (`4,858` B receipt PDF) | **High** — Matches `1` staging DB receipt row. |
| **Staging Public Legacy Orphan PDF** | `storage/app/staging/public/certificates/*.pdf` (+4 demo/marker) | 5 | 1 | 0 | N/A | N/A | 1 | 0 | Python storage walk (`10,494` B, SHA-256 `a5756de31c51`) | **High** — Legacy pre-Phase-8 orphan copied when staging namespace was created; hash identical to `storage/app/public/certificates/` orphan. |

---

## 3. Additional Operational Findings & Future Controls

1. **Storage Namespace Collision Hazard During Any Misconfigured Boot:** Both `company_training.certificates` (`id=1`) and `company_training_staging.certificates` (`id=1`) store the **identical relative `file_path` value** (`certificates/<number>.pdf`). They stay separated on disk *only* because `.env.staging` sets `STORAGE_NAMESPACE=staging`, causing [config/filesystems.php:3-8](file:///home/hizal/trainingWeb/config/filesystems.php#L3-L8) to resolve `storage/app/staging/private/`. Any future staging or promotion target **must** enforce its own distinct `STORAGE_NAMESPACE` or dedicated application tree.
2. **Legacy Public Certificate Orphans (`a5756de31c51`):** Two `10,494`-byte certificate PDFs sit inside `public` disks (`storage/app/public/certificates/` and `storage/app/staging/public/certificates/`). If `php artisan storage:link` is active on a web server, files under `storage/app/public/` become HTTP-accessible by URL guessing. **Do not delete during F1-P** — schedule formal archival/removal audit outside public web storage before `G3` production cutover.
3. **Preservation Tool Label Correction Needed Later:** Future baseline comparisons should separate `certificate_pdfs` (`certificates/*.pdf`, count `6`) from `all_private_pdfs` (`245`) so future executive summaries never conflate payment receipts with legal completion certificates.
