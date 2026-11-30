# Accessible website redesign — completion report

Completed 30 October 2026, Asia/Kuala_Lumpur. The baseline was captured on 29 October. Work continued in the existing Laravel 13 / Filament 5 / Livewire 4 project. No public deployment, framework migration or database reset occurred.

Public site: [Company Training](http://127.0.0.1:8000). Staff workspace: [Admin](http://127.0.0.1:8000/admin).

## What changed

The old site used 16px body text with many 12–14px descriptions, labels and actions; faint table placeholders and control borders; an autoplay banner-led opening; compressed course facts; and a dashboard containing numerous competing statistics. Mobile staff tables had little indication of additional columns.

The new homepage leads with a working course search, readable headline and clear actions. Complete course cards show category, description, date, location, duration, delivery, fee and availability. Cards prefer the next bookable date, using the existing eligibility rules. The dated session list, registration guide, manually controlled database banners and actual company settings provide distinct sections. Unsupported accreditation wording was removed. Fictional demonstrations remain labelled.

Catalogue filters now sit above their results. Detail pages place session choices before the longer curriculum and retain galleries, instructors, brochures and private previews. Registration keeps its four-step Livewire workflow, group attendees and company sponsorship, with larger controls, explicit field associations, linked errors, a validation summary and focus on the new step heading. Back/Review preserve entered values.

The staff dashboard now provides labelled quick actions, a small set of authorized work counts, review items, upcoming sessions and recent registrations. Counts use available records, including “Participant records” rather than inventing an active-person status. Detailed financial figures moved to Payments; the registration chart moved to Reports with a structured screen-reader alternative. Financial calculations were retained. Native Filament forms, actions, policies and confirmations remain in use. Navigation groups follow staff tasks. Table filters are visible above results; missing values are labelled; references wrap; columns retain a readable minimum width; overflowing tables have a visible scrolling instruction and keyboard focus.

Payment, status, feedback, certificate, login/reset and attendance-print interfaces share the new typography and palettes. Standard 403, 404, 419, 429, 500 and 503 views also provide reading controls and safe next steps, without querying the database or depending on the Vite manifest. The 500 view applies to non-debug responses; framework debug traces remain available in development. One existing certificate access defect was repaired: the verifier returns an email string, so the controller now stores that string rather than reading an object property. A regression checks access and token reuse protection.

## Typography and preferences

Atkinson Hyperlegible Next is served locally as a 48,188-byte variable WOFF2, with local Source Sans 3 and system fallbacks. Its cmap contains 362 code points; no characters in the checked Blade source or current database dump were missing. This does not claim universal Unicode coverage. Font licenses are included under `public/fonts/`. The source is the [Atkinson project](https://github.com/googlefonts/atkinson-hyperlegible-next) and [Adobe Source Sans](https://github.com/adobe-fonts/source-sans).

| Role | Normal setting |
| --- | --- |
| Body and input content | 18px |
| Public navigation, labels and buttons | 18px |
| Staff labels, buttons and table content | approximately 17–18px |
| Descriptive text | at least 16px |
| Page / section headings | approximately 30–42px / 24–30px |
| Paragraph line height | 1.6 |

Normal, Large and Extra large set the root to 112.5%, 125% and 137.5%: 18, 20 and 22px with the usual browser default. Rem sizing respects browser font preferences. No transform or CSS zoom implements text resizing.

A synchronous shared head script applies preferences before styled content paints. Light/Dark/System uses Filament 5’s `filament:theme:mode` key, native `theme-changed` event and Alpine theme store; text uses `training:font-size`. OS changes, cross-tab updates and Livewire navigation are handled. When storage is denied, an in-memory compatible store keeps both the public controls and native Filament behavior usable; that fallback does not persist across full page loads. No authentication data is stored by this manager.

Text samples: [Normal](../.runtime/accessibility-redesign/review/font-normal.png), [Large](../.runtime/accessibility-redesign/review/font-large.png), [Extra large](../.runtime/accessibility-redesign/review/font-extra.png).

## Palettes and contrast

Light uses `#F7F9FC` ground, white surfaces, navy text and deep teal actions. Dark uses `#111C29` ground, `#203043` surfaces, pale text and `#70D5B9` actions with dark text. Borders were strengthened from the proposed palette. Focus uses blue (`#145CBE`) or pale blue (`#9BC5FF`), with a visible offset. Success, warning, error and information each have semantic foreground/fill pairs and textual labels.

| Pair | Foreground / background | Calculated contrast |
| --- | --- | --- |
| Light body | `#172B44` / `#F7F9FC` | 13.59:1 |
| Light secondary | `#344B64` / `#FFFFFF` | 8.99:1 |
| Light primary button | `#FFFFFF` / `#176B5B` | 6.38:1 |
| Light control border | `#77889C` / `#FFFFFF` | 3.63:1 |
| Dark body | `#F1F6FC` / `#111C29` | 15.82:1 |
| Dark secondary | `#D4DFE9` / `#203043` | 9.92:1 |
| Dark primary button | `#111C29` / `#70D5B9` | 9.74:1 |
| Dark control border | `#879AB0` / `#203043` | 4.65:1 |

These are representative token pairs. Actual rendered pages and states were also scanned; a token calculation alone does not establish WCAG conformance.

## Actual verification

| Check | Result |
| --- | --- |
| Fresh baseline | 354 tests, 1,820 assertions |
| Final full PHPUnit suite | **366 passed, 1,884 assertions**, 32.32s |
| Persistent Playwright regressions | **9 passed** |
| Normal-text browser/axe matrix | **512 checks**: 58 routed surfaces plus six error views × four widths × two themes |
| Extra-large-text matrix | **256 passed**: the 58 routed surfaces and six error views at 390 and 1440px in both themes; no page overflow or clipped checked text |
| Genuine browser zoom | 30 checks across homepage, catalogue, registration, dashboard and training list: 100%, 200%, 400%, both themes |
| Final table-width reflow sweep | 116 checks passed at 390px / 22px text in both themes |
| Additional Billplz sandbox display states | 8 checks; HTTP 200, no axe violations or JavaScript errors |
| Workflow/state checks | Group/company wizard, retained values, step focus, populated certificate portfolio, rating selection, both chart themes and 22px chart text, confirmation focus/Escape and native required-field validation passed; approval/payment record and approval-dialog axe checks also passed |
| Loading and broken-image recovery | Livewire feedback at 500ms simulated network latency and a deliberately blocked image fallback passed |
| Vite production build | Passed, including final staged output installed with an atomic manifest replacement |
| Composer strict validation / installed platform | Passed |
| Pint | Explicit changed-PHP formatting and required dirty pass completed |
| Hallmark | 0 open FAIL, 0 open REFLEX, 0 WARN; brief-specific waivers recorded |
| Impeccable static detector | 0 blocking anti-patterns; advisory notes retained in the log |

The current host is PHP 8.5.12 on Arch/CachyOS, with Chromium 156.0.8078.47. The widths were **390, 768, 1024 and 1440px**. Headful Chromium under Xvfb received native keyboard zoom commands; recorded device pixel ratios were 2 and 4, with a 360px CSS viewport at 400% on a 1440px window. This was browser zoom, not CSS zoom or CDP pinch scaling.

Axe-core 4.10.3 checked applicable WCAG A/AA tags on the 58 prepared routed surfaces and six standard error views. The 58-page matrix has **zero reported violations, unhandled page errors or failed network requests**. The error views returned their expected 403/404/419/429/500/503 statuses with zero axe violations or script errors. Manual checks covered visible focus, skip navigation, menu Escape/focus return, native dialog focus containment, horizontal keyboard scrolling, readable labels, retained wizard values, selected ratings, image recovery and the chart alternative. Screen-reader-only search labels were excluded from visual clipping measurements, retaining the raw measurements. Automated incomplete findings remain review prompts rather than passes.

The Impeccable detector’s source scan is regex-based; its log explicitly says rendered contrast/tiny-text checks do not run on source files. Rendered checking was provided by axe, Hallmark and the browser work. No formal WCAG certification is claimed. NVDA/VoiceOver, Firefox/Safari, field Core Web Vitals, and physical older mobile devices were not tested. Downloadable PDF/email document accessibility and PDF tagging were not redesigned; their existing functional tests remain green.

The fresh-context Hallmark reviews requested reduced mobile chrome, earlier mobile search, readable functional text, a prominent desktop certificate link and discoverable mobile table scrolling. Those findings were resolved and recaptured. Compact hero height, full course-title wrapping and the requested heading scale intentionally take precedence over editorial layout defaults. No design-hook findings were broadly suppressed.

The existing suite continues to cover registration capacity/concurrency, payment/webhook security, receipts/refunds, attendance, certificate eligibility, publication, uploads and role denial. Existing assertions were updated for changed visible copy and the relocation of financial statistics; the financial check still verifies the Payments page. The stale “registration coming soon” screen-reader phrase was removed from the working Register action.

## Screenshots

| Surface | Light | Dark |
| --- | --- | --- |
| Homepage, desktop | [Light](../.runtime/accessibility-redesign/review/home-light-1440.png) | [Dark](../.runtime/accessibility-redesign/review/home-dark-1440.png) |
| Training catalogue, desktop | [Light](../.runtime/accessibility-redesign/review/catalogue-light-1440.png) | [Dark](../.runtime/accessibility-redesign/review/catalogue-dark-1440.png) |
| Registration form, desktop | [Light](../.runtime/accessibility-redesign/review/registration-light-1440.png) | [Dark](../.runtime/accessibility-redesign/review/registration-dark-1440.png) |
| Admin dashboard, desktop | [Light](../.runtime/accessibility-redesign/review/dashboard-light-1440.png) | [Dark](../.runtime/accessibility-redesign/review/dashboard-dark-1440.png) |
| Admin training list, desktop | [Light](../.runtime/accessibility-redesign/review/trainings-light-1440.png) | [Dark](../.runtime/accessibility-redesign/review/trainings-dark-1440.png) |
| Homepage, mobile | [Light](../.runtime/accessibility-redesign/review/home-light-390.png) | [Dark](../.runtime/accessibility-redesign/review/home-dark-390.png) |
| Admin dashboard, mobile | [Light](../.runtime/accessibility-redesign/review/dashboard-light-390.png) | [Dark](../.runtime/accessibility-redesign/review/dashboard-dark-390.png) |

All four widths are available under [after captures](../.runtime/accessibility-redesign/screenshots/after/). Required primary captures, with images loaded before full-page capture, are under [review](../.runtime/accessibility-redesign/review/). The [mobile table detail](../.runtime/accessibility-redesign/review/mobile-table-scroll.png) shows the scrolling cue.

Before: [desktop homepage](../.runtime/accessibility-redesign/screenshots/before/light-1440-public-home.png), [mobile homepage](../.runtime/accessibility-redesign/screenshots/before/light-390-public-home.png), [desktop dashboard](../.runtime/accessibility-redesign/screenshots/before/light-1440-filament-admin-pages-dashboard.png), [mobile dashboard](../.runtime/accessibility-redesign/screenshots/before/light-390-filament-admin-pages-dashboard.png). The complete before matrix contains 232 captures. Before and after use the same route patterns and four widths; test-only fixture states are labelled synthetic.

## Pages actually checked

Each entry below was loaded at all four widths in both themes. Record pages used an isolated copy of the database with synthetic records; sign-in/reset used the appropriate guest context, and protected pages used authorized staff. The matrix does not enumerate every possible record or business-state combination. Additional populated-portfolio, group/company and Billplz checks are described above. Brochure, receipt and certificate downloads remain covered by feature tests rather than an HTML axe scan. The six error views were separately exercised through private QA-only abort routes; no such routes were added to the application.

| Surface | Path pattern |
| --- | --- |
| filament.admin.pages.dashboard | `/admin` |
| filament.admin.pages.attendance | `/admin/attendance` |
| filament.admin.resources.banners.index | `/admin/banners` |
| filament.admin.resources.banners.create | `/admin/banners/create` |
| filament.admin.resources.banners.edit | `/admin/banners/{record}/edit` |
| filament.admin.resources.certificates.index | `/admin/certificates` |
| filament.admin.resources.certificates.view | `/admin/certificates/{record}` |
| filament.admin.resources.companies.index | `/admin/companies` |
| filament.admin.resources.companies.create | `/admin/companies/create` |
| filament.admin.resources.companies.edit | `/admin/companies/{record}/edit` |
| filament.admin.pages.completions | `/admin/completions` |
| filament.admin.resources.instructors.index | `/admin/instructors` |
| filament.admin.resources.instructors.create | `/admin/instructors/create` |
| filament.admin.resources.instructors.edit | `/admin/instructors/{record}/edit` |
| filament.admin.auth.login | `/admin/login` |
| filament.admin.resources.participants.index | `/admin/participants` |
| filament.admin.resources.participants.view | `/admin/participants/{record}` |
| filament.admin.resources.participants.edit | `/admin/participants/{record}/edit` |
| filament.admin.auth.password-reset.request | `/admin/password-reset/request` |
| filament.admin.auth.password-reset.reset | `/admin/password-reset/reset` |
| filament.admin.resources.payments.index | `/admin/payments` |
| filament.admin.resources.payments.view | `/admin/payments/{record}` |
| filament.admin.resources.registrations.index | `/admin/registrations` |
| filament.admin.resources.registrations.view | `/admin/registrations/{record}` |
| filament.admin.resources.registrations.edit | `/admin/registrations/{record}/edit` |
| filament.admin.pages.reports | `/admin/reports` |
| filament.admin.resources.training-categories.index | `/admin/training-categories` |
| filament.admin.resources.training-evaluations.index | `/admin/training-evaluations` |
| filament.admin.resources.training-evaluations.view | `/admin/training-evaluations/{record}` |
| filament.admin.resources.trainings.index | `/admin/trainings` |
| filament.admin.resources.trainings.create | `/admin/trainings/{slug}` |
| filament.admin.resources.trainings.edit | `/admin/trainings/{slug}/edit` |
| filament.admin.resources.venues.index | `/admin/venues` |
| filament.admin.resources.venues.create | `/admin/venues/create` |
| filament.admin.resources.venues.edit | `/admin/venues/{record}/edit` |
| filament.admin.pages.website-settings | `/admin/website-settings` |
| public.home | `/` |
| public.catalogue | `/trainings` |
| public.training | `/trainings/{slug}` |
| public.registration | `/trainings/{slug}/register/{session}` |
| public.coming-soon | `/trainings/{slug}/registration-coming-soon` |
| public.privacy | `/information/privacy` |
| public.terms | `/information/terms` |
| public.status | `/registration/status` |
| public.certificates | `/my-certificates` |
| public.certificate-valid | `/verify-certificate/{token}` |
| public.certificate-missing | `/verify-certificate/{token}` |
| public.feedback | `/training-feedback/{token}` |
| public.confirmation | `/registration/confirmation/{reference}` |
| public.preview | `/training-preview/{training}` |
| public.payment-checkout | `/registration/payment/{reference}` |
| public.payment-processing | `/registration/payment/{reference}/return` |
| public.payment-successful | `/registration/payment/{reference}/return` |
| public.payment-failed | `/registration/payment/{reference}/return` |
| public.payment-cancelled | `/registration/payment/{reference}/cancel` |
| public.payment-review | `/registration/payment/{reference}/return` |
| public.payment-seat_expired | `/registration/payment/{reference}/return` |
| admin.attendance-print | `/admin/attendance/print/{session}` |
| Standard error 403 | HTTP 403 response |
| Standard error 404 | HTTP 404 response |
| Standard error 419 | HTTP 419 response |
| Standard error 429 | HTTP 429 response |
| Standard error 500 | HTTP 500 response |
| Standard error 503 | HTTP 503 response |

## Performance observations

| Production asset | Before gzip | After gzip |
| --- | --- | --- |
| resources/css/app.css | 17,660 B | 15,301 B |
| resources/css/filament/admin/theme.css | 74,145 B | 74,633 B |
| resources/js/app.js | 95,000 B | 94,879 B |

The small shared appearance script adds approximately 1.8KB gzip. The 48.2KB primary font is local, preloaded and reused; Source Sans 3 loads as a fallback. Remote Google font stylesheet requests were removed from public/admin pages. No application dependencies or animation frameworks were added.

Local unthrottled median DOMContentLoaded observations from the four light-theme widths are below. They are small samples under development-machine load, not controlled field performance scores or a full LCP/INP/CLS assessment.

| Page | Before | After |
| --- | --- | --- |
| public.home | 114.5 ms | 100.5 ms |
| public.catalogue | 109.0 ms | 115.8 ms |
| filament.admin.pages.dashboard | 265.5 ms | 236.2 ms |

## Preservation, checkpoint and operating state

The original `.env` is byte-for-byte unchanged. The selected gateway remains Billplz in sandbox mode, live payments remain disabled, and the existing external-payment feature flag was preserved. No real gateway checkout, charge or external email delivery was performed. Hosted Stripe/Billplz end-to-end verification remains outside this redesign and requires private test credentials.

All original training, registration and financial rows were retained, and all **88 original stored files** matched their backup hashes. Additional records created during the work window were retained too: the current original database has one additional registration and payment compared with the initial backup. An existing user’s remember token rotated; original account identities/passwords were retained. Cache and session rows changed normally. No original business data was restored over newer data. Unreferenced PDFs generated by tests were archived privately after checking database references.

The repository began with untracked project files and no HEAD. A separate Git index saved the pre-change source as commit `37d5af0f15aa3536d7d48ac5a28ec57375c11ec5` under `refs/codex/accessibility-redesign-before`, without staging the ordinary working tree. Private source/storage archives and the consistent MySQL dump are in `.runtime/accessibility-redesign/`, alongside exact preservation results.

The local development site remains available on port 8000 and MySQL remains available. Temporary audit servers on 8003/8004 are stopped after verification. Nothing was publicly deployed.

## Remaining limits

No known failing redesign checks remain in the completed matrices. These checks are evidence of the tested interfaces, not a guarantee about every future content/state combination or assistive technology.

Composer audit still reports the pre-existing medium `symfony/mime` advisory **CVE-2026-45070**. Dependencies were not changed in this presentation task; resolving that advisory requires a separate dependency update. Company demonstration content remains fictional. Payment credentials and real hosted gateway behavior were not tested.

## Files changed

Design-tool records under `.hallmark/` are included; ignored runtime evidence and built assets are kept separately. Full changed-file manifest:

```text
.hallmark/.gitignore
.hallmark/before.json
.hallmark/log.json
DESIGN.md
app/Filament/Pages/Dashboard.php
app/Filament/Pages/ManageAttendance.php
app/Filament/Pages/ManageSettings.php
app/Filament/Pages/ManageTrainingCompletions.php
app/Filament/Pages/ReportsPage.php
app/Filament/Resources/Banners/BannerResource.php
app/Filament/Resources/Certificates/CertificateResource.php
app/Filament/Resources/Companies/CompanyResource.php
app/Filament/Resources/Instructors/InstructorResource.php
app/Filament/Resources/Participants/ParticipantResource.php
app/Filament/Resources/Payments/Pages/ListPayments.php
app/Filament/Resources/Payments/PaymentResource.php
app/Filament/Resources/Registrations/RegistrationResource.php
app/Filament/Resources/TrainingCategories/TrainingCategoryResource.php
app/Filament/Resources/TrainingEvaluations/TrainingEvaluationResource.php
app/Filament/Resources/Trainings/TrainingResource.php
app/Filament/Resources/Venues/VenueResource.php
app/Filament/Widgets/OperationsQuickLinks.php
app/Filament/Widgets/RegistrationActivity.php
app/Filament/Widgets/WorkQueue.php
app/Http/Controllers/ParticipantCertificateController.php
app/Providers/Filament/AdminPanelProvider.php
docs/accessibility-redesign-completion.md
public/fonts/Atkinson-OFL.txt
public/fonts/Source-Sans-LICENSE.md
public/fonts/atkinson-next.woff2
public/fonts/source-sans-3.woff2
public/js/appearance.js
resources/css/app.css
resources/css/appearance.css
resources/css/base.css
resources/css/filament/admin/theme.css
resources/css/tokens.css
resources/js/app.js
resources/views/admin/attendance-print.blade.php
resources/views/components/appearance-controls.blade.php
resources/views/components/appearance-head.blade.php
resources/views/components/public-layout.blade.php
resources/views/components/training-card.blade.php
resources/views/errors/403.blade.php
resources/views/errors/404.blade.php
resources/views/errors/419.blade.php
resources/views/errors/429.blade.php
resources/views/errors/500.blade.php
resources/views/errors/503.blade.php
resources/views/errors/layout.blade.php
resources/views/filament/appearance.blade.php
resources/views/filament/brand.blade.php
resources/views/filament/custom-styles.blade.php
resources/views/filament/pages/manage-attendance.blade.php
resources/views/filament/pages/manage-completions.blade.php
resources/views/filament/pages/manage-settings.blade.php
resources/views/filament/pages/reports-page.blade.php
resources/views/filament/widgets/operations-quick-links.blade.php
resources/views/filament/widgets/registration-chart-summary.blade.php
resources/views/filament/widgets/work-queue.blade.php
resources/views/livewire/public-training-registration.blade.php
resources/views/livewire/training-catalogue.blade.php
resources/views/public/catalogue.blade.php
resources/views/public/certificate-verify-not-found.blade.php
resources/views/public/certificate-verify.blade.php
resources/views/public/coming-soon.blade.php
resources/views/public/course-feedback.blade.php
resources/views/public/home.blade.php
resources/views/public/my-certificates.blade.php
resources/views/public/payment-checkout.blade.php
resources/views/public/payment-return.blade.php
resources/views/public/registration-confirmation.blade.php
resources/views/public/registration-status.blade.php
resources/views/public/training.blade.php
tests/Feature/AccessibleErrorPagesTest.php
tests/Feature/AccessibleInterfaceTest.php
tests/Feature/AuthorizationTest.php
tests/Feature/PublicWebsiteTest.php
tests/Feature/TrainingCatalogueTest.php
tests/browser_accessibility.py
```

Reproducible browser preference tests are in [tests/browser_accessibility.py](../tests/browser_accessibility.py). Supply a disposable audit base URL and private fixture credentials via its documented environment variables. Exact machine logs, axe nodes, page metrics, font/contrast results, screenshots, zoom results, source patch and preservation checks are in `.runtime/accessibility-redesign/`.
