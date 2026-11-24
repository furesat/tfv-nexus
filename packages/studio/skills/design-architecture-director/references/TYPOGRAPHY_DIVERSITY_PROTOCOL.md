# Typography Diversity Protocol | Brand-led type, not a default font pair
Status: operational research/selection guide. Sources checked 2026-11-17. No font files bundled.

## Diagnose the actual failure
Different names ≠ different typography. An AI can swap Inter for Manrope while repeating the exact same **bold geometric sans headline + italic magazine serif interruption + tiny uppercase mono label**. Reject the repeated *role system* even when font strings differ.

## Live, free candidate sources
1. Google Fonts, https://fonts.google.com/ . Broad open-source library, inspect each family's language subset, weights and license; do not claim a fixed total (catalog changes).
2. Fontsource, https://fontsource.org/ and https://api.fontsource.org/v1/fonts . API gives subsets, categories, weights and variable status; use static or variable webfont packages for controlled self-hosting.
3. Fontshare, https://www.fontshare.com/ . Personal/commercial use is permitted under their terms, but it has **two license families**, Open Source (SIL OFL) and proprietary free Fontshare License (FFL). FFL is not automatically open-source / redistributable.
4. Velvetyne Type Foundry, https://velvetyne.fr/ . Experimental libre type; inspect the specific font license and its actual glyph coverage.
5. Open Foundry, https://open-foundry.com/ . Discovery only until individual licenses and upstream artifacts are checked.
No license assumption from marketing names. Obtain original WOFF2 files only from a legitimate permitted distribution; never deliver or bundle unlicensed font files.

## 8 distinct visual construction families
Each contains different silhouettes; these are candidate names to research, NOT verified multilingual approvals:
- **Blackletter / vernacular / heritage:** Grenze, Grenze Gotisch, UnifrakturCook, Almendra, Germania One, Pirata One, IM Fell English, Fondamento, MedievalSharp, Cinzel Decorative.
- **Humanist / reading / calligraphic:** Alegreya Sans, Alegreya, Cabin, Source Sans 3, Fira Sans, Karla, Asap, Literata, Spectral, Vollkorn.
- **Editorial book / historical:** Newsreader, EB Garamond, Cormorant Garamond, Instrument Serif, Bodoni Moda, Prata, DM Serif Display, Old Standard TT, Crimson Pro, Lora.
- **Slab / tactile / craft:** Zilla Slab, Rokkitt, Roboto Slab, Bitter, Arvo, Bree Serif, Alfa Slab One, Josefin Slab, Slabo 27px, Bevan.
- **Geometric / constructed / future:** Space Grotesk, Sora, Outfit, Unbounded, Urbanist, Lexend, Syne, Rubik, Geologica, Exo 2.
- **Compressed / industrial / functional:** Barlow Condensed, Teko, Oswald, Bebas Neue, Anton, Archivo Narrow, Rajdhani, Saira Condensed, Fjalla One, Dosis.
- **Expressive / display / eccentric:** Bricolage Grotesque, Yeseva One, Young Serif, Bungee, Righteous, Abril Fatface, Chango, Grandstander, Playfair Display, UnifrakturMaguntia.
- **Handmade & information:** Caveat, Kalam, Permanent Marker, Satisfy, Lobster Two, IBM Plex Mono, Space Mono, JetBrains Mono, DM Mono, Fira Code.

## Mandatory 7-step font selection loop
1. **Extract physical brand evidence**: logo, wall lettering, menus, facade, culture, historical era, material, handwritten material; separate exact identity text from generated headings and reading text.
2. **Choose voice before names:** one from blackletter/vernacular, calligraphic, old-style, didone, slab, humanist, geometric, grotesk, stencil/industrial, expressive, monospaced, handwritten. Declare type roles (brand/display/body/label) in a `type_role_signature`, independent of font names.
3. **Research AT LEAST 12 credible candidates across AT LEAST 4 visual construction families**, including ≥3 unfamiliar or low-frequency candidates from live font catalogs. Do not choose solely from memory or the same previous project defaults.
4. **Make 3 actually different typographic systems**, with at least 2 different display constructions and 2 different reading-text constructions. A project may intentionally keep the customer's existing wordmark. Compare the exact SAME copy at the SAME sizes. Do not mistake a color change for typography variety.
5. **Language/rights gate before approval:** test the *actual* rendered words `Österreich · Grüße · Straße · Schönbrunn · İyi günler · ığüşöç · ŞÜĞİ`, punctuation, numerals and currency. Check missing glyphs in every selected weight and style, especially Turkish dotless ı and capital İ. When necessary, mix licensed families with explicit `unicode-range` and appropriate fallbacks. Record language subset and font license evidence; `latin-ext` metadata is a lead, not proof that the entire sentence renders identically.
6. **Load intentionally:** usually 2 production families plus an optional logo/accent face, not 12 simultaneous font loads. Use WOFF2, `font-display:swap`, only needed weights, a `font-family` fallback stack and self-host for client delivery where feasible. Use `@font-face` in WordPress theme.json fontFace, not giant CSS imports into dozens of pages. Test layout shift and narrow headings at 320/375px.
7. **No-clone gate:** compare `type_role_signature`, weight maps, optical sizes, letter spacing, case, rhythm and display/body **construction** against the last 5 FURESART designs. If the same role combination appeared in 2 of last 5, present a fourth candidate and document why any repetition is justified by brand identity. An actual customer house font, accurate logo or accessibility requirement may override novelty with rationale.

## Output record required for any new design
```json
{
  "brand_lettering_evidence": ["photographed blackletter hotel sign"],
  "type_role_signature": "blackletter-logo / hybrid-roman-display / humanist-reading / restrained-caps",
  "font_candidates": [
    {"family":"Grenze","role":"display","source":"Fontsource","license":"OFL-1.1 verified","locale":"DE/TR specimen to verify in browser"},
    {"family":"Alegreya Sans","role":"body","source":"Fontsource","license":"OFL-1.1 verified","locale":"DE/TR specimen to verify in browser"},
    {"family":"UnifrakturCook","role":"wordmark","source":"Fontsource","license":"OFL-1.1 verified","locale":"DE/TR specimen to verify in browser"}
  ],
  "other_typographic_routes": ["condensed neo-vernacular + soft slab", "bookish text-serif + painted display"],
  "anti_clone": "tested against latest portfolio roles, not just font names",
  "locale_specimen": "PASS/FAIL/NOT_RUN, actual evidence",
  "license_evidence": "per-font URL / license identifier",
  "runtime_test": "PASS/FAIL/NOT_RUN: 320px, 375px, 768px, keyboard, zoom, weight/subset fetch"
}
```

**Release gate:** If two or more of license, language coverage, font loading and runtime screenshots are NOT_RUN, do not claim typography QA completed. Mark the site a concept or preview. A font library is for candidate discovery, never an instruction to load every family onto one site.
