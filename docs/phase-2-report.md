# Phase 2 — Public website and training catalogue

Completed and verified on 28 October 2026 (Asia/Kuala_Lumpur). Work continued in the existing Laravel project. Phase 3 has not started, and nothing was publicly deployed.

## Implemented

The public homepage now provides a responsive navigation/footer, database-driven banner carousel, featured programmes, category links, upcoming sessions, search, introduction, why-choose-us content and contact section. The light teal/navy visual system uses original branding and three original illustrative photographs. Demo notices distinguish fictional content from actual company offerings.

The carousel supports previous/next, explicit play/pause, keyboard-operable controls, reduced-motion preferences, pause on focus/hover and a useful fallback when no banners are visible. Images have explicit dimensions, lazy loading where appropriate, descriptive alt text and a local fallback.

The `/trainings` catalogue uses Livewire with shareable URL filters: title search, category, city, and upcoming/newest/title sorting. It paginates nine programmes at a time with no total programme limit. Search/filter/sort input is validated and query values are bound through Eloquent. Categories, upcoming sessions, venues, instructors and reservation sums are eagerly loaded. A regression test checks that relationship queries do not grow per card.

Programme detail pages show sanitized rich descriptions, objectives, outcomes, intended participants, entry requirements, duration, pricing, multiple upcoming schedules, venues, instructors, deadlines and indicative seats. Dates are stored as UTC and displayed in Malaysia time. Published programmes in active categories are public; drafts, archived/deleted records and future publication dates remain hidden. Authenticated, authorized staff can preview saved drafts through a separate private, no-cache route.

Register links go to an explicit registration-coming-soon page. This page creates no application, seat reservation or payment and checks that any selected session belongs to the public programme.

Filament now provides:

- Programme creation/editing with unique slugs, category, rich content, MYR fees/promotions, duration, delivery type, default capacity, thumbnail/cover uploads, draft/published/archived status and homepage featuring.
- Publish, unpublish, archive and protected preview actions. Publishing in an active category makes the record appear publicly immediately.
- Multiple sessions under each programme, MYT date/deadline inputs, reusable venues, optional instructor and fee overrides, capacity and status. Session validation rejects inconsistent dates and capacity below existing reservations. Venues can be created from the session form by authorized staff.
- Category creation/editing and activation controls.
- Banner creation/editing/deletion, validated uploads, accessible descriptions, safe local/HTTPS CTA links or linked programmes, display order, activation, publish and expiry dates, and reordering.

Phase 1's authentication, five roles, permission matrix, MySQL configuration and protected dashboard remain in place. CRUD resources use the existing policies. Publication actions authorize updates, and relation managers authorize their owner record. Catalogue saves/deletes write limited audit events without copying content or personal details into metadata.

## Migration

`database/migrations/2026_10_28_062430_add_public_catalogue_fields_to_trainings_and_banners.php`

Adds `trainings.is_featured`, `trainings.is_demo` and `banners.is_demo`, all boolean and defaulting to false. Existing rows, identifiers, relationships, credentials and financial records are retained. No replacement tables or database-engine changes were introduced.

## Demonstration content

`PublicCatalogueSeeder` creates or updates these six fictional programme slugs:

| Slug | Programme |
| --- | --- |
| `working-at-height` | Working at Height Safety Training |
| `workplace-first-aid` | First Aid and CPR |
| `fire-safety-awareness` | Fire Safety Awareness |
| `occupational-safety-health` | Occupational Safety and Health |
| `emergency-response-training` | Emergency Response Training |
| `basic-electrical-safety` | Basic Electrical Safety |

A fresh demonstration seed creates six programmes, twelve sessions, four categories, three fictional venues, a fictional instructor and two active banners. Existing Phase 1 schedules and registrations are preserved; a matching existing session is reused. Dates are fictional November–December 2026 examples. The seeder is repeatable, refuses production environments and does not create staff passwords, registrations or payments.

Demo images are copied through Laravel Storage to `storage/app/public/demo/` and referenced by database paths. Newly uploaded images also use Laravel Storage with generated names. Validation accepts genuine JPG/PNG/WebP only, checks MIME/content signatures and extensions, and limits files to 5 MB, 20 megapixels and 6000 pixels per side. SVG/executable/mismatched/disguised files and tampered stored paths are rejected. Malformed upload state returns validation feedback. Rich-editor attachments are disabled; rich HTML is sanitized before public output.

## URLs

Base URL: `http://127.0.0.1:8000` (verified through Laravel Boost URL generation and HTTP/browser checks).

| Purpose | Path |
| --- | --- |
| Public homepage | `/` |
| Training catalogue | `/trainings` |
| Example details | `/trainings/working-at-height` |
| Clearly labelled registration status | `/trainings/working-at-height/registration-coming-soon` |
| Website information | `/information/privacy`, `/information/terms` |
| Staff sign-in/dashboard | `/admin/login`, `/admin` |
| Training management | `/admin/trainings` |
| Add training | `/admin/trainings/create` |
| Edit programme and its sessions | `/admin/trainings/{id}/edit` |
| Banner management | `/admin/banners` |
| Category management | `/admin/training-categories` |
| Authorized saved-record preview | `/training-preview/{id}` |

The existing local administrator remains `admin@example.test`; its password is in the private ignored `.runtime/local-admin.txt`. Training Administrators and Super Administrators manage training/banners. Registration Staff retain read access where Phase 1 permissions allow it, but cannot create, edit, publish or preview training. Finance Staff and Participants cannot manage catalogue content.

## Run commands

From the existing checkout (also linked at `~/Projects/company-training-system`):

```bash
cd ~/Projects/company-training-system
./bin/local-db start
./bin/php artisan migrate --no-interaction
./bin/php artisan storage:link --force --no-interaction
npm run build
./bin/php artisan serve --host=127.0.0.1 --port=8000
```

Optional fictional content, only for local/testing use:

```bash
./bin/php artisan db:seed --class=PublicCatalogueSeeder --no-interaction
```

The content is already seeded on this machine. Re-running the seeder updates its named examples; use Filament to maintain ordinary company content instead. The local test/preview servers are stopped after verification; the development MySQL container/data remain available. Installation and troubleshooting are in the [README](../README.md).

## Actual verification

The pre-change Phase 1 baseline was **40 passing tests / 221 assertions**. The only updated Phase 1 expectation changes the root route from an admin redirect to the new public homepage; staff access checks remain intact.

| Check | Actual result |
| --- | --- |
| `./bin/php artisan test --compact` — host PHP 8.5.12 | **102 passed, 594 assertions**, 11.02 seconds |
| Same full suite — Ubuntu 24.04 / PHP 8.3.6 | **102 passed, 594 assertions**, 11.35 seconds |
| Initial public-site/catalogue subset, before the final date-boundary regression | 17 passed |
| Image validation/media subset | 8 passed |
| Final training administration subset | 22 passed |
| `npm run build` | Passed; Vite production assets generated |
| `./bin/composer validate --strict --no-check-publish` | Passed |
| Composer installed-platform checks | Passed on host and Ubuntu PHP |
| `vendor/bin/pint --dirty --format agent` and full formatting pass | Passed |
| Public homepage, catalogue and details HTTP checks | HTTP 200 |
| Chromium 1440×1000, 768×1024 and 390×844 | Homepage, carousel, mobile navigation, catalogue, live search, city filter, details and coming-soon page passed |
| Lazy-image visual checks | Desktop/mobile images loaded after scrolling |
| Broken-image simulation | Blocked a training image; the local SVG fallback rendered successfully |
| Filament browser inspection | Training/banner create forms and category management rendered successfully |
| Browser JavaScript failures | No unhandled page errors in successful checks; one intentionally blocked image request exercised fallback handling |

Automated coverage includes publication visibility, private/future content, banner activation/window/order, safe CTA URLs, combined search/category/location filters, pagination/reset, sorting, SQL/wildcard inputs, rich-text sanitization, stored-path safety, all three accepted image formats, upload limits, disguised/executable content, admin file uploads, role denials, forged publication actions, preview authorization, exact MYR conversion, duplicate slugs, multiple sessions, MYT conversion, invalid date feedback and reserved-seat capacity checks. Phase 1 authentication/reset/audit/authorization tests continue to pass.

The first test pass found and fixed nullable title/name handler errors and malformed upload-state exceptions. Initial render checks also caught an Alpine image-error shorthand colliding with Blade's validation directive; image handlers now use explicit `x-on:error` attributes. Browser city-filter expectations were aligned with the preserved Phase 1 venue assignment, rather than changing existing schedule data. A final regression verifies that date ranges follow Malaysia calendar days when a session crosses local midnight within one UTC date.

Private verification artifacts are in `.runtime/phase2-*`: baseline/full/subset logs, Ubuntu logs, browser result JSON, desktop/tablet/mobile screenshots, form screenshots and formatting/build results. No dependencies were added or changed during Phase 2, and no secrets were committed or published.

## Files created and modified

The [complete Phase 2 file manifest](phase-2-files.md) separates new files from modified Phase 1 files. Main groups are the public controllers/request/Livewire component, shared Blade layout/cards, public templates and assets, Filament resources/session manager, safe-upload component/rules, public query scopes, media/MYR helpers, the small additive migration, synthetic seeder/factory, tests and documentation.

## Boundaries and remaining work

- Registration, verified status lookup, seat-reservation concurrency/expiry workflows, email confirmations and payments are not implemented in this phase. Seat figures are indicative, and the coming-soon page makes no booking or payment claim.
- The broader Phase 3 functionality—duplication, galleries, PDF brochures, dedicated venue/instructor operations and richer schedule workflows—has not started. The minimum training/session administration explicitly requested for Phase 2 is functional.
- Company contact information is fictional. Privacy/terms pages describe the demonstration and do not replace approved company notices or training terms. Company-wide content-settings administration remains a later-phase feature.
- Uploaded images retain their submitted resolution within the enforced limits. Demo assets are optimized WebP; server image processing and cleanup of unreferenced image files after replacement/deletion can be extended in Phase 3.
- The host is CachyOS. Ubuntu PHP application/tests were verified in an isolated Ubuntu 24.04 container; a full native Ubuntu installation and external email delivery were not executed.
- No known failing Phase 2 checks remain. Nothing was deployed, and live payments remain inactive.

## Original image assets and prompts

The built-in image-generation tool created the following fictional illustrative assets. Originals were inspected, then exported as metadata-stripped WebP files for the project. These are not photographs of a real provider, customer or training event.

- `public/images/demo/workplace-training.webp` — homepage and general training imagery.
- `public/images/demo/first-aid.webp` — first aid/emergency learning illustration.
- `public/images/demo/fire-safety.webp` — fire safety learning illustration.

Prompt set used:

```text
Use case: photorealistic-natural. Asset type: original illustrative hero photograph for a fictional Malaysian corporate workplace safety training website. Create one wide landscape editorial photograph, 1536x1024 composition. In a bright, clean industrial learning workshop, a small diverse group of four fictional adult Malaysian professionals in navy and teal workwear and orange safety vests gather around a worktable with a yellow hard hat, safety harness and a neutral unlabelled floorplan. A trainer calmly discusses the plan with the group. All people standing securely on the floor, no active dangerous work, no climbing, no instructional diagrams. Authentic candid expressions, natural human anatomy, realistic industrial materials, warm daylight from tall windows, architectural steel framing in soft focus. Premium corporate photography, crisp but natural, restrained teal, navy and warm ochre palette. Group mostly in centre and right with spacious architecture around them for flexible cropping. No text, no company marks, no logos, no watermark. Fictional illustrative scene only.

Use case: photorealistic-natural. Asset type: original illustrative course image for a fictional workplace First Aid and CPR programme. One wide editorial still-life photograph, landscape 1536x1024. A clean first aid training classroom with a realistic adult CPR training mannequin torso on a teaching table, closed AED trainer, neatly arranged first-aid supplies and a plain red medical training bag. No real patient, no blood, no active medical procedure, no hands doing CPR. Background softly blurred bright classroom with teal and pale neutral accents. Warm daylight, premium professional photography, realistic materials and anatomically believable mannequin. No text, no logos, no watermark, no real-world brand names. Clearly equipment for a training class.

Use case: photorealistic-natural. Asset type: original illustrative course image for a fictional corporate fire safety programme. One wide editorial still-life photograph, landscape 1536x1024. A clean dedicated industrial training area with two pristine generic red fire extinguishers, a folded fire blanket in a plain red pouch, safety hard hat and yellow gloves on a workbench. Soft-focus bright industrial learning workshop behind them, architectural daylight, navy and warm neutral palette with restrained red accents. Premium natural corporate photography. No fire, no smoke, no use of equipment, no people, no hazard instructions, no readable labels, no logos, no watermark.
```
