# Stage F1-S Pre-Bootstrap Guard Specification (`UatPreBootstrapGuard`)

**Primary Module:** [.runtime/f1-uat-app/bootstrap/uat_prebootstrap_guard.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bootstrap/uat_prebootstrap_guard.php) (`596` lines, pure PHP, zero Composer/Laravel imports).  
**Integrated Entry Points:**
- Web Front Controller: [.runtime/f1-uat-app/public/index.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/public/index.php) (`UatPreBootstrapGuard::enforce('http')` before `maintenance.php` and `vendor/autoload.php`)
- Console CLI: [.runtime/f1-uat-app/artisan](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/artisan) (`UatPreBootstrapGuard::enforce('console')` before `vendor/autoload.php`)
- PHPUnit Test Runner: [.runtime/f1-uat-app/phpunit.xml](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/phpunit.xml) -> [.runtime/f1-uat-app/bootstrap/uat_phpunit_bootstrap.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bootstrap/uat_phpunit_bootstrap.php) (`UatPreBootstrapGuard::enforce('phpunit')` before `vendor/autoload.php`)
- Application Factory Backstop: [.runtime/f1-uat-app/bootstrap/app.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/bootstrap/app.php) (`UatPreBootstrapGuard::enforce('bootstrap')`)
- Provider Backstop: [.runtime/f1-uat-app/app/Providers/UatIsolationServiceProvider.php](file:///home/hizal/trainingWeb/.runtime/f1-uat-app/app/Providers/UatIsolationServiceProvider.php) (`UAT_PREBOOTSTRAP_VERIFIED === true` + `enforce('provider')`)

---

## 1. Enforced Pre-Bootstrap Invariants (Fail-Closed Exit `78` / HTTP `503`)

1. **Zero File Logging During Validation:**  
   Confirms `ini_get('error_log') === ''`, registers a scoped `set_error_handler` (upgrading `E_USER_ERROR`, `E_RECOVERABLE_ERROR`, `E_USER_WARNING`, `E_USER_DEPRECATED` to `ErrorException` and restoring on exit) plus a `register_shutdown_function` tracking `self::$inValidation` so uncaught pre-bootstrap fatals or early `exit()` calls abort via `UatPreBootstrapGuard::abort()`.  
   `abort()` safely writes a sanitized message to `STDERR` when defined (`fopen('php://stderr', 'wb')` under `cli-server` SAPI where `STDERR` is undefined) and sends `HTTP/1.1 503 Service Unavailable` + `text/plain` body in non-CLI SAPIs before exiting `78`.
2. **OS/Container Sandbox & Canonical Root:**  
   Requires `UAT_JAIL_ACTIVE === '1'`, non-symlink `/uat/app`, `realpath(__DIR__.'/..') === '/uat/app'`, and non-existence (`! file_exists() && ! is_link()`) of real host workspace paths (`/home/hizal/trainingWeb/.env`, `.env.staging`, `artisan`, `storage`, `storage/logs/laravel.log`, `mysql-data`, `root-client.cnf`).
3. **True Entry Script & CLI Flag Validation:**  
   Verifies `get_included_files()[0]` `realpath()` and `$_SERVER['SCRIPT_FILENAME']` against the strict UAT entry allowlist (`/uat/app/public/index.php`, `artisan`, `vendor/bin/phpunit`, `vendor/phpunit/phpunit/phpunit`, `server.php`). Rejects stale `bootstrap/cache/config*.php` or `routes*.php`. Extracts Artisan `--env` / `--env=` overrides and allows only `f1-uat` (`.env`) or `testing` (`.env.testing`).
4. **Effective Precedence Environment Resolution (`GPCS`-Safe):**  
   Parses the selected UAT env file and overlays all live process variables via `$_ENV`, `$_SERVER`, and `getenv()` (critical on PHP configurations with `variables_order = "GPCS"`). Rejects any env variable containing `/home/hizal/trainingWeb`.
5. **Storage, Symlink & Path Traversal Checks:**  
   - Verifies all 9 required `/uat/app/storage/...` directories exist as real non-symlink directories (`realpath === exact`).  
   - Requires `LARAVEL_STORAGE_PATH` to be explicit, non-empty, canonical `/uat/app/storage`.  
   - Walks every path segment from `/` downward rejecting `..` traversal, null bytes, non-absolute paths, and any intermediate symbolic link (`is_link()`). Confirms `public/storage` (if present) stays strictly inside `/uat/app/storage/`.
6. **Channels, Drivers, DB, External Transport & Forbidden `APP_KEY` Blocklist:**  
   - `LOG_CHANNEL` / `LOG_STACK` restricted to `single`/`daily`; `LOG_DEPRECATIONS_CHANNEL` empty/`null`; optional `LOG_*_PATH` checked inside `/uat/app/storage/logs`.  
   - `CACHE_STORE` and `SESSION_DRIVER` restricted to `file`/`array`; `DB_CACHE_*` / `SESSION_CONNECTION` must be empty.  
   - `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=33061`, `DB_DATABASE` strictly `company_training_f1_uat` (`f1-uat`) or `company_training_testing` (`testing`), `DB_USERNAME=f1_uat`, non-empty `DB_PASSWORD`, empty `DB_URL`/`DB_SOCKET`.  
   - `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`, `BROADCAST_CONNECTION` empty/`null`, `PAYMENT_PROVIDER=simulated`, `PAYMENT_MODE=simulated`, `PAYMENT_LIVE_ENABLED=false`, `EXTERNAL_PAYMENTS_ENABLED=false`, and all Stripe/Billplz/AWS/Resend/Postmark/Slack secret env vars strictly empty.  
   - Validates 32-byte `APP_KEY` format and compares `hash('sha256', $appKey)` against `FORBIDDEN_APP_KEY_SHA256` (one-way SHA-256 hashes only of real host keys + 1 synthetic canary digest `8eef0bede91c0b909d59d6bac09177c270ebc2582b8ea9ea232820e9df9f92fc` — zero plaintext keys in source).
