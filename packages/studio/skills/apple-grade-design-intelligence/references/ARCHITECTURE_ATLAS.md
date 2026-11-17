# Visual Architecture Atlas | TFV Design Intelligence v2.1 (research)

**Intent:** Teach an AI to reason like an art director, not to copy site templates. These twelve families are TFV's **working taxonomy** of web visual composition, not official Apple or W3C classifications. Architecture is not the same as a trend. Each example describes a visual grammar to reinterpret for the client's content. One architecture may be combined with another, but the primary composition thesis must stay clear.

## Three design layers (do not collapse)
1. **Information architecture:** content taxonomy, audience goals, navigation model and task flow (hierarchical, sequential, associative/matrix, dynamic). Decide before visual styling.
2. **Composition architecture:** grids, negative space, visual weight, rhythm, reading order, imagery scale, section transitions, responsive arrangements.
3. **Visual identity:** typography, palette, materiality, imagery, iconography, motion, brand-specific detail.

Design token selection is downstream of content structure. A different color with the same split hero/cards/CTA is **not** a different visual direction.

## Twelve composition families

| Family | Spatial grammar and rhythm | Typography logic | Color and imagery | Appropriate when | Reject when |
|---|---|---|---|---|---|
| Swiss / International | Strict baseline; modular asymmetric grid; short labels and crisp alignment | Neutral grotesk, variable weight, disciplined scale; occasional condensed | Limited purposeful palette, strong negative space; structured photography | Architecture studios, product platforms, culture indexes | Different brands all receive identical grayscale minimalism |
| Editorial / Magazine | Longform hierarchy, pullquotes, alternating spreads and crops, varied column widths | Display serif + readable sans or distinct editorial family | Newspaper/print palette or photo-derived; documentary images | Destination storytelling, food provenance, publishing | Every section becomes a boxed card |
| Quiet Luxury / Architectural | High whitespace, measured pacing, large imagery, quiet immersive sections | High-contrast serif or restrained humanist; sparse typography | Rich material neutrals, one restrained accent, art-directed original photos | Boutique hospitality, craftsmanship, premium travel | Text becomes too pale/small, room/price proof invented |
| Product-Led / Utility | Tool/app screenshot leads, task-focused journey, clear demo and FAQ | Friendly functional sans, stable numeric styles | Semantic functional colors, real product UI | Booking engines, SaaS, admin tools | Decorative fake dashboards and incoherent CTA flow |
| Organic / Craft | Imperfect yet intentional arrangement; tactile rhythm; readable asymmetric stacks | Warm humanist / expressive serif display; readable body | Earth pigments, natural light, authentic details and materiality | Artisan food, ecological or local shops | Fake hand-made claims, muddy contrast, decorative excess |
| Brutalist / Neo-Brutalist | Big raw blocks, tight framing, strong outlines, abrupt structural transitions | Assertive grotesk/mono/display; aggressive hierarchy | Flat saturated accents with strong contrast | Youth culture, experimental studios, campaigns | Aesthetics obstruct navigation or accessibility |
| Cinematic / Immersive | Full-bleed visual narrative, carefully spaced reveals, progressive focus | Minimal expressive title; legible caption and controls | Actual high-quality film/photo, disciplined contrast overlays | Destination films, premium experiences, automotive storytelling | Stock hero substitutes for clear content; scroll hijack |
| Museum / Curatorial | Exhibition sequence, archive labels, isolated artworks, controlled whitespace | Academic serif + gallery sans; detail captions | Neutral gallery field with content-driven accents | Museums, photographers, art portfolios | Artworks are unlicensed or navigation absent |
| Retro-Modern / Nostalgic | Era-specific shapes, poster rhythm, crafted illustrations; modern responsive structure | Historical-inspired display paired with contemporary body | Historically grounded colors reinterpreted for contrast | Heritage restaurants, events, music | Decorative nostalgia weakens brand credibility |
| Experimental / Kinetic | Dynamic composition, variable type, deliberate unconventional transitions | Expressive variable/condensed typography; stable reading mode | High-impact generated art, motion as feedback | Creative agencies, digital art installations | All content hidden by novelty, no reduced-motion fallback |
| Data-Dense / Operational | Dense table/list geometry, progressive disclosure, consistent alignment | Tabular numeric and utilitarian sans/mono | Semantic statuses, low-drama neutrals and restrained accents | Hotel PMS, inventory, finance, operations | Marketing hero/layout decisions are copied into dashboards |
| Commerce / Catalog | Merchandising hierarchy, category-first discovery, comparison, clear checkout | Accessible commercial sans + selective campaign display | Real product imagery, category coding, restrained conversion accent | Restaurants, shops, product galleries | Decorative layouts slow purchasing or counterfeit trust claims |

These categories are **design hypotheses**. Choose against a specific brief rather than drawing randomly from a style list. A premium hotel might benefit from Editorial + Quiet Luxury; an arts festival from Brutalist + Kinetic; a travel portal from Cinematic + Editorial. But each must prove usability.

## Independent design decision axes
Make seven explicit decisions before rendering:
- **IA and user task:** browse, buy, book, learn, compare, edit, explore.
- **Spatial grammar:** strict columns, staggered columns, free composition, continuous longform, modular dashboard.
- **Type voice:** humanist, grotesk, geometric, transitional serif, Didone, slab, monospaced, condensed, display.
- **Palette logic:** tonal neutral, warm earth, cool technical, editorial black/white/accent, chromatic complementary, playful multi-accent.
- **Media grammar:** archival, macro product, documentary, cinematic, illustration, abstract graphic, UI screenshot.
- **Density and rhythm:** dense/high-information, measured editorial, immersive/quiet, deliberately disruptive.
- **Interaction:** functional static, micro-feedback, scroll narrative, comparison/control, direct shopping.

For multiple creative directions, **change at least three of the seven axes** including spatial grammar or typography voice, unless the established client's brand constrains them. Document the reason for each choice. The distinction check is an original TFV heuristic, not an aesthetic universal.

## Designer's-eye critique loop
For each desktop and mobile screenshot, record a **critique**, not just a number:
1. 3-second recognition: What business is this? What is offered? What is the primary action?
2. First fixation: Where does the eye go first? Is that intentional?
3. Grid and balance: Where are the alignment lines? Is asymmetry controlled?
4. Typography: Could we identify the brand from the headline with logo hidden? Are line length and leading comfortable?
5. Rhythm: Does every section feel identical? Where does the reading tempo change and why?
6. Image truth: Original, licensed, relevant, cropped deliberately? Correct alt and no fake proof?
7. Color system: What do contrast and colors communicate? Which color is reserved for actions?
8. Mobile transformation: Is it **recomposed**, not just shrunk? Do text and controls remain accessible?
9. Interaction truth: Buttons work, states recover from errors and focus is visible?
10. Editability: Can a normal customer change these parts in native Gutenberg and save/reopen without CSS coding?

For each failure, identify the root cause (IA / composition / typography / media / state / editability), propose a smallest viable design correction, and retest. "Looks premium" is not evidence.

## Reference sources with distinct roles
- [Nielsen Norman: Good Visual Design, Explained](https://www.nngroup.com/articles/good-visual-design/) — alignment, grid and hierarchy critique with real examples.
- [Nielsen Norman: 5 Principles of Visual Design](https://www.nngroup.com/articles/principles-visual-design/) — scale, hierarchy, balance, contrast and Gestalt.
- [Webflow: Composition in design](https://webflow.com/blog/composition-in-design) — eight web composition tactics.
- [Webflow: Website structure](https://webflow.com/blog/website-structure) — sequential, hierarchical, webbed and dynamic IA models.
- [Webflow: Layout design](https://webflow.com/blog/layout-design) — alternative layout examples.
- [Readymag Editorial](https://readymag.com/editorial) — experimental editorial compositions and narrative rhythm.
- [Siteinspire](https://www.siteinspire.com/websites) — visual reference search by subject, type and style.
- [One Page Love](https://onepagelove.com/) — curated landing pages and specific sections.
- [Laws of UX](https://lawsofux.com/) — perceptual and interaction design checks.
- [IBM Carbon 2x Grid](https://www.carbondesignsystem.com/building-blocks/foundations/2x-grid/guidelines) — rigorous layout rhythm for product UI.

References are for evaluation, research and original interpretation only. Never bulk copy external layouts, text, images, fonts or proprietary assets, and do not claim a reference page is design-standard authority. Source checked for publicly accessible URL in Nov 2026.

## Handoff fields for downstream agents
Describe the chosen family/mix, 7-axis vector, 3 competing concepts, selected visual thesis, content-first hierarchy, spatial grammar per breakpoint, typographic voice, palette roles, media source policy, interaction states, WordPress registered-block/edit map, and a critique with statuses PASS/FAIL/NOT_RUN.

Do not claim an automatically generated screenshot, measured contrast, quality score, editable WordPress outcome, or live publication without measured evidence.
