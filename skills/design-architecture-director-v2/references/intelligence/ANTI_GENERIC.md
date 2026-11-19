# Anti-generic and anti-clone evaluation

The default AI landing page is a sequence, not a style: centred hero with two buttons, logo strip, three feature cards, alternating image/text rows, stats band, testimonial carousel, three pricing tiers, FAQ accordion, CTA band. It often comes with cliché copy ("elevate", "seamless", "unforgettable experience", "erleben Sie", "eşsiz deneyim"), vague navigation ("Explore", "Discover") and visual clichés (purple gradients, glassmorphism, emoji icons, dark overlay over stock).

## Process
1. **Before directions:** write the `architecture_idea` from brand facts (PURPOSE_BRIEF). If it could describe a competitor, rewrite it.
2. **Three directions, really different:** each differs from the others on at least five of eight axes (information architecture, spatial grammar, typography voice, colour strategy, media grammar, density rhythm, interaction model, emotional mechanism) and in hero medium or geometry. Include at least one route that is not text-led and one that is not photo-led when assets allow.
3. **Formula check:** `python3 scripts/anti_generic.py --plan design-plan.json` measures how much of each reading path follows the formula in order. 0.6 or more fails unless `anti_generic.justifications[direction_id]` gives a brand-specific reason. Pairwise reading-path overlap above 0.6 fails as a clone. Two or more cliché phrases fail. Vague labels and visual clichés are review triggers.
4. **Portfolio memory:** give the chosen direction a `structured_signature` (hero_geometry, product_layout, section_flow, spatial_family, font_display, font_body, palette_logic). The validator compares it with `references/PORTFOLIO_MEMORY.json`. Refresh memory from the owner's actual portfolio (the bundled baseline is a dated FuresArt scan) with `scripts/design_memory.py` ([DESIGN_MEMORY](../studio/DESIGN_MEMORY.md)) and compare real screenshots when available. Font and hex swaps do not create distinctiveness. The comparison matches exact vocabulary values, so new wording scores 0 without proving any difference. Describe the signature in the memory file's own terms.
5. **Superficial originality check:** ask whether the difference is in reading path, geometry, proof scene and emotional mechanism, or only in decoration. Random asymmetry added to dodge a score is not originality.
6. **Implemented HTML:** `python3 scripts/anti_generic.py --html index.html` flags cliché copy, vague link labels and emoji shortcuts in the build.

## When conventions are right
Familiar task structures are an asset (EV-BEH-05, R-03): navigation, booking, checkout, forms and contact should stay recognisable. Be novel in expression, typical in task. An FAQ is fine when visitors have real questions; a pricing table is fine when the offer has real tiers (R-34). Justify the element and the generic *sequence* disappears.

## Limits
These are text and structure triggers. They cannot see a layout. Visual sameness still needs rendered comparison and human judgement.
