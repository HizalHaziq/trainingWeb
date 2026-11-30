# Presentation Screenshot Index

Captured from the live **Company Training Registration & Management System** (`/home/hizal/trainingWeb`) running on Laravel 13, MySQL 8.4 (`127.0.0.1:33060`), Livewire 4, Filament 5, and Tailwind CSS 4 via headless Chromium (Playwright) and Poppler `pdftoppm`.

- **Desktop Viewport**: `1440 × 900` (`deviceScaleFactor: 2`, Light mode unless noted)
- **Mobile Viewport**: `390 × 844` (`deviceScaleFactor: 2`, Light mode)
- **Primary Screenshot Directory**: `.runtime/presentation-screenshots/`
- **Contact Sheet Gallery**: `.runtime/presentation-screenshots/contact-sheet.png`
- **Close-Up Crops (Canva Slides)**: `.runtime/presentation-screenshots/closeups/`
- **Extended / Full-Page Captures**: `.runtime/presentation-screenshots/extras/`

---

## Primary & Optional Screenshots (`01`–`20`)

| # | Filename | Module | Actual Page URL | Short Explanation | Capture Status | Redaction Performed |
|---|---|---|---|---|---|---|
| 01 | `01-homepage.png` | Public Website | `http://127.0.0.1:8000/` | Company logo, institutional header, navigation bar, and active MIROS-inspired hero banner carousel. | Captured (1440×900, 2×) | None required (fictional seeded brand settings). |
| 02 | `02-training-catalogue.png` | Public Website | `http://127.0.0.1:8000/trainings` | Public training catalogue with course search, category/location filters, sorting, and 7 published programmes. | Captured (1440×900, 2×) | None required (fictional courses). |
| 03 | `03-training-details.png` | Public Website | `http://127.0.0.1:8000/trainings/working-at-height` | Detailed course view displaying title, description, fee summary (`RM 450.00`), hero image, and open session schedule cards. | Captured (1440×900, 2×) | None required. |
| 04 | `04-individual-registration.png` | Registration | `http://127.0.0.1:8000/trainings/working-at-height/register/4` | Multi-step Livewire registration wizard at Step 2 (*Participants*), populated in browser memory with fictional attendee details (not submitted). | Captured (Full page, 1440w, 2×) | Promotional/fictional test inputs only (`Ahmad Zaki bin Omar`). |
| 05 | `05-company-registration.png` | Registration | `http://127.0.0.1:8000/trainings/working-at-height/register/4` | Step 3 (*Sponsorship & Billing*) with *Company-Sponsored* selected and fictional corporate billing fields (`Mega Synergy Engineering Sdn Bhd`). | Captured (Full page, 1440w, 2×) | Fictional company & PIC values only. |
| 06 | `06-registration-confirmation.png` | Registration | `http://127.0.0.1:8000/registration/confirmation/REG-STRIPE-0EGJFN?signature=...` | Signed confirmation page for settled fictional Stripe test registration `REG-STRIPE-0EGJFN`, receipt `#RCP-20261030-SJ5XV`, and PDF receipt download action. | Captured (Full page, 1440w, 2×) | None required (`fictional.stripe.tester@example.test`). |
| 07 | `07-registration-status.png` | Registration | `http://127.0.0.1:8000/registration/status` | Authenticated *My Registrations* tracking view (`admin@example.test`) showing confirmed *Hazmat Level 2* bookings and seat counts. | Captured (Full page, 1440w, 2×) | None required (`admin@example.test` fictional QA records). |
| 08 | `08-admin-dashboard.png` | Administrator | `http://127.0.0.1:8000/admin` | Filament 5 Admin Dashboard featuring command bar quick actions, 6 operational metric cards, and priority action queue. | Captured (1440×900, 2×) | None required. |
| 09 | `09-training-management.png` | Administrator | `http://127.0.0.1:8000/admin/trainings` | Training Programmes CRUD table with Status/Category filters, featured toggles, session counts, and row actions. | Captured (1440×900, 2×) | None required. |
| 10 | `10-training-creation.png` | Administrator | `http://127.0.0.1:8000/admin/trainings/create` | *Create Training Programme* form showing title/slug inputs, category/delivery selectors, and rich-text description editor. | Captured (1440×900, 2×) | None required. |
| 11 | `11-registration-management.png` | Administrator | `http://127.0.0.1:8000/admin/registrations` | Registration management table with status, programme, and sponsorship filters plus CSV export. | Captured (1440×900, 2×) | None required (top rows belong to fictional UAT personas). |
| 12 | `12-attendance-management.png` | Administrator | `http://127.0.0.1:8000/admin/attendance?session=4` | Attendance & Check-in console showing session progress (`3 / 8` checked in), live camera QR scanner panel, and manual 64-char token check-in. | Captured (1440×900, 2×) | None required (`No ID on file` on fictional roster). |
| 13 | `13-certificates.png` | Certificates | `http://127.0.0.1:8000/admin/certificates` | Certificates registry listing issued credentials (`CERT-2026-000004`–`000006`), status badges, PDF download, and CSV registry export. | Captured (1440×900, 2×) | None required (`Haji Ismail bin Ahmad` fictional QA record). |
| 14 | `14-payments-finance.png` | Payments & Finance | `http://127.0.0.1:8000/admin/payments` | Payments & Finance overview displaying 4 settlement summary KPIs (*Pending*, *Billplz Sandbox*, *Stripe Test*, *Confirmed Live*), filters, and Stripe/Simulated transaction rows. | Captured (Full page, 1440w, 2×) | Checked DOM (`0` personal PII hits; Stripe test tokens absent from table list). |
| 15 | `15-reports.png` | Reports | `http://127.0.0.1:8000/admin/reports` | Operational reports hub filtered to `2026-10-01`–`2026-11-30` showing 9 report tabs, summary metrics (`21` registrations, `RM 11,050.00`), registration table, and CSV/print export. | Captured (1440×900, 2×) | **Yes** — 1 cancelled legacy row in full date range (`ssss` on `REG-01M6403KEWHY1TE0PHY8GBAWVJ`) masked in DOM as `Redacted Participant`. |
| 16 | `16-website-settings.png` | Website Settings | `http://127.0.0.1:8000/admin/website-settings` | Website & Company Settings form managing fictional brand identity, logo path, contact info, and social links. | Captured (1440×900, 2×) | None required (seeded fictional settings). |
| 17 | `17-mobile-homepage.png` | Responsive UI (Optional) | `http://127.0.0.1:8000/` | Responsive mobile layout of the public homepage at `390 × 844` showing collapsed menu button, utility actions, and hero CTA. | Captured (390×844, 2×) | None required. |
| 18 | `18-dark-mode.png` | Accessibility / Theme (Optional) | `http://127.0.0.1:8000/` | Dark mode rendering of the public homepage (`filament:theme:mode = dark`, `prefers-color-scheme: dark`). | Captured (1440×900, 2×) | None required. |
| 19 | `19-training-evaluation.png` | Evaluation / Feedback (Optional) | `http://127.0.0.1:8000/training-feedback/39VoAJE0uSxRJVirBEsxk8lLplS3kXNAXBNMIRdn` | Participant course evaluation survey with 7 rating criteria (`1`–`5`), feedback textareas, and anonymous submission toggle. | Captured (Full page, 1440w, 2×) | None required (unsubmitted fictional course token). |
| 20 | `20-certificate-pdf.png` | Certificates (Optional) | `storage/app/private/certificates/CERT-2026-000001.pdf` | Rendered PNG (`220 DPI` via `pdftoppm`) of actual issued PDF certificate `CERT-2026-000001` for `Browser Test Participant`. | Captured (PDF → PNG, 220 DPI) | None required (100% fictional test certificate; no NRIC/email on PDF). |

---

## Additional Extended Captures (`extras/`)

- `extras/01-homepage-full.png` — Complete full-page scroll of `/` including course cards, upcoming schedules, 3-step guide, about/contact blocks, and footer.
- `extras/02-training-catalogue-full.png` — Complete `/trainings` catalogue showing all 7 programmes.
- `extras/03-training-details-schedules.png` — Mid-page crop of `/trainings/working-at-height` showing *Available schedules* and *Register Now* buttons.
- `extras/03-training-details-full.png` — Full syllabus, instructor profile, and entry requirements on `/trainings/working-at-height`.
- `extras/05-company-registration-review.png` — Step 4 (*Review your application*) showing itemized `RM 900.00` pro-forma total for 2 fictional participants and company sponsorship.
- `extras/06-company-registration-confirmation.png` — Signed confirmation page for company-sponsored `REG-01M657CJFWGE6JW9M7GJ2ACMHP` (`Awaiting approval` status).
- `extras/07-registration-status-lookup.png` — Unauthenticated PDPA magic-link status lookup page at `/registration/status`.
- `extras/08-admin-dashboard-full.png` — Full Filament Dashboard including *Upcoming sessions* and *Recent registrations* tables.
- `extras/10-training-creation-full.png` — Complete *Create Training Programme* schema including Pricing, Attendance/Certificate Rules, Images/PDF upload, and Publication settings.
- `extras/11-registration-view.png` — Detailed record view for `REG-01M657CJFWGE6JW9M7GJ2ACMHP` with *Registered participants* relation table (`Siti Nurhaliza`).
- `extras/12-attendance-roster-full.png` — Complete attendance page including all 8 confirmed roster rows and check-in actions.
- `extras/13-certificate-verification.png` — Public certificate verification page at `/verify-certificate/02680f2f-3f6c-442d-be92-4a486d8db919` showing built-in privacy masking (`B****** T***`) and authenticity status.
- `extras/14-payments-finance-viewport.png` — Initial `1440×900` fold of `/admin/payments`.
- `extras/14-payment-stripe-detail.png` — Full Stripe payment detail (`PAY-01M65BSEM618B9M0810N8R2TMP`) with gateway transaction relation table; `cs_test_...` and `pi_...` test identifiers masked in UI before capture.
- `extras/15-reports-summary-full.png` — Full *Registration summary* report (`21` records, legacy row masked as `Redacted Participant`) + horizontal bar chart.
- `extras/15-reports-popularity-full.png` — *Programme popularity* report tab showing confirmed seats and fees per course.
- `extras/16-banners-management.png` — Hero banner CMS table at `/admin/banners`.
- `extras/16-website-settings-full.png` — Complete Website & Company Settings page including customer registration/contact instructions.
- `extras/17-mobile-homepage-full.png` — Full-page mobile (`390×844`) layout.
- `extras/18-dark-mode-admin.png` — Dark mode capture of Filament `/admin` dashboard.
- `extras/19-admin-evaluations.png` — Submitted course evaluations registry at `/admin/training-evaluations`.
- `extras/19-training-evaluation-viewport.png` — Above-the-fold `1440×900` capture of the course evaluation survey.

---

## Canva Slide Close-Up Crops (`closeups/`)

Generated directly from clean rendered elements without altering original screenshots:

1. `closeups/slide-public-hero.png` — Public hero carousel component (Public Website slide).
2. `closeups/slide-public-cards.png` — 3-column training programme cards with images & fees (Public Website slide).
3. `closeups/slide-registration-wizard.png` — 4-step indicator + Participant form fields (Registration Module slide).
4. `closeups/slide-registration-confirmation.png` — Registration confirmation card + settled receipt bar (Registration / Payments slide).
5. `closeups/slide-admin-kpis.png` — Quick actions bar + Operational Metrics KPI cards (Administration Module slide).
6. `closeups/slide-attendance-qr.png` — Session stats bar + QR scanner / token verification panel (Administration / Attendance slide).
7. `closeups/slide-payments-summary.png` — Financial settlement KPI cards + payment gateway status rows (Payments & Certificates slide).
8. `closeups/slide-certificate-verify.png` — Public certificate verification banner + credential summary card (Payments & Certificates slide).

---

## Quality Check & Discovered Application Observations

During capture and visual review (no application code was altered):

- **All 20 requested captures + contact sheet succeeded** with zero console errors and zero failed HTTP requests during capture runs.
- **Confirmed real defect in registration confirmation & status views**:
  - In `resources/views/public/registration-confirmation.blade.php` and `resources/views/public/registration-status.blade.php`, attendee names render blank (`fictional.stripe.tester@example.test` / empty `Participants:` list) because the Blade templates read `$rp->participant->name` instead of `$rp->participant->full_name`.
  - Additionally, `registration-status.blade.php` line 77 compares `$registration->status->value === 'pending_approval'` while the enum uses `'awaiting_approval'`.
- **Contrast issue on PDF Receipt button**:
  - On `06-registration-confirmation.png`, inside *Payment Verified & Settled*, the *Download PDF Receipt* button uses dark ink (`var(--color-accent-ink)`) on a dark green background (`bg-[var(--color-success)]`), lowering text contrast.
- **Homepage lazy image note**:
  - `first-aid.webp` uses `loading="lazy"` below the fold on `/` (initially un-decoded at `y=0`), then decodes and renders properly when eager-loaded/scrolled (verified visually in `extras/01-homepage-full.png` and `02-training-catalogue.png`).
- **Discrepancy in Booking Notes copy**:
  - On `03-training-details.png`, the sidebar *Booking Notes* still displays placeholder copy (*"Online registration is coming soon..."*) next to active *Register Now* schedule buttons.
