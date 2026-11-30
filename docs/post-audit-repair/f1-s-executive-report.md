# Stage F1-S Executive Report — UAT Isolation & Preservation Safety Remediation

**Date:** 2026-11-13 (MYT / UTC+08:00)  
**Scope:** Safety-only remediation, root-cause forensics, verifiable OS/pre-bootstrap confinement, disposable canary testing, and preservation verification following the 13 November 2026 Stage F1 isolated UAT preservation incident (`AUD-005` paused).  
**Authorization Boundary:** No F1 assessment PHPUnit runs, Livewire UI checks, or Playwright browser UAT journeys were executed during Stage F1-S. Original host workspace files, `.env*`, recovered databases (`127.0.0.1:33060`), original `storage/`, certificate PDFs, and `storage/logs/laravel.log` were preserved unmodified without flushing, restoring, or truncating.

---

## 1. Executive Verdict

| Area | Stage F1-S Result | Details & Caveats |
|---|---|---|
| **Incident B (`storage/logs/laravel.log` `+1,892` bytes)** | **CONFIRMED ROOT CAUSE & REMEDIATED** | Laravel bootstrap order executed `LoadEnvironmentVariables` -> `LoadConfiguration` -> `HandleExceptions` before `RegisterProviders` (`UatIsolationServiceProvider`), appending `1,892` bytes (`13` lines) at `2026-11-13 00:24:52 UTC` (`08:24:52 MYT`). Remediated via pure-PHP pre-bootstrap fail-closed guard (`UatPreBootstrapGuard`) executing prior to `vendor/autoload.php`. |
| **Incident A (`company_training.cache` checksum shift)** | **UNCONFIRMED (`2712338478` -> `399073464`)** | Mandatory conclusion: **`ROOT CAUSE UNCONFIRMED — ORIGINAL PER-KEY BASELINE UNAVAILABLE`**. Legacy baseline recorded row count `17` and table checksum `2712338478` only. Post-incident read-only metadata proves row `roster:project:v3:14f8ebc8d2c9a18bba7de4f9d8db7dd5` (`basePath="/home/hizal/trainingWeb/"`, `TTL=3600s`) was written at `00:23:41 UTC` inside the `[00:16:58, 00:26:16] UTC` window while host `CACHE_STORE=database` was active, alongside `boost:mcp` cache writes at `00:16:10 UTC`. |
| **OS / Container Boundary (`bwrap 0.13.1`)** | **VERIFIED FOR JAILED PROCESSES** | Unprivileged `bwrap --unshare-all --tmpfs / --clearenv --remount-ro /` (`uat-jail`) masks `/home/hizal` with an empty `0555` directory, omits host `/tmp`, `/run`, `/var`, and `/root`, mounts host OS dirs read-only, and isolates loopback netns so host `127.0.0.1:33060` returns `ECONNREFUSED` and external egress returns `ENETUNREACH`. |
| **Privilege / Dedicated OS UID Separation** | **REQUIRES ADMIN APPROVAL (`sudo`)** | Because host account `uid=1000(hizal)` owns both `/home/hizal/trainingWeb` and `.runtime/f1-uat-app`, processes invoked *outside* `uat-jail` still share OS UID `1000` (though unjailed invocations of `.runtime/f1-uat-app` immediately fail closed in `UatPreBootstrapGuard` exit `78`). Exact `useradd` / ACL / unit remediation commands are documented in [f1-s-remaining-approvals.md](file:///home/hizal/trainingWeb/docs/post-audit-repair/f1-s-remaining-approvals.md). |
| **Pre-Laravel-Bootstrap Guard** | **VERIFIED (`20/20` NEGATIVE CASES PASS)** | Pure-PHP `UatPreBootstrapGuard::enforce()` enforces canonical `/uat/app` root, jail marker, invisible host paths, entrypoint allowlist, storage/log/cache/session/DB/mail/Stripe/APP_KEY SHA-256 blocklists, and shutdown/fatal trapping across `public/index.php`, `artisan`, `phpunit.xml`, `bootstrap/app.php`, and `UatIsolationServiceProvider`. All `20/20` negative canary tests passed with **`0` bytes** written to writable canary `laravel.log`. |
| **Original Data & Code Preservation** | **100% PRESERVED SINCE BASELINE** | Stage F1-S read-only SHA-256 and MySQL `SET TRANSACTION READ ONLY` comparison shows zero changes to all `46` `company_training` tables, all `46` `company_training_staging` tables, `17` cache rows, `9` + `1` historical holds, `14` active migrations, `253` private storage files (`6` certificate PDFs), `10` public storage files, `.env*` files, `671` tracked code/proposal/F1-UAT report files, and `2,496,872`-byte `laravel.log`. |
| **Stage F1 Assessment & Browser UAT (`AUD-005`)** | **REMAINS PAUSED / BLOCKED** | Isolated UAT infrastructure is hardened for jailed testing, but resuming Stage F1 UAT requires explicit authorization and decision on whether a `sudo`-created separate OS user is required prior to UAT resumption. |

---

## 2. Summary of Deliverables & Evidence

- **Reports:** Twelve `docs/post-audit-repair/f1-s-*.md` reports (this document plus incident analysis, cache/log investigations, isolation architecture, pre-bootstrap guard specification, 20-case negative test report, database/storage preservation reports, access-boundary verification, remaining approvals, and resume checklist).
- **Sanitized Evidence Artifacts ([evidence/f1-s/](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/)):**
  - [preservation-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/preservation-summary.json)
  - [negative-test-matrix.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/negative-test-matrix.json)
  - [cache-metadata.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/cache-metadata.json)
  - [log-discrepancy-metadata.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/log-discrepancy-metadata.json)
  - [access-boundary-summary.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/access-boundary-summary.json)
- **Secret Audit:** Verified `bin/audit-report-secrets --root /home/hizal/trainingWeb` returned `Credential scan: PASS` (`exit 0`).
