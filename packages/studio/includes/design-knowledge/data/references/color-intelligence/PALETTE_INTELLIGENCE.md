# Palette Intelligence | Photo, Brand, Emotion, Art & Conversion

**Required when a client does NOT specify a palette.** Read this before choosing CSS colors, brand direction, WordPress theme.json colors or creating hotel/restaurant booking UI. If the client DID explicitly specify colors, retain them; build accessible semantic complements without silently overriding their identity. Palette novelty is not more important than the client's actual brand.

## Operating contract
1. **Extract evidence:** written brief, brand/name/etymology, logo/sign, photographs, real building materials, geography, season, cuisine, audience, desired emotion and task; record `OBSERVED`, `INTERPRETED`, `UNKNOWN`. A sign is evidence of its color, not of current price/amenities or historical claims.
2. **Define intent first:** name the emotion (hypothesis), the real message and the conversion action. A food business may prioritize appetite/clarity; a hotel may prioritize room recognition, trust and booking. Color alone is never a conversion guarantee.
3. **Retrieve:** read `references/color-intelligence/SOURCES_INDEX.md`. The 12 individually authored source notes include W3C, color-emotion systematic review, Albers/Yale, ColorBrewer, MDN, Material 3, Carbon and design tokens. Search the 9,216 candidates via `scripts/palette_engine.py select --brief "..." --mood "..."` with `--photo-hex '#...'` for observed photo colors, and `--brand-hex '#...'` for a known brand identity color. Use `tools/palette-universe.html` for visual review. In a ChatGPT context without execution, consult the 24 anchor and 8-harmony index in `references/color-intelligence/PALETTE_MATRIX.md` and form equivalent candidates manually; do not claim all 9,216 were programmatically ranked unless you actually used the script.
4. **Generate 3 directions** based on meaningfully DIFFERENT color architectures: tonal/material, complementary/split, dark/moody, editorial contrast, chromatic or near-neutral. Do not propose three tiny hex variants. Use the same page/photo for side-by-side comparison, include functional roles and note tradeoffs.
5. **Select 1, defend and reject 2:** document image/subject/name anchor, mood hypothesis, use of art/color interaction, emotion credibility, legibility, brand distinction and booking CTA hierarchy. Audit against 5 recent portfolio color-role signatures, not only hex values. No single "safe beige/green/purple gradient" autopilot.
6. **Export semantic tokens:** `background`, `surface`, `surface_alt`, `text`, `muted_text`, `primary`, `on_primary`, `secondary`, `on_secondary`, `accent`, `focus`, `border`, `success`, `error`, `warning`, and if owner supplied a brand color `brand_identity` unchanged. Separate photographic overlays from CSS fills. For WordPress, use installed theme capabilities and appropriate theme.json keys, without assuming writable deployment access.
7. **Verify:** WCAG 2.2 AA body text >=4.5:1, large text >=3:1 where applicable, meaningful UI outlines/graphics >=3:1, no color-only meaning. Validate overlays, translucency, image shifts, hover, focus, error, contrast, 320/375/768/1440 px, reduced motion, print where relevant. Browser screenshots and color vision tests are `NOT_RUN` until actually run. Palette-engine audits check only static combinations, NEVER a finished page.
8. **Respect user palette:** if specified, do NOT replace it using the 9,216 catalogue. If brand hex is supplied alone, retain it exactly as `brand_identity`; CTA can use a related accessible color. Never recolor a real photographed facade or trademark without approval.

## Catalog facts and boundaries
- Offline corpus: `references/color-intelligence/catalog-9216.json`. **9,216 generated candidates = 24 material/context anchors x 8 harmony structures x 8 tonal approaches x 6 hue variations.** These are algorithmically constructed hypotheses, NOT 9,216 independently verified marketing designs or 9,216 peer-reviewed palettes. Some variations are perceptually similar; human evaluation remains mandatory.
- `scripts/palette_engine.py` uses stdlib and HSL/sRGB conversions, not OKLCH or Material HCT. Research on OKLCH/HCT is future-oriented and must not be misrepresented as implemented. WCAG mathematical pair tests are implemented.
- No source palettes from ColorBrewer, Material, Adobe or other proprietary libraries are copied. Original generation algorithm and semantic role rules only. No third-party images or color assets bundled.
- Selection is a scored design **heuristic**, not a validated psychologist or conversion optimizer; user experience depends on target audience, composition and actual content.
- Catalog color combinations are for research and design direction. A real deliverable still needs human review and browser testing with actual words, photos, localization and booking UI.

## Design psychology without superstition
The 2025 systematic review finds color-emotion associations, often shaped by lightness, saturation and hue, but many-to-many relationships and context uncertainty. Write predictions: "this warm low-chroma palette may evoke hearth/home" rather than "orange increases bookings". Photo-material fidelity and visual story can matter more than symbolic associations. Check cultural and regional meaning, including actual clients who will use DE/TR, rather than universal color-culture stereotypes.

## Available CLI
```bash
python3 scripts/palette_engine.py stats
python3 scripts/palette_engine.py select --brief 'Zell am See historic family hotel with yellow walls and carved wood' --mood 'warm, nostalgic, welcoming' --photo-hex '#E1B94A' --photo-hex '#247A78'
python3 scripts/palette_engine.py select --brief 'Moroccan desert courtyard hotel' --mood 'silence, shade, intimacy' --count 3
python3 scripts/palette_engine.py audit --id 'ochre--adjacent--warm-paper--1'
python3 scripts/palette_engine.py palette --id 'ochre--adjacent--warm-paper--1'
```

## Example rationale, photo-to-site
Hotel with photographed golden plaster, brown carved wooden balcony and turquoise awning: use them as **observed anchors**, not imagined branding trends. Gold may be a brand-colored section, carved brown can support rich text/surface, turquoise may accent wayfinding. But evaluate warm quiet alternatives alongside bold heritage contrast. The building remains recognizable; photo colors need not be turned into full-screen uniform background fills. Distinguish a picture's lighting cast from true material pigment and check high-glare/low-light photos. Reserve booking CTA enough contrast to be found and read.

## Research sources
Read `references/color-intelligence/SOURCES_INDEX.md` and individual `PS-xx.md` notes. The existing 77 research notes, font universe, photo-to-site, SVG-icon, anti-clone and staged QA rules remain in force.
