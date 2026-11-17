# FuresArt → TFV Studio Design Elements

**Work continuity:** Before modifying these components, read and maintain [`FURESART-WORKSHOP.md`](FURESART-WORKSHOP.md). That file is the canonical agent handoff, active-site queue, step-by-step change log and acceptance gate; this document remains the technical design reference.

## Goal
**Not a page or site converter.** This initiative increases the *native Gutenberg design vocabulary* of TFV Studio. The FuresArt repo is the ongoing visual/behavioral reference. New WordPress sites are authored from editable elements rather than copies of generated HTML/CSS/JS.

Source of truth: `furesat/furesart` at recorded commit `03235202db4bb08151aa893dfbd2466019ce2461`.
Versioned crosswalk: `design-elements/furesart-map.json`. Every entry has a stable ID, source selectors, known JS behavior, Gutenberg target, editable properties, and a clearly labeled implementation or QA status.

## Phase 1 elements
| Stable ID | Source | Gutenberg | Technical method |
|---|---|---|---|
| `tfv.kinetic-marquee.v1` | CCT `.drive-ticker`, `.ticker-track` | `tfv/kinetic-marquee` | Native CSS-only animation with editable text, speed, direction, colors, separators; reduced-motion support |
| `tfv.editorial-split.v1` | BLAU STEIN `.hero`, `.hero-art` | `tfv/editorial-split` | Native two-layer InnerBlocks layout; responsive ratio/gap/order/height |
| `tfv.filmic-hero.v1` | CCT `.drive-hero` | `tfv/hero` + pattern | Reuse existing registered hero media/overlay/CTA and optional motion |
| `tfv.experience-tabs.v1` | CCT `.feel-explorer` | `tfv/tabs` | Existing component identified; actual fidelity not yet validated |
| `tfv.tour-grid.v1` | CCT `TOUR`/ `tripGrid` | `tfv/cards` + `tfv_tour` | Existing component identified; data migration is not performed |

Patterns: `tfv/furesart-kinetic-roadster`, `tfv/furesart-filmic-hero`, `tfv/furesart-editorial-split`.

MCP discovery: `tfv-studio/get-design-elements` (with optional `id`, `kind`, `source_site`). WordPress exposes this automatically through the installed version's Abilities API / Easy MCP AI. Do **not** claim the tool exists on production before deploying a built plugin package.

## Design-to-native method
1. **Classify** source elements: structure, content, imagery, tokens, interaction, breakpoint, motion, accessibility.
2. **Assign stable IDs** with source file/selector and behavior. A JS event handler is a requirement, not code to paste into WordPress.
3. **Reuse before inventing:** core Gutenberg block, existing TFV block, block style, component style, native pattern; create a new block only if the behavior cannot be expressed with those.
4. **Build native controls** for layout/typography/colors, responsive settings, assets and behavior. No arbitrary Custom HTML, injected source scripts or hidden content.
5. **Verify:** Gutenberg save/reopen round trip, media IDs/alt text, mobile/tablet/desktop, keyboard, reduced-motion, front-end parity, editability audit.
6. **Report gaps**, then update the same catalog. `status` distinguishes implemented from a proposed/unvalidated mapping.

The catalog inventories all 20 FuresArt design folders at the source commit; an inventory is not a full visual audit. Unstudied entries remain `awaiting-audit`. New design folders append to this *same* catalog. Avoid spawning per-site special-purpose converters.

## Future slices
1. CCT filmic hero layered text/image controls; experience tabs, route visualization, image-reveal captions.
2. BLAU STEIN specimen editorial stage, collection filtering, floating product details.
3. Remaining FuresArt sites: audit source selectors and JS behavior one site at a time, define reusable native motifs and interaction contracts.
4. AI composition guidance: semantic search by design role/emotional intent, machine-readable component controls, screenshot fixtures and fidelity evidence.

## Validation / limits
Run `npm run build` before packaging and `WP_ROOT=... php tests/php/run.php design-elements` on a disposable WordPress installation, plus `tests/e2e/native-blocks.mjs` and `audit-editability` in staging. Changes in this PR have **not** been runtime-tested in WordPress. CSS/JS from CCT and BLAU STEIN are reference material, not imported code. The same visual result is **not yet verified**. No live site changes.


## Phase 2: Feeling Explorer (CCT Erinnerung)

The source's `.feel-explorer` + `experiences[]` + `setupFeelings()` coordinate three distinct visual layers: selector on the left, large image in the center, emotionally focused text on the right. A generic two-column `tfv/tabs` composition cannot reproduce this spatial relationship. In this phase the layout is rebuilt as the native parent `tfv/feeling-explorer` and reorderable `tfv/feeling-item` Gutenberg blocks.

**Editing model:** every feeling is a child item in List View, with inline text fields, photo picker, alt text, and configurable parent proportions/accent/height. The server renders each story; JS progressively converts navigation links to a keyboard-operable tablist (arrows, Home, End), with no-JS anchor navigation and all stories still visible. Responsive layout collapses to a horizontally scrollable selector then image and story. No arbitrary `core/html` or source JS injection.

**Fidelity limits:** original photo assets and branded typefaces are **not automatically cloned**. The pattern has replaceable, illustrative bundled photos, and uses the receiving site's design tokens. Browser verification for editor save/reopen, asset migration, WCAG behavior and full visual similarity is pending.


## Phase 3: Cinematic Story Scene

`tfv/cinema-scene` reproduces the architecture of CCT Erinnerung's `.cinema-section`, `.cinema-body`, `.cinema-big-word` and full-bleed image layer. The customer can edit the heading, italic emotional sub-line, backdrop Media Library image, alt, overlay strength and tint, giant decorative word, CTA and responsive positioning without source-code edits. CSS-only image drift is optional and disabled for reduced motion. Pattern: `tfv/furesart-cinema-story`.

Source photos and fonts are **not cloned**. The reusable pattern uses a replaceable local demo image and theme typography. Must be browser-tested and audited before commercial release.
