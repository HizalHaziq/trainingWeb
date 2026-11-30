# UI/UX, accessibility and mobile audit

Audited 12 November 2026 (Asia/Kuala_Lumpur). Audit only: no application repairs, dependency changes, credential rotations, real payments, external emails, or production deployment. Evidence is linked below; all write reproductions used fictional records in disposable databases/storage.

The existing MIROS-inspired design was preserved. Browser inspection used 390, 768, 1024 and 1440px, light/dark themes, plus existing system-theme and enlarged-text interaction tests. No redesign or CSS correction was performed.

## Observed behavior

- 128 public surface/theme/width checks pass with no axe findings in the configured rules, no unexpected JavaScript exceptions and no document overflow.
- 64 admin surface/width checks pass. Wide tables retain their own scroll regions and explanatory keyboard/swipe guidance; internal table scrolling is not the same as document overflow.
- 27 interaction checks pass: menu open/Escape/focus, dropdown keyboard controls, carousel, theme/system choices, catalogue navigation, wizard review and submission.
- Nine existing accessibility browser tests pass, including font sizes, theme persistence across public/admin, denied storage fallback, cross-tab native theme events, skip link and extra-large text reflow.
- Survey star ratings and anonymous submission worked; CSV controls produced a real download. Settings and completion workflow defects remain functional UX failures despite clean visual checks.

**AUD-016 P3:** the 390px appearance trigger measures 38×38, category chip heights 36, and carousel indicators 36×44. These fall below the product’s 44px target goal for older users. This finding is **not an assertion of a WCAG 2.2 AA 24px minimum-target failure**. Increase click/touch hit areas coherently in a later repair without unnecessary visual change. Inline text-link exceptions are not counted as target failures.

## Technical rubric

Scores describe sampled evidence on a 0–4 rubric (0 absent, 1 major issues, 2 mixed, 3 good with limits, 4 strongly verified in scope). They are not completion percentages or production certification.

| Dimension | Score | Reason |
|---|---:|---|
| Accessibility | 3/4 | Automated/keyboard/text reflow checks pass; small targets and no human assistive-technology study. |
| Performance | 2/4 | Production build succeeds; app JS 295.97kB, app CSS 112.45kB, Filament CSS 732.82kB before gzip. No Lighthouse, real network or large-dataset timing benchmark run. |
| Theme consistency | 4/4 | Both themes and OS/explicit choices, public/admin persistence and cross-tab events tested. Limited to sampled UI. |
| Responsive layout | 3/4 | Four widths pass page reflow; table regions usable. Device camera and real touch/older-user acceptance remain unverified. |
| Interaction integrity | 2/4 | Most controls operate; completion, misleading unlock and unused settings are confirmed. |

## Static detector triage

Impeccable detector produced 53 raw findings: 52 advisories about compact typography/design tokens and one email Roboto font warning. These are **not 53 confirmed defects**. Email rendering fallbacks and an outdated PRODUCT/DESIGN context can explain a token warning; contextual review did not justify counting each as a bug. No blanket spacing/font redesign is proposed.

PRODUCT.md still describes an older teal visual world and 188 tests; current rendering and tests differ (AUD-017). Update documentation after scope confirmation, without changing current design to match stale context.

## Significant evidence

[Target measurements](evidence/touch-targets.json) · [Public checks](evidence/browser-results.json) · [Admin checks](evidence/admin-matrix.json) · [Accessibility suite](evidence/browser-accessibility.txt)

The [blank-name/privacy screenshot](evidence/screenshots/registration-existing-profile.png) and [blocked completion screenshot](evidence/screenshots/completion-after-attendance.png) capture significant user-visible defects with fictional data. No confirmed overlap, broken grid or unexpected document horizontal scroll was observed, so none was invented for screenshots.
