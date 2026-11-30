# Before & After Screenshot Comparison Index

All screenshots below are sanitized captures containing only synthetic preview fixtures (`Company Training (Fictional)`, `example.test` synthetic addresses, `Preview Administrator (Synthetic)`). Zero real customer data or secrets are stored.

---

## 1. Public Website Captures

| Route / Surface | Viewport | Theme | Before (`23` captures) | After (`27` captures) | Key Visual Improvements |
|---|---|---|---|---|---|
| Homepage `/` | `1440x900` | Light | [before/01](screenshots/before/01-public-home-1440.png) | [after/01](screenshots/after/01-public-home-1440.png) | Elevated white masthead, `#111111`+`#fdb61a` navbar, elevated `12px` service shortcut cards, crisp black+gold step pills, vertically stacked `#111111` footer (`smallTargets: 11 -> 0`) |
| Homepage `/` | `1024x768` | Light | [before/02](screenshots/before/02-public-home-1024.png) | [after/02](screenshots/after/02-public-home-1024.png) | Zero overflow (`1024/1024`), `11 -> 0` small targets |
| Homepage `/` | `768x1024` | Light | [before/03](screenshots/before/03-public-home-768.png) | [after/03](screenshots/after/03-public-home-768.png) | Tablet layout grid transition, `11 -> 0` small targets |
| Homepage `/` | `390x844` | Light | [before/04](screenshots/before/04-public-home-390.png) | [after/04](screenshots/after/04-public-home-390.png) | Mobile nav toggle, stacked course cards & steps, zero overflow (`390/390`), `11 -> 0` small targets |
| Homepage `/` | `1440x900` | **Dark** | *Not captured* | [after/05](screenshots/after/05-public-home-dark-1440.png) | Deep `#0e1014` canvas, `#1b1e26` cards, gold `#fdb61a` active tabs/CTAs, high-contrast `#111111`+gold step badges, 0 axe violations |
| Training Catalogue `/trainings` | `1440x900` | Light | [before/06](screenshots/before/06-public-catalogue-1440.png) | [after/06](screenshots/after/06-public-catalogue-1440.png) | Unified `12px` filter & course cards, pill category badges, `>= 44px` breadcrumb & filter links (`8 -> 0` small targets) |
| Training Catalogue `/trainings` | `390x844` | Light | [before/07](screenshots/before/07-public-catalogue-390.png) | [after/07](screenshots/after/07-public-catalogue-390.png) | Mobile stacked filter grid, zero overflow (`8 -> 0` small targets) |
| Course Detail `/trainings/{slug}` | `1440x900` | Light | [before/08](screenshots/before/08-public-training-1440.png) | [after/08](screenshots/after/08-public-training-1440.png) | Unified gold fee sidebar, session schedule cards, `>= 44px` breadcrumbs (`2 -> 0` small targets) |
| Registration Wizard `/trainings/{slug}/register` | `1440x900` | Light | [before/09](screenshots/before/09-public-register-1440.png) | [after/09](screenshots/after/09-public-register-1440.png) | Gold active step pill, `8px` controls, `>= 44px` breadcrumbs (`3 -> 0` small targets) |
| Registration Wizard `/trainings/{slug}/register` | `390x844` | Light | [before/10](screenshots/before/10-public-register-390.png) | [after/10](screenshots/after/10-public-register-390.png) | Clean mobile 4-step stepper & form spacing (`3 -> 0` small targets) |
| Registration Confirmation `/registration/confirmation/{ref}` | `1440x900` | Light | *Not captured* | [after/11](screenshots/after/11-public-confirmation-1440.png) | Accessible crisp success checkmark badge, `#fff8e6` payment notice, `#fdb61a` primary CTA |
| HTTP 404 Error Page | `1440x900` | Light | *Not captured* | [after/12b](screenshots/after/12b-public-error-404-1440.png) | `4px solid #fdb61a` top header accent, pill error code badge, `12px` card, `#fdb61a` homepage CTA |
| Registration Status `/registration-status` | `1440x900` | Light | [before/13](screenshots/before/13-public-status-1440.png) | [after/13](screenshots/after/13-public-status-1440.png) | Gold CTA & focus ring, accessible muted PDPA notice, stacked footer |
| My Certificates `/my-certificates` | `1440x900` | Light | [before/14](screenshots/before/14-public-my-certs-1440.png) | [after/14](screenshots/after/14-public-my-certs-1440.png) | Removed decorative eyebrow clutter, unified `#9a5500` trailing links (`2 -> 0` small targets) |
| Certificate Verification `/certificates/verify/{token}` | `1440x900` | Light | [before/15](screenshots/before/15-public-cert-verify-1440.png) | [after/15](screenshots/after/15-public-cert-verify-1440.png) | Fixed `"Privacy Masked"` badge wrapping, gold-to-orange card bar, `>= 44px` bottom link (`1 -> 0` small targets) |
| Course Feedback Survey `/feedback/{token}` | `1440x900` | Light | [before/16](screenshots/before/16-public-feedback-1440.png) | [after/16](screenshots/after/16-public-feedback-1440.png) | Crisp highlighted selected `1..5` rating score, `44x44px` anonymous checkbox hit area (`1 -> 0` small targets) |

---

## 2. Filament 5 Admin Panel Captures

| Route / Screen | Viewport | Theme | Before | After | Key Visual Improvements |
|---|---|---|---|---|---|
| Staff Login `/admin/login` | `1440x900` | Light | [before/17](screenshots/before/17-admin-login-1440.png) | [after/17](screenshots/after/17-admin-login-1440.png) | Gold `4px` card top border, `#fdb61a` sign-in CTA + `#111111` ink, dark square brand mark |
| Staff Login `/admin/login` | `390x844` | Light | [before/17b](screenshots/before/17b-admin-login-390.png) | [after/17b](screenshots/after/17b-admin-login-390.png) | Centered mobile card layout, zero overflow |
| Admin Dashboard `/admin` | `1440x900` | Light | [before/18](screenshots/before/18-admin-dashboard-1440.png) | [after/18](screenshots/after/18-admin-dashboard-1440.png) | Permanent `#111111` sidebar with `#fdb61a` active item, clean `#ffffff` cards, semantic Work Queue (`2 -> 0` axe rules) |
| Admin Dashboard `/admin` | `768x1024` | Light | [before/19](screenshots/before/19-admin-dashboard-768.png) | [after/19](screenshots/after/19-admin-dashboard-768.png) | Collapsed sidebar drawer trigger, 2-column Work Queue metrics |
| Admin Dashboard `/admin` | `390x844` | Light | [before/20](screenshots/before/20-admin-dashboard-390.png) | [after/20](screenshots/after/20-admin-dashboard-390.png) | Single-column Work Queue & horizontally contained tables (`390/390`) |
| Trainings Resource `/admin/trainings` | `1440x900` | Light | [before/21](screenshots/before/21-admin-trainings-1440.png) | [after/21](screenshots/after/21-admin-trainings-1440.png) | Gold primary CTA/filters, pill statuses, high-contrast row actions |
| Registrations Resource `/admin/registrations` | `1440x900` | Light | [before/22](screenshots/before/22-admin-registrations-1440.png) | [after/22](screenshots/after/22-admin-registrations-1440.png) | Gold Export CSV button, clean filter card, responsive swipeable table |
| Attendance & Check-in `/admin/manage-attendance` | `1440x900` | Light | [before/23](screenshots/before/23-admin-attendance-1440.png) | [after/23](screenshots/after/23-admin-attendance-1440.png) | Gold Lock/Print/Scanner buttons, accessible check-in summary cards |
| Training Completions `/admin/manage-completions` | `1440x900` | Light | [before/24](screenshots/before/24-admin-completions-1440.png) | [after/24](screenshots/after/24-admin-completions-1440.png) | Gold primary batch/finalize actions, warm amber stat cards, `#9a5500` certificate ref |
| Operational Reports `/admin/reports-page` | `1440x900` | Light | [before/25](screenshots/before/25-admin-reports-1440.png) | [after/25](screenshots/after/25-admin-reports-1440.png) | Active `#fdb61a` report tab pill, gold chart bars, tabular summary tiles |
| Admin Dashboard `/admin` | `1440x900` | **Dark** | *Not captured* | [after/26](screenshots/after/26-admin-dashboard-dark-1440.png) | Cohesive dark obsidian workspace matching sidebar with crisp gold highlights, 0 axe violations |
