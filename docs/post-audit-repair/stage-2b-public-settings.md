# Stage 2B Public Website Settings Repair (AUD-009)

**Issue:** `AUD-009` — Saved website settings `company.registration_instructions` and `company.contact_info` do not display publicly  
**Status:** **RESOLVED**

---

## 1. Root Cause Analysis

1. `ManageSettings` saved both `company.registration_instructions` and `company.contact_info` into `site_settings`, and `SiteSetting::getCompanySettings()` returned them accurately.
2. However:
   - `PublicLayoutComposer` was only registered for layout/header/home/footer views — not `public.registration-confirmation` or `public.registration-status`.
   - None of the public Blade or Livewire views rendered `company.registration_instructions` or `company.contact_info`.
   - Inside `PublicTrainingRegistration`, the corporate sponsor payload property is already named `$company` (array), so passing site settings under `$company` would collide with form state.

---

## 2. Code Changes

- [AppServiceProvider.php](file:///home/hizal/trainingWeb/app/Providers/AppServiceProvider.php): Included `'public.registration-confirmation'` and `'public.registration-status'` in the `PublicLayoutComposer` view list.
- [PublicTrainingRegistration.php](file:///home/hizal/trainingWeb/app/Livewire/PublicTrainingRegistration.php): Passed `'registrationGuidance'` derived from `SiteSetting::getCompanySettings()['company.registration_instructions'] ?? ''` to avoid overriding the component's `$company` corporate form array.
- [public-training-registration.blade.php](file:///home/hizal/trainingWeb/resources/views/livewire/public-training-registration.blade.php): Displayed site-level registration guidance (`data-test="site-registration-guidance"`) alongside distinct per-programme notes (`data-test="programme-registration-instructions"`) on Step 1.
- [registration-confirmation.blade.php](file:///home/hizal/trainingWeb/resources/views/public/registration-confirmation.blade.php): Displayed site registration guidance inside Next Steps (`data-test="confirmation-registration-guidance"`).
- [home.blade.php](file:///home/hizal/trainingWeb/resources/views/public/home.blade.php): Rendered additional contact guidance inside `#contact` (`data-test="home-contact-assistance"`).
- [registration-status.blade.php](file:///home/hizal/trainingWeb/resources/views/public/registration-status.blade.php): Rendered `"Need registration assistance?"` block (`data-test="status-contact-assistance"`).

All rendered values use Blade auto-escaping (`{{ ... }}`), `whitespace-pre-line break-words`, and omit the container completely when trimmed values are empty (`trim(...) === ''`).

---

## 3. Automated & Browser Verification

- **Feature Suite:** [PostAuditPublicSettingsTest.php](file:///home/hizal/trainingWeb/tests/Feature/PostAuditPublicSettingsTest.php) (`4` tests):
  - `test_saved_registration_guidance_and_contact_assistance_render_across_public_destinations`
  - `test_empty_or_whitespace_settings_omit_containers_cleanly`
  - `test_html_and_script_payloads_in_settings_are_escaped_on_all_destinations`
  - `test_long_guidance_text_and_corporate_wizard_state_render_without_collision`
- **Playwright Browser Verification (Journey B, `127.0.0.1:8013`):**
  - Updated settings via `/admin/website-settings` and verified immediate reflection on `/`, `/registration/status`, Step 1 of `/trainings/{slug}/register/{session}`, and the live post-submission `/confirmation` page while preserving course-specific instructions.
  - Cleared both fields via `/admin/website-settings` and verified all four containers (`home-contact-assistance`, `status-contact-assistance`, `site-registration-guidance`, `confirmation-registration-guidance`) were omitted cleanly (`count() === 0`).
  - Screenshots captured in [journey-b-registration-guidance.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2b-screenshots/journey-b-registration-guidance.png) and [journey-b-confirmation-guidance.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2b-screenshots/journey-b-confirmation-guidance.png).
