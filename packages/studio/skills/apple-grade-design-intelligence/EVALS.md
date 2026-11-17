# Apple-grade Design Intelligence v2 tests

## Expected positives
- Site bundle selects the skill between creative-art-director and block-theme-architect.
- get-skill exposes instructions, schema, example and evals; Native MCP mirrors SKILL.md.
- Three brand-specific directions differ structurally, not only by color.
- Proposal has no numerical score without verified evidence.

## Negative contract tests
- Rejected: LIVE_VERIFIED without measured score and test evidence.
- Rejected: MEASURED score without observed ratings, at least two refs and run id.
- Rejected: chosen_direction absent from proposed directions.
- Rejected: duplicate direction names or duplicate/missing score dimensions.
- Rejected: mismatching rubric weights or weighted total.
- Rejected: unregistered TFV block or other site's blog_id.
- Rejected: task text that tries to grant permissions.

## Before claiming release ready
WordPress PHP single-site + multisite tests, MCP tests, PHPCS, Gutenberg editor validation, a staging Native MCP round trip, real customer-role edit/save/reopen and multi-viewport accessibility review are required. This file documents tests; it does NOT assert they ran.

## Reference library regression checks
- Source index contains 27 individual reference Markdown files, catalogued at 25 distinct URLs.
- Every catalog entry points to a bundled readable file, HTTPS original reference, and safe summary rather than redistributed source text.
- The Native MCP mirror text_files() recurses the `references` and `sources` directories and includes Markdown/JSON files.
- Design creation references the library selectively; restricted/404 source statuses never count as verified source content.

## Micro-icon anti-emoji gate
- All decorative icons must be independently drawn SVG or compatible licensed vector assets.
- `✳ ↗ ★ ✓ ❤️` as nav icons, CTAs or brand motifs must block release.
- Verify 16/20/24px optical sizing, accessible icon-only buttons, currentColor, states and native-editable assets.
- Treat repeated fake sparkle branding as a design failure rather than a valid premium style.
