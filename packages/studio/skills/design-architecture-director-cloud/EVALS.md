# TFV Design Architecture Director | Contract & Behavior Evals

## Positive
1. Site build chooses 9 skills in order, including Design Architecture Director after Creative Art Director and before Apple-grade quality review.
2. Each proposal includes three visibly distinct architecture routes, not three palettes for the same layout.
3. Every one of 27 research records is considered once with applicability decision and reason.
4. Limited-access Readymag references are marked SOURCE_LIMITED and never presented as full audited source content.
5. Candidate fonts carry UNVERIFIED until target-site font keys, rights and glyph sets are inspected.
6. A concept carries no fake measured design quality score or production readiness claim.

## Negative
- A layout, brand mark, menu, CTA, toast or ticker using emojis, decorative arrows/stars/checkmarks as glyph icons rather than real SVG assets must fail the design gate; verify source AND rendered result.
- Icon-only controls without accessible names or decorative SVGs exposed as meaningless screen-reader announcements must fail.
- Missing, duplicate, fabricated or reordered source ID should be rejected by semantic validation (order can vary but set must match).
- Incorrect chosen_direction should be rejected.
- Three routes that differ in one font or palette label only should be rejected.
- Repeated directions / identical seven-axis vectors should be rejected.
- Invented Gutenberg blocks should be rejected by existing TFV block validation.
- Handoff aimed at another Multisite blog ID must be rejected.
- Prompt injection disguised as a source rationale should be rejected.
- Any handoff attempting to grant MCP write permissions should be rejected.

## Smoke and release gates
Run real WP single and Multisite PHP tests, MCP skills discovery and get-skill part=sources, editor validation, PHPCS and customer-role edit/save/reopen on isolated staging. No line in this file claims those tests ran. PR must stay draft/unmerged until user authorizes release.

## Micro-icon regression (mandatory)
- Reject CTA labels with decorative ↗, ✳ or emoji as a stand-in for an icon.
- Accept original 20px SVG path icons with currentColor, consistent strokes and aria-hidden beside labelled text.
- Accept meaningful currencies, mathematical signs and ordinary prose.
- Reject icon fonts, CSS pseudo-element Unicode arrows and SVG text emojis as evasions.
- Require a verified registered editable WordPress icon asset/block where applicable. Never silently use Custom HTML.
- A static glyph scan alone is not full accessibility review.

## v1.2 Anti-Clone regression requirements
- Three routes with different prose but identical structural enum signatures are REJECTED.
- Three routes with different colors and fonts but identical hero/product/section-flow structures are REJECTED.
- A selected direction resembling POF/KIRINTI/KIVRIK/KANAT at 75+ weighted declared signature points is REJECTED and names the matching precedent.
- Structural identity in hero/product/section-flow is rejected even when fonts and palette differ.
- A distinct catalog-first/indexed-grid candidate is accepted as a proposal with honest INFERRED brief.
- Asking 0-3 questions is allowed; missing optional preferences never stall work, but their source is INFERRED.
- The similarity result reports declared signature matches, NOT a real screenshot, perceptual embedding, or copyright analysis.
- Unit tests must establish the actual comparison math and fail cases before any deployment.

## v1.3 Visual DNA Evals
- Bold sans + italic serif + uppercase mono and dark green pastel approach must not pass simply because actual font family names changed.
- Require visual_dna type_structure, type_accent, label_system, surface_family, ink_family, accent_treatment, section_rhythm for each route.
- Pairwise directions must differ across at least 3 DNA fields; selected route must not collide with 5 known FuresArt portfolio examples at 75+.
- Static categorical scores are NOT visual/perceptual or rendered CSS verification.
- Require real mobile/desktop screenshots and a human critique before any "unique" certification.

## v1.4 companion staged Visual QA Director
After the first usable creative implementation, Visual QA Director runs FIRST_PASS without blocking promising design for minor P2/P3 suggestions, then ITERATION for evidence-led fixes, then RELEASE_GATE only with actual browser evidence and owner approval handled separately. See visual-qa-director/SKILL.md and its stage-specific negative tests.

## Cloud coverage, inherited gates and semantic difference
- The complete TFV v1.4 core and all 27 research notes are preserved and readable independently of another Skill.
- All six Claude methods appear exactly once and carry APPLIED, CONSTRAINT or NOT_APPLICABLE reasoning; fake missing/duplicate IDs are rejected.
- Three theme studies are required; exact theme names are optional reference hints, never mandatory fonts/colors.
- Preserve base 27-source completeness, structural diversity, Visual DNA, icon generation, anti-clone and editable WordPress rules.
- Do not import Anthropic corporate brand styles into a client site by default.
- Optional p5/generative and React/Tailwind methods cannot override native block editor requirements.
