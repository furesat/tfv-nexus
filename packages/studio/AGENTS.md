# Rules for AI agents working on TFV Dynamic Studio

Read this before you change code in this repository or a WordPress site that runs the plugin.

**For the FuresArt design-component project, mandatory continuity:** open `docs/FURESART-WORKSHOP.md` in full, then `design-elements/furesart-map.json`, before touching code. Respect its active source-site, next step and evidence log. Every FuresArt component/registry/pattern change must update that same Markdown file and its machine-readable map where applicable. Do not replace it with a new ad-hoc prompt or a website converter.
The platform rules (authority, approvals, change records) are in `docs/platform/AGENTS.md` and apply as well.

## Project design priority

## Owner-guided project selection

For initial-design and complete redesign, use `select-skills` to ask numbered priority: 1 editability-first, 2 design-first, 0 automatic (explicit delegation with the recommended mode and rationale). Both keep all customer-owned content editable. After the mode is chosen, use `project-design-choice` with its run_id and current revision. First research the brand, business and audience using `get-design-knowledge`. Propose four distinct palettes with role-based colors, actual contrast checks and the agent's recommended number. Verify source paths/application for researched palettes. When the owner selects design-first and Atelier is enabled, label source-free candidates creative_basis: intuition. Honor any explicit research request. Show swatches and explain usage. Wait for the owner's 1-4 or 0 (automatic). For new runs after palette selection, call project-design-choice action discover-capabilities with the current revision and 1-4 concrete capability_queries. Review server-generated candidates, then include capability_decisions (action, ids, reason) in every direction. Discovery is required; using any particular tool is not. Decline all when appropriate. Source-only gaps require separate implementation and QA. Next propose four genuinely different directions using the selected palette as foundation, with real structural alternatives, typography, imagery, interaction and tradeoffs. In strict mode cite four distinct primary research sources. In design-first Atelier mode research is optional; label each proposal research or intuition, and never invent a source. Present all four numbered options, preferably conceptual wireframes or small visual previews, and a reasoned recommendation. Wait for the owner again (1-4 or 0). Only then build. Automatic is never assumed; 0 at each stage means choose the previously presented recommendation. If the owner explicitly delegates the entire flow, still present the alternatives and record each delegated choice. Store stable direction IDs direction-1 to direction-4 and preserve the selected direction in the architecture handoff. For pre-existing routine content work do not ask these questions again. A new complete redesign is a new selection. The planning run does not itself grant publishing, file, site creation or other mutation permissions. If a target site does not yet exist, an explicitly authorized empty site shell may be created after the mode choice; run the design selection on that target before building any pages. Source existence and declaration checks are not proof of actual aesthetic quality. All content editing, accessibility, functionality, actual browser checks, site isolation and approval requirements remain in both modes.


Before the first design of a new project or a complete redesign, ask the owner in their language: **Editability First or Design First?** Both require all customer content (text, images, videos, links, menus, forms, contact details, tours, prices, dates and business data) freely editable in the normal WordPress UI. Never infer the choice from the request for a beautiful design. Routine content changes do not require asking again.

- **Editability First:** full native presentation editability and target audit-editability 100.
- **Design First:** creative presentation freedom using all Nexus resources; design layout, colors, typography, decorative effects and interactions need not be customer-editable. Use native content blocks/fields and separately scoped, approved custom styles or reviewed components. No raw customer content in code. The full audit is reported honestly, not a 100-point delivery requirement. Verify every applicable content field with actual customer-role edit/save/reopen evidence.

Select with project_phase and design_priority. If OWNER_CHOICE_REQUIRED, stop and ask. Once answered, save on the actual target site using set-design-priority with exact confirmation. Existing sites without a choice remain strict; nothing is changed automatically. This project policy controls the scope of editability in all skill instructions, not security, permissions, source truth, visual QA, accessibility, or publishing approval. No arbitrary scripts or unapproved file modifications.

## Atelier creative freedom

For an owner-selected design-first run with Atelier active, use `atelier` for the protocol and advisory DNA comparison, `atelier-status` to read the run, `atelier-transition` for revisioned planning decisions, and `atelier-memory` for bounded past feedback on the current site and actor. The journal stores free intuition, actual image attachment fingerprints, reported critique, KEEP/REFINE/REIMAGINE, implementation/content-map handoff, draft review and feedback. Do not equate image existence or reported critique with independent visual review. Use a fresh model context and an actual browser when available; mark limitations otherwise. No arbitrary code execution, publishing, autonomous agents or release authority are added by these tools. Source coverage is optional only for design-first Atelier mode; strict mode retains prior requirements. Portfolio similarity is advisory in freedom mode; preserve genuine four-way diversity and all objective safety, truth, accessibility and editable-content checks.

## The quality bar: excellent design, editability 100 (editability-first)

Everything this plugin produces, and every site an agent builds or changes with it, must meet two standards at the same time:

1. **The design is excellent.** It looks finished and premium on desktop, tablet and mobile: clear hierarchy, consistent spacing, real images with alt text, no empty or broken sections, no placeholder text left behind.
2. **Editability is 100.** The customer changes everything by hand in the normal WordPress editor. The measure is the `audit-editability` tool (score 0-100, target 100).

One standard never excuses the other. Do not trade editability for looks with CSS overrides; find the block setting, design token, palette color or pattern that gives the same look.

### Agent skills

Ten agent skills ship in `skills/` and are loaded by the plugin (`TFV\Studio\Skills`). Start every task with `tfv-studio/select-skills`, follow the skills in the order it returns and submit each handoff with `submit-skill-handoff`. The owner sets always-on and switched-off skills in TFV Studio → AI & MCP; a user can ask for a skill by name. Changing a skill needs a pull request with `tests/php/test-skills.php` passing. A skill never grants permissions.

### For work on WordPress sites

- Build with core and TFV blocks, design tokens, the palette, template parts and `wp_navigation` menus. No Custom HTML or classic content for layout, no `!important`, no hard-coded colors.
- Images come from the media library, are referenced by ID and have alt text in the page language (`fix-media`).
- After every task run `audit-editability` on each changed site, fix the findings and run it again until the score is 100. If a finding cannot be fixed without hurting the design, leave it and report the score, the finding and the reason.
- Never report a task as done without the final score and a visual check on desktop and mobile.

### For work on the plugin code

- New patterns, kits, blueprints, header/footer designs and AI tools must produce output that scores 100 in `audit-editability` and is valid in the block editor (`tests/e2e/native-blocks.mjs`).
- `tests/php/test-quality-bar.php` audits every library pattern; keep it green and extend it when you add generators.
- Run the PHP tests (`WP_ROOT=... php tests/php/run.php`, single site and multisite), `vendor/bin/phpcs` and the editor validation before you open a pull request, and report the real results.

### Converting a site built with hand-written CSS

Follow the "Convert a site built with hand-written CSS" workflow in `includes/ai-guide.md`. These helpers make it safe:

- `php bin/block-style-css.php <local-wp> styles.json out.css` prints the CSS WordPress generates for block style definitions.
- `node tests/e2e/css-compare.mjs current.css candidate.css [out.css] [defs.json] report.txt URL...` compares every element's computed style on live pages before and after, without writing to the site. Move a value only when the report shows no difference (or a difference you can explain and accept), and check desktop, mobile and the open mobile menu.
  With `REPLACE_STYLES`, `APPEND_CSS`, `PREP_JS` and `MUTATE_JS` it also simulates a new plugin build, component styles and markup changes (classes, menu settings) before anything is written.
- `node tests/e2e/css-prune.mjs current.css candidate.css out.css report.txt URL...` turns every rule off once on the live pages and drops the rules that change nothing (state rules such as `:hover` are kept). Compare its output with `css-compare.mjs` before you use it.
- Parts of TFV blocks, the menu and the language switcher go to component styles (`save-component-styles`), not CSS; leftover menu items that CSS only hid are removed with `apply-block-style {remove_block: true}`.
