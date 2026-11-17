# Apple-grade Design Intelligence v2 integration

Target: TFV Nexus plugin, `packages/studio/`. This is an independently authored skill inspired by publicly documented Apple HIG and W3C accessibility guidance, not an Apple product or endorsement.

## Wiring
The native `Skills::registry()` reads `skills/apple-grade-design-intelligence/`. The existing site bundle selects it between creative art direction and block theme work (stage 1.5). WordPress's Native MCP Skills Bridge discovers its SKILL.md, while `tfv-studio/get-skill` returns full instructions, handoff schema, example and evaluations. No additional plugin, token scope or privileged abilities.

## Behaviors
1. Three truly distinct brand-specific creative routes with recorded tradeoffs.
2. A tokenized, accessible, responsive and native-block-editable plan.
3. Eight-category 100-point scorecard; score forbidden without measured evidence.
4. Rejects invalid direction, duplicate/incorrect rubric fields and incorrect weighted results.
5. A separate WP editability score of 100 and actual customer-role save/reopen remain essential release gates.
6. No live production publishing, plugin installation, merge or network cutover from skill instructions alone.

## Scope
This adds a **design decision/quality handoff skill**, not an automated screenshot capture service, new design block engine or official Apple component implementation. Runtime testing requires a real site/browser and client-role permissions.

## Verification and rollback
Required before release: WordPress single-site and multisite PHP test suite, MCP platform tests, PHPCS, editor validation, WordPress staging select/get/submit-skill smoke test, keyboard/contrast/responsive and customer edit roundtrip. Not yet executed by this PR.
Rollback: revert this PR before deployment; the other seven skills, native blocks and WordPress sites are otherwise unchanged.


## New TFV Design Architecture Director (27-source research)
A ninth agent skill runs after Creative Art Director and before Apple-grade Design Intelligence. It requires every one of the 27 stored research cards to receive an explicit APPLIED, CONSTRAINT, NOT_APPLICABLE or SOURCE_LIMITED decision, and produces three visibly different spatial/type/color directions. The read-only get-skill part=sources exposes its standalone atlas; an original 27-source coverage validator and seven-axis difference gate reject generic reskins. This makes architecture a prerequisite to the Apple-grade QA review, not an alternative to it. Sources remain original summaries linked to their external owners. This is a PR-only source change, not deployed.

## Visual QA Director, Design Intelligence v1.4
The tenth skill at stage 5.5 reviews completed first-pass implementation without overconstraining art direction. FIRST_PASS accepts a one-prompt MİL24 concept with targeted P2 notes and untested checks NOT_RUN. ITERATION prioritizes source/screenshot/browser-observed fixes. RELEASE_GATE requires eight evidenced checks, screenshots <=375 CSS px and >=1024 CSS px, browser run ID, no open P0/P1 and (for WordPress) customer-role editor roundtrip before a READY_FOR_OWNER_APPROVAL handoff. BLOCKED reports are valid without fake evidence. This never grants publishing permission and tests are not equivalent to actual browser runs.
