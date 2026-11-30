# Stage 2C Regression, Security & Journey Results

**Date:** 2026-11-13  
**Verified Stack:** PHP `8.5.12`, Laravel `13.39.0`, MySQL `8.4.13`, Filament `5.11.0`, Livewire `v4.4.8`, Stripe PHP SDK `22.0.1`, Stripe CLI `1.55.9`, PHPUnit `12.5.42`, Vite `v8.3.5`

---

## 1. Automated Verification Results (Observed After All Stage 2C Changes)

| Check | Command / Harness | Outcome | Details |
|---|---|---|---|
| **Full Application PHPUnit Suite** | `./bin/php vendor/bin/phpunit -c .runtime/stage-2c/phpunit-stage2c.xml --no-progress --log-junit .runtime/stage-2c/phpunit-final-junit.xml` | **PASS** | **`457 tests, 457 passed, 2,481 assertions`** (`0` errors, `0` failures, `0` skipped, `33.56 s`) |
| **Stage 2C New Automated Suites** | Included inside full Stage 2C run above | **PASS** | `Stage2cNotificationDeliveryTest` (`7` tests, `155` assertions), `Stage2cSchedulerReliabilityTest` (`3` tests, `39` assertions), `Stage2cStripeAndReadinessTest` (`2` tests, `16` assertions) |
| **Stage 2A Prototype Suite** | `./bin/php vendor/bin/phpunit -c .runtime/stage-2a/phpunit-stage2a.xml --no-progress` | **PASS** | **`11 tests, 11 passed, 107 assertions`** (`1,150 ms`; confirms Stage 2A isolated proposals intact & inactive in app) |
| **Fail-Closed Guard Negative Suite** | `.runtime/stage-2c/neg-test.php` (`14` cases) | **PASS** | **`blocked=14, unexpected_pass=0`** ([stage-2c-guard-negative-results.txt](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-guard-negative-results.txt)) |
| **Isolated Scheduler Rehearsal** | `./bin/php .runtime/stage-2c/scheduler-rehearsal.php` | **PASS** | `all_passed: true` ([stage-2c-scheduler-evidence.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-scheduler-evidence.json)) |
| **Isolated Chromium Browser QA** | `python3 .runtime/stage-2c/browser-verify.py` on `127.0.0.1:8023` | **PASS** | `all_passed: true`, `0` console errors, `0` page errors, `0` failed requests ([stage-2c-browser-verify-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-browser-verify-results.json)) |
| **Code Style (Laravel Pint)** | `./bin/php vendor/bin/pint --format agent` | **PASS** | Clean |
| **Vite Production Build** | `npm run build` | **PASS** | Built in `958 ms` ([manifest.json](file:///home/hizal/trainingWeb/public/build/manifest.json)) |
| **Composer Security Audit** | `./bin/composer audit --format=json` | **PASS** | `0` advisories, `0` abandoned |
| **npm Security Audit** | `npm audit --json` | **PASS** | `0` vulnerabilities across `142` packages |

*Testing Note:* Running filtered PHPUnit where `NotificationRenderingTest` (unseeded) executes ahead of `$seed = true` feature suites resets roles under Laravel's `RefreshDatabaseState`. Full unfiltered execution (`457/457`) ran cleanly with zero skips or relaxed assertions.

---

## 2. Required Integration Journeys (Section 25)

| Journey | Classification | Evidence & Scope Notes |
|---|---|---|
| **Journey 1 — Registration & local payment contract** | **PASS (LOCAL CONTRACT)** | PHPUnit payment suites + Chromium E2E registration, safe `External payment checkout is disabled.` guard ([journey-1-stripe-blocked-safely.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-screenshots/journey-1-stripe-blocked-safely.png)), unsigned webhook `400`, mocked Stripe checkout/webhook settlement & test receipt |
| **Journey 2 — Genuine Stripe-hosted TEST payment** | **BLOCKED** | No authenticated Stripe test account / `STRIPE_SECRET` / `STRIPE_WEBHOOK_SECRET` (**Approval A**) |
| **Journey 3 — Registration notification** | **PASS (LOCAL VERIFIED)** | All `14` notification types verified locally in `company_training_testing` (`MAIL_MAILER=array`) including Stage 2C `rebuildMailable()` repair |
| **Journey 4 — External sandbox email** | **BLOCKED** | Production/staging use `MAIL_MAILER=log`; no approved SMTP sandbox credentials or recipient allowlist (**Approval B**) |
| **Journey 5 — Reservation expiration** | **PASS** | `reservations:expire` verified with `Carbon::setTestNow` and isolated MySQL (`1` expired hold -> `cancelled`, second run idempotent `0`, `Confirmed` & `AwaitingApproval` preserved) |
| **Journey 6 — Scheduler reliability** | **PASS (ISOLATED)** | `schedule:list`, `schedule:run`, `Cache::lock('notifications:retry', 600)`, heartbeat, and `payments:reconcile` failure exit code `1` verified in isolation ([stage-2c-scheduler-evidence.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-scheduler-evidence.json)); host service blocked by **Approval C** |
| **Journey 7 — Database recovery comparison** | **BLOCKED** | Original old-disk MySQL volume unavailable / unmounted; `.runtime/.../old-mysql-volume.tar` is `0` bytes (**Approval D**) |
| **Journey 8 — Application regression (Stage 1, 2A boundary & 2B)** | **PASS** | Verified `AUD-001/002/003/004/006`, `AUD-008/009/016/017`, and inactive Stage 2A boundary across `457` PHPUnit tests and isolated Chromium verification ([journey-7-certificate-verify.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-screenshots/journey-7-certificate-verify.png), [journey-8-admin-certificates.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2c-screenshots/journey-8-admin-certificates.png)) |
