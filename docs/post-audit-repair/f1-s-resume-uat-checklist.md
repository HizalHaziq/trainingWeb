# Stage F1-S Resume-UAT Pre-Flight Checklist

**Rule:** Do **NOT** execute F1 assessment tests or Playwright browser UAT until every box below is explicitly checked and authorization (`UAT-RESUME-01`) is granted.

---

## 1. Pre-Flight Verification Gates Before Unpausing Stage F1

- [x] **OS/Container Isolation Active:** [.runtime/f1-s/bin/uat-jail](file:///home/hizal/trainingWeb/.runtime/f1-s/bin/uat-jail) uses `bwrap --unshare-all --tmpfs / --remount-ro / --clearenv` with masked `/home/hizal`.
- [x] **Pre-Bootstrap Guard Deployed Across All Entrypoints:** [uat_prebootstrap_guard.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bootstrap/uat_prebootstrap_guard.php) enforced in `public/index.php`, `artisan`, `phpunit.xml` -> `uat_phpunit_bootstrap.php`, `bootstrap/app.php`, and `UatIsolationServiceProvider`.
- [x] **20-Case Canary Negative Matrix Verified:** `20/20` passed, `0` bytes appended to writable canary `laravel.log`, `100%` canary preservation ([f1-s-negative-test-results.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-s-negative-test-results.md)).
- [x] **Original Workspace & Recovered Databases Verified Intact:** `0` diffs across `company_training`, `company_training_staging`, `storage/`, PDFs, `.env*`, migrations, and `laravel.log` ([preservation-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/preservation-summary.json)).
- [x] **Secret Audit Clean:** `bin/audit-report-secrets --root /home/hizal/trainingWeb` outputs `Credential scan: PASS`.
- [ ] **Admin Decision Recorded on Dedicated `f1uat` OS User (`ADM-01`):** Stakeholder confirms either `sudo useradd f1uat` deployment or formal acceptance of unprivileged `bwrap` (`uid=1000`) boundary.
- [ ] **Formal Stakeholder Authorization Granted (`UAT-RESUME-01`):** Written instruction authorizing resumption of isolated F1 assessment tests and browser UAT.
- [ ] **Baseline Capture Immediately Prior to Resumed UAT:** Run `/home/hizal/trainingWeb/bin/php /home/hizal/trainingWeb/.runtime/f1-s/f1s_fingerprint.php capture` immediately before starting jailed `33061` UAT `mysqld`, noting host editor `boost:mcp` / `roster` cache status beforehand.

---

## 2. Mandatory Runtime Execution Pattern When Resumed

When `UAT-RESUME-01` is approved:
1. Run UAT disposable `mysqld` (`port=33061`, datadir `/uat/runtime/mysql-data`) and all UAT `artisan` / `phpunit` / `php -S 127.0.0.1:8031` / Playwright commands **inside the same `uat-jail` netns** (never as unjailed `php` on the host, where `UatPreBootstrapGuard` rejects execution with `exit 78`).
2. Keep Playwright / Chromium HTTP requests pointed strictly at `http://127.0.0.1:8031` inside the sandboxed netns (`--unshare-net`), leaving host `127.0.0.1:8000` and `127.0.0.1:33060` completely unreachable.
3. Capture post-UAT preservation diff using `f1s_fingerprint.php compare` and clean up the jailed UAT `33061` `mysqld` and `8031` HTTP server immediately upon completion.
