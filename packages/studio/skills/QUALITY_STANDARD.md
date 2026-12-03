# TFV Agent Skills: Quality Standard and Release Gates

**Applies to all 10 adapted AI-agent skills.** This document is an internal agent quality and test protocol, **not a runtime permission grant, a new skill, a plugin feature or a customer-facing UI**. `AGENTS.md`, `docs/platform/AGENTS.md` and `includes/ai-guide.md` remain authoritative.

## Project priority (owner choice)

## Owner-guided project selection

For initial-design and complete redesign, use `select-skills` to ask numbered priority: 1 editability-first, 2 design-first, 0 automatic (explicit delegation with the recommended mode and rationale). Both keep all customer-owned content editable. After the mode is chosen, use `project-design-choice` with its run_id and current revision. First research the brand, business and audience using `get-design-knowledge`. Propose four distinct palettes with role-based colors, verified source paths and application, actual contrast checks and the agent's recommended number. Show swatches and explain usage. Wait for the owner's 1-4 or 0 (automatic). Next propose four genuinely different source-grounded directions using the selected palette as foundation; use four distinct primary research sources, real structural alternatives, typography, imagery, interaction and tradeoffs. Present all four numbered options, preferably conceptual wireframes or small visual previews, and a reasoned recommendation. Wait for the owner again (1-4 or 0). Only then build. Automatic is never assumed; 0 at each stage means choose the previously presented recommendation. If the owner explicitly delegates the entire flow, still present the alternatives and record each delegated choice. Store stable direction IDs direction-1 to direction-4 and preserve the selected direction in the architecture handoff. For pre-existing routine content work do not ask these questions again. A new complete redesign is a new selection. The planning run does not itself grant publishing, file, site creation or other mutation permissions. If a target site does not yet exist, an explicitly authorized empty site shell may be created after the mode choice; run the design selection on that target before building any pages. Source existence and declaration checks are not proof of actual aesthetic quality. All content editing, accessibility, functionality, actual browser checks, site isolation and approval requirements remain in both modes.


Before the first design of a new project or a complete redesign, ask the owner in their language: **Editability First or Design First?** Both require all customer content (text, images, videos, links, menus, forms, contact details, tours, prices, dates and business data) freely editable in the normal WordPress UI. Never infer the choice from the request for a beautiful design. Routine content changes do not require asking again.

- **Editability First:** full native presentation editability and target audit-editability 100.
- **Design First:** creative presentation freedom using all Nexus resources; design layout, colors, typography, decorative effects and interactions need not be customer-editable. Use native content blocks/fields and separately scoped, approved custom styles or reviewed components. No raw customer content in code. The full audit is reported honestly, not a 100-point delivery requirement. Verify every applicable content field with actual customer-role edit/save/reopen evidence.

Select with project_phase and design_priority. If OWNER_CHOICE_REQUIRED, stop and ask. Once answered, save on the actual target site using set-design-priority with exact confirmation. Existing sites without a choice remain strict; nothing is changed automatically. This project policy controls the scope of editability in all skill instructions, not security, permissions, source truth, visual QA, accessibility, or publishing approval. No arbitrary scripts or unapproved file modifications.

## Two independent outputs, never conflated

1. **An excellent customer-specific design**, with coherent business outcomes and accessible, intentional visual decisions.
2. **A genuinely customer-editable native WordPress deliverable**, proven with the actual user's permitted UI, save/reopen and frontend checks.

The first does not prove the second. A static `audit-editability` value of 100 does **not** prove real customer-role editing. A source-registered block does **not** prove it exists in a deployment, or that its editor controls work. A design description or AI-run simulated fixture is not a screenshot or a functioning website.

## Evidence hierarchy and claim wording

| Tier | Evidence | Safe claim | What it does NOT prove |
| --- | --- | --- | --- |
| E0: Concept | Design brief, hypothetical structure, unverified routes and media | `PROPOSAL_ONLY`, conceptual | Block registration, user access, visual quality |
| E1: Source | Exact GitHub commit, block.json, source file, schema, generated preview design | "Found in source at commit X" | Live plugin/source equality, live edit controls |
| E2: Live read-only | Actual WordPress runtime block metadata, active version, site/blog ID, capability metadata | "Registered on the inspected site at timestamp" | Customer edit/save/reopen, visible controls, frontend working |
| E3: Staging execution | Isolated site, version/build provenance, client role, editor changes/reopen, browser screenshots/mobile/a11y/tests, backup and rollback | `STAGING_VERIFIED` **only for explicitly passed gates** | Production release or universal compatibility |
| E4: Approved production verification | Explicit owner scope and authorization, actual published site/resource, backup, change record and after-check | "Deployed and verified on specified target" | Untested locales, roles, plugins or future revisions |

**As of 2026-11-11:** the 7 adapted skills are source-only reference specifications. The Alpine guesthouse dry run is a *synthetic nine-role contract exercise* (14 positives, 10 negative faults), and the 34-block live inventory is E2 read-only evidence. Neither is E3.

## Selection rule: live registry beats stale repo metadata for live availability

Verify three independent identities for each target:
- `source_git_sha`, `artifact_build_sha` (or `UNKNOWN`) and installed plugin version, noting the latter is **not** proof of matching bytes;
- exact `blog_id`, site URL/locale and authenticated capabilities, never assuming site 1 governs other language sites;
- actual `wp_list_block_types` registration/attribute schema for that installation, followed by a **real editor UI check** before claiming a customer can change each setting.

The 2026-11-11 observed discrepancy, **34 live registered TFV blocks vs 11 GitHub-main block.json files at TFV 0.8.1**, is a high-priority provenance issue, not a reason to delete, downgrade or assume invisible blocks. Continue planning from the inspected runtime when the work targets it; retain source evidence with explicit version/build uncertainty. New agent output must state `source_only`, `runtime_registered`, `staging_editor_verified` or `unverified`.

## Cross-agent proof integrity (second audit, 2026-11-11)

Five design/planning handoffs now contain a required `verification` object. For `PROPOSAL_ONLY`, `site_id`, `customer_role`, `test_run_id`, and `editor_roundtrip_evidence` are null and evidence arrays empty. To claim `STAGING_VALIDATED` (or a schema-supported `LIVE_VALIDATED`), the schema requires a non-null site/blog ID, nonempty client role and actual test-run ID, editor save/reopen reference, at least one visual artifact, and at least two evidence references. A separate semantic test must check the **verification site and role match the target**. JSON strings alone never authenticate actual work.

The Customer Editability Auditor contract separately requires a concrete target site/page/revision, customer role/capabilities and documented per-action evidence for a staging verdict. The Full-Capability Operator contract rejects `DONE` tasks without scoped approval, an appropriate staging/production environment and `VERIFIED_COMPLETED` evidence. Conversely a `VERIFIED_COMPLETED` result with no completed action is contradictory. **Machine validation is an internal consistency check, not proof that externally referenced media, owner consent or browser sessions exist.**

Testing the *tests* matters: the first contract runner mistakenly used the wrong valid approval enum for the theme skill, meaning it could falsely pass an unapproved-grant probe. The regression tool now uses the valid `GRANTED` theme enum and `SCOPED_GRANTED` for the other relevant skills, making the proof check meaningful. Do not count a test as protection if its injected example is invalid for an unrelated reason.

## Premium design review rubric (human-reviewed, not an automatic score)

Use each dimension below at **0, 1, 2, 3, 4**; record a concrete design artifact/screenshot and reviewer notes, not only a number. A score without evidence is `NOT_RUN`. This is separate from TFV's 0-100 `audit-editability`.

| Dimension | Weight | What a 4 means |
| --- | ---: | --- |
| Brand specificity | 15 | One unmistakable, client-specific thesis; real subject-world references, not generic luxury/SaaS styling |
| Typography and hierarchy | 15 | Grounded type pairing, controlled scale/line lengths, readable CTA and translated copy at real widths |
| Composition and rhythm | 15 | Intentional section variety, whitespace, crop and sequence; no decorative duplication or disconnected components |
| Media authenticity and art direction | 10 | Real/appropriately represented images, verified license/provenance, focal design and localized ALT |
| User journey and persuasion | 10 | Clear primary conversion action, logical information architecture, credible claims and working links |
| Responsive finish | 10 | Tested desktop/tablet/mobile with no clipping, CTA loss or layout shifts |
| Accessibility and motion | 15 | Measured contrast, keyboard/focus semantics, accessible control names, reduced motion and safe no-JS behavior |
| Content fidelity and localization | 10 | Correct language, no hallucinated reviews/rates/amenities, clear ownership of all translated content |

**Weighted design result:** `sum(weight * rating / 4)`, maximum 100. Use **`NOT_RATED`** if any dimension lacks necessary evidence; do not report a numeric total. A real staging page should aim for **at least 90/100 with no dimension below 3**, but this is a proposed review threshold, **not a measured current result**. A human reviewer (or an explicitly verified visual review process) must judge the subjective dimensions. Never auto-pass a screenshot-free proposal.

## No-emoji iconography standard (all nine skills)
Design deliverables must not use Unicode emojis, smileys or decorative text pictographs (arrows, stars, hearts, ticks, flag emoji) as visual UI icons. Use original or verified-licensed local SVG icons, existing confirmed native icon components or accessible vector assets. No emoji font dependencies or decorative Unicode fallback. Require consistent dimensions and stroke, keyboard/focus behavior, sufficient non-text contrast and correct `aria-hidden` or icon-button accessible labels. Check actual HTML/CSS/JS and rendered pages before release; a violation is a `BLOCKER_TO_LAUNCH`, regardless of aesthetic score. Ordinary punctuation, copyright, currencies and real mathematical notation remain text.

### Hard failures, regardless of total score

- Emoji, smileys or decorative Unicode arrows/symbols posing as UI icons or branding. Replace with original small SVG icons and correct accessible names; check actual block editability.


- An element is visually attractive but the customer cannot edit its core copy, media, CTA, navigation or promised settings in their role.
- Broken keyboard navigation/focus, inaccessible interactive controls, reduced-motion override missing when needed, illegible critical text or missing meaningful fallback.
- A generated scene presented as factual proof of a property, customer, vehicle, booking, award or price; unlicensed media or invented review/testimonial.
- A nonexistent `tfv/*` block, fabricated Media Library ID, missing route/site ID passed as verified, hidden credentials, arbitrary HTML/React injected as page layout.
- Publishing/deleting/merging/deploying without separately scoped owner permission, or bypassing TFV native capability/preview/rollback controls.
- Unverified site staging tests claimed as `PASS`, or a static audit score claimed as real customer access.

For **proposals**, label these as `BLOCKER_TO_LAUNCH` or `NOT_RUN` rather than automatically treating every intentionally missing input as a failed live product.

## Design-to-native handoff checklist

For every page, section and interaction, agents must provide:
- **Purpose and source:** which client/user need does it serve, evidence for content, target locale/URL and page reference.
- **Block choice:** actual verified WordPress core/TFV registered name, or a clearly proposed new block, with source runtime and timestamp.
- **Edit owner:** property → WP object / serialized attribute or InnerBlocks / Media ID → visible Gutenberg inspector, canvas or Site Editor control → exact customer role.
- **Visual intent:** heading hierarchy, token source and Global Styles priority, responsive rule, image crop/focal point and motion policy.
- **Behavior:** initial SSR state, keyboard/focus/touch, reduced-motion/no-JS behavior and server-side validation for a form.
- **Tests:** `PASS`, `FAIL` or `NOT_RUN` per necessary gate, plus exact evidence URL/commit/site/revision and rollback plan.

**Cross-agent handoff is blocked** if any component lacks an edit-owner mapping. If a new block is required, hand off an explicit `NEW_BLOCK_PROPOSAL`; never silently fill gaps with arbitrary HTML or a fictitious block name.

## Ten-role review sequence

1. **Creative Art Director:** produce two materially different routes (not two palettes), choose with business rationale, map the chosen direction to source-valid token proposals and authorized media.
2. **Design Architecture Director:** Evaluate all 27 registered research cards for applicability, select three structurally distinct visual directions with different typography and color logic, document the full source ledger and recommend one original architecture before token design.
3. **Apple-grade Design Intelligence:** Independently choose among three brand-specific art directions, specify craft and accessible responsive criteria, and hand off an evidence-aware design contract to the theme architect.
4. **Block Theme Architect:** map identity to `theme.json` and TFV tokens. Validate real font keys, values, contrast, theme-layer precedence and template-part permissions.
5. **Premium Gutenberg Pattern Designer:** turn the design into an editable block tree, no anonymous opaque markup, list the exact owner/UI for each heading, CTA, media item and responsive decision.
6. **Native Interactive Block Architect:** use the **target's runtime registry**, including live `tfv/slider`/`tfv/tabs`/`tfv/accordion` where registered. Define keyboard, touch, state, no-JS, pause/motion and fallback; editor tests stay `NOT_RUN` until done.
7. **Premium Experience Architect:** connect routes, section components, translations, lead/inquiry outcomes and navigation as one user journey; test references and handoff IDs for inconsistencies.
8. **Visual QA Director:** First-pass creative triage, then browser evidence and targeted repair, then release-gate checks; never confuse a single-prompt concept with tested production.\n9. **Customer Editability Auditor:** independently test role, save/reopen, frontend and mobile in staging. Report actual static audit score separately and surface every blocker.
10. **Full-Capability Operator:** coordinate the approved tasks, exact blog IDs, permissions, change preview, backups/rollback and honest completion state; never self-grant authority.

## Regression checks and failure policy

- **Contract checks** (automatable, no site write): JSON Schema validation, enum/type/conditional gates, missing refs/IDs, route uniqueness, TFV block registration snapshot matching, color contrast calculation, no fabricated test or approval states.
- **Live read-only checks** (optional, permission-dependent): site-specific block registry, actual installed version, role/capability exposure, site language and media ID resolution. Never rewrite content merely to inspect.
- **Staging checks** (not authorized by this document): role edit/save/reopen, exact front-end, mobile screenshots, keyboard/a11y, form success/error, reduced motion, screenshot comparative review, portability.
- **Production checks**: separate owner instruction, approved change batch and TFV preview/confirmation, backup/revision/rollback and audit.

Regression priority **P0:** unapproved write, credential disclosure, data loss, invented real booking, malicious script. **P1:** fake editability, missing blocks, broken link, inaccessible interaction, wrong language-site overwrite. **P2:** inconsistent design, repetitive cards, color/motion polish, minor mobile density.

A P0/P1 is a **release blocker**. Do not fix a failure by weakening an assertion or renaming a gate. Produce a corrected design/code proposal and re-test. Maintain the **single PR #35**, docs-only `[skip ci]`, and no plugin runtime or WordPress write without separate approval.
