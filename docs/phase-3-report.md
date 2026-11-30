# Phase 3 — Advanced training management

Implemented in the existing Laravel application on 28 October 2026 (Asia/Kuala_Lumpur). Phase 4 registration and payment workflows have not started. Nothing was deployed publicly.

## Implemented features

The existing Filament training form now groups programme information, pricing/delivery, images/gallery/brochure and publication into logical sections. Existing saved-record previews, publish/unpublish/archive actions, MYR validation, schedules and public visibility rules remain in place.

**Duplicate as draft** copies programme details, prices, category and independently copied thumbnail/cover/brochure/gallery assets. Each copy receives a fresh UUID and unique slug, clears its publication date and homepage feature flag, and starts as a draft. Sessions, registrations, payments, attendance and certificates are not copied. The source record and its media are retained. Missing media are skipped gracefully. The duplication action locks the source records while copying and cleans newly copied files if its transaction fails.

The gallery supports up to twenty images, required accessible descriptions, ordering with keyboard-operable move buttons, replacement and confirmed removal. Public details provide selectable large images and thumbnails, lazy loading, explicit dimensions and missing-image fallbacks. Brochures are stored on the private local disk and downloaded as attachments through publication-scoped routes. Authorized staff can download a saved draft's brochure through its protected preview route. Draft, future, archived, deleted or inactive-category programmes remain unavailable publicly.

Sessions support multiple schedules, MYT date/deadline editing, venue/instructor assignment, exact integer-sen price overrides, capacity and statuses. New form sessions and duplicates start as drafts. Session duplication retains schedule details under the same programme and copies no registrations. Open/close/cancel/postpone actions require confirmation; cancellation/postponement require a private reason. Editing preserves existing reservations and rejects inconsistent dates or capacity below existing commitments. Status changes retain participant records and do not send emails, issue refunds or reserve seats.

Dedicated venue administration includes physical/online type, address, city/state/postal code, capacity, private staff contacts and activation. Instructor administration includes professional title, specialization, biography, validated profile image, private email/phone, activation and a read-only schedule list linking to programme management. Tables provide search, filters, status indicators and useful empty states. Deactivation retains existing assignments, prevents new selections and hides inactive instructor profiles publicly. Referenced venues and instructors have no hard-delete action. Training Administrators and Super Administrators use existing permissions; Registration Staff, Finance Staff and Participants cannot access these management pages or contacts.

Private contacts are hidden from model serialization and instructor public queries select only public profile columns. Authorized edit forms explicitly load private fields so editing another field retains them. Public details show active instructor profiles without contact details. Existing homepage/catalogue/banner design and coming-soon registration behavior are preserved.

## Media validation and lifecycle

Images continue to accept genuine JPG, PNG and WebP only, at most 5 MB, 20 megapixels and 6000 pixels per side. Existing server-side MIME/signature/extension checks, generated names and stored-path tampering protection also cover gallery images and instructor photos. Original filenames never become storage paths. The upload component handles Filament's second validation of repeater child forms by trusting only paths generated for that exact field during the current server request; submitted foreign paths still fail validation.

PDFs require a matching PDF extension/MIME/header, complete EOF, successful structural parsing and at most 5 MB / 100 pages. Scripts, automatic actions, embedded attachments, encryption, forms and compressed object streams are rejected. Poppler's `pdfinfo` and `pdfdetach` perform structural checks with bounded process time. Validation fails safely if the tools are unavailable. These executables were already installed on this host; Ubuntu verification installed `poppler-utils`. No Composer/npm packages or lockfiles were changed. `PDFINFO_BINARY` and `PDFDETACH_BINARY` configure executable paths. Some valid PDFs using compressed object streams require re-exporting as a standard static PDF; this is an intentional conservative restriction.

Media replacement/removal schedules cleanup inside the database transaction and deletes files only after commit. A rolled-back save retains the original file. Cleanup checks all supported media references, including soft-deleted programmes and shared references, before deletion. Only generated names in recognized training/banner/instructor directories are eligible. Demo originals, unknown names, unrelated private files and referenced files are retained. Brochures use the private disk; no arbitrary path-serving endpoint was added.

Failed deletions remain in `media_cleanup_candidates` for retry, recording only exception class and attempt count. An hourly Laravel schedule retries failures and scans recognized orphan uploads older than 24 hours; recent unsaved uploads are retained. Normal committed-save cleanup is immediate and does not require a queue worker. Run Laravel's scheduler for hourly retry/orphan handling:

```bash
./bin/php artisan schedule:work
```

Manual retries and optional conservative scan:

```bash
./bin/php artisan media:cleanup
./bin/php artisan media:cleanup --scan-orphans
```

The local PHP wrapper now sets upload/post limits to 8/32 MB so PHP can accept files within the application's 5 MB limit. Other PHP-FPM/proxy deployments must configure suitable limits independently.

## Database migration and preservation

`database/migrations/2026_10_28_073004_extend_training_management_for_phase_three.php`:

- Adds nullable venue postal/contact fields and physical/online type, defaulting existing venues to physical.
- Adds nullable instructor title, specialization and phone fields.
- Adds nullable private session status notes and extends the existing MySQL status enum with `draft`. Existing statuses/defaults are retained.
- Adds the media cleanup retry table. Existing programme, gallery, file and financial tables are reused.

The migration was applied successfully against development MySQL 8.4.13 and exercised by the complete test suite on host PHP 8.5 and Ubuntu PHP 8.3. Rollback refuses while draft sessions exist, avoiding silently turning drafts into public schedules; an actual development rollback was not run.

A private SQL dump and Storage archive were created before migration. A read-only, column-by-column comparison against the dump confirmed preservation of all original rows: **7 programmes, 14 sessions, 4 categories, 2 banners, 3 venues, 2 instructors, 1 registration and 1 payment**. Original attendance/certificate tables were empty. All five original stored-file hashes, including the three demo WebP assets and two storage `.gitignore` files, match. Credentials and original business records were not reseeded or replaced.

## Administrator and download URLs

Base URL resolved through Laravel Boost: `http://127.0.0.1:8000`.

| Purpose | Path |
| --- | --- |
| Existing programme list/create | `/admin/trainings`, `/admin/trainings/create` |
| Edit programme, duplicate, gallery/PDF, sessions | `/admin/trainings/{id}/edit` |
| Venue list/add/edit | `/admin/venues`, `/admin/venues/create`, `/admin/venues/{id}/edit` |
| Instructor list/add/edit and schedules | `/admin/instructors`, `/admin/instructors/create`, `/admin/instructors/{id}/edit` |
| Public programme details | `/trainings/{slug}` |
| Public brochure, only for a public programme with a file | `/trainings/{slug}/brochure` |
| Authorized saved-record preview | `/training-preview/{id}` |
| Authorized brochure preview | `/training-preview/{id}/brochure` |
| Unchanged registration status page | `/trainings/{slug}/registration-coming-soon` |

The existing local administrator remains `admin@example.test`; its password stays in private ignored `.runtime/local-admin.txt`.

## Actual verification

The pre-change baseline passed **102 tests / 594 assertions**. All existing tests remain, with 27 new tests covering duplication, session actions, galleries, brochures, cleanup and venue/instructor management.

| Check | Result |
| --- | --- |
| Host PHP 8.5.12, `./bin/php artisan test --compact` | **129 passed, 908 assertions**, 14.955 seconds |
| Ubuntu 24.04 / PHP 8.3.6, complete suite | **129 passed, 908 assertions**, 16.38 seconds |
| Existing training administration subset | 22 passed, 168 assertions |
| Final media lifecycle subset | 7 passed, 49 assertions |
| Private-field/advanced subset, before copy-failure regression | 14 passed, 204 assertions |
| Final duplication/advanced management subset | 7 passed, 95 assertions |
| `./bin/composer validate --strict --no-check-publish` | Passed |
| Composer installed-platform requirements | Passed on host and Ubuntu |
| `vendor/bin/pint --dirty --format agent` and full formatting pass | Passed |
| `npm run build` | Passed; Vite production assets generated |
| Scheduler inspection | Hourly cleanup command registered with overlap protection |
| Original record/file preservation | Passed, as detailed above |

The tests cover fresh identifiers/unique long slugs/draft copies, independent media, missing files, partial-copy rollback and failure feedback, unchanged source records and registration counts, session duplication/status visibility, date/capacity validation, confirmations' required reason fields, role denials and forged actions, gallery upload/order/replacement/removal, foreign paths, PDF signatures/parser/active content/disguises/size, public/private downloads, missing/tampered paths, contact privacy/retention, inactive assignment rules, rollback/reference protection, orphan age/path limits and deletion-failure retries. Existing authentication/reset/audit/public visibility/catalogue/banner tests continue to pass.

## Browser verification

Chromium checks against the running local Laravel server passed:

- Existing homepage, carousel, navigation, six-programme catalogue, live search, city filter, original details and coming-soon registration at 1440×1000, 768×1024 and 390×844.
- Venue creation, instructor creation with image/private contacts, and programme duplication through the actual Filament interface.
- Two gallery uploads, descriptions, saved reload, private PDF upload/download, protected preview, keyboard gallery selection and draft public 404.
- Session creation with MYT dates, venue/instructor selection and RM 321.09 override; duplication as draft and confirmed opening of the original session.
- Temporary local publication of the fictional browser fixture, followed by public gallery/PDF/instructor/schedule checks at all three viewport sizes. Images loaded after scrolling, private contacts were absent, downloads used the expected attachment name, and registration still reached the coming-soon page.
- Instructor schedule list/private-contact retention and responsive venue/instructor tables on desktop/mobile.
- Confirmed venue/instructor deactivation followed by reactivation, and gallery ordering by keyboard with persistence after reload.

Successful checks recorded no unhandled page errors or document-level horizontal overflow. Screenshots were captured and inspected, including the mobile public details and administration gallery. The final programme was returned to draft and its public URL checked for 404.

The only persistent browser fixtures are clearly fictional: programme **8**, slug `phase-3-browser-example`, with two sessions (one open under its draft parent and one draft), venue **4**, and instructor **3**. They create no registrations/payments and do not alter original records. Review the programme through `/admin/trainings/8/edit` or authorized `/training-preview/8`. The original six public examples remain public. Browser selector/timing expectations were corrected during inspection; final successful runs wait for upload completion before editing another gallery item.

Private artifacts are retained under `.runtime/phase3-*`: baseline/subset/full/Ubuntu results, Composer/build/Pint logs, preservation comparison, browser JSON/scripts/screenshots, and the pre-migration SQL/Storage backups. They are not source-controlled.

## Known issues and operating limits

No known failing Phase 3 checks remain. PDF compressed-object restrictions and the Poppler requirement are intentional limits described above. Hourly orphan/retry work requires a running Laravel scheduler; immediate committed-save cleanup works independently. Uploaded images retain their submitted resolution within existing limits. A full native Ubuntu installation, public deployment and external email delivery were not performed.

## Files and operating boundaries

The [complete Phase 3 file manifest](phase-3-files.md) lists 28 created and 22 modified source/documentation files. No dependencies were changed. The application remains Laravel 13, Filament 5, Blade, Livewire, Tailwind and Alpine with MySQL 8; Python was used only for external local browser inspection, never application logic.

The temporary Laravel preview server and Ubuntu QA container were stopped after verification. The development MySQL container and data remain available. Restart the site with `./bin/php artisan serve --host=127.0.0.1 --port=8000`.

The host is CachyOS. Ubuntu PHP and Poppler compatibility were verified in an isolated Ubuntu 24.04 container; a full native Ubuntu installation was not performed. No production deployment, external email delivery, live payment or registration workflow was executed.

Phase 4 still needs registration forms and verified lookup, transactional seat reservation/concurrency and expiry, participant/company workflows, confirmations and payment integration. Cancellation notifications/refunds and attendance/certificate issuance also remain later work. Schedule seat figures remain indicative, and registration links still explain the coming-soon status.
