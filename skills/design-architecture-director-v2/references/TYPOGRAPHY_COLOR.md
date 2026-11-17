# Type and Color Intelligence

## Why AI repeats fonts
The model often chooses common high-availability geometric/grotesk sans faces because they work generically. Solve it by specifying **type construction and business intent** before choosing a family name. Do not enforce arbitrary novelty that damages reading.

## Nine type voices and pairing ideas

| Voice | Formal qualities | Candidate examples (NOT installed or licensed proof) | Caution |
|---|---|---|---|
| Neo-grotesk | Neutral, consistent skeleton | Inter; IBM Plex Sans | Can make brands interchangeable |
| Humanist sans | Open apertures, warm shapes | Source Sans 3; Alegreya Sans | Verify real language glyphs |
| Geometric sans | Built-from-shape, strong circles | Outfit; Poppins | Avoid monolithic repeated type |
| Transitional serif | Editorial stroke contrast, readable rhythm | Lora; Newsreader | Test mobile x-height and weights |
| Didone / high contrast | Sharp elegant contrast, dramatic titles | Bodoni Moda; Playfair Display | Display use; avoid tiny light text |
| Slab serif | Sturdy serif structure | Zilla Slab; Bitter | Match body contrast carefully |
| Monospaced | Uniform advances, technical code-like voice | IBM Plex Mono; Space Mono | Not ideal for long dense paragraphs |
| Condensed | Narrow bold letterforms | Barlow Condensed; Archivo Narrow | Watch crowding and translated labels |
| Expressive variable | Diverse optical axes, playful construction | Fraunces; Bricolage Grotesque | Must limit to purposeful brand role |

Choose a display/body pair by letterform structure, optical shape and warmth, then define consistent tokens: display, H1-H6, body, label, caption, numeric. For each: family candidate, available weights, sizing or clamp, line height, tracking, font feature support, intended max line length and language support. **Font names are exploration leads, not packaged font files.** Verify commercial license and source before deployment.

### Distinct pairings (prompts, never a forced preset)
- Editorial craft: expressive Fraunces + Source Sans 3.
- Architectural travel: Newsreader + Noto Sans.
- Cultural poster: Syne + Work Sans.
- Technical control room: IBM Plex Sans + IBM Plex Mono.
- Local heritage: Zilla Slab + Alegreya Sans.
- Fashion magazine: Bodoni Moda display + humanist text sans.

## Ten semantic color architectures
1. Tonal monochrome: one chromatic family in multiple value roles.
2. Warm material: paper, clay, wood, grain-inspired tones.
3. Cool technical: cool neutral base + purposeful operational signal.
4. Editorial contrast: ink/paper + single expressive accent.
5. Restrained jewel: deep green/navy/burgundy with controlled highlights.
6. Complementary: opposing colors with deliberate luminance and hierarchy.
7. Analogous landscape: palette derived from real licensed photography.
8. Energetic multi-accent: one dominant relationship, several clear support roles.
9. Duotone: structured photo treatment, accessible fallback.
10. Neutral+product: UI stays restrained while authentic products supply color.

Translate aesthetic palettes into semantic roles: `background`, `surface`, `surface-alt`, `text`, `muted-text`, `primary-action`, `on-primary`, `accent`, `focus`, `border`, `success`, `error`, `warning`. Do not infer contrast compliance from a label. Measure actual color combinations and interactive states.

## Deliberate variation experiment
For the same fictional brief, generate 3 architectures with different spatial grammars and 3 type systems with different skeletons. Compare with and without color. If changing only the hex codes makes a new design, it is **not** structurally new.

## Locales, performance and licenses
Check Turkish (İ ı ğ ş ç), German (ä ö ü ß), French accents and Croatian (č ć ž đ). Verify webfont loading strategy and system fallback. Avoid downloading third-party commercial fonts into ZIP or using protected Apple fonts in generic web work.
