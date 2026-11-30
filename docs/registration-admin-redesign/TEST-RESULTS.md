# Test & Browser Verification Results — Training Registrations Redesign

**Date:** `2026-11-27` (`Asia/Kuala_Lumpur`)  
**Isolated PHPUnit Database:** `company_training_testing` (socket-only MySQL 8.4, disposable storage)  
**Isolated Browser Database:** `miros_reg_redesign_after_20261127` (ephemeral server port `18772`, dropped on exit)

---

## 1. PHPUnit Automated Regression Suite

| Suite Scope | Tests | Assertions | Failures | Errors | Result |
| :--- | ---: | ---: | ---: | ---: | :--- |
| `tests/Feature/RegistrationAdminRedesignTest.php` (Focused redesign suite) | `5` | `156` | `0` | `0` | **PASS** |
| Related Registration & Hardening Suites (`RegistrationAdministrationTest`, `PostAuditRegistrationTransitionsTest`, `AdminStabilityTest`, `ProductionReadinessHardeningTest`, `CompanyRegistrationAndSelectionTest`) | `88` | `577` | `0` | `0` | **PASS** |
| **Full Application PHPUnit Suite (`vendor/bin/phpunit`)** | **`592`** | **`4,083`** | **`0`** | **`0`** | **100% PASS** |

### Verification Checklist (Items 1–20)

| # | Requirement Verified | Automated Coverage | Status |
| ---: | :--- | :--- | :---: |
| 1 | Training Registrations page loads (`HTTP 200`) | `RegistrationAdminRedesignTest`, `RegistrationAdministrationTest` | **PASS** |
| 2 | Correct navigation label (`Training Registrations`) & headings appear | `RegistrationAdminRedesignTest::test_navigation_label_headings_and_simplified_table_render_correctly` | **PASS** |
| 3 | Status tabs (`All`, `Pending Approval`, `Awaiting Payment`, `Confirmed`, `Completed`, `Cancelled / Rejected`) filter accurately | `RegistrationAdminRedesignTest::test_status_tabs_counts_search_and_all_filters_are_accurate` | **PASS** |
| 4 | Tab badge counts match real database records | `RegistrationAdminRedesignTest::test_status_tabs_counts_search_and_all_filters_are_accurate` | **PASS** |
| 5 | Unified search works (reference, participant name, company name, programme title) | `RegistrationAdminRedesignTest::test_status_tabs_counts_search_and_all_filters_are_accurate` | **PASS** |
| 6 | All 5 filters work (status, booking type, programme, MYT session date range, company verification state) | `RegistrationAdminRedesignTest::test_status_tabs_counts_search_and_all_filters_are_accurate` | **PASS** |
| 7 | Table rows display accurate applicant/company, sponsorship, multi-day MYT date, seats, and status | `RegistrationAdminRedesignTest::test_navigation_label_headings_and_simplified_table_render_correctly` | **PASS** |
| 8 | Long training programme titles wrap cleanly without horizontal overflow | Playwright `1366px` & `1440px` (`tableOverflow=0px`) | **PASS** |
| 9 | `Review Registration` opens the dedicated booking review screen (Sections A–F) | `RegistrationAdminRedesignTest::test_review_page_displays_sections_enforces_company_verification_separation_and_processes_decisions` | **PASS** |
| 10 | Company verification status badge and organization audit info display accurately | `RegistrationAdminRedesignTest` + `after-company-verification-separation-1440.png` | **PASS** |
| 11 | Pending company verification cannot be bypassed in UI or `BookingService::approve()` | `RegistrationAdminRedesignTest` (`BookingException` + `assertActionDisabled('approve')`) | **PASS** |
| 12 | Registration approval transitions bookings according to real payment/capacity rules | `RegistrationAdminRedesignTest`, `RegistrationLifecycleAndConcurrencyTest` | **PASS** |
| 13 | Registration rejection requires a reason and releases held seats | `RegistrationAdminRedesignTest`, `PostAuditRegistrationTransitionsTest` | **PASS** |
| 14 | Session seat capacity, confirmed occupancy, and holds remain accurate | `RegistrationAdminRedesignTest`, `AdminScheduleRedesignTest` | **PASS** |
| 15 | Payment states (`Pending`, `AwaitingPayment`, `Confirmed`, simulated guardrails) remain intact | `PaymentSecurityAndWorkflowTest`, `StripePaymentIntegrationTest`, `ProductionReadinessHardeningTest` | **PASS** |
| 16 | Unauthorized staff (`TrainingAdministrator`, `FinanceStaff`, read-only viewers) cannot approve or view restricted billing data | `RegistrationAdminRedesignTest::test_unauthorized_staff_cannot_approve_and_export_permissions_and_csv_safety_hold` | **PASS** |
| 17 | Export permissions (`reports.export`), `SafeCsv` formula sanitization, and `id_number` omission hold | `RegistrationAdminRedesignTest::test_unauthorized_staff_cannot_approve_and_export_permissions_and_csv_safety_hold` | **PASS** |
| 18 | Protected historical database records (`company_training` & `company_training_staging`) are untouched | Read-only MySQL row/table verification (`companies=6`, `users=19`, `registrations=25`, `certificates=6`, `company_coordinators=1`) | **PASS** |
| 19 | Public individual registration (`PublicTrainingRegistration`) still works | `RegistrationAdminRedesignTest`, `RegistrationBookingTest` | **PASS** |
| 20 | Company Portal employee registration (`company.trainings.register.submit`) remains functional | `RegistrationAdminRedesignTest`, `CompanyPortalTest` | **PASS** |

---

## 2. Real Chromium Playwright 5-Viewport Verification

Verified across `390×844`, `768×1024`, `1024×900`, `1366×860`, and `1440×900`:

- **Console Errors:** `0`
- **Uncaught Page Errors:** `0`
- **Overflow Failures:** `0`

| Verified Surface | `390px` | `768px` | `1024px` | `1366px` | `1440px` |
| :--- | :---: | :---: | :---: | :---: | :---: |
| `/admin/registrations` (`Training Registrations` list) | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| `/admin/registrations/{id}` (Review — Verified Company) | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |
| `/admin/registrations/{id}` (Review — Unverified Company) | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` | HTTP 200 · `0px` |

---

## 3. Code Style & Frontend Asset Build

- **Laravel Pint:** `vendor/bin/pint --format agent` -> `passed`
- **Vite Production Build:** `npm run build` -> `public/build/manifest.json` compiled cleanly (`1.49s`)
