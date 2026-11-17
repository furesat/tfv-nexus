# Typography Is Composition | Research-informed design system v2

## Problem we are solving
EISWERK (as supplied in user screenshots) repeats the industry-wide AI design formula: oversized bold sans, one italic serif word or line in a contrast color, all-caps tracked mono kicker above every heading, hairline, and alternating giant display text. FIRN, Köşe, KANAT and others show the same *relationship between roles* despite different typeface names. **Changing the font names is not a design innovation.**

## Typographic constitution (all editions)
- **Do not automatically mix fonts inside headlines.** A headline is allowed to stay 100% in one typeface, weight or consistent typographic style. Typography also uses placement, whitespace, scale, density, rhythm, contrast and media, not just type family. Mixing must have meaning and consistent semantic roles.
- **Treat contrasting italic accent words/lines as an overused recipe**: When a colored italic word is the only evidence of personality, reject the candidate and compose with a different device. Do not select the bold-sans+italic-serif+mono eyebrow combination by default. Even a single use needs a real story/brand rationale; repeating it on multiple section headlines is a blocker for a novel brand brief unless the user explicitly wants that visual identity.
- Never add a `01 /`, `02 /` etc. section index merely as decoration. Indices are permitted for meaningful sequence, archival documents, process, genuine catalogues or room numbering.
- **Body text is not stage decoration.** Give it a stable readable typographic voice, intentional 45–75 character measures when suitable, adequate line-height and space; real content hierarchy and meaningful CTA labels.
- **A page is a sequence of spatial decisions.** Section A can be media-led, B a text essay, C a comparison tool, D a gallery. Do not give every section the same: tiny eyebrow + giant two-line heading + italic word + cards.
- **Only one memorably unusual typographic gesture per brand**, not copied into every heading. It can be word spacing, a custom wordmark, a diagrammatic caption field, a letterform interaction, a path, or total typographic restraint. Make it tied to the business's substance and visitor goal.

## Explore different typographic architectures
The list is a **diversity menu**, not a set of templates. The chosen route can depart from it.

1. **`single-family-quiet` — One readable humanist family.** Hierarchy with scale, whitespace and careful paragraph measures; no split headline.

2. **`single-family-variable` — One variable font as material.** Optical/width/weight axes and dynamic rhythm; no decorative second font.

3. **`type-as-index` — Index / wayfinding typography.** No hero quote; numeric/prose labels organized for the actual user search path.

4. **`poster-typographic` — Poster or specimen character.** Single expressive lettering treatment; text occupies the composition as form.

5. **`image-dominant` — Photography or illustration carries emotion.** Text recedes into restrained caption and clear action.

6. **`content-first` — Human-sized narrative writing.** Prose/paragraphs with readable measure and restrained hierarchy, not oversized forced hero.

7. **`catalogue-first` — Immediate tangible offer.** Products/prices/dates lead, precise small text rather than decorative manifesto.

8. **`archival-fieldguide` — Collected evidence and annotations.** Archival drawings, labels, maps and taxonomy are useful content rather than empty 01 markers.

9. **`brutalist-functional` — Raw interface as confidence.** Monospace or dense type only for technical purpose, deliberate information density.

10. **`serif-led-classic` — One expressive serif with quiet interface.** No mandatory sans masthead or italic interruption; use typographic proportion.

11. **`slab-material` — Tactile sturdy identity.** Consistent slab voice, material artifacts and organic layouts.

12. **`diagrammatic` — Information visualized first.** Map, diagram, schedule or graph is hero; words label usable actions.

13. **`cinematic-quiet` — Sparse media and pause.** Small purposeful headline or entirely absent hero headline; large imagery and emotion.

14. **`vernacular-original` — Site-specific lettering and cultural forms.** Original licensed or self-created graphics/lettering from actual subject, not faux folk clichés.

## Composition is a design material
Before font family or color, select an actual **reading path**: portrait magazine, asymmetrical field guide, photo essay, index/library, product shelf, story chapters, product configurator, poster, atlas/map, workshop manifest, service navigation, day-by-day route, or bookable schedule. Select the grammar appropriate to the customer's decision; three directions must not be the same layout with palette changes.

**Shape language** can be modular grids, intentional asymmetry, broken grid with semantic order, full-bleed imagery, vertical navigation, marginalia/annotations, reference layers, sequential scenes, and data visualization. Typography must transform *with the shape language*.

**Focal point can be non-text**: an actual product, a photograph, an illustrated proof, a booking device, a timetable, an original logo letterform, a map or a service selector. Some strong sites can have a modest h1, rather than gigantic poster text everywhere. Hero is a role, not an obligatory giant text block.

**Commercial point:** originality alone does not convert. State who this is for, why the offer is credible, which concern is resolved and what honest action the page invites. Position proof and CTA at the correct moment, do not invent conversion figures, scarcity, ratings, or dates.

## Mandatory process and evidence
1. Brief the brand soul, specific message, user task and real/placeholder content status.
2. Generate **three alternatives differing in typographic architecture AND reading path**, not merely in typeface name/color. At least one must use **one family**, and at least one must **avoid a giant text-led hero**. If a client brief prohibits those alternatives, record that and propose equivalent structural diversity.
3. Choose 1–2 visual moves and **explicitly list rejected clichés**. What would remain if the logo were removed? Could the whole composition be transferred to a different company without alteration? If so it lacks distinctive art direction.
4. Evaluate optical character (width, x-height, contrast, texture, posture), hierarchy, line measure, alignment, responsive recomposition, locale glyph support and availability. No fabricated brand or font license claims.
5. Show a black-and-white full-page thumbnail for 3 options, not only hero snippets. Choose by meaning and desire-to-act, not safe aesthetic familiarity.
6. Run `python3 scripts/validate_typographic_composition.py --plan examples/typographic-directions.json` before implementation when available. It checks declared options and defaults but cannot measure aesthetics.
7. After implementation run `python3 scripts/validate_typographic_composition.py --html /path/to/page.html`. It flags suspicious italic accent and pseudo-index patterns. A regex scanner is not a browser test; inspect actual styles/screenshot before classifying.
8. If one template's accent pattern repeats in **two or more headline sections**, pause and redesign weaker headlines instead of merely swapping the font or color.
9. First pass should preserve a good concept. Fix source-confirmed issues and perform actual browser/zoom/mobile review as a second step. Visual QA release gates remain unchanged.

## Reference and rights
These are original research notes of public sources with URLs in `extended-research/index.json`. No article, premium book, screenshot, proprietary font or HTML design copied. Refer to sources as theory, not legal permission to copy site identities. Some external pages are summaries rather than complete paywalled books; the design exercise is an original inference, not a source's claimed algorithm. Original 27 sources are still mandatory.
