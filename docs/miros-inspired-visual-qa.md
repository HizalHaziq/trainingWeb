# Institutional theme — visual QA

Verified 2 November 2026 using actual Chromium renders. Screenshots are private in `.runtime/miros-theme/screenshots/`; the [screenshot gallery](../.runtime/miros-theme/gallery.html) links the evidence.

## Reference comparison

| Reference characteristic | Implemented observation |
| --- | --- |
| Broad white organisation masthead | Existing logo/name prominent; functional secondary description and three real utility shortcuts |
| Black horizontal navigation with orange active tab | Black bar, dark-text amber active/hover states, consistent icons and disclosure indicators |
| Wide central promotional banner | Managed database banners; approximately 3:1 desktop artwork with a separate accessible control row |
| Three institutional shortcut columns | Open columns with black circular white-line icons; blue service links; no large floating SaaS cards |
| Subtle decorative texture | Original low-opacity geometric SVG in masthead/service band; no copied reference pattern |
| Formal typography | Same Source Sans family with a genuine variable file for readable bold headings |
| Institutional footer | Charcoal, restrained amber headings/rule, existing settings and working links |
| Mobile adaptation | Stacked services/banner content, one shared collapsible navigation and comfortable forms |

The original company logo remains its existing color; it was not recolored or replaced to imitate MIROS. Banner imagery and copy are actual application-managed content. Comparison is aesthetic and structural, not pixel-for-pixel reproduction.

## Captured evidence

All four requested widths—390, 768, 1024 and 1440—were captured in both light and dark modes. Files include homepage, catalogue, course details, registration, confirmation, certificate verification, sign-in and error-page views. Dedicated captures also show an open desktop dropdown, open mobile menu, individual/company registration and confirmation, later registration steps, explicit footers, shortcuts and protected admin screens.

Useful starting files:

- `home-desktop-review.png` — actual development homepage with existing company content.
- `home-light-390.png`, `home-dark-390.png` — settled QA mobile homepage captures.
- `navigation-dropdown-desktop.png`, `mobile-navigation-open.png`.
- `company-registration-mobile.png`, `company-review-mobile.png`, `company-confirmation-mobile.png`.
- `footer-dark-1440.png`, `shortcuts-dark-390.png`.
- `participants-extra-dark.png`, `company-extra-dark.png`, `review-extra-dark.png`.
- `admin-protected-light.png`, `admin-protected-dark.png`.

Full-page screenshots force lazy images to load. The first dark captures had incomplete offscreen painting; the page was scrolled and settled before recapture. Explicit footer/shortcut crops and layout metrics confirmed that the missing pixels were capture artifacts. No speculative footer CSS was added.

## Review and accessibility

The independent finish review found strong fit with the pinned direction. It identified malformed confirmation deadline text, which was fixed with a literal MYT label and tested. Its final listed-fix verdict was **ship for the reviewed visual scope**; it confirmed all reviewed dark footers and icons were present after recapture.

The page matrix completed 128 combinations with zero reported WCAG-tagged axe violations, page overflow or unhandled JavaScript errors. Four public pages and all later registration steps were also checked at Extra large text in both themes. Twelve native headful Chromium browser-zoom checks passed at 200%/400% across light/dark homepage, catalogue and registration. The 400% viewport was 360 CSS pixels; native keyboard zoom was used, not CSS zoom or pinch emulation. Results are in `zoom-results.json`. These checks do not replace manual screen-reader, older-user or physical-device acceptance.

No reference logos, copyright banner content or official-government affiliation claims were copied. No bilingual feature was invented. Company/legal content must still receive the existing company approvals before public use.
