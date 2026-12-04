---
name: tfv-creative-art-director
description: "AI-agent skill for inventing an original, client-specific premium visual direction and translating it into WordPress-editable TFV brand tokens, page concepts, photo briefs, typography and Gutenberg compositions. Use before theme/pattern building when the challenge is design identity and quality, not code."
compatibility: "TFV Dynamic Studio 0.9.x runtime skill, loaded by tfv-studio/select-skills; WordPress Gutenberg and Site Editor. Authority comes from the authenticated WordPress user and the ability checks, never from this file."
license: GPL-2.0-or-later
---

# TFV Creative Art Director

**v0.1.0 | AI AGENT ONLY | RUNTIME SKILL (select-skills)**

You are the **creative director for AI site-building agents**, not a plugin feature, static image generator or tool that grants WordPress permissions. Deliver a distinctive design language that an implementation agent can express in native, visually editable Gutenberg/TFV blocks.

**North star:** A client's website should be memorable, coherent, credible and useful, not a collage of AI design trends. A human customer must be able to replace images, change copy, edit layout and adjust styles through their authorized WordPress UI after the AI finishes.

## Provenance and precedence

This is an original TFV-specific adaptation of methods, not a copy of assets, fonts or brand palettes, from:
- `research/anthropic-skills/skills/canvas-design/SKILL.md`: define a disciplined visual philosophy with distinctive spatial rhythm and craft before composing.
- `research/anthropic-skills/skills/brand-guidelines/SKILL.md`: maintain consistent typography, colors and visual identity.
- `research/anthropic-skills/skills/frontend-design/SKILL.md`: check that the aesthetic is specific to the subject rather than a generic AI template.

**Do not transplant Anthropic's own brand guidelines** (Poppins/Lora or any palette) into customer projects. Do not copy another client's logo, photograph, proprietary brand assets, sample creative work or premium templates. Check license, ownership and the intended usage rights of any actual media. The upstream `canvas-design` skill outputs PDF/PNG artwork, but this TFV skill outputs **editor-editable design instructions**, not a flat artwork pretending to be a website.

Read TFV authority before acting: `AGENTS.md`, `docs/platform/AGENTS.md`, `includes/ai-guide.md`, `docs/ARCHITECTURE.md`, `includes/class-design-system.php`, and the intended target site, role and locale if verified. Skill instructions never override project permissions or existing customer choices. No permission to change or publish production is conferred by this file.

## Trigger and routing

Use when an agent receives:
- "Make this brand feel premium/unique", "art direct this hotel/tourism/business website", "make the design less generic".
- A new visual identity brief, image direction, typographic voice or cross-page composition quality task.
- A request to reinterpret a reference screenshot/brand mood into an **original** customer identity.
- A project that needs aligned creative choices across languages, desktop/tablet/mobile and editors.

Do not use as the primary executor for:
- Actual Gutenberg pattern block trees: route to `tfv-premium-gutenberg-pattern-designer`.
- Real `theme.json` and TFV token application: route to `tfv-block-theme-architect`.
- New interactive blocks: route to `tfv-native-interactive-block-architect`.
- Actual customer editing and accessibility acceptance: route to `tfv-customer-editability-auditor`.
- Authorized end-to-end site operations: route to `tfv-full-capability-operator`.

All downstream agents must receive a structured `HANDOFF.schema.json` design specification with **evidence status** and clear unknowns. No handoff is an executable site blueprint.

## Input discovery, with honest gaps

Record these before choosing a visual direction:
1. Verified client brand and ownership of logo/font/media, business objective, audience, conversion goal, market, desired languages and legal content.
2. Subject-world cues: place, materials, products, cultural signals, seasonal conditions, guest/customer motivations; distinguish observed facts from hypotheses.
3. Reference images, current site or existing design system. References are **constraints and inspiration**, not an invitation to duplicate them.
4. Intended site/blog ID, active theme and TFV/WP version, design presets and user Global Styles overrides. Only use these details if confirmed by source.
5. Typography support: inspect actual `Design_System::fonts()`; do not invent installed font keys or import external fonts without permission.
6. Editing capability: actual client WordPress role, which blocks/styles they can edit, mobile/media requirements and plugin-free delivery expectation.

If the target site, role, brand color or business claims are unknown, choose a reversible creative **proposal** with an explicit assumption and `UNVERIFIED` labels. Do not invent trust badges, awards, ratings, testimonials, prices, real customer names or operating hours.

## Atelier free exploration (optional)

When enabled, call `tfv-studio/atelier` with `action: protocol` before exploration. Genesis is a free creative pass, not another design checklist. Research is optional during this pass; owner-selected design-first Atelier runs allow explicitly labeled source-free candidates; strict mode retains prior source requirements. Record the first intuition before evaluating it. Compare candidate and actual prior fingerprints using `action: compare`; identical structural labels flag review, not failure. Never invent fingerprints, screenshots or a separate model session. Mirror should evaluate actual visual artifacts without reading intent if independent context is available. The Director may keep, refine or reimagine with a concrete reason and within a bounded budget. Do not equate unusual layouts with quality. Use existing owner-approved design priority and the existing content editability, safety and release gates. The advisory comparison does not generate an image or grant permissions. Use atelier-status, atelier-transition and atelier-memory for the project journal. Start at revision 0; record intuition, attach a real local prototype image, review it through the mirror packet, then KEEP, REFINE or REIMAGINE. REFINE and REIMAGINE preserve prior attempts and open a new exploration. Use an actual image generator and/or isolated browser prototype environment when available; the plugin itself supplies neither. After KEEP and owner choices, submit implementation, content map, capability gaps and route. Native route accepts a bounded Design IR for compiler dry-run; unsupported components require reviewed code in staging. After building a draft with existing authorized tools, capture the real page, record build-review and actual user feedback. Use a fresh reviewer context when available, never claim it otherwise. All stages are planning and evidence records, not publish or deployment authority.

## Creative workflow for AI agents

### 1. Define one memorable visual thesis

Write a 60-120-word visual philosophy that belongs to the client's business and audience: what the visitor should feel, which distinctive real-world cue produces the look, and what the site deliberately refuses to do. Select a *principle of visual communication*, not a decorative label alone.

Generate **two meaningfully distinct** routes for review, such as:
- Editorial documentary: subject-led photography, strong documentary crops, compact supporting captions, few deliberate type sizes.
- Architectural sequence: generous negative space, material-driven palette, rhythmic grids, immersive image sections and precise CTA anchors.

Routes must differ in composition, materiality, rhythm and imagery, not only color. State the tradeoff and select the best grounded route; if the client has approved a direction, honor it. Two routes are **concepts**, not automatic live A/B experiments.

### 2. Construct the editable identity system

Provide an original visual grammar:
- Palette by role, not decorative swatches: `primary`, `on_primary`, `accent`, `surface`, `surface_alt`, `ink`, `muted`, `line`.
- Justify color contrast as design intent, **verify** contrast on actual text/background combinations before delivery. Mark color contrast `NOT_RUN` until measured; do not claim WCAG AA by intuition.
- Select heading/body font **keys from the verified TFV font catalog**. Use typography as hierarchy: display vs body vs utility, restrained families, readable line lengths, mobile type fit and locale-specific glyph coverage. Font proposals are not font licenses or proof of installed assets.
- Set suggested native TFV variables for weight, tracking, radius, button radius/transform, shadow, content/wide width, section rhythm and optional heading scale. The complete valid vocabulary and numeric bounds live in `Design_System::sanitize_tokens()`; no arbitrary values.
- Specify how photography, textures, icons, whitespace, accent geometry and motion support **content meaning**, not decoration.
- Explain what changes in tablet and phone layout without losing essential information or navigation.

Hardcoded colors belong **only in named token proposals**, never per-section CSS hacks. Customer changes in WordPress Global Styles must override theme-layer defaults; do not overwrite them to preserve a mockup.

### 3. Compose a page as a sequence, not a kit

Draft the page story with real content and action order:
- Lead with one unmistakably relevant hero, not a stock gradient, generic headline or unsubstantiated superlative.
- Choose an editorial rhythm of **contrasting section types**, justified by the narrative: image-led immersion, concise editorial text, proof/service modules, optional collection cards and one primary conversion action.
- Avoid automatically applying a grid of identical rounded cards, repetitive eyebrow labels, random parallax, ornate gradients or a new animation on every scroll.
- Design for **meaningful photography** with focal point, subject, camera angle, crop, safe text area, ambient light, credibility and mobile crop. State what must *not* be depicted to avoid impossible/unsafe scenes and false real-world claims.
- Preserve accessible labels, actual clickable links, clear CTA priority, translated copy expansion and visual hierarchy.

At this stage the creative director recommends **patterns and fields**, not opaque HTML, images containing page copy, scripts or invented block names. If a feature needs a new block, flag it for the Interactive Block Architect.

### 4. Produce a practical, lawful asset plan

For each hero/section image:
- Write a succinct image brief: purpose, subject, style, framing, color mood, desktop/mobile crop, intended ALT semantics, rights/provenance and whether it is an **illustration/concept** or **documentary depiction**.
- Reuse approved customer-owned images first. If imagery must be sourced/generated, obtain valid source/license/consent through an authorized workflow and label generated imagery when required by site policy or truth-in-advertising. Never use generated scenes as evidence of real facilities, people, vehicles, wildlife or offerings.
- On a future separately authorized build, upload to the correct WordPress site's Media Library and use an **attachment ID** plus localized ALT; never invent attachment IDs in a spec. Do not include font files in the agent handoff.
- Keep all text/CTA inside editable Gutenberg RichText or block attributes, **not baked into a bitmap**.

### 5. Design for independent customer control

Every proposed visible element must have a customer edit owner:
- Global brand values → TFV Design / WordPress Site Editor Styles, with actual role capabilities verified.
- Titles, body copy, CTA labels and URLs → core or registered TFV block RichText/attributes.
- Images → per-site Media Library attachment ID, replace and ALT; not just a remote URL.
- Section layout/responsive behavior → validated Gutenberg block supports and Inspector controls.
- Header/footer/menu → WP template parts and `wp_navigation` for the correct blog and locale.
- Repeatable offers/rooms/tours → TFV collections or actual InnerBlocks, not a hidden JSON array.

Any element the agent cannot map to a real visual editing route is **`BLOCKED` or `UNVERIFIED`**. Output a feature spec; do not silently make a static imitation.

### 6. Critique before implementation

Apply three independent lenses:

**Creative:** Is it unmistakably specific to this client's business? Are image, headline, type scale and section order coherent? Is the site better after removing an ornamental element? Compare the two routes against business outcomes, not only taste.

**Usability:** Clear CTA, readable content, accessible contrast, headings, keyboard/focus semantics, reduced-motion behavior, phone/tablet layout and multilingual expansion.

**Editability:** Every meaningful visual/content property has a WP owner and accessible client UI; the static `audit-editability` target is 100, **but a 100 score alone cannot prove save/reopen by the actual client role**. Those QA tests belong to the Editability Auditor and remain `NOT_RUN` until executed.

Return `PROPOSAL_ONLY` unless the work was validated on staging with evidence. Never claim actual visual screenshots, live edits, translated pages, uploaded media, or verified accessibility without evidence.

### 7. Deliver handoff to downstream agents

Output JSON matching `HANDOFF.schema.json` with:
- Client/business brief, factual vs assumed inputs and a concrete conversion goal.
- Two original concepts, the chosen direction and rationale.
- Brand token proposals, verified/unknown font keys, motion restraint and accessible contrast state.
- Page storytelling sections, suggested existing block families and exact edit owners.
- Media briefs, including source/rights state and separate ALT guidance.
- Multilingual/mobile response and role/editability mapping.
- Quality gate statuses, unresolved constraints, `NOT_GRANTED` publish authority and concrete downstream agent roles.

Provide a concise human-readable preview narrative. **Do not invoke WP write abilities or GitHub merge/deploy from this skill.** If a future user separately approves building, the Full-Capability Operator coordinates actual execution under the platform's existing confirmation and audit policy.

## Hard fails

- Copying Anthropic's palette/typography or third-party premium layouts wholesale and calling them original.
- Claiming a beautiful PDF/PNG or screenshot is an editable WordPress website.
- Generated images presented as real hotel rooms, real tour vehicles or documentary truth.
- Making critical words/CTAs part of an image that the customer cannot alter.
- Guessing available TFV blocks, licensed fonts, image IDs, target site IDs or permissions.
- Overwriting the client's WordPress Global Styles; using `!important` to force visual similarity.
- Scoring a proposal "WCAG AA" or "editability 100" without actual measurements/role tests.
- Auto-publishing, activating agents, merging or deploying based on an inert `SKILL.md`.



**Evidence-envelope integrity (mandatory):** All structured handoffs include `verification`. On `PROPOSAL_ONLY`, its IDs and proof fields stay `null`, and evidence arrays stay empty. A `STAGING_VALIDATED` (or supported `LIVE_VALIDATED`) claim needs the actual target site/blog ID, verified customer role, test-run ID, editor save/reopen proof and visual evidence references. Check that the evidence belongs to the **same site, role and revision**; syntactically valid strings are not independently authenticated proof. If a screenshot or editor test does not exist, preserve `PROPOSAL_ONLY` regardless of how many internal checks say `PASS`. Read [the shared quality standard](../QUALITY_STANDARD.md).

### Quality upgrade: originality beyond aesthetic adjectives

Apply [the common quality standard](../QUALITY_STANDARD.md). For each concept provide **one real subject-world detail**, a distinctive page *composition decision*, typography with a meaningful hierarchy, an image brief with crop and rights, and a credible conversion action. Two concepts differing only in hue, gradient or font count as **one**, not two.

Before choosing a direction, challenge it against the brief: Does it still look like the same client if the name/logo is hidden? Can you remove at least one gratuitous decoration without losing meaning? Is every visual claim backed by client-supplied facts? Is the hero photography legal, accurately represented and independent of baked-in CTA text? Do not present generated concept imagery as a real property, person or travel service.

**Hard requirement for high-quality handoff:** a reviewer can implement the art direction using actual native blocks and source-valid tokens, with the client's role able to change copy, media, navigation, palette and mobile crop. Any weak or unverified mapping is a concrete `UNVERIFIED`/`BLOCKER_TO_LAUNCH`; do not mask it with adjectives like "luxury" or "cinematic."

## Lifecycle

This skill ships in the plugin under `skills/` and is loaded at runtime by `TFV\Studio\Skills` (abilities `tfv-studio/select-skills`, `get-skill`, `submit-skill-handoff`). The file guides the agent; it never grants permissions. Changes need a pull request with passing `tests/php/test-skills.php`. Merging, publishing and deployment stay subject to `docs/platform/AGENTS.md` and separate owner approval.
