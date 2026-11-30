# Current verification evidence

**Verified:** 2026-11-17 08:25 MYT  
**Target:** Isolated working copy at `.runtime/miros-portal-app` with sandbox runtime `.runtime/miros-portal` (Bubblewrap jail, dedicated MySQL port `33064`).  
**Boundary notice:** Verification establishes quality in the isolated preview only; it does not declare the application production-ready or authorize promotion/deployment.

---

## 1. PHP Syntax, Pint Style & Production Vite Build

| Check | Command Scope | Outcome | Observed Evidence |
|---|---|---|---|
| **PHP syntax lint (`php -l`)** | All PHP files in `app`, `bootstrap`, `config`, `resources/views`, `tests` inside `theme-jail` | **PASS** | `PHP_LINT_OK` (exit code `0`) |
| **Laravel Pint (`--test`)** | Modified presentation/service PHP files (`AdminPanelProvider.php`, `RegistrationStatusService.php`, `RequestPasswordReset.php`, `RegistrationResource.php`) | **PASS** | `4` files passed (`exit 0`) |
| **Vite production asset build (`npm run build`)** | `vite v8.3.5`, `@tailwindcss/vite`, `tailwindcss` (`package.json`) | **PASS** | Built in `1.05s`: `public/build/manifest.json` (`557 B`), `public/build/assets/app-Y6k4kgDv.css` (`113,371 B`), `public/build/assets/theme-DG1M7U05.css` (`736,013 B`), `public/build/assets/app-D4GxJqVu.js` (`295,971 B`) |

---

## 2. Full Isolated PHPUnit Regression Suite

- **Executed:** After final PHP, Blade, CSS, and Vite edits, inside `--unshare-all` `theme-jail` against isolated testing schema `company_training_testing` on port `33064`.
- **Report artifact:** `.runtime/miros-portal/phpunit-results.xml`
- **Result:** **`OK (476 tests, 2584 assertions)`**
  - Errors: `0`
  - Failures: `0`
  - Skipped: `0`
  - Execution time: `38.24s`
- **Historical comparison note:** The earlier mid-redesign snapshot (`457` tests, `31` failures) and historical F1-UAT `527`-test result are superseded/separate and are not reused as current evidence.

---

## 3. Automated Browser, Functional Journey & Accessibility Matrix (`Playwright` + `axe-core`)

- **Executed:** 2026-11-17 08:22 MYT inside `--unshare-all` `theme-jail` (`browser_qa.py --report-prefix browser-qa` against synthetic fixtures on `http://127.0.0.1:8046`).
- **Accessibility Engine:** Unfiltered `axe.run(document)` default rule set (zero exclusions or disabled rules).
- **Report artifact:** `.runtime/miros-portal/browser-qa-results.json`
- **Summary Metrics:**
  - **Checks executed:** `145`
  - **Passed:** **`145`**
  - **Failed:** **`0`**
  - **Unexpected HTTP errors (`>= 400`):** `0` (only the intentionally tested `403/404` guest download denial on `/certificates/CERT-2026-000001/download`)
  - **External requests outside `127.0.0.1`:** `0`
  - **Console warnings:** `0`
  - **Synthetic booking created & verified end-to-end:** `REG-01M7KE440HPAYKFSXQ2M5DBRRF`
  - **Owned certificate PDF downloaded & verified (`%PDF`):** `10,361` bytes

### Verified Functional & Responsive Coverage

1. **Public Page Matrix (`390px`, `768px`, `1024px`, `1440px` Light + Dark/Extra-Large variants):**
   - Homepage (`/`), Programme listing (`/trainings`), Programme details (`/trainings/road-safety-foundations`), Booking wizard (`/trainings/.../register/...`), Registration lookup (`/registration/status`), Certificate lookup (`/my-certificates`), Certificate verification (`/verify-certificate/{token}`), Privacy notice (`/information/privacy`), Terms of use (`/information/terms`), Staff login (`/admin/login`), and Feedback (`/training-feedback/{token}`) all passed reflow (`document.documentElement.scrollWidth <= innerWidth + 1`), `h1Count == 1`, zero broken images, loaded local `Portal Source Sans 3` font, MIROS Training Portal title branding, and `0` `axe-core` violations.
2. **Navigation & Appearance Persistence:**
   - Mobile hamburger disclosure opens, traps Escape key back to `Menu` button, maintains visible keyboard focus rings, and navigates to `/trainings`.
   - Appearance controls switch to `Dark` (`html.dark`) and `Extra large` (`data-font-size="extra"`), dismiss cleanly on `Escape` restoring trigger focus, and persist across route navigation.
3. **Training Discovery & Booking:**
   - Livewire search empty state, filter reset, category filter, and title sort operate without console errors.
   - Complete 4-step booking (`Session -> Participants -> Sponsorship -> Review`) enforces inline `aria-invalid="true"` errors, supports adding/removing group participants, accepts company sponsorship details, requires explicit legal consent checkboxes, and submits to `REG-*` confirmation (`Pending approval`, zero misleading `"Pay Now"` controls).
4. **Participant Verified Access (`My Registrations` & `My Certificates`):**
   - Single-use verification token grants access; reuse is rejected (`expired/invalid` alert).
   - `My Registrations` cleanly renders separate registration reference (`break-all`) and sponsorship labels (`Self sponsored` / `Company sponsored` without mid-word wrapping at `390px` or `768px`) alongside per-participant **Attendance**, **Completion**, and **Certificate availability** status badges/links.
   - `My Certificates` downloads the actual binary PDF (`%PDF`); `End secure session` terminates record visibility.
5. **Privacy, Role Segregation & Filament Administration (`390px`, `768px`, `1024px`, `1440px` Light + Dark):**
   - Unauthenticated `/admin` and `/registration/confirmation/*` redirect securely; unauthorized certificate download returns `403`/`404`; local preview delivery disclosure displays accurately on `/registration/status`.
   - Participant account sign-in on `/admin/login` is denied (`credentials do not match` / no Dashboard access).
   - Filament Admin Dashboard, Training Management, Registration Management, Attendance & check-in, Completions, Certificates, and Reports pass `0` `axe-core` violations after fixing WorkQueue list semantics (`definition-list`/`dlitem`), unique TableWidget pagination landmarks (`landmark-unique`), and table `Actions` headers (`empty-table-header`).
   - Training edit loads cleanly; Registration Approve modal (`Approve Registration`) traps focus and transitions company paid registration cleanly to `Awaiting payment`; isolated simulated payment receipt (`Simulate Payment Receipt`) confirms registration so Attendance `Present` recording (`08:22 MYT Manual`) and invalid check-in rejection (`Check-in failed`) pass end-to-end.
   - `/admin/certificates` view loads cleanly with existing backend policy preserved and deferred certificate reissue untouched.

---

## 4. Captured Screenshot Inventory (`.runtime/miros-portal/screenshots/after/`)

Total verified current-run screenshots: **`129` PNG files** (`0` `failure-*.png` files remaining).  
Key visually inspected screenshots covering every required view & workflow:

- **Public & Discovery:** `home-light-390.png`, `home-light-768.png`, `home-light-1024.png`, `home-light-1440.png`, `home-dark-1440.png`, `mobile-navigation-open-390.png`, `training-listing-light-390.png`, `training-listing-light-1440.png`, `training-search-empty-1440.png`, `training-category-filter-1440.png`, `training-details-light-390.png`, `training-details-light-1440.png`
- **Booking & Tracking:** `registration-step-1-1440.png`, `registration-validation-errors-1440.png`, `registration-step-2-1440.png`, `registration-step-3-1440.png`, `registration-step-4-1440.png`, `registration-confirmation-light-390.png`, `registration-confirmation-light-1440.png`, `registration-access-light-390.png`, `registration-access-light-1440.png`, `registration-access-local-delivery-notice-1440.png`
- **Participant Dashboard & Certificates:** `participant-dashboard-light-390.png`, `participant-dashboard-light-768.png`, `participant-dashboard-light-1024.png`, `participant-dashboard-light-1440.png`, `participant-certificates-light-390.png`, `participant-certificates-light-1440.png`, `certificate-verification-light-1440.png`, `training-feedback-light-1440.png`
- **Filament Administration & Appearance:** `staff-login-light-1440.png`, `participant-admin-access-refused-1440.png`, `admin-dashboard-light-390.png`, `admin-dashboard-light-1440.png`, `admin-dashboard-dark-390.png`, `admin-dashboard-dark-1440.png`, `admin-training-management-light-1440.png`, `admin-training-edit-1440.png`, `admin-registration-management-light-1440.png`, `admin-registration-approval-modal-1440.png`, `admin-registration-approval-modal-390.png`, `admin-registration-approved-1440.png`, `admin-attendance-light-1440.png`, `admin-attendance-recorded-1440.png`, `admin-completion-light-1440.png`, `admin-certificates-light-1440.png`, `admin-certificate-record-1440.png`, `admin-reports-light-1440.png`, `appearance-settings-dark-extra-large-390.png`

---

## 5. Sandbox Guard & Preservation Checkpoints

- **8 Negative Isolation Probes (`.runtime/miros-portal/guard-probes.json`):** `all_refused: true` (exit code `78` before Laravel bootstrap for host path, `company_training`, `company_training_staging`, non-`33064` port, host storage, SMTP, external payments, and async queues).
- **Pre/Post Integrity (`preservation.py compare --label after-tests` and `--label final`):**
  - `all_preserved: true`
  - `additional_normal_source_diffs`: `[]` (`2,233` protected normal entries)
  - `normal_top_level_diffs`: `[]` (`35` top-level entries)
  - `f1_file_diffs`: `[]` (`27,826` F1 entries)
  - `offline_recovered_datadir_diffs`: `[]` (`775` recovered datadir entries; server kept offline)

---

## 6. Deferred Features & Remaining Limitations

- **Deferred Features Remain Disabled:** Stripe live checkout, SMTP external delivery, continuous queues/schedulers, and certificate reissue activation remain inactive/untouched.
- **Content/Branding Provisional Notice:** All preview courses, venues, dates, and participant accounts are synthetic fixtures; organizational approval is still required for branding, approved contact details, privacy/terms copy, and historical `is_demo` cleanup.
- **Admin Users/Permissions Module:** No Users & Permissions management resource existed in the base panel (`admin/users`), so none was fabricated.
