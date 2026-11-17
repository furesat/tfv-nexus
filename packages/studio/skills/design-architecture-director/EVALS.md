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
