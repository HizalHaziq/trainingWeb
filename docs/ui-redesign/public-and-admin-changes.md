# Public Portal & Admin Workspace Changes Inventory

Comparing the isolated `.runtime/ui-theme-app` application tree against the preserved host `/home/hizal/trainingWeb` confirms **exactly 38 visual/theme files** (plus compiled `public/build/` Vite assets and the isolated copy's updated `DESIGN.md`) were modified. **Zero migrations, routes, controllers, policies, domain services, jobs, or test files were altered.**

---

## 1. PHP Visual Configuration (2 Files)

| File | Visual Change Only |
|---|---|
| `app/Providers/Filament/AdminPanelProvider.php` | Switched Filament panel `primary` palette from `Color::Teal` to custom 50–950 Gold/Orange/Amber scale (`400: #fdb61a`, `500: #fb9709`, `600: #9a5500`); removed unused `Color` import (`pint --format agent` clean) |
| `app/Models/User.php` | Updated default `getFilamentAvatarUrl()` inline SVG palette from teal (`#0f766e`) to `#fdb61a` background with `#111111` silhouette (`php -l` & `pint` clean) |

---

## 2. SVG Assets (5 Files)

- `public/images/brand.svg`
- `public/images/favicon.svg`
- `public/images/institutional-pattern.svg`
- `public/images/public-logo.svg`
- `public/images/training-fallback.svg`

---

## 3. Stylesheets & Tokens (6 Files)

| File | Summary of Changes |
|---|---|
| `resources/css/tokens.css` | Light & dark colour tokens (`#fdb61a`, `#fb9709`, `#9a5500`, `#111111`, `#f7f9fa`, `#ffffff`, `#0e1014`), `12px`/`8px`/`9999px` radii, shadows, semantic states |
| `resources/css/institutional-tokens.css` | Scoped public, error, and `.fi-body:has(.fi-simple-layout)` tokens matching unified light & dark palette |
| `resources/css/appearance.css` | Updated font/theme preference popover surface borders, active gold accent highlights, and focus outlines |
| `resources/css/app.css` | Pill `.demo-label`, `44px` hit areas on interactive links/cards/sessions/breadcrumbs, dark-mode-safe `#111111` `.step-index` with `#fdb61a` numerals + subtle gold border, `--color-accent-text-hover`, updated `12px`/`8px` geometry |
| `resources/css/institutional.css` | `#111111` navigation band with `#fdb61a` bottom border & `#fdb61a` active item (`#fb9709` hover), `12px` elevated shortcut cards with `#111111`+`#fdb61a` circular medallions, `12px` carousel/cards, vertical stacking (`display: flex; width: fit-content; min-height: 44px`) for `#111111`+`#fdb61a` footer columns & high-specificity hover states |
| `resources/css/filament/admin/theme.css` | Permanent `#111111` sidebar with white title + `#fdb61a` subtitle, `#1c1c1c` hover, solid `#fdb61a` active item (`#111111` ink + `#fb9709` stripe), `#ffffff`/`#1b1e26` workspace panels, `.work-metric-label` rules, pill `.fi-badge`, and top-bordered gold `.fi-simple-main` sign-in card |

---

## 4. Shared Components, Emails & Error Templates (7 Files)

| File | Summary of Changes |
|---|---|
| `resources/views/components/portal-header.blade.php` | Preserved brand/utilities while adding semantic `data-mobile-nav-toggle`, `data-mobile-nav-menu`, and `data-nav-dropdown-trigger` hooks |
| `resources/views/components/portal-carousel.blade.php` | Removed `"Fictional demonstration content"` pill kicker above `<h2>`, relocated cleanly as muted caption below CTA |
| `resources/views/components/public-layout.blade.php` | Replaced low-contrast muted footer evaluation text with readable `text-[#b4bcc9]` on `#111111` footer |
| `resources/views/components/training-card.blade.php` | Applied `badge-accent` / `badge-neutral` pill styling and `.training-card-title` (`>= 44px` touch height) on `<h3>` |
| `resources/views/emails/layout.blade.php` | Replaced teal `#0f766e` header/CTA with `#111111` header + `4px solid #fdb61a` border, `#fdb61a` CTA button with `#111111` text, pill status badges |
| `resources/views/errors/layout.blade.php` | Standalone CSS error shell (preserving zero `@vite` / zero DB constraints) using `4px solid #fdb61a` top rule, pill `.error-code`, `12px` card panel, `44px` primary gold CTA & secondary action |
| `resources/views/admin/attendance-print.blade.php` | Replaced teal print table borders/accents with neutral charcoal/gold print-safe styling and readable header hierarchy |

---

## 5. Filament Admin Views (6 Files)

| File | Summary of Changes |
|---|---|
| `resources/views/filament/widgets/operations-quick-links.blade.php` | Removed redundant eyebrow badge (`Command Bar`) and aligned button group spacing |
| `resources/views/filament/widgets/work-queue.blade.php` | Replaced invalid `<dl class="work-queue-counts">` structure (fixing `definition-list` and `dlitem` axe errors) with accessible `<div>` + `<h3 class="work-metric-label">` + `<p>` while keeping exact operational links and labels |
| `resources/views/filament/pages/manage-attendance.blade.php` | Replaced teal ring/hover classes and fixed status summary card contrast (`border`, accessible success/neutral text) |
| `resources/views/filament/pages/manage-completions.blade.php` | Replaced invisible warning icon styling (`bg-[var(--color-warning)] text-[var(--color-warning)]`), purple `exempted` badge -> semantic pill styling, and fixed light-surface accent contrast |
| `resources/views/filament/pages/manage-settings.blade.php` | Updated preview/action controls and removed stray utility classes |
| `resources/views/filament/pages/reports-page.blade.php` | Updated report tab pills, tabular metric cards, and print/export buttons to Gold/Black tokens (`text-[var(--color-accent-text)]` on light backgrounds) |

---

## 6. Public & Livewire Views (12 Files)

| File | Summary of Changes |
|---|---|
| `resources/views/livewire/training-catalogue.blade.php` | Unified filter card (`12px`), `min-h-11` interactive reset/sort controls, pill category tags, readable `#9a5500` links |
| `resources/views/livewire/public-training-registration.blade.php` | `accent-[var(--color-accent)]` radio/checkbox inputs, `min-h-11` breadcrumb & `Edit` controls, updated step bar & summary cards |
| `resources/views/public/course-feedback.blade.php` | Removed redundant eyebrow pill; redesigned `1..5` ratings so selected score (`===`) pops in `#fdb61a` + `#111111` ink; enlarged `is_anonymous` checkbox hit box (`size-11`, `44x44px`) with custom `20x20px` gold checkmark visual |
| `resources/views/public/certificate-verify.blade.php` | Replaced `to-teal-400` gradient bar with `#fdb61a` -> `#fb9709`; prevented `"Privacy Masked"` pill wrapping; enlarged bottom action link to `text-sm` (`min-h-11`) |
| `resources/views/public/training.blade.php` | Fixed light-surface text contrast (`--color-accent-text`), updated schedule cards (`12px`), `min-h-11` breadcrumbs |
| `resources/views/public/registration-confirmation.blade.php` | Removed stray `r` class, fixed `bg-[var(--color-success)]` check icon contrast (`text-white dark:text-[#090a0d]`), updated payment alert panel (`#fff8e6`) |
| `resources/views/public/payment-checkout.blade.php` | Removed leftover `dark:bg-teal-950/30` class, aligned simulated checkout summary panel and button contrast |
| `resources/views/public/payment-return.blade.php` | Replaced low-contrast status icon foregrounds and aligned return card actions |
| `resources/views/public/registration-status.blade.php` | Removed eyebrow clutter, unified `#fdb61a` + `#111111` CTA, ensured accessible helper & PDPA notice copy |
| `resources/views/public/my-certificates.blade.php` | Aligned participant certificate access form, gold CTA, and `min-h-11` trailing navigation links |
| `resources/views/public/coming-soon.blade.php` | Removed redundant eyebrow pill, aligned holding card to `12px` card system |
| `resources/views/public/training-media.blade.php` | Updated media preview framing and accessible link contrast (`--color-accent-text`) |
