# Typography, Color and Composition Matrix | TFV Design Intelligence v2.1

**Goal:** Prevent repeated font defaults and same-colored sites. Typography is a brand decision and a reading system, not a dropdown selection. These are TFV educational categories informed by [Google Design](https://design.google/library/choosing-web-fonts-beginners-guide), [Figma typography fundamentals](https://www.figma.com/resource-library/typography-in-design/), [Figma Design System lesson](https://help.figma.com/hc/en-us/articles/14552740206743-Lesson-2-Define-your-design-system), [Google Fonts font pairing](https://github.com/google/fonts/blob/main/cc-by-sa/knowledge/modules/choosing_type/lessons/pairing_typefaces_based_on_their_construction_using_the_font_matrix/content.md), and [Typewolf](https://www.typewolf.com/recommendations). Font names below are *illustrative possibilities*, not proof of licenses, network availability or language coverage.

## Typeface roles and identity
| Voice | Structural characteristics | Appropriate situations | Font exploration candidates | Contrastive pairing logic |
|---|---|---|---|---|
| Neo-grotesk | Neutral, stable, systematic | SaaS, architectural information | Inter, IBM Plex Sans, Helvetica (license check) | Expressive serif display |
| Humanist sans | Open apertures, warm strokes | Hospitality, services, education | Source Sans 3, Alegreya Sans, Noto Sans | High-contrast display serif or condensed |
| Geometric sans | Constructed circular, clean forms | Youth culture, contemporary retail | Outfit, Poppins, Montserrat | Textual serif or humanist body |
| Transitional serif | Editorial contrast, readable text textures | Editorial, publishing, destinations | Lora, Libre Baskerville, Newsreader | Calm sans metadata |
| High-contrast / Didone serif | Dramatic stroke contrast and elegance | Fashion, luxury, magazine titles | Bodoni Moda, Playfair Display | Readable humanist sans body |
| Slab serif | Robust sturdy serifs, strong rhythm | Craft, heritage, editorial guides | Roboto Slab, Zilla Slab, Bitter | Restrained grotesk sans |
| Mono / technical | Equal character advance, tabular structure | Interfaces, technical labels, metadata | IBM Plex Mono, JetBrains Mono, Space Mono | Humanist or neo-grotesk main text |
| Condensed display | Dense, assertive vertical silhouette | Poster-like headlines, campaigns | Barlow Condensed, Archivo Narrow | Spacious readable body sans |
| Expressive variable display | Distinctive curves and contrast | Food, creative studios, cultural identity | Fraunces, Syne, Bricolage Grotesque | Calm body sans, sparingly used |

### Typeface selection must inspect
- Does it match the brand voice and **content purpose** rather than a fashionable default?
- What are letter construction, x-height, width, stroke contrast, serif form, terminals and apertures?
- Does the intended Turkish/German/English/French/Croatian content render properly, especially İ, ı, ğ, ş, č, ć, ž, ä, ö, ü, ß?
- Are display/body/numeric/caption styles visibly distinguishable but harmonious?
- Do actual font files/weights/variable axes exist and are they permitted commercially?
- Can native Gutenberg theme.json / fontFace / fontFamily registrations expose it to customer editors?
- What are rendering/performance costs? Subset and preload **only as justified**; never embed fonts from unrelated sites.

### Anti-default pairing experiments (examples only)
1. Editorial food: **Fraunces display + Source Sans 3 body + IBM Plex Mono labels**.
2. Swiss studio: **Inter or IBM Plex Sans + narrow display variant; intentional monochrome**.
3. Cinematic travel: **Newsreader display + Noto Sans body; minimal captions**.
4. Technical SaaS: **IBM Plex Sans + IBM Plex Mono; functional bold hierarchy**.
5. Pop culture: **Syne display + Work Sans body; saturated accent**.
6. Local craft: **Zilla Slab display + Alegreya Sans body**.

Do not hardwire these six as site presets and repeat them forever. Experiment with letterforms and inspect context; two families are often enough.

## Typography variables beyond `font-family`
Store meaningful tokens for: `display`, `h1`, `h2`, `body`, `small`, `caption`, `label`, `numeric`, with size, optical size if supported, weight, line height, letter spacing, case, max line length and responsive clamps. Decide whether title is shaped by line break/crop and how it reflows for mobile/translation. Optical alignment matters: equal CSS padding does not guarantee equal visual mass.

## Color architectures (semantic, NOT fixed palettes)
| Strategy | Palette logic | Example use |
|---|---|---|
| Tonal monochrome | Shades of a hue plus high-contrast foreground | Precise architectural look |
| Warm materials | Chosen paper, pigment, wood/stone-inspired tones | Craft/food/hospitality |
| Cool analytical | Clean cool neutrals, one functional status accent | Data tools and science |
| Editorial contrast | Ink on paper, one emphatic signal color | Publishing and galleries |
| Restrained jewel | Deep navy/burgundy/green with luminous accents | Prestige / heritage |
| Chromatic complementary | Intentional opposing hues with legible surfaces | Cultural campaign |
| Analogous landscape | Neighboring colors derived from verified photography | Travel and outdoor |
| Energetic multi-accent | Dominant/secondary/accent hierarchy, not random rainbow | Festivals, art, youth |
| Duotone photographic | Image-based two-hue treatment with contrast fallback | Events / editorial |
| Neutral plus product | Neutral interface and color from authentic product imagery | E-commerce |

Palette construction order: emotion → brand and audience → functional roles → actual foreground/background contrast → image context → states and dark-mode/forced-colors behavior. Do not choose color solely by a style name. Use semantic roles with contrast measurement and accessible error/success/warning states; never convey meaning by color alone.

## Layout/typographic composition checklist
- Build a wireframe without colors first: content grouping, focal point, primary path.
- Pick grid intentionally: modular, baseline, flexible, editorial, asymmetrical, gallery, data table.
- Use vertical rhythm for story pacing and whitespace for meaning, not merely large empty sections.
- Reserve one high-salience element per viewport/section; make hierarchy legible at thumbnail size.
- Compose text widths by **reading purpose**, not one universal `max-width`.
- Recompose at narrow viewports; control title wrapping and preserve intended visual weight.
- Verify dark/light surfaces, focus rings, text resize, accessibility, no clipped content.
- Consider uniqueness: if an anonymous screenshot could belong to every client, revisit the thesis.

## Research gallery and practical learning
- [Typewolf](https://www.typewolf.com/) and [Typewolf categories](https://www.typewolf.com/recommendations): how fonts really perform in sites.
- [Fonts in Use](https://fontsinuse.com/): real-world typography combinations in brands, posters, publications and web.
- [Figma typography design system lesson](https://help.figma.com/hc/en-us/articles/14552740206743-Lesson-2-Define-your-design-system): modular scales, roles and pairing.
- [Figma type fundamentals](https://www.figma.com/resource-library/typography-in-design/): hierarchy, kerning, line length, readability.
- [Designsystems.com typography](https://www.designsystems.com/typography-guides/): systematic and scalable typographic decisions.
- [Google web font selection](https://design.google/library/choosing-web-fonts-beginners-guide): technical and editorial font choice.
- [Refactoring UI](https://refactoringui.com/): practical hierarchy, scale, spacing, color, images and depth (commercial book).
- [Readymag readability](https://readymag.com/readymag/readme/fonts/): editorial reading rhythm and print inspiration.
- [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/): minimum accessibility constraints.

No image, font or UI template is bundled from these links. Browse for critique, not wholesale imitation. All font licensing, language glyphs and actual WP registration are **UNVERIFIED** until checked on the target site.

## Human review request template
For every proposed font/palette pair, report: brand thesis; intended audience; font construction and compatibility; 5-8 type role tokens; colors by semantic role; responsive behavior; alternative rejected with reason; measured or NOT_RUN results.
