# Visual DNA / Style Fingerprint | v1.3

## Actual problem identified in the FuresArt portfolio
HTML/CSS and four screenshots of Köşe. pharmacy reveal a repeated visual grammar even when font-family names and hex codes differ:
- oversized solid sans headlines interrupted by italic editorial serif
- small uppercase monospaced section labels / pseudo-index numbers
- dark pine/forest green ink with near-white paper and desaturated pastel accents
- giant type, plentiful whitespace, thin rules and editorial pacing
This is a **style-family collision**, not proof the literal fonts are identical. Köşe uses IBM Plex Sans + Instrument Serif + IBM Plex Mono; KANAT uses DM Sans + Fraunces + DM Mono. Their families differ, their *roles and emotional effect* repeat.

## Required typed DNA per direction
Define real categorical observations for `type_structure`, `type_accent`, `label_system`, `surface_family`, `ink_family`, `accent_treatment`, and `section_rhythm`. This MUST be decided independently of actual font names, exact hex strings or sales copy. Existing structural signatures are still mandatory.

Read `references/PORTFOLIO_MEMORY.json` for five starter examples. Every field's meaning is explained by its schema enum. Unknown or ambiguous style should be explicitly reviewed, not guessed to evade a gate. If current brand identity demands continuity, record a manual exception instead of treating the similarity checker as a mathematical truth.

## Two complementary diversity gates
1. **Architecture** compares spatial hero, product presentation and section flow, preventing merely recolored wireframes.
2. **Visual DNA** compares visual grammar and emotional effect (weights 25 type / 15 type accent / 10 labels / 15 ground / 10 ink / 15 accents / 10 rhythm = 100). Reject chosen direction against portfolio at >=75; flag 55–74 for design-review. Also reject three candidate directions if TWO differ on fewer than 3 of the seven visual-DNA categories. Category comparisons are only heuristics, not visual embedding or colorimetric validation.

## Better color exploration
Instead of three hex shades of green, start from **color relationships**. Deliberately vary:
- light / dark surface hierarchy
- warm / cool temperature
- muted / vivid saturation and chroma
- contrast between color fields
- accent-to-content ratio
Consider black-and-white editorial, vivid cobalt and yellow, saturated orange plus blue, deep ultraviolet/bright coral, natural limestone and brown, primary-color Swiss design, photo-led minimal, or a high-information neutral scheme when appropriate. These are examples, not automatic presets. Never sacrifice usable contrast or meaningful brand associations for uniqueness.

## Better typography exploration
Before choosing literal fonts, define optical anatomy and hierarchy. Compare:
- one-system grotesk only, no cursive accent
- bold expressive condensed headline plus neutral readable body
- serif-led layout with compact sans UI, no italic script interruption
- technical mono-led typographic poster
- slab-serif craft identity
- humanist small-scale interface rather than gigantic display
- regionally grounded bespoke lettering when properly commissioned/licensed

**Do not force novelty over usability**, but repeated emotional tone requires an explicit rationale. Verify localized glyphs, licenses and performance. Treat real screenshot review (mobile and desktop), font visual inspection, actual CSS color extraction or perceptual LCH comparison as separate **not-run** QA until performed.

## Content originality check
A pharmacy website should prioritize what patrons actually need, not only a branded manifesto. Verify real store facts or mark as a demo, then design useful navigation: services, hours, directions, urgent-care limitations, contact, legitimate legal details. Long abstract editorials and fake local assertions cannot replace user goals. This is a design prioritization rule, not permission to invent business facts.

## Source limitations
Portfolio memory entries are manually interpreted visual grammar from CSS + provided screenshot context. It is an initial limited baseline, not a real-time GitHub crawler, photo similarity detector, font recognition API or proof of taste. Compare rendered screenshot pairs after implementation, mark NOT_RUN if absent, and update memory only after the owner approves a verified new example.
