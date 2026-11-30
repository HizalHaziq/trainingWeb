# Isolation Boundary & Visual-Only Staging Promotion Plan

---

## 1. Host Preservation & OS-Level Sandbox Verification

All redesign engineering, Tailwind/Vite compilation, Playwright audits, and PHPUnit tests executed inside a disposable unprivileged **Bubblewrap (`bwrap`)** sandbox rooted in `.runtime/ui-theme-app` and `.runtime/ui-theme`:

1. **Filesystem Isolation (`theme-jail`):**
   - Masks `/home/hizal` with an empty read-only `0555` directory (`empty-ro`).
   - Binds only `.runtime/ui-theme-app` -> `/preview/app`, `.runtime/ui-theme` -> `/preview/runtime`, `.runtime/ui-theme/home` -> `/preview/home`, and read-only MySQL binaries -> `/preview/mysql-tools`.
   - Uses `--unshare-all`, `--clearenv`, and `--die-with-parent` for all automated Playwright QA (`run-qa`) and PHPUnit runs.
   - Only `--shared-net` is permitted for the manual localhost HTTP preview server (`http://127.0.0.1:8040`) while host files, `.env*`, sockets, and MySQL instances remain unreachable.
2. **Pre-Laravel-Bootstrap Fail-Closed Guard (`bootstrap/ui_theme_prebootstrap_guard.php`):**
   - Pure PHP check running before `vendor/autoload.php`, `Dotenv`, or Laravel initialization across HTTP (`public/index.php`), console (`artisan`), PHPUnit (`bootstrap/ui_theme_phpunit_bootstrap.php`), `bootstrap/app.php`, and service provider registration.
   - Verifies `THEME_JAIL_ACTIVE=1`, canonical `/preview/app` path, non-symlink `/preview/app/storage` targets, synthetic `APP_KEY` fingerprint mismatch against host keys, loopback `DB_HOST=127.0.0.1`, port `33063`, throwaway database names (`company_training_ui_theme` / `company_training_testing`), non-live payment/mail/queue drivers, and empty third-party credentials.
3. **Runtime Provider Guard (`App\Providers\UiThemeIsolationServiceProvider`):**
   - Enforces `Http::preventStrayRequests()` and replaces Stripe's HTTP client with a runtime fail-closed blocker.
4. **Dedicated Throwaway MySQL Instance:**
   - Bound strictly to `127.0.0.1:33063` with isolated `mysql-data` (`company_training_ui_theme` and `company_training_testing`), never touching host MySQL (`33060`) or `.runtime/ui-redesign` (`33062`).
5. **Preserved Host Fingerprints Verified Against `.runtime/ui-theme/baseline.json`:**
   - Captured via `./bin/php .runtime/f1-s/f1s_fingerprint.php capture .runtime/ui-theme/baseline.json` before edits (`company_training`: 46 tables, `company_training_staging`: 46 tables, certificate PDFs: 245, active migrations: 14, tracked tree entries: 671).
   - Verified `all_preserved: true` after completion (see final verification step).

---

## 2. Live Preview Usage (Disposed After Sign-Off)

When started via `.runtime/ui-theme/bin/serve-preview` under `theme-jail --shared-net`:
- **URL:** `http://127.0.0.1:8040` (public portal `/` and staff workspace `/admin/login`)
- **Synthetic Credentials:** Stored exclusively in the non-promoted local runtime file `.runtime/ui-theme/preview-credentials.json` (never copied into `docs/` or promoted to staging).

---

## 3. Visual-Only Staging Promotion Plan (38 Application Files + Vite Build)

When ready to promote the visual redesign into the main codebase / staging branch, **promote ONLY the 38 visual files below** and rebuild frontend assets.

### Files to Promote (Exact 38-File Visual Scope)

- **PHP Visual Configuration (2):**
  - `app/Models/User.php`
  - `app/Providers/Filament/AdminPanelProvider.php`
- **Brand SVGs (5):**
  - `public/images/brand.svg`
  - `public/images/favicon.svg`
  - `public/images/institutional-pattern.svg`
  - `public/images/public-logo.svg`
  - `public/images/training-fallback.svg`
- **CSS & Design Tokens (6):**
  - `resources/css/tokens.css`
  - `resources/css/institutional-tokens.css`
  - `resources/css/appearance.css`
  - `resources/css/app.css`
  - `resources/css/institutional.css`
  - `resources/css/filament/admin/theme.css`
- **Blade Layouts, Components, Errors & Emails (25):**
  - `resources/views/components/{portal-carousel,portal-header,public-layout,training-card}.blade.php`
  - `resources/views/emails/layout.blade.php`
  - `resources/views/errors/layout.blade.php`
  - `resources/views/admin/attendance-print.blade.php`
  - `resources/views/filament/pages/{manage-attendance,manage-completions,manage-settings,reports-page}.blade.php`
  - `resources/views/filament/widgets/{operations-quick-links,work-queue}.blade.php`
  - `resources/views/livewire/{public-training-registration,training-catalogue}.blade.php`
  - `resources/views/public/{certificate-verify,coming-soon,course-feedback,my-certificates,payment-checkout,payment-return,registration-confirmation,registration-status,training-media,training}.blade.php`
- **Optional Documentation Sync:** `DESIGN.md` (promote from `.runtime/ui-theme-app/DESIGN.md` only when promoting the visual files together).

### Preview-Only Files to **NEVER** Promote

Exclude all preview isolation artifacts from any commit or staging promotion:
- `app/Providers/UiThemeIsolationServiceProvider.php`
- `bootstrap/ui_theme_prebootstrap_guard.php`, `bootstrap/ui_theme_phpunit_bootstrap.php`, and preview hook diffs in `bootstrap/app.php`, `bootstrap/providers.php`, `public/index.php`, `artisan`
- `.env`, `.env.testing`, `phpunit.xml` preview port/guard overrides, `seed-preview.php`
- `.runtime/ui-theme/` and `.runtime/ui-theme-app/`

### Staging Verification & Rollback Steps

1. Apply the 38 visual files cleanly onto the target branch (`git diff --stat` confirms zero edits outside CSS, SVGs, Blade views, `AdminPanelProvider.php`, `User.php::getFilamentAvatarUrl()`, and `DESIGN.md`).
2. Run `vendor/bin/pint --dirty --format agent`, `npm ci && npm run build`, `php artisan view:clear`, and `php artisan test --compact`.
3. Smoke-check `/`, `/trainings`, `/certificates/verify/{token}`, `/admin/login`, `/admin`, and an HTTP 404 route on staging.
4. **Rollback:** If any regression appears, revert the single visual promotion commit (`git revert <commit>`) and rebuild Vite assets (`npm run build && php artisan view:clear`). No database migrations or data backfills exist to unwind.
