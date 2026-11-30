# Stage 2B Accessibility & Mobile Touch Target Report (AUD-016)

**Issue:** `AUD-016` — Mobile touch targets below the `44 × 44` CSS px project target  
**Status:** **RESOLVED**

---

## 1. Before-Repair Baseline Measurement (`390 × 844`, Light Mode)

Measured via headless Chromium Playwright before CSS modifications ([stage-2b-touch-before.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2b-touch-before.json)):

| Control | Before Dimensions (CSS px) | Result vs `44 × 44` Goal |
| :--- | :--- | :--- |
| `.appearance-trigger` | `38.00 × 38.00` | Below `44 × 44` |
| `.category-discovery a` (`First Aid & Emergency Response`) | `238.00 × 36.39` | Below `44` px height |
| `.category-discovery a` (`Supervisor demonstration (fictional)`) | `268.00 × 36.39` | Below `44` px height |
| `.category-discovery a` (`Workplace Safety & Health`) | `204.00 × 36.39` | Below `44` px height |

---

## 2. CSS Changes & Vite Build

- [appearance.css](file:///home/hizal/trainingWeb/resources/css/appearance.css): Expanded `.appearance-trigger` from `2.375rem` to `2.75rem × 2.75rem` (`44 × 44` CSS px), `.appearance-menu` width to `16.5rem`, and `.appearance-menu-item` & `.appearance-font-btn` minimum height to `2.75rem` (`44` px).
- [app.css](file:///home/hizal/trainingWeb/resources/css/app.css): Expanded `.category-discovery a` to `min-height: 2.75rem; min-width: 2.75rem; padding: 0.5rem 1rem` (`44` px height) while preserving wrap ergonomics.
- [institutional.css](file:///home/hizal/trainingWeb/resources/css/institutional.css): Enlarged `.portal-carousel-dots button` (`width: 2.75rem; height: 2.75rem` across mobile and desktop), `.portal-shortcut-column > a` (`min-height: 2.75rem`), and `.site-footer a` (`min-height: 2.75rem`).
- Rebuilt production assets with `npm run build` (`vite` output recorded in [manifest.json](file:///home/hizal/trainingWeb/public/build/manifest.json): `assets/app-Bx-5RNnt.css`, `assets/theme-BQCOjUWA.css`, `assets/app-D4GxJqVu.js`).

---

## 3. After-Repair Responsive & Touch-Target Matrix

Measured via headless Chromium Playwright ([stage-2b-browser-results.json](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2b-browser-results.json)):

| Viewport & Theme | `scrollWidth` / `innerWidth` | `.appearance-trigger` | Category Chips (min W × H) | Carousel Dots (min W × H) | Carousel Arrows (min W × H) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `mobile_390` Light | `390 / 390` | `44 × 44` | `208 × 44` | `44 × 44` | `44 × 44` |
| `mobile_390` Dark | `390 / 390` | `44 × 44` | `208 × 44` | `44 × 44` | `44 × 44` |
| `tablet_768` Light | `768 / 768` | `44 × 44` | `208 × 44` | `44 × 44` | `44 × 44` |
| `tablet_768` Dark | `768 / 768` | `44 × 44` | `208 × 44` | `44 × 44` | `44 × 44` |
| `laptop_1024` Light | `1024 / 1024` | `44 × 44` | `208 × 44` | `44 × 44` | `44 × 44` |
| `laptop_1024` Dark | `1024 / 1024` | `44 × 44` | `208 × 44` | `44 × 44` | `44 × 44` |
| `desktop_1440` Light | `1440 / 1440` | `44 × 44` | `208 × 44` | `44 × 44` | `44 × 44` |
| `desktop_1440` Dark | `1440 / 1440` | `44 × 44` | `208 × 44` | `44 × 44` | `44 × 44` |

Additional interactive checks at `390 × 844`:
- Open `.appearance-menu-item` minimum height: `44` px; `.appearance-font-btn` minimum height: `46.78` px.
- Enabling `Extra large` font scale kept `scrollWidth <= innerWidth` (`0` horizontal overflow).
- Clicking carousel slide 2 dot updated `aria-pressed="true"`.
- Zero console errors, zero page errors, `0` failed asset requests, `fontsStatus: "loaded"`.

---

## 4. WCAG 2.2 AA Automated Axe-Core Audits (`18` Scans, `0` Violations)

| Surface | Passes | Violations |
| :--- | :--- | :--- |
| `admin-attendance-light` | `32` | `0` |
| `admin-settings-light` | `29` | `0` |
| `home-mobile_390-light` / `dark` | `30` / `30` | `0` / `0` |
| `catalogue-mobile_390-light` / `dark` | `24` / `24` | `0` / `0` |
| `register-mobile_390-light` / `dark` | `23` / `23` | `0` / `0` |
| `status-mobile_390-light` / `dark` | `21` / `21` | `0` / `0` |
| `home-desktop_1440-light` / `dark` | `30` / `30` | `0` / `0` |
| `catalogue-desktop_1440-light` / `dark` | `25` / `25` | `0` / `0` |
| `register-desktop_1440-light` / `dark` | `24` / `24` | `0` / `0` |
| `status-desktop_1440-light` / `dark` | `22` / `22` | `0` / `0` |

Mobile screenshots captured in [journey-c-mobile-390-light.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2b-screenshots/journey-c-mobile-390-light.png) and [journey-c-mobile-390-dark.png](file:///home/hizal/trainingWeb/docs/post-audit-repair/evidence/stage-2b-screenshots/journey-c-mobile-390-dark.png).
