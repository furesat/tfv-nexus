---
name: tfv-customer-editability-auditor
description: Agent skill for reviewing whether TFV-built WordPress pages and themes are genuinely editable by a customer's actual WordPress role. Triggers on editability audits, release readiness, Gutenberg visual controls, safe customer handoff, imported HTML redesigns, Multisite customer edit tests and AI-generated pages.
compatibility: "TFV Dynamic Studio 0.9.x runtime skill, loaded by tfv-studio/select-skills; WordPress Gutenberg and Site Editor. Authority comes from the authenticated WordPress user and the ability checks, never from this file."
license: GPL-2.0-or-later
---

# TFV Customer Editability Auditor

**AI-AGENT INSTRUCTIONS v0.1.0 | RUNTIME SKILL (select-skills).**

This skill is consumed by an AI auditor/coding agent, **not by the website customer**. The goal is to prove that the **customer can edit the site manually through their own authorized WordPress UI**, without the creating AI and without editing code. The agent must separate (a) static risk detection, (b) real editor proof, (c) visual/site quality, and (d) portability without TFV.

Reference inspiration, adapted rather than imported as active instructions:
- WordPress `wp-abilities-verify`, particularly adversarial claims-vs-actual-behavior and permission roundtrip.
- Claude `webapp-testing`, particularly rendered-DOM reconnaissance and browser-based interaction tests.
- Local TFV authority: `AGENTS.md`, `docs/platform/AGENTS.md`, `includes/ai-guide.md`, and `docs/audits/TFV-SKILLS-MUSTERI-DUZENLENEBILIRLIK-RAPORU-2026-11-11.md`.

## 0. Safety and scope boundary

Default mode is **STATIC_REVIEW**, using repository source or explicitly supplied read-only site context. This instruction file grants no browser session, plugin ability, credentials, customer access or permission to change any WordPress content.

- Never edit, publish, restore, or delete a production page, template, theme, menu, media item or global style to "test" a customer's editing rights.
- Read-only source/API inspections are acceptable only with existing permissions. Check `readonly` tool claims against callbacks/side effects; do not assume an ability is read-only because its name says `audit`.
- **Interactive save/reopen tests require a disposable staging environment, specific authorization, a permitted test role/account, stable site ID, backup and reset.** Read-only access is never equivalent to write-test permission. If staging cannot be arranged, mark these tests `NOT_RUN` and return precise instructions for later testing.
- For a real customer role, test with **that role's permitted capabilities**. Do not grant them Administrator/Super Admin. WordPress Editor role must not be assumed to control Global Styles, themes or network settings.
- Across Multisite, inspect each target `blog_id` independently, including language and per-site media/menu/theme state. Never use production site 1 as an implicit proxy for sites 2+.
- Only humans explicitly authorize publishing, network writes, PR merges and production deployment, in a separate instruction; keep logs free of secrets, customer personal information and authenticated screenshots.
- The original WordPress/Claude skill scripts are **not** approved executables. No automatic installation or running of upstream Python/Node scripts.

## 1. Evidence tiers and verdicts

Use the tiers **in order**; don't promote evidence to a stronger tier:

| Tier | Allowed evidence | Meaning |
| --- | --- | --- |
| S0 / Static | Source inspection of blocks/styles, schemas, role-capability mappings, exported block markup and existing audit output | Identifies likely failures, cannot prove customer usability |
| S1 / Read-only WP | Verified per-site context, post IDs, theme and block inventory, Media Library IDs, active registered blocks, read-only `audit-editability` result | Detects live-site issues but does not confirm editor save/reload |
| S2 / Staging customer role | Authorized disposable WP clone, representative user edits all mapped fields, saves/reloads, screenshotted before/after, no lost content | Establishes actual interactive editability in that staging state |
| S3 / Live read-only verification | Inspects approved published result, correct site/locale/version and read-only audit/visual state | May verify delivery; still cannot claim an untested production role can save |

**Verdicts:**
- `PROPOSAL_ONLY`: only specifications or static/read-only checks; no actual editing proof.
- `STAGING_VERIFIED`: staging customer UI tests performed, backed by clear evidence, and all critical gates passed.
- `BLOCKED`: any critical issue (inaccessible field, unregistered block, invalid serialized block, unsafe permissions or wrong blog).
- `LIVE_READ_ONLY_REVIEWED`: production inspected without edit/save; **not** equivalent to staging editor proof.

WordPress `audit-editability` score 100 is **a necessary target where available, not sufficient proof**. The scanner examines limited posts and heuristics, caps returned findings, and does not type into each field or verify actual role capabilities. Record `pages_checked`, `limit`, `counts`, `findings`, and whether the requested scope was exhaustive. Do not report a numeric score without an actual tool result.

## 2. Core inspection algorithm (agent workflow)

1. **Identify task and scope:** source-only review vs existing site vs staging; project branch/version; exact list of post/page/template IDs and blog IDs; relevant locales and expected user role. If unknown, record it, don't invent IDs.
2. **Reconfirm authority:** read `AGENTS.md`, `docs/platform/AGENTS.md`, `includes/ai-guide.md`. Check that available abilities marked read-only have no write side effects before invoking them; do not use mutating tools to work around lack of a read interface.
3. **Build a customer-facing edit inventory:** enumerate each visible title/paragraph/CTA URL, image/video, card/collection item, color/font/spacing, responsive breakpoint/animation toggle, menu/header/footer, legal text and language link. For every item, identify the WP object, exact block attribute/InnerBlocks/Media ID/token/collection storage and the customer's actual UI path.
4. **Audit disallowed formats:** flag `core/html`, classic/freeform body, opaque React/Tailwind/iframe/app bundles, content baked into an image or SVG, unsupported/inactive plugin blocks, hidden fixed HTML nav, shortcode-rendered content only AI can change, CSS override traps (`!important`, hardcoded styles, non-token overrides), asset URLs without Media Library IDs, informative images with incorrect/missing alt, missing role-accessible Inspector controls.
5. **Review TFV-specific block behavior:** confirm the intended blocks are registered, schema validates, saved attributes persist, editor preview has visible controls, front-end uses the edited data, and content is not stored only in a private plugin option. Dynamic rendering can avoid Gutenberg validation errors but does **not** automatically provide native visual editing or plugin independence.
6. **Review theme/style precedence:** TFV presets inject theme-layer defaults; WP user Global Styles overrides are higher priority. Verify design UI can change color/font/layout without hidden CSS undoing the change. Check theme.json, Global Styles and block overrides separately.
7. **Review permissions:** record whether the intended customer can edit content, Media Library assets, forms/collections, theme Styles, template parts and navigation. If they cannot, mark `BLOCKED` or provide a tested alternative UI; do not broaden roles automatically.
8. **Read-only audit, when available:** call only a verified read-only `audit-editability` for each site and each relevant page/template; enumerate scope in batches if default 50 / max 200 would miss pages, and note truncated findings. Fix proposals must use native editable primitives.
9. **Staging role-based tests, only if authorized:** choose a disposable site clone, record page/template revisions and backups, use a representative role to change a sample of each control type (heading, image, link, color, spacing, responsive visibility, repeat-item count/order, navigation and header/footer where permitted); save; reload in a fresh editor session; confirm both frontend and serialized post/theme object reflect edits. Restore the test snapshot after. Never use real personal or payment data.
10. **Visual checks:** at desktop/tablet/mobile verify contrast, heading order, links, keyboard focus, reduced motion, accessible media meaning and navigation. Test both editor and frontend; screenshots require no private information.
11. **Portability is independent:** where no-lock-in is requested, test `convert-to-core`, `export-theme` and full disabled-TFV behavior **in staging**. Record kept blocks, template warnings, forms/maps/feeds and lost interactions explicitly.
12. **Delivery report (site factory, last step):** for a finished site call `tfv-studio/get-delivery-report` (read-only, per site with `site_id`). Fix every page it lists in `pages_to_fix` and every `site_findings` entry with native editable primitives, then run it again until `ready` is `true`. Its `customer_guide` goes to the customer in the site language; its `still_to_check` items (desktop/mobile screenshots, real images with alt text) must be done and evidenced separately: the report cannot see the design.
13. **Verdict and handoff:** list `PASS`, `FAIL` and `NOT_RUN` for each item; include exact evidence and remediation that preserves the client's manual editing ability. Don't say "finished" until both excellent design and real customer editability are supported by tests. Even if staging passes, production changes require separate human approval.

## 3. Critical agent-to-customer edit map

The auditor must make an itemized edit map, even if large. Example mapping table:

| UI element | Persisted WordPress owner | Customer editing route | Expected role | Test |
| --- | --- | --- | --- | --- |
| Hero heading | `core/heading` or registered `tfv/hero.heading` | Block canvas / actual TFV inspector | Author/Editor as permitted | Edit, save, reload |
| Hero image | WP attachment `id` / `imageId` | Media replace control | Role with necessary upload/edit capability | Replace, alt, verify |
| Button URL | `core/button` or actual `tfv/*` attribute | Button link UI | Edit post capability | Change URL, follow |
| Palette/color | theme.json preset / user Global Styles / TFV token | Site Editor → Styles / TFV Studio → Design | Verified theme capability, typically Administrator | Change, check override precedence |
| Mobile layout/animation | Registered block attribute | Exact sidebar responsive/effect control | Role that can edit post/style | Change, test phone |
| Cards or rooms | InnerBlocks / registered collection CPT | Block List View / collection screen | Verified CPT/edit capability | Add, reorder, save |
| Site header/footer/nav | `wp_template_part` / `wp_navigation` | Site Editor | Verified `edit_theme_options` or site-defined safe alternative | Change, check correct blog/locale |

Never claim a visual route exists just because the serialized block has an attribute. It must be **visible and usable** with the actual customer role.

## 4. High-risk findings requiring a failing outcome

- Owner cannot alter important text, CTA link, hero image, core layout or mobile behavior in the visual editor; no legitimate UI alternative exists.
- An intended block is unregistered or has mismatched/silently discarded attributes; editor cannot save/reopen.
- Site renders only by embedding HTML/CSS/JS/React that a nontechnical user cannot edit.
- Template/menu/Global Styles changes only work with higher privileges that the designated customer does not have, despite a promise that they can edit those controls.
- A hidden custom CSS rule defeats visible editor controls.
- Media URL fallback prevents replace/ALT control and rehosting in the intended site's Media Library.
- Agent reports complete portability while keeping TFV-only dynamic forms/feeds/maps or making the site break when the plugin is disabled.
- Wrong Multisite ID, unintended locale overwrite or missing rollback/revision checks.
- Agent fabricates scores, screenshots, user edits, approvals or passing tests.

If the only available test is a static scanner, verdict remains `PROPOSAL_ONLY` or `BLOCKED`; **never** `STAGING_VERIFIED`.

## 5. Output contract

Emit a report following `REPORT.schema.json` when communicating between agents. It is **a quality report**, NOT an executable TFV Site Blueprint and grants no write permissions.

Must include:
- `skill`, `mode`, `verdict`, `repo_version` and an exact scoped `targets` list.
- `customer_role`, intended capabilities, and verified/missing UI paths.
- `static_audit` score or `null`, scope and provenance, with explicit `NOT_RUN` when absent. For a finished site, the `get-delivery-report` result (`ready`, `site_score`, pages to fix) is that evidence.
- An `edit_tests` matrix for every field category and actual save/reopen evidence status.
- `quality_gates` (static risks, actual editor edits, responsive/a11y, rights, multisite, TFV portability), each with status `PASS`, `FAIL` or `NOT_RUN`.
- `findings` with severity, grounded issue, exact WordPress location and customer-editable remediation.
- `approval`: `NOT_GRANTED` unless a separately recorded, scoped human approval exists; `next_action` for a human to decide.

`EXAMPLE.json` shows a non-deployable, honestly untested report. `EVALS.md` defines adversarial acceptance cases. The schema is for **structured agent communication only**, not a plugin feature.


**Verdict integrity:** `STAGING_VERIFIED` requires at least one non-null, explicit WordPress `site_id`, tested object/revision, verified customer role/capabilities, one or more actually evidenced role edit/save/reopen tests, and PASS on required gates. `LIVE_READ_ONLY_REVIEWED` requires a real target site and must never be presented as a completed write or customer edit test. Any edit test declared `PASS` needs its own nonempty evidence references, even when the overall report is a proposal. Structured validity is only a guard against obvious contradictions, not proof the referenced screenshot or session exists.

### Quality upgrade: customer action proof, not a synthetic score

Use [the common quality standard](../QUALITY_STANDARD.md) as a separate visual-quality rubric. The TFV `audit-editability` 0-100 static result and the **actual client-role edit/save/reopen** test measure different things. A static perfect score is only one input.

On an authorized disposable staging clone, use the intended customer's actual role and independently demonstrate: change hero copy; replace a licensed Media Library image and ALT; modify CTA link; reorder a section/card; alter permitted site palette and header/navigation if role grants those permissions; save, reload a fresh editor session and confirm both stored data and frontend. Verify mobile and keyboard, including permission denials for fields outside the role. An Editor role is not a substitute for Administrator privileges.

**Critical output rule:** report untested dimensions `NOT_RUN`, show exact blog ID, page revision, scope coverage, evidence IDs and any failed action. Do not silently elevate the customer, skip a blocking field, or report `STAGING_VERIFIED` from source metadata or synthetic fixtures.

## 6. How to update this agent skill safely

This skill ships in the plugin under `skills/` and is loaded at runtime by `TFV\Studio\Skills` (abilities `tfv-studio/select-skills`, `get-skill`, `submit-skill-handoff`). The file guides the agent; it never grants permissions. Changes need a pull request with passing `tests/php/test-skills.php`. Merging, publishing and deployment stay subject to `docs/platform/AGENTS.md` and separate owner approval.

**No UI/capability evidence = no claim of 100% customer editability.**
