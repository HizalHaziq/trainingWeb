# Company Training Registration & Management System — Design Redesign Audit (Before State)

**Date:** 28 October 2026 (Asia/Kuala_Lumpur)  
**System Baseline:** PHP 8.5 host / PHP 8.3 compatible, Laravel 13, MySQL 8.4, Livewire 4, Filament 5, Tailwind CSS v4, Alpine.js  
**Test Baseline:** 162 passed, 1,046 assertions, 0 failures, 0 errors  
**Framework Audited With:** Hallmark v2.0.0 (`.agents/skills/hallmark`)

---

## 1. Executive Summary

This pre-redesign audit evaluates the existing user interfaces of the Company Training Registration & Management System across public training discovery, course details, registration workflows, status tracking, and staff administration.

While the underlying functional architecture is robust (Phase 1–4 are fully implemented, tested, and passing all 162 automated test cases), the visual design exhibits typical "generated/template" characteristics:
- Repetitive uppercase tracking and generic eyebrows.
- Patchwork background color banding (`#f0f6f3` mist, `#f8f2e8` sand, `#f2f6f1` hero tint).
- Lack of a disciplined CSS token architecture.
- Cards-inside-cards nesting.
- Overused teal accenting with poor semantic hierarchy.
- Inconsistent spacing and visual density between desktop and mobile.

The goal of this redesign is to elevate the platform into a distinctive, authoritative, commercial training destination inspired by the utility of NIOSH eDaftar while projecting corporate trust, safety excellence, and frictionless registration.

---

## 2. Before-State Screenshots & Visual Inventory

Screenshots were captured at native viewports using automated headless Chromium across Desktop (1440×900), Tablet (768×1024), and Mobile (390×844):

| Surface / Page | Desktop (1440×900) | Tablet (768×1024) | Mobile (390×844) |
| :--- | :--- | :--- | :--- |
| **Homepage (`/`)** | `.hallmark/before/home_desktop.png` | `.hallmark/before/home_tablet.png` | `.hallmark/before/home_mobile.png` |
| **Training Catalogue (`/trainings`)** | `.hallmark/before/catalogue_desktop.png` | `.hallmark/before/catalogue_tablet.png` | `.hallmark/before/catalogue_mobile.png` |
| **Training Details (`/trainings/{slug}`)** | `.hallmark/before/detail_desktop.png` | — | `.hallmark/before/detail_mobile.png` |
| **Registration Form (`/trainings/{slug}/register/{id}`)** | `.hallmark/before/register_desktop.png` | — | `.hallmark/before/register_mobile.png` |
| **Registration Status (`/registration/status`)** | `.hallmark/before/status_desktop.png` | — | `.hallmark/before/status_mobile.png` |
| **Admin Login (`/admin/login`)** | `.hallmark/before/admin_login_desktop.png` | — | — |
| **Admin Dashboard (`/admin`)** | `.hallmark/before/admin_dashboard_desktop.png`| — | — |
| **Admin Registrations (`/admin/registrations`)** | `.hallmark/before/admin_registrations_desktop.png` | — | — |
| **Admin Trainings (`/admin/trainings`)** | `.hallmark/before/admin_trainings_desktop.png` | — | — |
| **Admin Add Training (`/admin/trainings/create`)** | `.hallmark/before/admin_training_create_desktop.png` | — | — |

---

## 3. Detailed Audit by Hallmark Floor Rules & Heuristics

### A. Hallmark Floor Violations

1. **Floor #1 — Tokenization**:
   - Current CSS in `resources/css/app.css` defines only 4 `@theme` properties (`--font-sans`, `--color-ink`, `--color-mist`, `--color-sand`) and mixes arbitrary hardcoded hex codes (`#102f36`, `#0f766e`, `#dfede6`) with Tailwind utility classes.
   - Interactive components lack unified surface, text, border, and state tokens declared at `:root`.

2. **Floor #2 — Transitions & Motion**:
   - `app.css` uses generic `transition` and `duration-500` without scoping properties to `opacity` and `transform`.
   - Hover translates on cards (`hover:-translate-y-1`) animate layout properties rather than clean transform/opacity states.

3. **Floor #4 — Viewport & Overflow**:
   - `html` and `body` lack `overflow-x: clip`, which allows horizontal scroll slippage on narrow mobile screens (390px) when long training titles or multi-step repeaters overflow.

4. **Floor #9 — Eyebrows & Tracked Capitals**:
   - The site heavily relies on tracked uppercase eyebrows:
     - `.eyebrow { @apply flex items-center gap-2 text-[10px] leading-5 font-bold tracking-[.16em] text-teal-700 uppercase; }`
     - Badges: `tracking-widest uppercase`, `tracking-[.15em]`.
   - Hallmark Floor #9 explicitly mandates: *"Never an eyebrow, and never a label in tracked capitals or small caps: labels, captions, table heads, tags and nav links are the body face, a step smaller, sentence or lower case, untracked."*

5. **Floor #10 — Middle-Dot Meta Strings & Glued Arrows**:
   - Training cards and headers use middle dots (`·`) in meta descriptions: `<span>Physical</span><span aria-hidden="true">·</span><span>16 hours</span>`.
   - Button icons and text links glue arrows directly to labels without proper accessible spacing or purpose.

6. **Floor #11 — Cards Inside Cards**:
   - In `resources/views/public/home.blade.php`, the upcoming sessions section wraps individual session rows inside a bordered container that itself sits on a colored section card, creating visual nesting friction.
   - On the training details page, session items are framed inside articles within schedule sections.

7. **Floor #12 & #13 — Hero Composition & Word Budget**:
   - The desktop hero banner occupies over 700px vertically with large decorative illustrations, pushing key call-to-actions and search below 800px on 1280×800 laptop screens.
   - The hero text is verbose and diluted across multiple competing badges and icons.

---

## 4. UI/UX & Functional Weaknesses

### 1. Navigation & Header
- The desktop navigation is overly spread out.
- The demonstration banner is styled with a dull beige/sand (`#f8f2e8`), looking more like an unfinished layout bug than a professional regulatory or staging notice.
- The mobile drawer is a simple vertical list with basic borders and lacks dedicated touch targets for primary actions like "Staff sign in" and "Registration status".

### 2. Homepage Hero & Banner Carousel
- The hero banner uses a radial background gradient (`#dfede6` to `#f2f6f1`) with floating badges that create visual noise.
- The carousel controls (pause button and 01/02 indicators) are placed awkwardly below the fold.
- The search bar underneath the hero is disconnected from the hero narrative.

### 3. Training Catalogue (`/trainings`)
- The filter sidebar is a rigid boxed card that feels disjointed from the results grid.
- Training cards lack clear visual hierarchy: category badges float awkwardly over images, pricing is positioned in the lower corner with low visual prominence, and secondary metadata (venue, date) is low-contrast slate gray.
- Pagination controls are default Tailwind without customized styling matching the corporate brand.

### 4. Training Detail Page (`/trainings/{slug}`)
- The hero area on course details duplicates the title and category without an immediate clear action to reserve a seat.
- The right-hand sticky sidebar is visually heavy and repeats information already in the main column.
- The schedules table lacks a crisp, tabular schedule layout; multi-day sessions and registration deadlines are buried in small prose.

### 5. Multi-Step Registration Form (`/trainings/{slug}/register/{id}`)
- The step indicator uses standard numbered circles with minimal feedback.
- The participant repeater form lacks clear visual boundaries between multiple participants.
- The review step feels like a raw summary rather than an executive booking summary or formal pro-forma invoice preview.

### 6. Registration Status Tracking (`/registration/status`)
- The lookup form is centered with plain inputs and lacks reassurance regarding data protection.
- The verified registrations dashboard is plain, lacking clear status badge hierarchy (Pending, Confirmed, Cancelled).

### 7. Filament Admin Dashboard (`/admin`)
- The admin dashboard uses default Filament 5 theme styles with basic teal accents.
- Form fields in "Add Training" and "Registrations" lack dedicated structural styling and section grouping for high-density administrative work.

---

## 5. Scope & Preservation Rules

This redesign will preserve 100% of the functional and data layer:
- **Backend Architecture**: PHP 8.5/8.3, Laravel 13, MySQL 8.4.
- **Frontend Stack**: Laravel Blade, Livewire 4, Alpine.js, Tailwind CSS v4.
- **Data Integrity**: All programmes, sessions, venues, instructors, banners, categories, registrations, payments, and users are strictly preserved.
- **Business Logic**: Concurrency locks (`SELECT ... FOR UPDATE`), 15-minute seat holding, outbox notifications, rate limiting, and verification tokens remain untouched.
- **Test Integrity**: All 162 automated test cases must continue to pass cleanly.

