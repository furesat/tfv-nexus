# Font Universe | 1,938+ discoverable families, 16 construction lenses

**Read this before choosing any web typography.** This is a *research catalog and selection engine*, not 1,938 font files. No font binaries are included or auto-downloaded in the package.

## What is bundled vs online

- Offline: `references/font-universe/seed-104.json`: 104 named candidates from FURESART Type Atlas; grouped into nine editorial categories and 16 hand-reviewed construction tags. License and glyph verification remain NOT_TESTED.
- Metadata manifest: `references/font-universe/MANIFEST.json`.
- Online refresh: `python3 scripts/font_catalog.py sync --provider fontsource` fetches `https://api.fontsource.org/v1/fonts` (category, subsets, weights, styles, variable). `--provider google-mirror` fetches 1,938-family Google-font index plus 5 official category group files from `hasinhayder/google-fonts`; its April 2026 snapshot is not necessarily current. No API key for either. If offline, seed remains operational.
- Explore: `python3 scripts/font_catalog.py stats`, `search --construction blackletter`, `search --category sans-serif --latin-ext`, `search --variable`, `search --query grenze`, `specimen --family Grenze`. `tools/font-universe.html` provides an interactive live catalog (requires internet for full index; otherwise curated fallback) with DE/TR role specimens.

## Classification uses TWO layers

1. **Provider category**: serif, sans-serif, display, handwriting, monospace. These are actual upstream metadata when synced.
2. **16 construction lenses**: blackletter; heritage inscription; oldstyle book; didone; organic editorial; slab craft; heavy slab; humanist reading; friendly soft; geometric system; expressive grotesk; condensed poster; industrial technical; handmade casual; calligraphic sign; monospace information. ONLY the 104 curated entries have verified-by-curation construction tags. Other families are categorized by provider category and marked `review-needed`; do not misrepresent guessed construction as an exact classification. The catalogue is searchable even with unknown tags.

## Creative retrieval, not typography autopilot

Start with a context hypothesis (e.g., centuries-old Zell am See alpine hotel and painted Gothic sign). Query at least 4 construction families. Make three specimen sheets with same copy. Before selecting, ask: What emotional and commercial meaning does this letter construction convey? The user's exact visual evidence outranks trendy defaults. Never select a font only because it has a high popularity score. Reject the last-five portfolio grammar and habitual bold-sans + italic-serif + mono labels.

**Monolithic type design is valid:** one family for every role with varied widths/weights and strong spatial composition may be more distinctive than three families. Catalog size is *choice breadth*, not number of production webfont downloads.

## German/Turkish and licensing gate

Check actual **İ ı ğ Ğ ş Ş ç Ç ö Ö ü Ü ß ä Ä** in user-visible specimens and every installed weight. `latin-ext` is a *candidate filter*, not proof. Fonts with only `latin` may not contain Turkish. Inspect licenses per family and provenance; metadata is NOT a license approval. A site's real production CSS must load only selected 1-3 families.

## Photo-to-site pathway

After `PHOTO_TO_SITE_ROUTE.md`, extract signage shape and brand evidence. Determine whether literal blackletter is only the wordmark, or whether it extends to body (almost never). A sign is an artifact, not a requirement to simulate inaccessible blackletter paragraphs. Derive visual hierarchy from building details, photo composition and hospitality goal. Log `type_role_signature` and five recognizable details transferred into design.

## Stable output

For every site: one selected typography system, two rejected options, 12 candidate list, 4+ construction classes, five recent-site signature comparisons, license + glyph test statuses, chosen CSS delivery and mobile wrapping check.

## API provenance

Fontsource: https://fontsource.org/docs/api/fonts ; Google mirror MIT metadata: https://github.com/hasinhayder/google-fonts ; Google license registry: https://github.com/google/fonts and official docs https://developers.google.com/fonts/docs/developer_api . Font catalog and categories may change. No font binary redistribution.
