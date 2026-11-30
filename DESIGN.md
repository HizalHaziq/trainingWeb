---
name: Company Training institutional portal and staff workspace
description: A black, white and amber public training portal with a separately scoped teal and navy staff workspace.
colors:
  public-amber: '#ffa500'
  public-amber-hover: '#ffba18'
  public-amber-text: '#805000'
  public-focus: '#865000'
  public-amber-soft: '#fff3d8'
  public-black: '#101010'
  public-link: '#2169aa'
  public-paper: '#f5f6f7'
  public-surface: '#ffffff'
  public-paper-secondary: '#f0f1f3'
  public-ink: '#1f2328'
  public-ink-secondary: '#383f47'
  public-muted: '#565d66'
  public-placeholder: '#626973'
  public-rule: '#e3e5e8'
  public-rule-strong: '#7b838e'
  public-dark-paper: '#171819'
  public-dark-surface: '#222426'
  public-dark-paper-secondary: '#2b2d30'
  public-dark-ink: '#f4f5f6'
  public-dark-ink-secondary: '#e0e2e5'
  public-dark-muted: '#bcc2ca'
  public-dark-placeholder: '#b4bdc8'
  public-dark-rule: '#4b5057'
  public-dark-rule-strong: '#808792'
  public-dark-link: '#9dceff'
  public-dark-amber-text: '#ffca55'
  public-dark-amber-soft: '#3b301b'
  workspace-primary: '#176b5b'
  workspace-primary-hover: '#125649'
  workspace-primary-soft: '#e6f2ef'
  workspace-paper: '#f7f9fc'
  workspace-surface: '#ffffff'
  workspace-ink: '#172b44'
  workspace-muted: '#475569'
  workspace-rule: '#d8e0e9'
  workspace-dark-paper: '#111b28'
  workspace-dark-surface: '#1d2c3c'
  workspace-dark-ink: '#eff4f9'
  workspace-dark-muted: '#b8c8d8'
  workspace-dark-rule: '#33475b'
  workspace-dark-primary: '#268b75'
  workspace-dark-primary-fill: '#21806b'
  workspace-dark-primary-text: '#5ce1c6'
typography:
  public-display:
    fontFamily: "'Portal Source Sans 3', 'Source Sans 3', system-ui, sans-serif"
    fontSize: 'clamp(1.625rem, 2.8vw, 2.5rem)'
    fontWeight: 700
    lineHeight: 1.15
    letterSpacing: '-0.015em'
  public-section:
    fontSize: 'clamp(1.375rem, 1.2rem + 0.55vw, 1.75rem)'
    fontWeight: 600
    lineHeight: 1.25
    letterSpacing: '-0.02em'
  public-card-title:
    fontSize: '1.1875rem'
    fontWeight: 700
    lineHeight: 1.32
    letterSpacing: '-0.015em'
  public-body:
    fontFamily: "'Portal Source Sans 3', 'Source Sans 3', system-ui, sans-serif"
    fontSize: '1.03125rem'
    fontWeight: 400
    lineHeight: 1.55
  public-label:
    fontSize: '0.9375rem'
    fontWeight: 600
    lineHeight: 1.35
  public-navigation:
    fontSize: '0.9375rem'
    fontWeight: 700
    lineHeight: 1.4
  public-caption:
    fontSize: '0.875rem'
  workspace-body:
    fontFamily: "'Source Sans 3', 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif"
    fontSize: '1.03125rem'
    lineHeight: 1.55
  workspace-heading:
    fontSize: '1.625rem'
    fontWeight: 600
    lineHeight: 1.22
    letterSpacing: '-0.02em'
  workspace-label:
    fontSize: '0.9375rem'
    fontWeight: 600
    lineHeight: 1.4
rounded:
  public-control: '3px'
  public-card: '4px'
  workspace-control: '6px'
  workspace-panel: '8px'
  workspace-card: '10px'
  pill: '999px'
spacing:
  xs: '0.375rem'
  sm: '0.625rem'
  md: '1rem'
  lg: '1.5rem'
  xl: '2rem'
  2xl: '2.75rem'
  3xl: '3.5rem'
components:
  public-button-primary:
    backgroundColor: '{colors.public-amber}'
    textColor: '{colors.public-black}'
    typography: '{typography.public-label}'
    rounded: '{rounded.public-control}'
    padding: '0.5rem 1rem'
  public-button-primary-hover:
    backgroundColor: '{colors.public-amber-hover}'
    textColor: '{colors.public-black}'
  public-button-secondary:
    backgroundColor: '{colors.public-surface}'
    textColor: '{colors.public-ink}'
    typography: '{typography.public-label}'
    rounded: '{rounded.public-control}'
    padding: '0.5rem 1rem'
  public-input:
    backgroundColor: '{colors.public-surface}'
    textColor: '{colors.public-ink}'
    rounded: '{rounded.public-control}'
    padding: '0.5rem 0.75rem'
  public-navigation:
    backgroundColor: '{colors.public-black}'
    textColor: '{colors.public-surface}'
    typography: '{typography.public-navigation}'
    padding: '1.25rem 0.85rem'
  public-navigation-active:
    backgroundColor: '{colors.public-amber}'
    textColor: '{colors.public-black}'
  public-course-card:
    backgroundColor: '{colors.public-surface}'
    textColor: '{colors.public-ink}'
    rounded: '{rounded.public-card}'
    padding: '1.375rem'
  public-category:
    textColor: '{colors.public-amber-text}'
  workspace-button-primary:
    backgroundColor: '{colors.workspace-primary}'
    textColor: '{colors.workspace-surface}'
    rounded: '{rounded.workspace-control}'
  workspace-card:
    backgroundColor: '{colors.workspace-surface}'
    textColor: '{colors.workspace-ink}'
    rounded: '{rounded.workspace-card}'
---

# Design System: Company Training

## Overview

**Creative North Star: "The Institutional Service Portal"**

The public identity is an institutional training portal: a white masthead, black navigation band, amber current states and rule lines, blue service links, and quiet grey page surfaces. The user's Malaysian institutional reference governs the composition; existing company settings and original artwork supply the identity. Typography is direct, content remains readable, and surfaces are rectangular and flat.

The authenticated Filament workspace is a separate visual area. Its existing teal actions, navy ink, slate surfaces, softly rounded panels, operational density and light/dark themes remain authoritative. The staff sign-in surface is the limited exception: it inherits the public palette and font, an amber top rule and amber submit action; it does not bring the public masthead or service layout into the workspace.

**Key Characteristics:**

- Public: black navigation, amber emphasis, blue links, neutral light/dark surfaces.
- Public cards use rectangular 4px corners; public buttons and fields use 3px corners.
- Original subtle geometric pattern, managed announcements and open service columns.
- Authenticated workspace retains teal/navy tokens, existing Filament affordances and compact data presentation.

Source authority: `resources/css/institutional-tokens.css` and `institutional.css` define the public layer over `app.css`, `base.css` and `tokens.css`. The protected staff system is implemented by `resources/css/filament/admin/theme.css` and the unmodified root tokens. Frontmatter names explicitly distinguish those areas; dark-prefixed names describe dark variants of the same role. This merges the new public identity with the retained workspace system. It supersedes older public visual-world descriptions in product context without changing product functionality or claiming compliance.

## Colors

### Primary

Public amber marks active navigation, primary actions, carousel emphasis and structural rules. The darker public amber text and focus tokens support smaller text and outlined interactions; they are distinct from the bright fill. In dark mode, warm gold replaces the dark focus/accent and lighter amber text replaces the light-mode text role. Public primary button text stays black in both modes.

Workspace primary remains corporate teal, with the existing dark-mode fill and brighter interactive-text roles. These are only for the authenticated workspace.

### Secondary

Public service and content links use institutional blue, becoming pale blue in dark mode. Hover adds an underline. Public link blue is not a substitute for the amber active navigation state.

### Neutral

Public black anchors navigation and circular service emblems. White masthead/surfaces, pale grey canvas, charcoal ink and grey dividers keep content clear. Dark mode uses neutral charcoal surfaces and pale ink; the navigation remains black. The footer remains dark in both themes, with amber headings and pale links.

Workspace neutrals remain cool paper, navy ink and slate dividers, changing to deep slate and pale ink in dark mode. Existing success, warning, error and information tokens in `tokens.css` continue to communicate state; amber identity does not replace validation semantics.

**The Scope Rule.** Public tokens apply to public pages, public errors and the simple staff sign-in layout. Authenticated Filament pages keep workspace tokens.

## Typography

Public display and body use the self-hosted **Portal Source Sans 3** family (`/fonts/source-sans-3-variable.woff2`, variable weights 200–900), with Source Sans 3 and system sans fallbacks. The dedicated family name isolates the new public font from the original staff font asset. Authenticated Filament continues using its existing **Source Sans 3** local provider and `/fonts/source-sans-3.woff2` declaration; do not replace that asset as part of public design work.

Public announcement headings use the display role, with a smaller fixed heading at the mobile breakpoint. Company naming uses its own fluid masthead size, not an oversized hero headline. Programme card titles are bold, labels semibold and navigation bold uppercase. Body copy follows the body role; plain paragraphs stay within 68ch, carousel descriptions within 44ch, and dates/fees use tabular numerals.

Shared reading preferences scale the root from Normal (100%) to Large (109.375%) and Extra large (118.75%). Keep rem-based hierarchy intact. Public metadata commonly uses the caption role; compact masthead utilities are smaller on mobile. Staff page headings, table cells and field labels retain their existing operational scale.

## Layout

Public pages use a centered container capped at 1344px, with 16px mobile, 24px small-screen and 32px desktop horizontal padding. Full-width masthead, navigation, service and footer bands organize the shell. The desktop masthead has a minimum height of 142px with an 88px identity image; navigation has a minimum height of 62px. The decorative pattern is an original faint SVG on selected bands, not a background for every content panel.

Managed announcements use a copy/image split (0.85fr / 1.15fr), a minimum height of 25rem, and a 3:1 aspect ratio from 70rem. Below 48rem, image and text stack, the image is 210px tall, the brand image becomes 60px, and service columns collapse to one. The public menu becomes a collapsed control below 70rem; dropdown links flow into the document on mobile instead of floating over content. Course grids progress from one column to two at 44rem and three at 68rem. Search fields use four desktop columns, two below 70rem, and one below 48rem. Registration progress changes from two columns to four at 48rem, within a 1040px workspace.

The shared spacing scale is in frontmatter. Public band spacing is generally 2–3rem, with tighter mobile spacing; course grids use 1.5rem gaps. Keep headings, field errors, course facts and action groups in normal flow so long content can wrap.

Authenticated Filament retains its existing sidebar/topbar, command bar, work queue, tables, modals and framework layout behavior. Work queue metrics grow from one column to two at 40rem and three at 72rem. Preserve table density and wrapping rather than imposing public hero proportions.

## Elevation & Depth

Public content cards and controls are flat: outlines, neutral surface changes and amber rules carry hierarchy. Programme cards change their border on hover without lifting or gaining a shadow. Floating desktop navigation dropdowns retain a restrained overlay shadow; the Appearance popover retains its existing larger floating shadow. The public card rule does not remove needed overlay depth.

Authenticated workspace panels retain the existing subtle extra-small shadow, borders and tonal layering. Sidebar selection uses a teal inset rule and a tinted background. Preserve Filament overlay stacking and native interaction states.

**The Flat Public Surface Rule.** Public cards stay grounded at rest and on hover; reserve floating depth for overlays.

Motion remains functional: public state transitions are short, primary actions shift down slightly on activation, and reduced-motion preferences suppress animation and transitions. Carousel controls and pause behavior belong to the implemented announcement component, not ornamental motion.

## Shapes

Public card corners are deliberately rectangular (4px), with tighter controls (3px). This is a user requirement and overrides generic rounded-card guidance. Carousel frames and navigation tabs are square-edged; circular service emblems and carousel indicators are deliberate exceptions. Borders remain thin and structural, with thicker amber rules for emphasis. Do not convert service columns into floating rounded cards.

Authenticated workspace controls retain their 6px radius, intermediate panels 8px and main cards 10px. Existing compact operational count badges remain pills. Do not apply public corner replacements globally.

## Components

### Buttons

Public primary actions use amber fill, black semibold labels and 3px corners; hover brightens the fill, focus shows a visible offset outline, and activation shifts the control down 1px. Secondary actions use neutral surfaces with a rule border; hover changes surface and strengthens the border. Both have a 44px minimum height. Search submission increases to 48px. Preserve disabled/loading behavior from the existing components.

Staff primary buttons retain teal fill and white text, workspace radii and existing Filament state behavior. The simple sign-in form alone uses the public amber fill with black text; its panel has square corners beneath the amber top rule.

### Inputs / Fields

Public inputs use 48px minimum height, neutral surface, strong border, 3px corners and the frontmatter padding. Placeholders use the dedicated muted placeholder token. Focus changes the field border to the scoped accent; public fields remain shadowless. Error summaries and field errors continue to use error semantics rather than brand amber. Labels remain above fields and long labels can wrap.

Staff controls retain their existing subtle shadow, rounded outlines, teal focus treatment and Filament validation rendering.

### Navigation

Public navigation is a black horizontal band with white uppercase labels. Current, hovered and open items use amber with black text. Desktop dropdowns use neutral surfaces, a border and overlay shadow; mobile dropdowns become inline. Keep explicit keyboard focus and current-page state. The staff link and Appearance trigger sit at the trailing edge of the band.

The compact Appearance trigger opens a right-aligned theme/text-size popover. Preserve Light/Dark/System choices, Normal/Large/Extra large text options, active selection cues, persisted preferences and keyboard dismissal. It is shared infrastructure, visually scoped by its host.

### Cards / Containers

Public programme cards have a 4px frame, neutral surface, thin borders, a stronger lower edge, no shadow and no hover translation. Media use a 16:9 crop. Card content has 1.375rem internal padding, a bold title, compact factual rows, tabular fees and a wrapping action row. Category labels are plain semibold amber text; existing badges retain state colors rather than becoming decorative pills. Other public panels follow the same rectangular frame without assuming every panel needs a course-card layout.

Staff cards retain the existing workspace radii, fine border and extra-small shadow. Operational metrics prioritize their label, tabular count, explanation and any real attention state.

### Institutional Service Columns

Three open, centered service columns use circular black emblems with white line icons, bold headings and blue text links. The circular emblem is 88px on desktop and 76px on mobile. Columns stack on small screens. Their open composition and faint geometric band distinguish them from bordered programme cards.

### Managed Announcements

The copy/image banner has a thin frame and amber lower rule. Copy stays live HTML, not text baked into an image. Prev/next, current indicator and play/pause controls use explicit states; image content comes from the managed announcement rather than invented claims. The empty state uses a simple text/action panel in the same visual family.

## Do's and Don'ts

### Do:

- **Do** keep public and authenticated workspace tokens scoped to their own areas.
- **Do** pair amber public action fills with black text and use blue for public content links.
- **Do** retain the user's 3–4px rectangular public form language.
- **Do** retain real company settings, managed content, registration states, validation and existing preference behavior.
- **Do** preserve light/dark/system choices, text sizing, reduced motion and visible keyboard states.

### Don't:

- **Don't** propagate public black/amber styling into authenticated Filament tools.
- **Don't** restore the discarded teal public identity or large rounded public marketing cards.
- **Don't** add decorative card lift, gradients or unsupported certification/accreditation claims.
- **Don't** copy the reference institution's logos, photographs or identity assets.
- **Don't** describe design intent as a verified accessibility or compliance certification.
