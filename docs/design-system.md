# Company Training Registration & Management System — Design System

**Design Framework:** Hallmark v2.0.0 (`--brand`, `--redesign full`)  
**Design Direction:** Authoritative Corporate & Compliance Training Platform  
**Target Audience:** Individual applicants, Corporate HR Managers, Safety Coordinators, Training Administrators  
**Core Values:** Trust, Precision, Workplace Safety, Uncluttered Legibility, Frictionless Registration  

---

## 1. Design Tokens & Variables

All tokens are formally declared in `resources/css/tokens.css` and imported via `resources/css/app.css`.

### Color Palette (OKLCH Tokens)

| Token Name | Value | Hex Equivalent | Role & Context |
| :--- | :--- | :--- | :--- |
| `--color-paper` | `oklch(99.0% 0.003 185)` | `#fbfdfc` | Primary page ground; crisp, clean architectural white |
| `--color-paper-2` | `oklch(97.2% 0.005 185)` | `#f4f7f6` | Secondary well surface; quiet background for cards & sections |
| `--color-paper-3` | `oklch(94.5% 0.008 185)` | `#e9efed` | Interactive card hover, table row highlight |
| `--color-ink` | `oklch(22.0% 0.035 205)` | `#0d272c` | Primary deep pine/forest charcoal; high-contrast reading text |
| `--color-ink-2` | `oklch(36.0% 0.030 205)` | `#274246` | Secondary display ink; section titles and strong captions |
| `--color-muted` | `oklch(52.0% 0.022 205)` | `#5a7074` | Metadata, schedule timestamps, table headers, descriptions |
| `--color-rule` | `oklch(91.0% 0.008 190)` | `#dce3e1` | Hairline borders, dividers, subtle card contours |
| `--color-accent` | `oklch(48.0% 0.095 185)` | `#0f766e` | Verified corporate brand pine; primary CTA, key signals |
| `--color-accent-hover` | `oklch(42.0% 0.090 185)` | `#0b5d57` | Hover state for primary buttons |
| `--color-accent-soft` | `oklch(95.0% 0.025 185)` | `#e6f2ef` | Subtle accent pill backgrounds, active filter chips |
| `--color-accent-ink` | `oklch(99.5% 0.001 0)` | `#ffffff` | High-contrast text on accent surfaces |
| `--color-focus` | `oklch(48.0% 0.095 185)` | `#0f766e` | Instant 2px solid focus ring with 2px offset |
| `--color-success` | `oklch(55.0% 0.12 150)` | `#15803d` | Confirmed registrations, seats committed |
| `--color-warning` | `oklch(68.0% 0.14 75)` | `#b45309` | Low seat warning, payment pending, registration deadline |
| `--color-error` | `oklch(52.0% 0.19 27)` | `#be123c` | Session cancelled, rejection alert, validation errors |

---

## 2. Typography Hierarchy

- **Display Face:** `Albert Sans` (Google Fonts, geometric wayfinding grotesk with optical weights 500/600/700).
- **Body Face:** `Public Sans` (Google Fonts, neutral government/enterprise utility grotesque for dense tabular data and forms).
- **Numbers & Metrics:** `font-variant-numeric: tabular-nums` (`.num`, `.figure`, `td.num`).

| Type Style | CSS Token / Class | Font Family | Size & Leading | Usage |
| :--- | :--- | :--- | :--- | :--- |
| **Hero Display** | `--text-display` | Albert Sans 700 | `clamp(2.5rem, 4vw + 1rem, 4rem)`, line-height 1.05 | Homepage hero banner |
| **Section Title** | `--text-section` | Albert Sans 700 | `clamp(1.75rem, 2.2vw + 0.8rem, 2.75rem)`, line-height 1.15 | Major section headlines |
| **Sub-heading** | `--text-title` | Albert Sans 600 | `clamp(1.2rem, 1vw + 0.75rem, 1.5rem)`, line-height 1.25 | Card titles, group heads |
| **Lead Paragraph**| `--text-lead` | Public Sans 400 | `clamp(1.05rem, 0.3vw + 0.95rem, 1.25rem)`, line-height 1.5 | Hero lead text, overview summaries |
| **Body Text** | `--text-md` | Public Sans 400 | `1rem` (16px), line-height 1.55 | Paragraphs, rich course descriptions |
| **Interface / Meta**| `--text-sm` | Public Sans 500 | `0.875rem` (14px), line-height 1.4 | Form labels, navigation items, buttons |
| **Caption / Badge** | `--text-xs` | Public Sans 600 | `0.8125rem` (13px), line-height 1.35 | Badges, tags, timestamps (untracked) |

### Strict Hallmark Typography Rules
1. **Never an eyebrow**: No small tracked uppercase lines (e.g. `p.eyebrow` with `tracking-widest uppercase`).
2. **Never tracked capitals**: Table headers, badges, and labels use natural sentence-case or title-case without artificial tracking.
3. **Never middle-dot meta strings**: Replace `·` separators with semantic whitespace, discrete badge pills, or tabular grid columns.
4. **Balanced line wraps**: `text-wrap: balance` on all `h1`, `h2`, `h3`, and `overflow-wrap: break-word; min-width: 0`.

---

## 3. Spatial System & Containers

- **Maximum Width:** `1280px` (`--container: 1280px`), centered with expanding gutters at larger viewports (`1920px`).
- **Gutters:**
  - Desktop (>= 1024px): `40px`
  - Tablet (>= 640px): `24px`
  - Mobile (< 640px): `16px`
- **Section Rhythm:**
  - Major sections: `py-16 lg:py-20` (`--section-gap: 96px`)
  - Sub-sections & card grids: `gap-6 lg:gap-8`
- **Borders & Radii:**
  - Standard card radius: `12px` (`rounded-xl`)
  - Subtle button/input radius: `8px` (`rounded-lg`)
  - Pill badges: `9999px` (`rounded-full`)
  - Border hair: `1px solid var(--color-rule)`

---

## 4. Components & Interactions

### Buttons
- **Primary Button (`.btn-primary`)**:
  - Background: `var(--color-accent)` (`#0f766e`)
  - Text: `var(--color-accent-ink)` (`#ffffff`), font weight 600
  - Hover: `var(--color-accent-hover)` (`#0b5d57`)
  - Transition: `transition-colors duration-150 ease-out`
  - Focus: Instant visible outline `2px solid var(--color-focus)` with `2px offset`
- **Secondary Button (`.btn-secondary`)**:
  - Background: `var(--color-paper)`
  - Border: `1px solid var(--color-rule)`
  - Text: `var(--color-ink)`
  - Hover: `background-color: var(--color-paper-2); border-color: var(--color-ink-2)`

### Form Controls
- **Inputs & Selects (`.form-input`, `.form-select`)**:
  - Height: `44px` (`min-h-11`)
  - Background: `white`
  - Border: `1px solid var(--color-rule)`
  - Text: `var(--color-ink)`
  - Focus: `border-color: var(--color-accent); box-shadow: 0 0 0 3px color-mix(in oklab, var(--color-accent) 15%, transparent)`
- **Labels (`.form-label`)**:
  - Size: `0.875rem` (14px)
  - Weight: 600
  - Color: `var(--color-ink)`

### Cards & Schedules
- Training cards feature unified aspect ratio `16/9` with crisp hairline borders, high-contrast category pills, clear date/venue information, and high-visibility price tags.
- Nested cards-in-cards are replaced by structured tabular rows or borderless list items on well surfaces.

---

## 5. Accessibility (WCAG 2.2 AA)
- Contrast ratio between text and surface strictly exceeds `4.5:1` for regular text and `3:1` for large text.
- Form inputs have explicit `<label for="...">` associations.
- Error messages use `role="alert"` and clear icons.
- Complete keyboard operability across banner carousel, dropdown menus, Livewire filters, and multi-step registration forms.
- `@media (prefers-reduced-motion: reduce)` disables all animations and transitions.

