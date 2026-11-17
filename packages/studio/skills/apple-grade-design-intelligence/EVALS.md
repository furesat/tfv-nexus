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
