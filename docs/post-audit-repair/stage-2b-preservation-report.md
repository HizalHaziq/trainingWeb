# Stage 2B Database & Storage Preservation Report

**Status:** **ALL ORIGINAL DATA & RECOVERED FILES INTACT (`all_preserved: true`)**  
**Evidence:** [stage-2b-preservation.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2b-preservation.json)

---

## 1. Isolation Architecture Enforced During Stage 2B

1. **Test Harness Isolation ([TestCase.php](file:///home/hizal/trainingWeb/tests/TestCase.php), [phpunit.xml](file:///home/hizal/trainingWeb/phpunit.xml)):**
   - Added fail-closed assertions in `TestCase::setUp()` blocking execution if a MySQL test connection points to `company_training` or `company_training_staging` or omits `_testing`, and blocking disk roots inside `storage/app/private` or `storage/app/public`.
   - Set `<env name="STORAGE_NAMESPACE" value="testing" force="true"/>` in [phpunit.xml](file:///home/hizal/trainingWeb/phpunit.xml), and isolated full Stage 2B runs under `.runtime/stage-2b/phpunit-stage2b.xml` pointing `STORAGE_NAMESPACE` cleanly inside `.runtime/stage-2b/storage`.
   - Verified `storage/app/` contains no leftover `testing/` directory after runs.
2. **Browser QA Isolation:**
   - Cloned disposable database `company_training_stage2b_browser_testing` from `company_training_staging` under dedicated DB credentials in `.runtime/stage-2b/env.json` (`0600`).
   - Served ephemeral Playwright requests via `.runtime/stage-2b/qa-router.php` on `127.0.0.1:8013` with per-request assertions preventing reads/writes against `company_training`, `company_training_staging`, or `storage/app/{private,public}`.

---

## 2. Integrity Verification Results

| Target Verified | Scope Checked | Pre-Edit vs Post-Edit Diffs | Result |
| :--- | :--- | :--- | :--- |
| `company_training` database | All `46` tables (`COUNT(*)` + `CHECKSUM TABLE`) | `0` diffs | **Unchanged** |
| `company_training_staging` database | All `46` tables (`COUNT(*)` + `CHECKSUM TABLE`) | `0` diffs | **Unchanged** |
| `storage/app/private` | All `253` files (size + SHA-256) | `0` diffs | **Unchanged** |
| `storage/app/public` | All `10` files (size + SHA-256) | `0` diffs | **Unchanged** |
| Protected project files | `.env`, `composer.lock`, `package-lock.json` SHA-256 | `0` diffs (`unchanged: true`) | **Unchanged** |
| Stage 2A isolated proposals | `docs/post-audit-repair/evidence/stage-2a-proposals/` + `database/migrations/` (`14` migrations) | Present, `0` schema migrations activated | **Preserved** |
| Documentation updated | [PRODUCT.md](file:///home/hizal/trainingWeb/PRODUCT.md) SHA-256 | Updated for `AUD-017` | **Updated as intended** |
