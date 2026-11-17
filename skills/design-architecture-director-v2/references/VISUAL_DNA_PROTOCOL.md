# Visual DNA v1.3: Typography and Color Relationship Gate

**Design review grounded in source code and four user screenshots of the Köşe. Pharmacy concept, 2026-11-17.** All descriptions below are original critical observations, not claims of formal pixel similarity measurements.

## Why earlier skills failed
The AI uses different font names yet repeats the same *roles*: bold neo-grotesk for a hero, italic editorial serif for emotional emphasis, uppercase monospaced eyebrow text for a technical feel. These produce a shared identity even when font-family names differ. Köşe uses IBM Plex Sans + Instrument Serif + IBM Plex Mono; Kanat uses DM Sans + Fraunces + DM Mono. Similarly, slight variations of dark forest green / off-white / dusty pastel produce the same muted chromatic relationship. Both layouts may be independently useful, but the portfolio becomes visually monotonous.

## Track seven typed design-grammar features
- `type_structure`: big typographic relationship, not a literal font name.
- `type_accent`: how an accent contrasts with main text (italic serif overlay, mono subhead, number, none, etc.).
- `label_system`: mono numbered tags vs plain sentence UI vs poster caps.
- `surface_family`: paper, white, forest-dark, saturated solid, image-led, etc.
- `ink_family`: forest, warm brown, neutral black, blue ink, light ink, etc.
- `accent_treatment`: dusty pastels, vibrant electrics, muted terra, product color, photo-derived, etc.
- `section_rhythm`: oversized headline bands, dense modular, museum whitespace, editorial chapters, poster panels, etc.

Use the enums exposed by the Nexus `HANDOFF.schema.json` when running the plugin. The portable ChatGPT package allows the same terms through structured JSON and validator.

## Heuristic score
Weighted match 25 type structure + 15 type accent + 10 label system + 15 surface + 10 ink + 15 accent + 10 rhythm = 100. This is a **declarative taxonomy match**, not measured color distance or screenshot similarity. Compare 5 existing examples: POF., KIRINTI., KIVRIK., KANAT. and KÖŞE. Warn 55-74; block 75+. Three new candidates need >=3 different DNA categories per pair, in addition to the v1.2 structural anti-clone test.

## New creative search directions
Explore true differences: single-family sans only; condensed poster with no italic serif; serif-led scientific reference; restrained scientific sans and primary colors; dense clinical operational UI; photography-first architecture; black and white typographic system; vivid high-chroma editorial; warm hand-drawn but strictly legible craft; or local identity grounded in real artifacts. These are alternatives to evaluate, NOT a new list of presets to copy across clients. Maintain WCAG contrast and truthful brand context.

## Content and craft
For a pharmacy, lead with useful customer tasks (real opening times, services, contact, legitimate address/urgent-duty resources if verified) rather than an abstract brand manifesto. Demo disclaimers are necessary but must not dominate the user journey. Real brand facts must come from the client or verified sources, not model invention.

## Limitations
The initial memory contains manual categories from GitHub HTML/CSS and provided screenshots, not ongoing crawling. A designer should still inspect full renders at desktop and mobile, line-height/size/glyph shapes, actual palette chroma/LCH and meaningful brand specificity. Record NOT_RUN when these checks are missing. Do not ban an intentional ongoing client identity; require an explicit brand-continuity decision instead.
