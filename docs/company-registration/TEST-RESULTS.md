# MIROS Training Portal — Company Registration & Selection Test Results

**Document Date:** 23 November 2026  
**System:** MIROS Training Portal (`/home/hizal/trainingWeb`)  
**Execution Environment:** Isolated Bubblewrap QA Sandbox (`.runtime/next-sprint/qa-shell`) · Socket-Only MySQL 8.4.13 (`.runtime/next-sprint/run/mysql.sock`) · PHP 8.5.13 · PHPUnit 12.5.42 · Playwright Headless Chromium  

---

## 1. Automated PHPUnit Test Summary

| Test Suite | Tests | Assertions | Failures / Errors | Time | Verdict |
|---|---:|---:|---:|---:|---|
| `tests/Feature/CompanyRegistrationAndSelectionTest.php` | `20` | `206` | `0` | `2.22 s` | **PASSED** |
| Registration & Privacy Regression Suites (`RegistrationBookingTest`, `RegistrationAdministrationTest`, `PostAuditRegistrationPrivacyTest`, `RegistrationLifecycleAndConcurrencyTest`, `PostAuditPublicSettingsTest`, `PhaseThirteenSecurityTest`) | `47` | `233` | `0` | `10.53 s` | **PASSED** |
| **Full Application PHPUnit Test Suite** | **`537`** | **`3,069`** | **`0`** | **`47.62 s`** | **PASSED (`100%`)** |

---

## 2. Detailed Coverage of Required Feature Test Scenarios (`CompanyRegistrationAndSelectionTest`)

| # | Requirement (Section 14) | Test Method | Assertions Covered | Result |
|---:|---|---|---|---|
| 1 | Selecting an existing verified company | `test_selecting_an_existing_verified_company` | Searches and selects verified company (`Plus Malaysia Berhad`), advances to Step 4 showing `Verified organization`, submits booking with `company_id`, sets `RegistrationStatus::AwaitingApproval`, creates zero duplicate `Company` rows | **PASS** |
| 2 | Searching for companies by partial name | `test_searching_for_companies_by_partial_name_and_hiding_private_details` | Matches partial name (`borneo highway`), excludes `pending_verification`, `rejected`, and `inactive` records, returns only `['id', 'name']` without leaking SSM, billing email, contact person, phone, or address | **PASS** |
| 3 | Creating a new company during registration with `pending_verification` | `test_creating_a_new_company_during_registration_with_pending_verification` | Submits new company via `"My company is not listed"`, sets `verification_status = pending_verification`, `submission_source = public_registration`, canonicalizes SSM (`202301044556`), normalizes legal/core name, hides unverified company from public search | **PASS** |
| 4 | Preventing duplicate company creation with same registration number | `test_preventing_duplicate_company_creation_with_same_registration_number` | Detects strong match across 12-digit SSM (`202101012345`), dual format (`202101012345 (123456-X)`), and legacy ROC (`123456X`), blocks duplicate creation in Step 3, and allows one-click selection via `useSuggestedCompany` | **PASS** |
| 5 | Detecting normalized-name duplicates | `test_detecting_normalized_name_duplicates_across_case_and_legal_suffix_variants` | Matches `"ABC Logistics Sdn. Bhd."`, `"ABC LOGISTICS SDN BHD"`, `"  abc   logistics   sdn. bhd. "`, `"ABC Logistics Sendirian Berhad"`, and `"ABC Logistics"` as strong duplicates of the same verified company | **PASS** |
| 6 | Handling possible duplicate submissions | `test_handling_possible_duplicate_submissions_and_flagging_for_staff_review` | Detects branch variation (`"ABC Logistics Johor Sdn. Bhd."`) as a `possible` match against `"ABC Logistics Sdn. Bhd."`, prompts warning, and upon confirmation creates `pending_verification` with `duplicate_review_flag = true` and `duplicate_of_company_id` | **PASS** |
| 7 | Rejecting invalid, nonexistent, or inactive company IDs | `test_rejecting_invalid_nonexistent_inactive_or_unverified_company_id_submissions` | Rejects nonexistent ID (`999999`), `pending_verification` ID, `rejected` ID, and `inactive` ID in both `BookingService::book()` and `PublicTrainingRegistration::selectExistingCompany()` | **PASS** |
| 8 | Rejecting unauthorized company approval actions | `test_rejecting_unauthorized_company_approval_actions_and_coordinator_escalation` | Verifies that a participant who selects or proposes a company never receives `companies.manage`, `CompanyPolicy::view`, `update`, `verify`, or `manageAsCompanyRepresentative` permissions | **PASS** |
| 9 | Preventing one company user from viewing another company's or colleague's records | `test_preventing_one_company_user_from_viewing_another_companys_or_colleagues_records` | Confirms Employee A sees only their own registration (never colleague B under the same company or user C under another company), and proves an unverified company's spoofed `billing_email` cannot trigger verification tokens | **PASS** |
| 10 | Concurrent new-company submissions | `test_concurrent_new_company_submissions_do_not_create_duplicate_records` | Confirms a second submission for an already-submitted `pending_verification` company blocks duplicate row creation and links safely to the single pending company record | **PASS** |
| 11 | Preserving participant details when switching between search and new-company modes | `test_preserving_participant_details_when_switching_between_search_and_new_company_modes` | Verifies multi-participant roster (`participants.0`, `participants.1`) is preserved intact when toggling between `existing` search and `new` company submission | **PASS** |
| 12 | Correct booking and seat-hold state for existing and new company registrations | `test_correct_booking_and_seat_hold_state_for_existing_and_new_company_registrations` | Verifies both existing-company and new-company bookings hold seats atomically (`ReservationStatus::Held`, `RegistrationStatus::AwaitingApproval`) and decrement available session capacity accurately | **PASS** |
| 13 | Compatibility with payment and company approval workflows | `test_compatibility_with_payment_and_company_approval_workflows` | Verifies end-to-end flow: new company submission -> `CompanyVerificationService::verify()` -> `BookingService::approve()` -> `AwaitingPayment` -> payment confirmation -> `Confirmed` + `Committed` seat reservation | **PASS** |
| 14 | Recurring annual registrations under the same verified company | `test_recurring_annual_registrations_under_the_same_verified_company_preserve_historical_snapshots` | Simulates 2025, 2026, and 2027 training cohorts under the same verified `company_id` while company contact person and name change across years; verifies each registration's `company_snapshot` preserves its historical values | **PASS** |
| 15 | Preserving historical registrations and certificates when company details change | `test_preserving_historical_registrations_and_certificates_when_company_details_change` | Issues a certificate for a corporate participant, then renames and deactivates the company; verifies historical registration snapshot and certificate validity remain intact | **PASS** |
| 16 | Staff approving a new company | `test_staff_approving_a_new_company_makes_it_available_in_public_directory` | Verifies `CompanyVerificationService::verify()` transitions `pending_verification` -> `verified`, records `verified_by` and `verified_at`, and exposes the company in `CompanyDirectoryService::searchVerifiedCompanies()` | **PASS** |
| 17 | Staff rejecting or requesting correction on a proposed company | `test_staff_rejecting_or_requesting_correction_on_a_proposed_company_preserves_linked_registrations` | Verifies `requestCorrections()` and `reject()` update company status while preserving linked registrations and seat holds, and blocks `BookingService::approve()` while the company is rejected | **PASS** |
| 18 | Staff resolving a duplicate company into an existing verified company | `test_staff_resolving_a_duplicate_company_into_an_existing_verified_company` | Verifies `CompanyVerificationService::resolveDuplicate()` re-associates registrations and participants to the target verified company, marks the duplicate proposal `inactive`, and allows registration approval | **PASS** |
| 19 | Audit log creation for all company lifecycle actions | `test_audit_log_creation_for_company_selection_submission_verification_rejection_and_duplicate_resolution` | Asserts immutable `audit_logs` records for `company.selected_for_registration`, `company.submitted_pending_verification`, `company.corrections_requested`, `company.verified`, `company.duplicate_resolved`, and `company.rejected` | **PASS** |
| 20 | Company search rate limiting and accessible selection markup | `test_company_search_rate_limiting_and_mobile_keyboard_accessible_selection_markup` | Verifies 45-req/min rate limit per client and asserts accessible `role="radiogroup"`, `role="listbox"`, `role="option"` ARIA attributes in Step 3 markup | **PASS** |

---

## 3. End-to-End Browser Verification & Screenshot Evidence

Browser verification was executed with Playwright Headless Chromium across `390x844` (mobile), `768x1024` (tablet), `1024x768` (laptop), and `1440x900` (desktop) viewports:

- **Scenario A (Existing Company Search & Selection):** Searched `"Borneo Engineering"`, selected `Borneo Engineering Solutions`, verified Step 4 `Verified organization` badge, submitted booking, and verified confirmation page.
- **Scenario B (New Company Submission):** Searched `"Kajang Mobility Systems"`, clicked `"My company is not listed — Register new company"`, completed new organization form for `Kajang Mobility Systems Sdn. Bhd.` (`202501066778 (1566778-K)`), verified Step 4 `Pending verification` notice, submitted booking, and confirmed `Pending company verification` badge and guidance on the confirmation page.
- **Scenario C (Duplicate Company Warning):** Entered `"ACME ENGINEERING"` / `202401099887` in `"My company is not listed"`, verified the duplicate warning alert and one-click `Select "Acme Engineering Sdn Bhd"` button.
- **Scenario D (Staff Company Verification in Filament):** Signed in to `/admin/companies`, verified `Kajang Mobility Systems Sdn. Bhd.` appears with `Pending verification` badge and `Public registration` source, verified the organization, and confirmed it appears in public company search.
- **Scenario E (Duplicate Resolution):** Submitted regional branch variation `Kajang Mobility Systems Johor Sdn. Bhd.`, verified `Possible duplicate` badge in Filament `/admin/companies`, resolved duplicate into `Kajang Mobility Systems Sdn. Bhd.`, and verified both registrations are linked to the verified company.
- **Scenario F (Recurring Registration Consolidation):** Confirmed both corporate registrations are consolidated under the single verified `Kajang Mobility Systems Sdn. Bhd.` record.
- **Multi-Viewport Layout & Console Check:** `0` horizontal overflow at `390px`, `768px`, `1024px`, and `1440px`; `0` console errors; `0` uncaught page errors.

### Captured Screenshots (`docs/company-registration/screenshots/`)
1. `docs/company-registration/screenshots/01-existing-company-search.png`
2. `docs/company-registration/screenshots/02-new-company-registration.png`
3. `docs/company-registration/screenshots/03-duplicate-warning.png`
4. `docs/company-registration/screenshots/04-pending-verification-message.png`
5. `docs/company-registration/screenshots/05-filament-company-review.png`
