# Stage F1-S Cache Investigation — Incident A (`company_training.cache`)

**Subject:** Investigation of `company_training.cache` checksum change (`2712338478` -> `399073464`) during the `2026-11-13 00:16:58 UTC` to `00:26:16 UTC` Stage F1 window.  
**Investigation Method:** Strictly read-only SQL inside `SET TRANSACTION READ ONLY` PDO transactions against `127.0.0.1:33060` without booting `/home/hizal/trainingWeb` Laravel or invoking Laravel Boost MCP tools (`database-schema`, `last-error`, `tinker`), combined with read-only inspection of `laravel/roster`, `laravel/boost`, and `spatie/laravel-permission` source code.  
**Data Handling:** No `cache` table rows were flushed, modified, deleted, or restored. No sensitive payload contents are reproduced here; rate-limiter keys are represented only by SHA-256 digests and category.

---

## 1. Mandatory Forensic Conclusion

> **ROOT CAUSE UNCONFIRMED — ORIGINAL PER-KEY BASELINE UNAVAILABLE.**

Although strong code and timestamp provenance below links an in-place row update at `2026-11-13 00:23:41 UTC` to normal host-workspace tooling using `CACHE_STORE=database`, the legacy baseline ([baseline-legacy.json](file:///home/hizal/trainingWeb/.runtime/f1-uat/baseline-legacy.json)) recorded only the aggregate row count (`17`) and `CHECKSUM TABLE cache` (`2712338478`). Because prior per-key digests, values, and expiration integers were not preserved before the incident, it is cryptographically impossible to prove the pre-incident contents of all `17` rows or exclude any other concurrent in-place update within `[00:16:58 UTC, 00:26:16 UTC]`.

---

## 2. Observed Post-Incident `company_training.cache` Inventory (`17` Rows)

Verified unchanged between legacy final (`00:26:16 UTC`) and Stage F1-S (`00:41:55 UTC` and `00:58:20 UTC`): row count `17`, `CHECKSUM TABLE cache = 399073464`.

| Category | Count | Key Example / Prefix | Observed Expirations (UTC) | Notes |
|---|---:|---|---|---|
| `laravel_roster` | 3 | `company-training-cache-roster:project:v3:...` | `2026-11-13 01:23:41` (`84,956` B), `2026-11-10 02:03:59` (`84,956` B), `2026-11-02 02:15:09` (`88,544` B) | `ProjectManager::CACHE_TTL = 3600` (`1` hour). |
| `laravel_boost_mcp` | 3 | `company-training-cache-boost:mcp:database-schema:...` | `2026-11-13 00:16:30` (`19,959` B), `2026-11-12 03:38:55` (`8,027` B), `2026-11-12 03:38:54` (`2,041` B) | `DatabaseSchema` `TTL = 20` seconds. |
| `spatie_permission` | 1 | `company-training-cache-spatie.permission.cache` | `2026-11-13 00:27:39` (`3,671` B) | `config/permission.php` `TTL = 86400` (`24` hours); written `2026-11-12 00:27:39 UTC`. |
| `rate_limiter` | 10 | SHA-256 digests only (sanitized) | `2026-10-30 08:03–08:04` (`6` rows), `2026-11-12 03:59:08` (`4` rows) | `4` B or `13` B counter/timer rows (`staff-login`, `livewire-rate-limiter`, `payment_initiate`, `registration_submission`). |

Complete sanitized per-row metadata (SHA-256 key digests, key lengths, byte sizes, and expirations) is exported in [cache-metadata.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/cache-metadata.json).

---

## 3. Provenance Analysis & Host-Workspace Attribution Evidence

1. **Exact Incident-Window Timestamp on `roster:project:v3:14f8ebc8d2c9a18bba7de4f9d8db7dd5`:**  
   - Expiration is `1794533021` (`2026-11-13 01:23:41 UTC`).  
   - Subtracting `Laravel\Roster\ProjectManager::CACHE_TTL = 3600` seconds places the `Cache::remember()` write at **`2026-11-13 00:23:41 UTC` (`08:23:41 MYT`)**, inside `[00:16:58 UTC, 00:26:16 UTC]`.  
   - Its `84,956`-byte serialized `ProjectScan` payload records `basePath = "/home/hizal/trainingWeb/"`, identifying the scanned target as the normal host workspace rather than `.runtime/f1-uat-app` or `/uat/app`.  
   - Because `Cache::remember()` upserts by primary key, an update to an already existing row preserves total table count (`17 -> 17`) while changing `CHECKSUM TABLE cache`.
2. **Active Host `boost:mcp` / Editor Ecosystem Processes:**  
   - Live process inspection observed four `/usr/bin/php artisan boost:mcp` daemons (`PIDs 20455, 20836, 21505, 21618`) launched under parent `PID 2854` at `08:15–08:16 MYT` (`00:15–00:16 UTC`) in the host workspace.  
   - Another `boost:mcp` schema cache row (`19,959` bytes, `TTL = 20s`, `exp = 00:16:30 UTC`) was written at `00:16:10 UTC`, 48 seconds before baseline capture, confirming active DB-backed cache writes from host tooling while `.env` sets `CACHE_STORE=database` on `127.0.0.1:33060`.
3. **Why Isolated F1 UAT Processes Are Unlikely Directly Responsible for This Row:**  
   - Isolated UAT `.env` and `.env.testing` configure `CACHE_STORE=file` and `CACHE_STORE=array`, not `database`.  
   - `f1_uat@127.0.0.1` lacks privileges (`1044`) on `company_training` and cannot authenticate on port `33060` (`1045`), as recorded in [safety-baseline.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-uat/safety-baseline.json).  
   - No `roster:project` key exists in `company_training.cache` for `.runtime/f1-uat-app` or `/uat/app`.
   - **Residual Caveat:** During the `00:24:52 UTC` failure documented in Incident B, Laravel booted `.env` overrides in-process before aborting; even though `CACHE_STORE=file` was configured in UAT `.env`, the lack of per-key baseline hashes leaves **"ROOT CAUSE UNCONFIRMED — ORIGINAL PER-KEY BASELINE UNAVAILABLE"** as the only scientifically valid conclusion.

---

## 4. Operational Prevention Applied in Stage F1-S

1. **Future Read-Only Fingerprinting Captures Per-Row Cache Digests:**  
   `f1s_fingerprint.php` captures per-row `key_sha256`, `value_sha256`, `value_bytes`, and `expiration` (via `SET TRANSACTION READ ONLY`) for both `company_training` and `company_training_staging` so future diffs identify exact keys without guesswork.
2. **Pre-Bootstrap Cache & DB Lockout Inside `uat-jail`:**  
   `UatPreBootstrapGuard` rejects `CACHE_STORE=database`, non-empty `DB_CACHE_*`, host paths, and host MySQL ports before autoload/config/cache drivers load, while `bwrap --unshare-all` cuts TCP reachability to `127.0.0.1:33060` completely.
3. **Host Boost MCP Operational Note:**  
   Whenever strict static immutability verification on `company_training.cache` is required during future UAT windows, editor/IDE `php artisan boost:mcp` calls in `/home/hizal/trainingWeb` (`database-schema`, `last-error`, `tinker`) must not be executed during comparison windows unless host `boost:mcp` / `roster` cache activity is expected and accounted for separately.
