# Design System & Token Architecture

All design tokens live in `resources/css/tokens.css`, `resources/css/institutional-tokens.css`, `resources/css/appearance.css`, `resources/css/app.css`, `resources/css/institutional.css`, `resources/css/filament/admin/theme.css`, and `app/Providers/Filament/AdminPanelProvider.php`.

---

## 1. Core Colour Palette & Contrast Pairing

| Role | Token | Light Mode Hex | Dark Mode Hex | Intended Pairing |
|---|---|---|---|---|
| **Primary Gold Fill** | `--color-brand-gold` / `--color-accent-fill` | `#fdb61a` | `#fdb61a` | Paired exclusively with `#111111` black text (`--color-accent-ink`) |
| **Hover Orange Fill** | `--color-brand-orange` / `--color-accent-hover` | `#fb9709` | `#fb9709` | Button/nav/active-sidebar hover paired with `#111111` black text |
| **Deep Gold Accent Stroke** | `--color-brand-deep` | `#ce7d09` | `#ce7d09` | Decorative trim, structural edge strokes, chart accents |
| **Accessible Text Link** | `--color-accent-text` / `--portal-link` | `#9a5500` | `#fdb61a` | Interactive text links & numeric KPI highlights on `#ffffff`/`#f7f9fa` (light) or `#1b1e26` (dark) |
| **Link Hover** | `--color-accent-text-hover` | `#7a4200` | `#ffd15c` | Hover state for interactive text links |
| **Soft Badge Fill / Ink** | `--color-accent-soft` / `--color-accent-soft-ink` | `#fff8e6` / `#8c4b00` | `#2b220b` / `#fcd36d` | Soft highlight panels, category tags, pending pills (`--color-accent-soft-border`: `#f5d07b` / `#6b4c0b`) |
| **Dark Shell / Nav / Sidebar / Footer** | `--portal-black` | `#111111` | `#090a0d` | Permanent dark public navbar, service emblems, step badges, footer, and Filament sidebar |
| **Charcoal Surface** | `--portal-surface-dark` | `#1c1c1c` | `#14171d` | Sidebar hover background and dark UI trims |
| **Canvas & Card Surfaces** | `--color-paper` / `--color-surface` | `#f7f9fa` / `#ffffff` | `#0e1014` / `#1b1e26` | Page background canvas & elevated card surfaces |
| **Primary & Secondary Ink** | `--color-ink` / `--color-ink-2` / `--color-muted` | `#111111` / `#1c1c1c` / `#596375` | `#f9fafb` / `#e5e7eb` / `#b4bcc9` | Body copy, headings, metadata labels |
| **Dividers & Borders** | `--color-rule` / `--color-rule-strong` | `#e5e7eb` / `#828b99` | `#2d323e` / `#5e6677` | `1px` structural card & input outlines |
| **Status Semantics** | `--color-success` / `--color-warning` / `--color-error` / `--color-info` | `#15803d` / `#a16207` / `#b91c1c` / `#4b5563` | `#4ade80` / `#facc15` / `#f87171` / `#cbd5e1` | Semantic badges and validation states remain distinct from brand gold |

---

## 2. Typography Scale

- **Families:** `'Source Sans 3', 'Portal Source Sans 3', ui-sans-serif, system-ui, -apple-system, sans-serif` (preserving self-hosted WOFF2 font declarations `/fonts/source-sans-3-variable.woff2` and `/fonts/source-sans-3.woff2`).
- **Scale Tokens (`tokens.css`):**
  - `--text-display`: `clamp(2rem, 1.45rem + 1.9vw, 2.85rem)` (`--tracking-display: -0.02em`)
  - `--text-page`: `clamp(1.75rem, 1.4rem + 1.25vw, 2.25rem)`
  - `--text-section`: `clamp(1.375rem, 1.1rem + 0.9vw, 1.75rem)`
  - `--text-title`: `1.25rem`, `--text-lead`: `1.125rem`, `--text-body`: `0.9375rem`, `--text-sm`: `0.875rem`, `--text-xs`: `0.75rem`
- **Admin Scale Override (`theme.css`):** Preserves accessible admin minimums (`--text-xs: 0.875rem`, `--text-sm: 0.9375rem`, `--text-base: 1rem`) and `font-variant-numeric: tabular-nums` across table cells, stat cards, and badges.

---

## 3. Shape, Border & Shadow Language

- `--radius-sm` / `--radius-md`: `8px` (inputs, buttons, dropdowns, sidebar nav links)
- `--radius-card`: `12px` (course cards, shortcut cards, admin `.fi-section` / `.fi-ta-ctn` / `.fi-simple-main`, error & email shells)
- `--radius-pill`: `9999px` (category/delivery badges, status pills, `.step-index`, `.demo-label`, `.fi-badge`, `.error-code`)
- **Shadows:** `--shadow-xs` (`0 1px 2px rgba(17,17,17,0.05)`), `--shadow-sm` (`0 2px 6px rgba(17,17,17,0.06)`), `--shadow-md` (`0 10px 24px rgba(17,17,17,0.09)`), elevated smoothly in `.dark`.

---

## 4. Filament 5 Primary Scale (`AdminPanelProvider.php`)

Replaced `Color::Teal` with a custom brand gold/amber scale registered in `AdminPanelProvider::panel()`:
- `50 => '#fff8e6'`, `100 => '#ffefc2'`, `200 => '#ffe085'`, `300 => '#fecc47'`, **`400 => '#fdb61a'`**, **`500 => '#fb9709'`**, **`600 => '#9a5500'`**, `700 => '#7a4200'`, `800 => '#5c3100'`, `900 => '#3d2000'`, `950 => '#1f1000'`

Paired with `resources/css/filament/admin/theme.css`:
- Permanent `#111111` sidebar with `#ffffff` title + `#fdb61a` subtitle, `#1c1c1c` hover rows, solid `#fdb61a` active item (`#111111` bold ink + `inset 3px 0 0 #fb9709` stripe, `#fb9709` active hover).
- Top-bordered (`4px solid #fdb61a`) `.fi-simple-main` login card with `#fdb61a` primary sign-in button + `#111111` ink and `#9a5500`/`#fdb61a` recovery links.

---

## 5. Custom Brand SVG Assets (`public/images/`)

Replaced all five identity SVGs with cohesive original dark-charcoal/gold/orange corporate training artwork (zero external marks):
- `favicon.svg` — Rounded dark tile (`#111111`) with gold mortarboard icon (`#fdb61a`).
- `public-logo.svg` — Dual-tone shield + mortarboard emblem (`#111111`, `#fdb61a`, `#fb9709`).
- `brand.svg` — Square admin/logo mark matching public branding.
- `training-fallback.svg` — Stylized dark-ground illustration with gold/orange workspace silhouettes when a course photo is absent.
- `institutional-pattern.svg` — Ultra-subtle warm neutral geometric lattice (`opacity` tuned for unobtrusive masthead texture).
