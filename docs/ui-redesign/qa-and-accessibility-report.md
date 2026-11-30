# QA, Accessibility & Automated Regression Report

All browser QA checks, axe-core accessibility audits, Vite production builds, Pint checks, and PHPUnit tests executed exclusively inside the Bubblewrap-isolated environment (`theme-jail`, `--unshare-all` for automated QA & tests, isolated MySQL `127.0.0.1:33063`).

---

## 1. Automated Playwright & axe-core Audit (`qa-before.json` vs `qa-after.json`)

Executed via:
`./.runtime/ui-theme/bin/theme-jail /preview/runtime/bin/with-mysql /preview/runtime/bin/run-qa {before|after}`

| Metric | Before (`qa-before.json`) | After Final Polish (`qa-after.json`) |
|---|---|---|
| **Captured Pages / Viewports** | 23 | **27** (added dark-mode public, dark-mode admin, mobile login, confirmation, HTTP 404) |
| **Horizontal Overflow (`scrollWidth > innerWidth`)** | 0 of 23 | **0 of 27** |
| **Interactive Targets `< 44px` (`smallTargets`)** | 72 across 12 captures | **0 of 27** (`72 -> 0`) |
| **axe-core Violations** | 2 rules (`definition-list`, `dlitem` on admin dashboard) | **0 across all 27 captures** |
| **Uncaught Page Errors (`pageerror`)** | 0 | **0** |
| **HTTP Request Failures (`>= 400`, excl. intentional 404 probe)** | 0 | **0** |
| **Browser Console Errors** | 0 | 1 (strictly Chromium's native HTTP 404 resource log while probing `/non-existent-preview-page` for `12b-public-error-404-1440`; 0 on all 26 non-error captures) |

### Key Responsive & Interactive Journeys Verified (`qa-after.json`)

- **Desktop dropdown navigation (`desktop_nav_dropdown_expanded`):** `true` (`<details open>` on Programmes menu)
- **Mobile navigation drawer (`mobile_nav_expanded`):** `true` (`390x844`)
- **Public 4-step training booking submission:** Navigated `/trainings/first-aid-and-cpr/register`, submitted valid synthetic participant booking, confirmed redirection to `/registration/confirmation/REG-...` (`11-public-confirmation-1440`)
- **Admin authentication & navigation:** Authenticated via `/admin/login`, landed at `/admin`, verified dashboard, trainings, registrations, attendance, completions, reports, and dark mode (`26-admin-dashboard-dark-1440`)
- **Viewports audited with zero overflow (`sw === iw`):** `1440x900`, `1024x768`, `768x1024`, `390x844`

### Summary of `smallTargets` Fixed (`72 -> 0`)

- Home & catalogue course card headings (`h3 a`), `View all courses` / `See all schedules` links, upcoming session links, `Reset all filters`, footer contact/support links (`min-height: 44px`).
- Breadcrumb links across Catalogue, Training Detail, and Registration Wizard (`min-width: 2.75rem; min-height: 2.75rem`).
- `Submit anonymously` checkbox (`#is_anonymous`) on Course Evaluation Survey (`size-11` / `44x44px` interactive `<input>` with centered `20x20px` custom visual checkmark).

---

## 2. Full PHPUnit Test Suite (After Final Edit)

Executed via:
`./.runtime/ui-theme/bin/theme-jail /preview/runtime/bin/with-mysql /preview/app/bin/php /preview/app/vendor/bin/phpunit`

- **Result:** `OK (457 tests, 2481 assertions)`
- **Duration:** `00:34.715`, Memory: `54.00 MB`
- **Failures / Skipped / Errors:** `0 failures, 0 skipped, 0 relaxed assertions`

*(Note during verification: An isolated PHPUnit XML configuration discrepancy in `.runtime/ui-theme-app/phpunit.xml` had inherited `<env name="STORAGE_NAMESPACE" value="testing" force="true"/>` alongside `.env.testing`, causing `ImmutableWriter` inside `Dotenv` to reject `Env::getRepository()->set(...)` in `PhaseThirteenSecurityTest::test_staging_storage_namespace_prevents_same_filename_overwrites`. Removing the redundant `phpunit.xml` `<env name="STORAGE_NAMESPACE" ... force="true"/>` line—matching `.runtime/f1-uat-app/phpunit.xml` while retaining `STORAGE_NAMESPACE=testing` in `.env.testing`—resolved it cleanly, after which the full 457-test suite passed completely.)*

---

## 3. Code Style, PHP Syntax & Asset Build Verification

- **Vite Production Build (`npm run build` inside `theme-jail`):** `vite v8.3.5`, 5 modules transformed, generated `manifest.json`, `app-BNb-4eNq.css` (`115.95 kB`), `theme-_cNOP3xL.css` (`734.19 kB`), and `app-D4GxJqVu.js` (`295.97 kB`) in `907ms`.
- **PHP Syntax Lint (`php -l`):** Zero syntax errors in `app/Models/User.php` and `app/Providers/Filament/AdminPanelProvider.php`.
- **Laravel Pint (`vendor/bin/pint --format agent`):** `{"tool":"pint","result":"passed"}` on all modified PHP files.
