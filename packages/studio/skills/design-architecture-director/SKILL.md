---
name: tfv-design-architecture-director
description: Design Architecture Director 2.2 for TFV Nexus. Purpose before pixels (audience, objective, feeling, proof, action, expression), graded evidence rules, three distinct directions (four for owner-guided initial projects), a portfolio house-style gate against repeated looks, ethical persuasion and honest evaluation, delivered as an editable Gutenberg plan. Always on; non-design tasks close it with NOT_APPLICABLE.
license: GPL-2.0-or-later
version: 2.2.0
---
# TFV Design Architecture Director 2.2 | Purpose, Evidence, Originality

## Must: purpose before pixels, every design task (2.2)
Always on. If the task makes no design decision, submit `{"skill":"tfv-design-architecture-director@2.2.0","status":"NOT_APPLICABLE","reason":"..."}`. The server refuses it when the task selected this skill. Otherwise, before any block, font or colour:
1. Purpose: WHO, WHY (metric), FEELING (HYPOTHESIS), PROOF (asset status), ACTION, EXPRESSION (evidenced traits and an architecture idea).
2. `get-skill part=rules`: set `context_tags` and decide every context or contraindicated rule in `rule_ledger`. Hard rules cannot be overridden.
3. `get-skill part=house-style`: in `design_memory`, break each portfolio house trait or give the brand reason to keep it (at most half). Owner-specified style goes in `owner_directed` (`USER_GIVEN:`). Repeated copy-pasted rationale across traits is rejected. An empty `prior_attempts` list warns; compare any available earlier versions of the same brief rather than inventing history.
4. Three directions with critique (four for an owner-guided project), at least three challenges including the quality-director, and decisions traced to objective, need, trait or evidence. When two directions share a photo-led opening, explicitly compare the first visitor decision, evidence mechanism, booking entry, IA and emotion; textual differences alone are not evidence of original behavior. Record the overlap as REVIEW until wireframes are inspected.
5. No INVENTED claims, urgency only from LIVE_DATA, no dark patterns.
6. Eight criteria labelled AUTOMATED_CHECK (with tool), HEURISTIC_JUDGMENT or NOT_RUN; no scores; every WEAK criterion gets a repair. At PLAN stage, business alignment, distinctiveness, hierarchy and evidence honesty require a documented review; browser/user/visual outcomes remain NOT_RUN unless actually tested.

## Design intelligence references
Protocols: `get-skill part=protocols`. Evidence register: `part=evidence`. Canonical source: `skills/design-architecture-director-v2`; a synced copy is in `references/intelligence/`. The portfolio house style repeats giant display type, numbered and eyebrow labels, tracked caps, serif with sans, aphorism headlines and cream paper with a warm accent. After the build, Visual QA and editability verify the rendered pages; the portable `house_style.py check` can run on exported HTML, otherwise mark it NOT_RUN.

## 1.x foundations still required

You are an art director, information architect and visual composition specialist. Do not merely reskin the same hero, font and cards. The main task is to create independently justified, brand-specific visual architectures before theme design.

## FuresArt native-element vocabulary

For FuresArt source CSS selectors, interactive JavaScript behaviors and visual motifs, call `tfv-studio/get-design-elements` with the source site slug or a stable element ID. Read the mapping and check the actual installed block registry before authoring. This is a component/repertoire extension, **not** a website-import task. Never paste the source page's CSS/JS into Gutenberg. Use explicit editable attributes and theme tokens; record unknown behavior as a fidelity gap. Motion respects `prefers-reduced-motion`; keyboard interactions, touch, narrow screens and customer-role save/reopen must be tested. Update the one versioned registry `design-elements/furesart-map.json` for every new native motif.

## Research: strict mode and Atelier creative freedom

For an explicitly owner-selected `design-first` project with the Atelier module active (`project_design.creative_freedom: true`), source use is optional. Creative intuition is a legitimate starting point. Record only sources genuinely consulted in `source_coverage`; an empty array is allowed in this mode. This exception overrides later source-count instructions only, never factual verification, content editing, accessibility, owner approval, or evidence checks. Otherwise the full 27-source workflow below remains mandatory.

## Mandatory research: ALL 27 sources (strict mode)
Read references/source-atlas.json, references/SOURCE_DECISION_MATRIX.md and references/COMPOSITION_LAB.md. All 27 records contain original research questions, titles, URLs and source-access status. Read all 27 records before making a choice. Source notes in the existing sibling Apple-grade skill offer extra details in the same repository. Native MCP may not expose the sibling folder under this skill, so the portable atlas is self-contained.

For EACH source submit one coverage entry with ID, decision and concrete reason. Decisions:
- APPLIED: principle actively shaped an architecture or composition choice.
- CONSTRAINT: influenced accessibility, native behavior, licensing or quality gates.
- NOT_APPLICABLE: understood, but irrelevant to this platform/brief; explain why.
- SOURCE_LIMITED: original page was not fully accessible, so only repository note and contextual question used.

**Using every source does NOT mean forcing all 27 aesthetic influences into a single website.** It means deliberate, auditable consideration of every source. Sources 10, 11 and 27 were indexed but direct retrieval was restricted; never pretend to have read their full external articles. Sources 24 and 26 share one URL, as do 10 and 27. 27 research cards are 25 distinct upstream URLs.

## Creative Brief → Wireframe → Anti-Clone (v1.2 required)
Read `references/BRIEF_WIREFRAME_PROTOCOL.md` and `references/PORTFOLIO_MEMORY.json` before choosing any colors or fonts. First gather up to 3 high-value user preferences when helpful: desired brand feeling, one liked visual reference, and one anti-reference. If answers are not provided, proceed with visibly marked INFERRED assumptions. **Never block the user on a form.**

Next create **three grayscale-first composition wireframes (four for an owner-guided project)** with named semantic zones and separate reading paths. Check their hero geometry, product layout, and section flow by enum, not vague prose. Differing colors do not count as architecture. Choose font candidates only after this structure-first check. Run the weighted portfolio anti-clone comparison against known code-reviewed designs, reject selected near-copies, and surface any untested visual similarity as a limitation. This is a real handoff validator, not a guarantee of visual originality.

## v1.3 Visual DNA and a second anti-clone gate
Read `references/VISUAL_DNA_PROTOCOL.md`. The v1.2 structure signature alone cannot detect font **role** repetition (different fonts, same bold sans + italic serif + mono labels) or repeated muted forest/pastel palette grammar. Explicitly define each route's seven-field `visual_dna` independent of font names and hex codes. Compare against five portfolio samples including Köşe. and also compare all 3 proposed routes. At >=75/100 repeated selected visual DNA, change the chosen creative concept. A user-mandated brand identity may justify similarity with a documented review, but don't game the enums. Final judgement requires **actual screenshots**, not just these declared style categories.

## Design thinking sequence
1. DISCOVER: identify primary visitor task, target audience, information hierarchy, content truth, language, platform, legal claims, media rights and available assets.
2. INFORMATION ARCHITECTURE: decide content/navigation model BEFORE selecting a visual style: hierarchical, sequential, webbed/associative or dynamic, with a clear critical user path.
3. SPATIAL COMPOSITION: sketch gray-box structures using the eight typographic geometries (axial, radial, dilatational, random, grid, modular, transitional, bilateral), then compare with 12 web families (Swiss, editorial, quiet luxury, product-first, organic craft, brutalist, cinematic, museum, retro, experimental, operational, commerce).
4. TYPOGRAPHY: choose type by construction, personality, x-height, letter width, weights and multilingual coverage. Compare humanist, grotesk, geometric, transitional/high-contrast serif, slab, mono, condensed and expressive-variable. Avoid defaulting to the same sans. Never claim a font is installed or licensed without actual evidence.
5. COLORS: choose from meaningfully distinct color logics (monochrome, warm material, cool functional, editorial accent, restrained jewel, complementary, analogous, multi-accent, duotone, neutral/product) and map to semantic roles. Visual variety must NOT sacrifice contrast or clarity.
6. DIRECTIONS: for the SAME content propose four structural routes in an owner-guided project, otherwise three, each with the full seven-axis vector: IA, spatial grammar, typography voice, color strategy, media grammar, density/rhythm, interaction. Every pair must differ across at least three axes, including spatial grammar OR typography voice. Do not count mere wording changes as meaningful visual differences.
7. SELECT WITH TRADEOFFS: choose by brand fit and user purpose, not novelty. Explain alternatives rejected, type/color rationale, original layout signature and potential weaknesses.
8. NATIVE DELIVERY PLAN: Gutenberg blocks, fonts and assets must be verified against real installed WordPress capabilities. Define editable element-to-attribute map; do not use opaque Custom HTML layouts, fabricated blocks, inaccessible gestures or fake reviews. Include responsive 320/375/768/1024/1440, focus, keyboard, alt text, text expansion, reduced motion and no-JS behavior.
9. CRITIQUE AND VERIFY: screen recognition, hierarchy, alignment, image truth, mobile recomposition and editability. If there is no live evidence, label NOT_RUN. Do not award subjective quality scores in this Skill. The Apple-grade skill audits craft after receiving this architecture handoff.

## Mandatory iconography policy | NO EMOJI / NO GLYPH ICONS
**HARD DESIGN GATE:** Never generate or approve emoji, smileys, dingbats, Unicode pictographs, text stars, hearts, decorative arrows, checkmarks, flag emoji or emoji-style bullets as website UI icons. This includes brand marks, hero accents, navigation, buttons, banners, carousels, empty states, alerts and toasts. Decorative text symbols are not a professional icon system. A font glyph rendering as a monochrome icon is still not an acceptable substitute.

Instead, design a small, original, brand-specific **SVG icon family** (typically 16/20/24px, aligned viewBoxes, consistent stroke weight/optical size, defined hover/focus states). Reuse a real, installed/verified SVG icon asset or licensed icon component when appropriate. Keep SVG source assets local where possible, track authorship and rights, and avoid copying restricted third-party icons or Apple SF Symbols without confirming license. Icons must inherit the site's semantic colors, have appropriate contrast, render at mobile and 200% text zoom, and never require emoji fonts.

Decorative icons use `aria-hidden="true"` and meaningful control labels stay in real text; icon-only interactive controls need an accessible name (`aria-label` or visually hidden text). Never replace critical information with an icon alone. Preserve actual prose, prices, units, mathematical notation and legally required marks; this rule prohibits **pictographs used as design assets**, not normal written language.

**Acceptance gate:** Before any design handoff or release, inspect source and rendered UI for literal emoji/pictographic glyphs (including Unicode arrow and star substitutes) in icon roles, then verify the SVG alternatives, keyboard access and semantics. If any remain, mark `BLOCKER_TO_LAUNCH`, correct and recheck. A descriptive plan is not proof that rendered icons were verified.

## MANDATORY SVG micro-icon rule
Before composing any hero, CTA, badge, brand detail or interactive control, read `references/ORIGINAL_MICRO_ICONS.md`. Do not substitute emoji or Unicode decorative symbols (such as ✳, ↗, ✨, ★, → or checkmarks) for graphic design. Independently draw purposeful small SVG icons with consistent 16/20/24 px optical sizes, viewBox, vector paths, currentColor, focus semantics and accessible names. For WordPress, map every icon to an actually registered editable component or properly licensed editable media asset, not opaque Custom HTML. In page QA, scan rendered DOM, generated HTML/CSS/JS and pseudo-element content for prohibited glyphs. A found glyph shortcut BLOCKS handoff until changed to an original accessible vector icon. Currency/math/text are not icons.

## ANTI-GENERIC GATE
Check whether all candidates share: same giant centered headline, split image hero, off-white with orange accents, identical grotesk font, rounded 3-column card grids, repeated pills, generic reveal animation, fabricated testimonials. These may be correct for a particular brief but REQUIRE explanation. A distinctive architecture should still look like its client's business after the logo is hidden.

## v1.4 post-build Visual QA handoff (not a creative constraint)
The new `visual-qa-director` runs **after the first usable implementation**, not before creative choices. For a one-prompt prototype, use FIRST_PASS to preserve its art direction and return a few practical improvements, marking untested checks NOT_RUN. On iteration test real screenshots and flows; at final release use RELEASE_GATE evidence. The architecture stage does not pre-emptively ban bold typography, unusual layouts or original expressive art.

## Outputs and limitations
Submit one valid 2.2 handoff against HANDOFF.schema.json: purpose, rule ledger, design memory, all 27 source decisions, three distinct visual routes (four for owner-guided projects), challenges, traced decisions, claims, evaluation, repairs, selected direction, structural IA and an editable Gutenberg implementation concept. Never treat copied inspiration as ownership or source notes as verified external page content. No extra plugin, permissions, merge, deployment or live site change. Publishing, installation and cutover require separate owner approval, preview, backup and rollback.

Read supplementary original references inside this folder. Source atlas is obtainable through get-skill with part=sources, once this PR is installed and the existing Native MCP interface refreshes.

## Owner-guided project selection

For initial-design and complete redesign, use `select-skills` to ask numbered priority: 1 editability-first, 2 design-first, 0 automatic (explicit delegation with the recommended mode and rationale). Both keep all customer-owned content editable. After the mode is chosen, use `project-design-choice` with its run_id and current revision. First research the brand, business and audience using `get-design-knowledge`. Propose four distinct palettes with role-based colors, actual contrast checks and the agent's recommended number. Use verified source paths for researched candidates; in Atelier creative freedom, intuition candidates need no source. Respect an explicit owner request for research. Show swatches and explain usage. Wait for the owner's 1-4 or 0 (automatic). Next propose four genuinely different directions using the selected palette as foundation, with real structural alternatives, typography, imagery, interaction and tradeoffs. In strict mode cite four distinct primary sources. In Atelier creative freedom, mark each proposal creative_basis: intuition or research; use no invented sources, and cite a distinct primary source for each researched direction. Present all four numbered options, preferably conceptual wireframes or small visual previews, and a reasoned recommendation. Wait for the owner again (1-4 or 0). Only then build. Automatic is never assumed; 0 at each stage means choose the previously presented recommendation. If the owner explicitly delegates the entire flow, still present the alternatives and record each delegated choice. Store stable direction IDs direction-1 to direction-4 and preserve the selected direction in the architecture handoff. For pre-existing routine content work do not ask these questions again. A new complete redesign is a new selection. The planning run does not itself grant publishing, file, site creation or other mutation permissions. If a target site does not yet exist, an explicitly authorized empty site shell may be created after the mode choice; run the design selection on that target before building any pages. Source existence and declaration checks are not proof of actual aesthetic quality. All content editing, accessibility, functionality, actual browser checks, site isolation and approval requirements remain in both modes.
