# Responsive Design, Accessibility (WCAG 2.1 AA) & Theme Verification Report

**Audit Date:** 2026-11-30  
**Browser Engine:** Playwright / Chromium (`run_e2e_audit.py`) with live `axe-core` injection  
**Evidence:** `.runtime/business-workflow-audit/e2e-results.json`, `.runtime/business-workflow-audit/screenshots/*.png` (17 screenshots)

---

## 1. Automated `axe-core` WCAG 2.1 AA Audit Across 15 Screens

After remediating `DEF-09` (serious color contrast violation on `company-coordinators`), **all 15 audited screens across the Public Portal, Individual Dashboard, Company Portal, and Filament 5 Admin Panel passed with ZERO violations**:

| # | Screen | Route Tested | Axe Passes | Violations (Baseline -> Final) | Status |
|---:|---|---|---:|---:|---|
| 1 | Public Homepage | `/` | 31 | 0 -> **0** | `PASS` |
| 2 | Training Catalogue | `/trainings` | 24 | 0 -> **0** | `PASS` |
| 3 | Training Detail | `/trainings/road-safety-audit-practitioner` | 19 | 0 -> **0** | `PASS` |
| 4 | Registration Wizard Step 1 | `/trainings/road-safety-audit-practitioner/register/1` | 23 | 0 -> **0** | `PASS` |
| 5 | Individual Sign-In | `/my-training/sign-in` | 21 | 0 -> **0** | `PASS` |
| 6 | Individual Dashboard | `/my-training` | 24 | 0 -> **0** | `PASS` |
| 7 | Company Registration | `/company/register` | 21 | 0 -> **0** | `PASS` |
| 8 | Company Dashboard | `/company/dashboard` | 17 | 0 -> **0** | `PASS` |
| 9 | Company Coordinators | `/company/coordinators` | 22 | **1 serious (`DEF-09`) -> 0** | `PASS` |
| 10 | Company Register Employees | `/company/trainings/1/register` | 21 | 0 -> **0** | `PASS` |
| 11 | Company Pending Approvals | `/company/approvals` | 18 | 0 -> **0** | `PASS` |
| 12 | Company Payment Details | `/company/registrations/{ref}/payment` | 18 | 0 -> **0** | `PASS` |
| 13 | Filament Admin Dashboard | `/admin` | 31 | 0 -> **0** | `PASS` |
| 14 | Filament View 20-Seat Registration | `/admin/registrations/6` | 33 | 0 -> **0** | `PASS` |
| 15 | Filament Payments List | `/admin/payments` | 31 | 0 -> **0** | `PASS` |
| **TOTAL** | **15 Audited Screens** | — | **354** | **1 -> 0** | **`PASS`** |

---

## 2. Multi-Viewport Responsive Layout Verification (`UX-RESP`)

Tested across **5 real viewports** checking `document.documentElement.scrollWidth <= window.innerWidth` and visually inspecting captured PNGs:

| Viewport | Device Class | Screens Verified | Horizontal Overflow | Screenshot Evidence |
|---|---|---|:---:|---|
| `375 × 812` | Compact mobile (iPhone mini/SE) | Public Home, Company Payment Details | `0 px` (`None`) | `resp-home-375x812.png`, `resp-company-pay-375x812.png` |
| `390 × 844` | Standard mobile (iPhone 14/15) | Public Home | `0 px` (`None`) | `resp-home-390x844.png` |
| `768 × 1024` | Tablet portrait | Public Home | `0 px` (`None`) | `resp-home-768x1024.png` |
| `1366 × 768` | Standard laptop | Public Home, Wizard, Individual, Company, Admin | `0 px` (`None`) | `01-public-home-1366.png`..`11-admin-payments.png` |
| `1920 × 1080` | Full HD desktop | Public Home | `0 px` (`None`) | `resp-home-1920x1080.png` |

**JavaScript Runtime Stability:** `page_errors = 0` across the entire 67-check Playwright run. The only 2 recorded console resource errors were expected HTTP `404` responses from deliberate negative security/scope probes (unpublished draft training `PUB-15` and retired `/admin/attendance` `TRN-02`).

---

## 3. Visual Polish & Theme Mode Verification (`UX-THEME`)

- **Public Portal Theme Switcher:** Verified Light, Dark, and System modes; switching to `dark` applied dark tokens cleanly (`theme-public-dark.png`) and **persisted across full page reload** (`dark_set='dark'`, `dark_persisted='dark'`, `light_set='light'`, `system_set='system'`).
- **Filament Admin Panel:** Built-in Light / Dark / System switcher active in user menu.
- **Company Portal (`PARTIAL` — `BLK-09`):** `resources/views/components/company-layout.blade.php` renders in fixed light mode without a dark/theme toggle (`company_has_switcher=False`). Marked `PARTIAL` rather than `PASS`.

## 4. UI & Accessibility Defects Remediated

- **`DEF-09` (P2 — Fixed & Retested):** Replaced `text-slate-400` with `text-slate-600` in `resources/views/company/account/coordinators.blade.php` (line 42) so status helper text exceeds WCAG 2.1 AA 4.5:1 contrast.
- **`DEF-10` (P3 — Fixed & Retested):** Added explicit utility overrides (`!text-base sm:!text-lg !leading-snug !max-w-none`) on the Company Portal topbar `<h1>` in `resources/views/components/company-layout.blade.php` so unlayered `base.css` `h1` styles no longer inflate the header bar.
- **`DEF-06` (P2 — Fixed & Retested):** Styled invoice/receipt download actions cleanly and corrected unit-rate math in `resources/views/company/trainings/payment.blade.php` (`08-company-billing-invoice.png`, `resp-company-pay-375x812.png`).
