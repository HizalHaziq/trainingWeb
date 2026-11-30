# MIROS-inspired public website redesign

Implemented and verified on 2 November 2026 (Asia/Kuala_Lumpur). The supplied screenshot guided the layout and visual hierarchy. The application retains its own company branding, database content and Laravel architecture. Nothing was publicly deployed and live payments remain disabled.

## Implemented

The public masthead now gives the existing company logo/name prominence, adds a functional secondary description, and provides schedule, registration-status and contact shortcuts. A new original geometric pattern sits behind the masthead and service directory. The main navigation is black with dark-text amber active/hover states, standard disclosure dropdowns and compact appearance controls. All destinations are existing named routes or real homepage sections. No language switcher or unimplemented FAQ/calendar feature was invented.

Company-managed banners lead the homepage in a wide carousel. Titles, descriptions, photographs, order, publication windows, links and demonstration labels still come from existing records. Desktop artwork is approximately 3:1; mobile puts the photograph above readable text. Previous/next, labelled slide selectors and explicit play/pause work by keyboard. Rotation starts paused, pauses on hover/focus and is disabled under reduced motion. Images retain their aspect ratio and have local fallbacks. With zero banners, visitors get a useful course-discovery fallback; one banner has no redundant rotation controls.

Three open shortcut columns follow the banner, using black circular line-icon emblems and blue links. They lead to training programmes, registration services and support. The search form, featured courses, category links, upcoming sessions, booking guide and company/contact sections remain available below.

Public catalogue, course details, registration, confirmation, checkout/status, tracking, certificates, feedback and information pages inherit the public palette, header and footer. Inputs have readable labels, 48px heights and strong borders; buttons use dark text on amber. Cards have restrained rectangular corners. The charcoal footer displays existing settings and working support/legal links.

Staff sign-in has limited matching accents. Full authenticated Filament workspaces retain their existing teal/navy palette, layout, permissions and controls. Error pages use matching colors while retaining their independent, database-free/Vite-free fallback layout.

## Verified corrections

- Company name/logo now follow saved settings in the masthead instead of a hardcoded display name. Unsafe configured logo URLs are refused; broken images have a fallback.
- Public icons no longer inherit the old generic placeholder background rule.
- Image fallback handling also checks an already-failed image during initialization, covering requests that fail before Alpine attaches its event handler. An intentionally blocked banner request verified the local fallback.
- The existing Source Sans 3 file is regular-only despite its former weight-range declaration. Public pages now use a genuine, locally hosted variable file from the same family. Existing workspace fonts remain unchanged.
- Confirmation deadlines now show an actual Malaysia date/time followed by literal `MYT`, instead of treating those letters as PHP date-format tokens. Visible status labels replace underscores with spaces. A regression covers the date boundary and text.
- Privacy/terms copy no longer claims that registration is entirely unimplemented. It accurately describes the demonstration and current test-payment limitations without asserting approved company legal terms.

## Verification

The verified starting baseline was **392 tests / 1,966 assertions**. Final result: **395 tests / 1,981 assertions**. Three meaningful regressions cover saved company identity/unsafe logo handling, conditional carousel controls, and literal MYT confirmation deadlines. No test was weakened or removed.

Browser evidence includes 128 public page cases across 16 surfaces × four widths × two themes, 27 interaction checks, and 36 larger-text/registration-step/admin checks. Native browser zoom was checked separately. Details and actual limitations are in [functional regression](miros-inspired-functional-regression.md) and [visual QA](miros-inspired-visual-qa.md).

The independent finish reviewer marked the reviewed visual scope **ship** after its two listed issues were resolved: malformed deadline text and incomplete dark-mode capture evidence. It did not certify the entire application or perform a production security assessment.

## Preservation and rollback

Both original databases retain their original business records. The preservation comparison found no unexpected changes; all 19 original image/font assets match their backed-up hashes. Existing logo imagery, course photos, banner records, prices, settings and financial transactions were not replaced. Actual browser submissions used a separate QA database and storage namespace, never development or staging.

A verified private rollback archive, consistent database dumps, checksums and the previous production build are in `.runtime/miros-theme/`. The source archive contains the pre-redesign Blade/CSS/JS and design documentation. Roll back individual source files and rebuild; avoid restoring a database dump over later company activity. The build was installed locally using new hashed files and an atomic manifest replacement, retaining previous assets during verification.

A complete changed/new file manifest is `.runtime/miros-theme/modified-files.json`. Main additions are `portal-header`, `portal-carousel`, `portal-shortcuts`, `institutional-tokens.css`, `institutional.css`, an original SVG pattern and the licensed variable font. Existing public layout/home/information/confirmation/error templates, appearance preload helper, carousel JS, app CSS, auth-only admin theme rules, tests and design documentation were updated. No controller, model, migration, payment service, webhook route or dependency file was changed.

## Remaining limits

Stripe remains under the existing Phase 13 credential containment. Browser checkout initiation fails safely without configured test credentials; no fresh hosted Stripe transaction was performed. The full mocked gateway/webhook/concurrency suite passes. Existing launch-authorization and recovery gates remain unchanged.

The automated accessibility checks and visual review support the inspected pages and states; they are not a formal WCAG certification, physical-device study or human supervisor acceptance. Company contact/legal content remains whatever the existing settings provide, including current fictional demonstration labels.
