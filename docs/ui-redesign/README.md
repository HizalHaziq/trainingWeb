# Company Training System — Gold, Orange & Black Visual Redesign

**Stage Scope:** UI/UX Redesign Only (Zero Business-Logic Changes)  
**Environment:** Isolated Bubblewrap UAT (`theme-jail`, MySQL `127.0.0.1:33063`, Live Preview `http://127.0.0.1:8040`)  
**Host Codebase Status:** Original application files and databases preserved untouched (`docs/ui-redesign/` contains reports & sanitized screenshots only)

---

## Executive Summary

The Company Training Registration & Management System has been visually redesigned across both the **public training portal** (Laravel + Livewire 4 + Tailwind CSS 4) and the **Filament 5 administrative panel** (plus email and HTTP error templates) using a cohesive **gold (`#fdb61a`), vibrant orange (`#fb9709`), black (`#111111`), and off-white (`#f7f9fa`)** identity inspired by the attached visual colour reference.

All branding remains 100% original to the company training portal: zero external institutional names, logos, conference marks, road-safety branding, or fabricated claims were introduced. Functional workflows — catalogue filtering, multi-step registration, seat holds, payments in simulated mode, QR attendance, completion evaluation, certificate verification, and admin CRUD/reports — remain completely unchanged.

---

## Key Outcomes Verified

| Verification Dimension | Before Baseline | After Redesign |
|---|---|---|
| **Visual Language** | Split amber/sharp public (`3px`/`4px`) vs teal/navy admin | Unified Gold (`#fdb61a`), Orange (`#fb9709`), Black (`#111111`), Off-white (`#f7f9fa`) across Public, Admin, Error & Email |
| **Component Geometry** | Sharp `3px`/`4px` public corners; teal sidebar | `12px` card radius, `8px` inputs/buttons, `9999px` pill badges |
| **Playwright Screen Captures** | 23 captures | 27 captures (added dark-mode public/admin, mobile login, 404, confirmation) |
| **Viewport Overflow** | 0 (`sw === iw`) across 23 captures | 0 (`sw === iw`) across all 27 captures |
| **Touch Targets (`< 44px`)** | 72 small public targets (`qa-before.json`) | **0** small public targets (`qa-after.json`) |
| **axe-core Accessibility Rules** | 2 violations (`definition-list`, `dlitem` on admin dashboard) | **0** violations across all audited pages |
| **PHPUnit Regression Suite** | — | **457 tests, 2,481 assertions passed** (`00:34.715`, 0 failures, 0 skipped) |
| **Modified Code Files** | — | 38 visual/template/CSS/SVG files + `public/build/` (0 migrations/controllers/services modified) |

---

## Deliverable Index

1. [Visual Audit & Redesign Strategy](visual-audit-and-strategy.md)
2. [Design System & Tokens Architecture](design-system-tokens.md)
3. [Public & Admin Visual Changes Inventory](public-and-admin-changes.md)
4. [QA, Accessibility & Regression Report](qa-and-accessibility-report.md)
5. [Before & After Screenshot Index](screenshot-comparison-index.md)
6. [Isolation & Staging Promotion Plan](isolation-and-staging-promotion-plan.md)
7. Sanitized Screenshot Archives: `docs/ui-redesign/screenshots/before/` (23 PNGs) & `docs/ui-redesign/screenshots/after/` (27 PNGs)

---

## Deferred Features & Guardrails

The isolated preview strictly enforces the four deferred capability boundaries:
- No live Stripe or Billplz API credentials or outbound gateway requests (`PAYMENT_LIVE_ENABLED=false`, `EXTERNAL_PAYMENTS_ENABLED=false`, `Http::preventStrayRequests()`, Stripe SDK egress blocker).
- No SMTP delivery (`MAIL_MAILER=array`).
- No persistent scheduler daemons (`QUEUE_CONNECTION=sync`).
- No certificate reissue (F2/F3) logic changes.
