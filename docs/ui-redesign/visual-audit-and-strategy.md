# Visual Audit & Redesign Strategy

## 1. Visual Inspiration Without Copying

The attached MIROS reference screenshot establishes an authoritative **high-contrast corporate portal aesthetic**:
- **Primary Brand Colour:** Golden Yellow (`#fdb61a`) for active navigation states, primary CTAs, and structural accent borders.
- **Secondary Accent:** Vibrant Orange (`#fb9709`) for hover energy and active edge stripes, paired with deep amber (`#9a5500`) for accessible text links on light surfaces.
- **Dark Anchor Surfaces:** Soft Black (`#111111`) and Charcoal (`#1c1c1c`) for navigation bands, service icon medallions, admin sidebar, and footer.
- **Clean Neutral Canvas:** Off-White (`#f7f9fa`), Pure White (`#ffffff`), and subtle hairline borders (`#e5e7eb`).

Strictly avoided:
- No external organization names, logos, conference artwork, QR banners, or road-safety domain imagery were copied.
- Existing company configuration keys (`company.name`, `company.footer`, `company.location`, `company.email`, `company.phone`) and original corporate training assets remain authoritative.

---

## 2. Baseline Visual & Accessibility Findings (`Before`)

Auditing the pre-redesign portal and admin workspace identified six key visual and usability gaps:

1. **Fragmented Theme Identity Between Public & Admin:**
   The public portal used `#ffa500` amber with institutional `#2169aa` blue links and sharp `3px`/`4px` corners, whereas Filament Admin used a teal (`Color::Teal`) + navy (`#172b44`) theme — creating a disjointed experience for staff navigating between public previews and the admin workspace.
2. **Low-Contrast Accent Usage & Stale Utility Classes:**
   Multiple Blade views used light amber/teal accent text directly on light backgrounds, stray `r` / `to-teal-400` / `bg-purple-100` classes, `bg-[var(--color-warning)] text-[var(--color-warning)]` icon containers, and `text-[var(--color-accent-ink)]` on dark-green success badges.
3. **Sub-44px Public Touch Targets (72 Findings in `qa-before.json`):**
   Course card title links (`h3 a`), `View all courses` / `See all schedules` links, upcoming session title links, breadcrumb `Home` links, `Reset all filters`, footer contact anchors, and the feedback `Submit anonymously` checkbox all measured below `44px` in at least one dimension.
4. **Admin Work Queue Semantic Defect (2 axe-core Rules):**
   `WorkQueue` rendered links and `<div>` elements inside a `<dl class="work-queue-counts">`, triggering serious `definition-list` and `dlitem` violations on the admin dashboard.
5. **Footer Column Alignment & Status Badge Wrapping:**
   Inline-flex overrides in footer anchors caused multi-link columns to wrap horizontally instead of stacking cleanly, while `"Privacy Masked"` on certificate verification wrapped mid-phrase and card/eyebrow pills over-decorated hero headings.
6. **Dark-Mode Step Badge Contrast Trap:**
   During initial dark-mode verification on the homepage, `.step-index` (`01`, `02`, `03`) inherited `background: var(--color-ink)` which flipped to `#f9fafb` in dark mode alongside `#fdb61a` gold numerals (`1.69:1` contrast).

---

## 3. Redesign Strategy (`After`)

- **Unify Public, Admin, Login, Errors, and Email:** Bring the entire product under one cohesive Gold/Orange/Black/Off-White design system while preserving clear visual hierarchy between marketing bands and dense operational admin tables.
- **Modernize Shape Language:** Transition from rigid `3px`/`4px` corners to balanced `12px` cards, `8px` buttons/inputs/sidebar items, and `9999px` pill status/category tags.
- **Contrast-First Colour Engineering:** Use `#fdb61a` / `#fb9709` strictly for fills paired with `#111111` ink (never white text on gold), `#9a5500` (`>= 5.3:1`) for interactive amber text links on light surfaces, `#8c4b00` on `#fff8e6` for soft amber badges, and `#fdb61a` on `#161920`/`#1b1e26` in dark mode.
- **Accessible Semantics & Hit Targets Everywhere:** Fix `WorkQueue` markup to `<div class="work-queue-counts">` + `<h3>` + `<p>`, give `.step-index` explicit `#111111` background + subtle gold border in both light and dark modes, stack footer column links vertically with `44px` hit height, enforce `>= 44px` on all public interactive controls/breadcrumbs, and size the anonymous feedback checkbox hit area to `44x44px` while rendering a crisp `20x20px` custom visual indicator.
