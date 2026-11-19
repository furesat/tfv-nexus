# Anti-generic and anti-clone evaluation

The default AI landing page is a sequence, not a style: centred hero with two buttons, logo strip, three feature cards, alternating image/text rows, stats band, testimonial carousel, three pricing tiers, FAQ accordion, CTA band. It often comes with cliché copy ("elevate", "seamless", "unforgettable experience", "erleben Sie", "eşsiz deneyim"), vague navigation ("Explore", "Discover") and visual clichés (purple gradients, glassmorphism, emoji icons, dark overlay over stock).

## Process
1. **Before directions:** write the `architecture_idea` from brand facts (PURPOSE_BRIEF). If it could describe a competitor, rewrite it.
2. **Three directions, really different:** each differs from the others on at least five of eight axes (information architecture, spatial grammar, typography voice, colour strategy, media grammar, density rhythm, interaction model, emotional mechanism) and in hero medium or geometry. Include at least one route that is not text-led and one that is not photo-led when assets allow.
3. **Formula check:** `python3 scripts/anti_generic.py --plan design-plan.json` measures how much of each reading path follows the formula in order. 0.6 or more fails unless `anti_generic.justifications[direction_id]` gives a brand-specific reason. Pairwise reading-path overlap above 0.6 fails as a clone. Two or more cliché phrases fail. Vague labels and visual clichés are review triggers.
4. **Legacy portfolio memory (optional):** the house-style scan above supersedes this check. Optionally give the chosen direction a `structured_signature` (hero_geometry, product_layout, section_flow, spatial_family, font_display, font_body, palette_logic). The validator compares it with `references/PORTFOLIO_MEMORY.json`. Refresh memory from the owner's actual portfolio (the bundled baseline is a dated FuresArt scan) with `scripts/design_memory.py` ([DESIGN_MEMORY](../studio/DESIGN_MEMORY.md)) and compare real screenshots when available. Font and hex swaps do not create distinctiveness. The comparison matches exact vocabulary values, so new wording scores 0 without proving any difference. Describe the signature in the memory file's own terms.
5. **Superficial originality check:** ask whether the difference is in reading path, geometry, proof scene and emotional mechanism, or only in decoration. Random asymmetry added to dodge a score is not originality.
6. **Implemented HTML:** `python3 scripts/anti_generic.py --html index.html` flags cliché copy, vague link labels and emoji shortcuts in the build.

## The portfolio house style (second formula)
Avoiding the SaaS formula is not enough. A studio, and a model, can converge on its own "premium editorial" formula. A scan of 26 FuresArt designs on 2026-11-19 found the same seven traits in most of them, whatever the brief: giant fluid display type (23/26), numbered or Roman section labels (21/26), uppercase tracked micro labels (21/26), elegant serif display with a clean sans body (20/26), eyebrow labels (19/26), two-sentence aphorism headlines (15/26) and a cream/paper page with dark ink and a warm accent (15/26). Split italic headlines, mono micro type, tickers and an emotional sign-off ending were also frequent. Four attempts at the same gelato brief converged on one concept: Rome, "fourteen ways to...", time and memory. 23 of 26 designs fail `house_style.py check` against the rest.

**Procedure for new sites and redesigns**
1. `python3 scripts/house_style.py scan --root PORTFOLIO --output PROJECT/evidence/house-style.json`, or use `references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json` when the portfolio is not accessible (`design_plan.py init` pre-fills it).
2. In `design_memory`, state for **every** house trait a concrete, trait-specific decision: what replaces it in the chosen direction, or why this brand keeps it (keep at most half). One sentence pasted for all traits is rejected. List earlier attempts at the same brief in `prior_attempts` with how this one differs in concept, structure, type and colour. Do not just reword the same idea.
3. Develop directions from the brief's facts *before* looking at the portfolio's look, then use the scan to reject directions that slid back into the house style.
4. **Owner-directed style is not repetition.** When the owner explicitly specifies the look, colours or theme (for example "I gave the design, colours and topic"), record those traits in `design_memory.owner_directed: {traits: [...], source: "USER_GIVEN: what the owner specified"}`. They are reported but not counted against the house-style limit, and checks run with `--owner-directed trait,trait`. Only the owner's own words qualify: the model may not declare its habits owner-directed.
5. After the build: `python3 scripts/house_style.py check --root PORTFOLIO --html PROJECT/index.html`. A FAIL is a P2 repair, P1 when the brief asked for originality.

**Trait-breaking menu** (choose from the brief, not at random)
| House trait | Alternatives |
|---|---|
| giant-fluid-display | Modest type with image, diagram, map or product dominating; type at reading scale as the hero; a data table, timetable or menu as the opening |
| two-sentence-aphorism / split-italic-headline | Plain factual headline; a question the visitor actually has; a name, date or number; a caption to an image; no headline in the hero at all |
| eyebrow-labels / numbered-section-labels | Real wayfinding (place names, product names, days, prices); a persistent index or timeline; no labels where headings suffice |
| uppercase-tracked-labels / mono-micro-type | Sentence case in the body face; a handwritten or stamped mark only where the brand has one; size or weight instead of tracking |
| serif-display-sans-body | One family (grotesk, slab, rounded, variable width); a vernacular face (signage, stencil, typewriter) from the place; high-contrast sans with a text serif for reading |
| warm-paper-ink-palette | Colour sampled from the actual photos or product; saturated primaries; cool or green-dominant schemes; black/white with photo colour only; a signal colour system |
| emotional-sign-off | End with utility (opening hours, map, contact, reorder) or with the product itself |
| marquee-or-ticker | Static index, calendar or live data where movement carries meaning |

## When conventions are right
Familiar task structures are an asset (EV-BEH-05, R-03): navigation, booking, checkout, forms and contact should stay recognisable. Be novel in expression, typical in task. An FAQ is fine when visitors have real questions; a pricing table is fine when the offer has real tiers (R-34). Justify the element and the generic *sequence* disappears.

## Limits
These are text, structure and source-trait triggers. They cannot see a layout. Visual sameness still needs rendered comparison and human judgement.
