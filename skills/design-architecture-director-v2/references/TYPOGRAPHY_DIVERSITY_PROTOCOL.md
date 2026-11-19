# Typography Diversity Protocol | PR #79 integration

Source: [TFV Nexus PR #79](https://github.com/furesat/tfv-nexus/pull/79), draft reviewed 2026-11-17. Adapted for independent ChatGPT Skill, without merging that PR.

## The actual failure

Changing DM Sans to Manrope is not typography diversity if every headline repeats bold sans + italic serif interruption + tiny uppercase mono labels. Audit **role grammar** (silhouette, letter anatomy, capitalization, case, hierarchy, placement, rhythm) rather than names or colors.

## Mandatory selection gate from PR #79

1. Inspect brand signage and photos, menus, historical inscriptions, material culture, handwriting. Separate exact logo artwork from proposed heading, body and data fonts. A sign's visual character can be preserved even when no exact digital family exists.
2. Browse **at least 12 candidate families across at least 4 structurally different classes**. At least 3 must be unfamiliar or uncommon for this portfolio, from a currently accessible catalog rather than memory.
3. Design **3 visually different typography systems** with at least 2 display constructions AND at least 2 reading text constructions. Compare identical content in the project's actual languages (for example German/Turkish) at identical sizes. Same palette with changed font names is NOT a different system.
4. Compare `type_role_signature` and visual layout against the last five FuresArt designs. If role combination repeats twice, propose a distinct fourth route or justify the exact brand constraint.
5. Before final approval check precise license and actual DE + TR glyph rendering including `Österreich · Grüße · Straße · Schönbrunn · İyi günler · ığüşöç · ŞÜĞİ` at every chosen weight and style. A `latin-ext` flag does NOT prove glyph success.
6. Use only selected 1-3 font families in production, with required weights, WOFF2 or authorized remote CSS and reasonable fallbacks. Avoid preview-catalog stylesheet loading on live sites. Check 320/375 px text layout. Never bundle unlicensed fonts.
7. Mark unavailable browser/license checks **NOT_RUN** and do not mark a release as verified while gates are pending.

## Live discovery sources and licensing caveats

- **Fontsource**: https://api.fontsource.org/v1/fonts ; category, subsets, weights, styles, variable and provenance. https://fontsource.org/docs/api/fonts . Live index can change.
- **Google Fonts**: https://fonts.google.com/ ; optional MIT-licensed metadata mirror: https://github.com/hasinhayder/google-fonts (1,938 families as reported by its cached `fonts.json` inspected 2026-11-17, source snapshot 2026-04-10). Official Google Developers API requires key: https://developers.google.com/fonts/docs/developer_api
- **Fontshare**: https://www.fontshare.com ; license may be SIL OFL or Fontshare License; don't assume unrestricted redistribution.
- **Velvetyne**: https://velvetyne.fr ; review license per family. **Open Foundry**: https://open-foundry.com for discovery, check original source license.

## The eight PR #79 construction groups

Blackletter/heritage; humanist/calligraphic; editorial/book; slab/craft; geometric/constructed; compressed/industrial; expressive/display; handmade/monospace. The new Font Universe further distinguishes 16 **hand-curated** construction subcategories. These are suggestions, not complete automated classifications of thousands of fonts.

## Required handoff evidence

Record photographed identity evidence, 12 candidates, three systems and their structural signature, two rejected options, comparison against five designs, per-font license URLs, specimen evidence for the project's actual locales, browser screens and load/performance evidence. Unknown ≠ passed.
