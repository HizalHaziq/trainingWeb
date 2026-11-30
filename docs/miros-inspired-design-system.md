# Institutional public design system

2 November 2026. The user-supplied MIROS screenshot is the visual benchmark; no MIROS logo, organisation name, promotional artwork, copy or pattern was reused.

## Scoped tokens

`resources/css/institutional-tokens.css` defines public/error/sign-in tokens. `resources/css/tokens.css` continues to define the protected workspace system. `DESIGN.md` and `.impeccable/design.json` document both scopes.

| Role | Light | Dark |
| --- | --- | --- |
| Page | `#F5F6F7` | `#171819` |
| Surface | `#FFFFFF` | `#222426` |
| Main text | `#1F2328` | `#F4F5F6` |
| Secondary text | `#383F47` | `#E0E2E5` |
| Muted text | `#565D66` | `#BCC2CA` |
| Structural border | `#E3E5E8` | `#4B5057` |
| Input border | `#7B838E` | `#808792` |
| Primary action | `#FFA500` with `#101010` text | Same |
| Hover gold | `#FFBA18` | Same |
| Text link | `#2169AA` | `#9DCEFF` |
| Focus / text accent | `#865000` / `#805000` | `#FFBA18` / `#FFCA55` |
| Navigation / icon emblems | `#101010` | Same |
| Footer | `#171819` | Same |

Amber is a surface/action color; darker amber-brown text provides legible light-mode links/labels where bright orange would lack contrast. Blue remains the main information-link color. Status success/error colors retain their established semantic roles.

## Typography and geometry

Public pages use `Portal Source Sans 3`, a locally hosted Source Sans 3 variable font with a real 200–900 weight axis. Normal body remains the existing 16.5px scale, with the existing Normal/Large/Extra large root preferences retained. Headings and navigation use clear 600/700 weights. Controls have 3px corners and public cards 4px corners, as requested. The primary container is 1344px including horizontal gutters, giving 1280px content at the standard desktop capture.

The original regular Source Sans 3 file and authenticated workspace font configuration remain unchanged. Font source: [Google Fonts Source Sans 3](https://github.com/google/fonts/tree/main/ofl/sourcesans3), redistributed under the included `public/fonts/SourceSans3-OFL.txt`. Provenance and hashes are recorded privately in `font-provenance.json`.

## Reusable components

- `portal-header`: company settings/logo, masthead utilities, black navigation, native disclosure dropdowns and appearance controls. Mobile and desktop share one navigation tree.
- `portal-carousel`: managed banner records, first-image priority, responsive cropping, fallback handling, slide selectors and reduced-motion-aware optional playback.
- `portal-shortcuts`: three open columns with consistent Heroicons and valid service links.
- Existing public layout/footer, training cards, Livewire catalogue and registration components supply the rest of the page system.

The pattern is an original 96px SVG tile of outlined diamonds and corner circles, rendered at low opacity. It does not sit densely behind body copy. Existing demonstration photographs remain unaltered; no new raster artwork was generated.

## Responsive and interaction rules

Below 1120px, navigation becomes an explicit Menu disclosure. Below 768px, the masthead and service columns stack; banner imagery moves above the text; the search form becomes one column. Tablet search uses two columns. Existing catalogue cards retain their one/two/three-column responsive layout.

Dropdowns use native `details`/`summary`, support keyboard activation and Escape focus return. Mobile menu Escape returns focus to Menu. Carousel controls have descriptive labels and pressed states. Rotation is off by default, uses seven-second intervals only after Play, pauses on hover/focus, cleans up timers/listeners, and respects reduced motion. Shared appearance persistence keys and System-mode OS following are unchanged.

No public selector is applied indiscriminately to Filament internals. Sign-in changes are restricted to a body containing `.fi-simple-layout`; full `.fi-layout` screens keep their original tokens. Error pages intentionally remain independent of company database queries so failures can still render.
