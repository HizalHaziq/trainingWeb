# Stage 2C Database, Storage & Configuration Preservation Report

**Date:** 2026-11-13  
**Evidence File:** [stage-2c-preservation.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-preservation.json)

---

## 1. Fail-Closed Isolation Architecture Enforced

1. **CLI & PHPUnit Wrapper ([phpunit-stage2c.xml](file:///home/hizal/trainingWeb/.runtime/stage-2c/phpunit-stage2c.xml), [isolation.php](file:///home/hizal/trainingWeb/.runtime/stage-2c/isolation.php), [TestCase.php](file:///home/hizal/trainingWeb/tests/TestCase.php)):**
   - Bound strictly to `DB_DATABASE=company_training_testing` (`DB_USERNAME=training_test`), `LARAVEL_STORAGE_PATH=.runtime/stage-2c/storage`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=sync`, `CACHE_STORE=file`, `SESSION_DRIVER=file`, `PAYMENT_LIVE_ENABLED=false`, and `EXTERNAL_PAYMENTS_ENABLED=false`.
   - Verified with `14 / 14` negative tests blocking execution immediately if any forbidden DB, original storage path, `log`/`smtp` mailer, `database` queue/cache/session driver, or live/external payment key resolves ([stage-2c-guard-negative-results.txt](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-guard-negative-results.txt)).
2. **HTTP Browser Router ([router.php](file:///home/hizal/trainingWeb/.runtime/stage-2c/router.php)):**
   - Enforced identical fail-closed runtime assertions inside the ephemeral `127.0.0.1:8023` server (`/__isolation-report` confirmed `company_training_testing` & `array` mailer on startup).

---

## 2. Pre-Test Baseline vs Post-Test Integrity Diffs

| Protected Resource | Baseline Scope | Final Result | Explanation |
|---|---|---|---|
| `company_training` business & system tables (`45` of `46` tables) | Row `COUNT(*)` + `CHECKSUM TABLE` | **`0` diffs** | Untouched (`registrations`, `seat_reservations`, `payments`, `participants`, `certificates`, `attendance_records`, `users`, `site_settings`, `notification_outbox`, etc.) |
| `company_training.sessions` (`1` of `46` tables) | `count: 19` -> `count: 20` | **Explained external manual browse** | User's manual Chrome browsing on separate dev server `http://127.0.0.1:8000` (`task-62.log` at `2026-11-12 17:03:50–17:04:22`; `MAX(last_activity) = 2026-11-12 17:04:22`) created 1 normal web session row |
| `company_training_staging` (`46` tables) | Row `COUNT(*)` + `CHECKSUM TABLE` | **`0` diffs** | Unchanged |
| `storage/app/private` (`253` files) | File count, size, SHA-256 | **`0` diffs** | Original certificate & receipt PDFs unchanged |
| `storage/app/public` (`10` files) | File count, size, SHA-256 | **`0` diffs** | Unchanged |
| `storage/app/testing` | Directory absence check | **Absent** | Zero test leaks into project `storage/` |
| `APP_KEY`, `users` digest, `.env`, `.env.staging`, `composer.lock`, `package-lock.json`, `PRODUCT.md` | SHA-256 digests | **`0` diffs (`unchanged: true`)** | No secret, credential, dependency, or dependency lock modification |
| `database/migrations/` (`14` files) & Stage 2A proposals | Count & SHA-256 digest | **`0` diffs (`unchanged: true`)** | Stage 2A schema migrations remain unapplied & isolated |
| `storage/logs/laravel.log` | `2,491,224` bytes | **`0` byte change** | Stage 2C isolation prevented all log writes |
| External mail / Live Stripe / Host cron / Deploy | Guard & process verification | **None executed** | Zero customer emails, zero live/external Stripe calls, zero host timers installed, no deployment |
