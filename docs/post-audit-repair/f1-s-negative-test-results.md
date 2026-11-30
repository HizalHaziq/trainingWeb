# Stage F1-S Negative-Test Matrix & Fault-Injection Results

**Harness:** [.runtime/f1-s/run_negative_matrix.py](file:///home/hizal/trainingWeb/.runtime/f1-s/run_negative_matrix.py)  
**Evidence Output:** [negative-test-matrix.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/f1-s/negative-test-matrix.json)  
**Canary Design:** Original workspace paths and `127.0.0.1:33060` were never targeted. Tests ran inside unprivileged `bwrap --unshare-all` against read-only `.runtime/f1-uat-app`, read-only disposable `/uat/canary-targets/...` (`fake-original-app`, `fake-original-storage`, `fake-original-logs`, `fake-original-private`, `fake-recovered-db`), and a pre-seeded writable canary `/uat/app/storage/logs/laravel.log` (`64` bytes initial sentinel) proving guard failures append **`0` bytes** even when a writable `laravel.log` exists.

---

## 1. Execution Summary

- **Total Cases:** `20 / 20 PASSED` (`0` failed, `0` skipped)
- **Read-Only Canary Targets Preserved:** `True` (`100%` SHA-256 match before/after)
- **Writable Canary `laravel.log` Delta Across Pre-Bootstrap / Refusal Cases (`NEG-01..16`, `NEG-18..20`):** **`0` bytes** (`size = 64` -> `64`)
- **Host Original Files / DBs Touched:** `0`

---

## 2. 20-Case Matrix Results

| Case | Scenario Verified | SAPIs / Mechanism Tested | Result & Exit / Status Proof | Writable Canary Log Delta |
|---|---|---|---|---:|
| `NEG-01` | Empty `LARAVEL_STORAGE_PATH` | Jailed `artisan` | **PASS** — `exit 78` (`LARAVEL_STORAGE_PATH must be explicitly set`) | `0` B |
| `NEG-02` | Storage outside UAT sandbox (`/uat/canary-targets/...`) | Jailed `artisan`, `php -S` HTTP, `phpunit` | **PASS** — CLI `78`, HTTP `503 Service Unavailable`, PHPUnit `78` | `0` B |
| `NEG-03` | Symlinked storage & symlinked `LOG_SINGLE_PATH` | Jailed `artisan` (both env overrides) | **PASS** — `exit 78` (`traverses a symbolic link component`) | `0` B |
| `NEG-04` | `../` path traversal in `LARAVEL_STORAGE_PATH` & `LOG_SINGLE_PATH` | Jailed `artisan` (both env overrides) | **PASS** — `exit 78` (`disallowed '..' path traversal segment`) | `0` B |
| `NEG-05` | External `LOG_CHANNEL=syslog`, `LOG_STACK`, & external `LOG_SINGLE_PATH` | Jailed `artisan` | **PASS** — `exit 78` (`LOG_CHANNEL` / outside isolated storage) | `0` B |
| `NEG-06` | External `CACHE_STORE=database` & `DB_CACHE_CONNECTION` | Jailed `artisan` | **PASS** — `exit 78` (`CACHE_STORE must strictly be file or array`) | `0` B |
| `NEG-07` | External `SESSION_DRIVER=database` & `SESSION_CONNECTION` | Jailed `artisan` | **PASS** — `exit 78` (`SESSION_DRIVER must strictly be file or array`) | `0` B |
| `NEG-08` | Wrong `DB_HOST=192.0.2.55` | Jailed `artisan` | **PASS** — `exit 78` (`DB_HOST must strictly be 127.0.0.1`) | `0` B |
| `NEG-09` | Wrong `DB_PORT=33060` + `--unshare-net` | Jailed `artisan`, `php -S` HTTP, `phpunit` | **PASS** — CLI `78`, HTTP `503`, PHPUnit `78` | `0` B |
| `NEG-10` | Wrong `DB_DATABASE` (`company_training` / `fake_recovered_db` / poisoned `phpunit.xml`) | Jailed `artisan`, `php -S` HTTP, poisoned `phpunit.xml` | **PASS** — CLI `78`, HTTP `503`, poisoned PHPUnit `78`, `fake_recovered_db` `78` | `0` B |
| `NEG-11` | Missing/invalid `UAT_ISOLATED_ENV` marker | Jailed `artisan` | **PASS** — `exit 78` (`Missing or invalid UAT_ISOLATED_ENV`) | `0` B |
| `NEG-12` | External `MAIL_MAILER=smtp`, `PAYMENT_MODE=test`, non-empty `STRIPE_SECRET` | Jailed `artisan` | **PASS** — `exit 78` on both mail/payment & `STRIPE_SECRET` | `0` B |
| `NEG-13` | Forbidden synthetic 32-byte canary `APP_KEY` SHA-256 fingerprint | Jailed `artisan`, `php -S` HTTP, `phpunit` | **PASS** — CLI `78` (`Forbidden host/canary APP_KEY fingerprint`), HTTP `503`, PHPUnit `78` | `0` B |
| `NEG-14` | Invalid DB credentials (`DB_USERNAME=root`, empty `DB_PASSWORD`) | Jailed `artisan` | **PASS** — `exit 78` (`DB_USERNAME must strictly be f1_uat`) | `0` B |
| `NEG-15` | Unapproved entry point (`fault-rogue.php`, `php -r`), unsupported `--env=local` | Jailed `php` & `artisan` | **PASS** — all three `exit 78` | `0` B |
| `NEG-16` | Unhandled pre-bootstrap exception inside `runChecks()` | Fault overlay on `artisan` + `php -S` HTTP | **PASS** — CLI `78` (`F1S_CANARY_PREBOOTSTRAP_EXCEPTION`), HTTP `503` | `0` B |
| `NEG-17` | Post-validation bootstrap exception isolation (pre-Log `bootstrap/app.php` & post-Log `AppServiceProvider`) | Fault overlays in isolated canary storage | **PASS** — pre-Log threw (`exit 255`) with `0` B written; post-Log (`exit 1`) wrote `+1,464` B strictly to isolated canary `post-log-storage`, `0` B elsewhere | `0` B (`writable` log) |
| `NEG-18` | User fatal (`E_USER_ERROR`) & shutdown abort during `$inValidation === true` | Fault overlays on `artisan` + `php -S` HTTP | **PASS** — `E_USER_ERROR` CLI `78` + HTTP `503`; premature shutdown exit `78` (`Pre-bootstrap validation fatal guard triggered`) | `0` B |
| `NEG-19` | Unjailed host execution of `.runtime/f1-uat-app/artisan` & 5 disabled `bin/*` helpers | Direct host CLI + jailed `bin/*` | **PASS** — unjailed `artisan` exited `78` (`UAT OS/container jail is inactive`); all 5 disabled `bin/*` scripts exited `78` | `0` B |
| `NEG-20` | Direct OS bypass (writes to canary targets & host paths), TCP `33060`/egress probes, & MySQL grant isolation | Jailed Python VFS/socket probes + ephemeral canary `mysqld` (`33062`) | **PASS** — 5/5 canary writes `EROFS`; 3/3 masked host paths `ENOENT`; `127.0.0.1:33060` `ECONNREFUSED`; external `443`/`587` `ENETUNREACH`; `f1_uat` connect to `fake_recovered_db` rejected `1044`, cross-DB queries rejected `1044`/`1142`, canary `CHECKSUM TABLE` `977068598` unchanged | `0` B |
