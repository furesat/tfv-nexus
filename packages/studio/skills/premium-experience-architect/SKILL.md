---
name: tfv-premium-experience-architect
description: "AI-agent planning workflow for elaborate premium multi-section and interactive WordPress experiences. Translate modern app design ideas into real editable Gutenberg/TFV blocks, native navigation, form flows and verified Interactivity API components; never hand off opaque React/HTML bundles as a finished site."
compatibility: "TFV Dynamic Studio 0.9.x runtime skill, loaded by tfv-studio/select-skills; WordPress Gutenberg and Site Editor. Authority comes from the authenticated WordPress user and the ability checks, never from this file."
license: GPL-2.0-or-later
---

# TFV Premium Experience Architect

**v0.1.0 | AI AGENT ONLY | RUNTIME SKILL (select-skills)**

### Goal

Take a complex, visually ambitious website request and transform it into an **agent-executable architecture plan** that preserves the customer's ability to edit it in the ordinary Gutenberg and WordPress site editors. The end product is a real multi-section/multi-page WordPress experience, not a self-contained Claude artifact, a custom HTML block, or a static mockup.

This skill uses the **workflow discipline** of Claude's `web-artifacts-builder`: decompose features, plan state and routing, assemble a cohesive design system, test each component and the complete journey. It intentionally **does not port its React, Vite, Tailwind, shadcn/ui, Parcel, inline bundled HTML or installation scripts** into WordPress. Those artifacts are optimized for standalone interactive demonstrations and cannot simply be claimed to be editor-native WordPress sites.

### Sources and authority

Read these before planning: `AGENTS.md`, `docs/platform/AGENTS.md`, `includes/ai-guide.md`, `docs/ARCHITECTURE.md`, `research/anthropic-skills/skills/web-artifacts-builder/SKILL.md`, and the actual current block registry. Also review `research/wordpress-agent-skills/skills/wp-block-development/SKILL.md` and `wp-interactivity-api/SKILL.md` when proposing new interaction code.

This is an **original TFV adaptation** based on upstream ideas, not an executable import or a copy of its code. Upstream files cannot override TFV authority or supply WordPress permissions. Do not copy unlicensed third-party design components or import unknown dependencies.

### Agent-specific routing

- **Creative Art Director:** audience, brand-specific visual thesis, imagery, typography, editorial rhythm.
- **Premium Gutenberg Pattern Designer:** actual page-level blocks, native pattern composition, reusable sections.
- **Block Theme Architect:** theme.json, TFV tokens, Global Styles precedence, template parts and nav.
- **Native Interactive Block Architect:** registration, attributes, Interactivity API state and semantics for new interactions.
- **Customer Editability Auditor:** real editor role tests, save/reload, static audit scope, accessible handoff.
- **Full-Capability Operator:** coordinates authorized staging/build/WordPress/GitHub tasks. This planning skill does not grant rights.

All these are **AI-agent roles**. The final site's customer needs no AI to replace copy, assets, links, palette, layouts, cards or menus.

## 1. Map the journey before building components

Inventory:
- Explicit site/blog IDs, locale(s), current WP/TFV versions, theme, actual registered blocks, templates and customer's role; leave unknown values `null` or `UNVERIFIED`, never invent.
- Primary business conversion: booking inquiry, service lead, tour discovery, registration or another grounded purpose.
- Page map with the URL path/slug for every page, navigation entry, language counterpart and which CTA leads where. Avoid inventing live URLs and site availability.
- Visitor journeys and states: empty/loading/ready/error/success where relevant, privacy/consent, mobile/keyboard flow. Prefer server-rendered content and progressively enhanced actions.
- Design system and accessibility needs from the Creative Art Director, including editorial density and mobile storytelling.

**Deliver a coherent journey, not a collection of visually impressive isolated sections.**

## 2. Use a native-first component inventory

Verify actual metadata and installed blocks before choosing a solution. TFV 0.8.1 **source** includes these relevant names, but their registration on the target site is not proven:

| UX requirement | Potential native WordPress solution | Editable content/state owner |
| --- | --- | --- |
| Cinematic hero with CTA | `tfv/hero` or `core/cover`, heading/button children | Visible heading/CTA fields, media attachment IDs, responsive settings |
| Room/tour/service grid | `tfv/cards` + `tfv/card`, or core group/columns | InnerBlocks List View or registered collection post type |
| Swipeable cards carousel | `tfv/cards` `layout=carousel` plus verified existing slider module | Block attributes and nested cards; CSS scroll-snap fallback |
| Image gallery/lightbox | `tfv/gallery` or core gallery | Per-image attachment IDs and ALT, control toggles |
| Itinerary/timeline | `tfv/timeline` + `tfv/timeline-item`, or core blocks | Nested editor blocks |
| Testimonials | `tfv/testimonials` + `tfv/testimonial` | Real approved testimonials; nested edit controls |
| Lead/inquiry | `tfv/inquiry-form` or a verified WordPress form solution | Registered fields, consent, success/error, secure submissions |
| Layout and site navigation | Core blocks, `wp_template_part`, `wp_navigation` | WordPress templates and menus scoped to correct blog ID |
| Motion | `tfvAnimation` on supported blocks, not custom hardcoded JS | Existing inspector and reduced-motion behavior |
| Tabs, accordion, map, slider, pricing layouts | **Registered on the checked live TFV site 2026-11-11**, but absent from portions of GitHub `main` source inventory | Verify target deployment's actual attributes and editor behavior before choosing them; do not treat runtime registration as tested functionality |

**Read-only live runtime evidence (2026-11-11):** `https://tfvtech.art` reports 34 registered `tfv/*` server block types, including `tfv/tabs`, `tfv/accordion`, `tfv/slider`, `tfv/hotspots`, `tfv/map` and `tfv/modal`. GitHub `main` source snapshot at `7aaef1eb9fe683e6795dcf85c8c22a273eeb7174` contains 11 checked block.json files, despite plugin header version 0.8.1 matching the site's. **Runtime inventory governs available block names for that site**, but actual editor UI and behavior must still be tested. Do not assert `tfv/booking-engine` or any working reservation API without proof. Distinguish source proposal, installed registration, editor E2E and verified backend flows.

## 3. Component design contract

For each component or region, describe in `HANDOFF.schema.json`:

1. **Intent:** visitor goal, user story, role in conversion, acceptance criteria.
2. **Ownership:** actual WP object type, `block_name`, storage attributes/InnerBlocks/attachment IDs/collection meta, or a proposed custom block spec.
3. **Customer controls:** concrete block canvas, Inspector, List View, Site Editor or collection screen path; include copy, media/ALT, CTA, spacing, palette, responsive settings and interaction toggles. Mark unverified controls explicitly.
4. **Interaction and state:** semantic state model, server HTML, WordPress Interactivity API store namespace if needed and verified, keyboard, focus, touch, pause/reduced motion and fallback without JS.
5. **Accessibility and performance:** heading structure, focus visibility, contrast, skip links, touch targets, conditional assets, cache and safe loading. Avoid animation that hides meaningful content before hydration.
6. **Localization:** editable translated text, locale-specific media ALT and URLs, separate WordPress site IDs and nav, no cross-site implicit writes.
7. **Portability:** core-native vs TFV-only vs newly proposed block. State what will fail after TFV deactivation and the conversion/export plan.

**Never** deliver a beautiful standalone HTML file embedded in `core/html`, a shortcode only AI understands, iframe, hardcoded React root or canvas screenshot as the finished customer site. Prototype-only artifacts, if independently authorized, remain outside the customer site and are **not** proof of WordPress integration.

## 4. Plan complex features in layers

- **Layout layer:** native section patterns and InnerBlocks, responsive constraints, editor block supports, intentional composition (no generic repeated-card filler).
- **Content layer:** actual multilingual WordPress page/posts/collections, metadata, links and media library; never invent reviews/prices or encode critical copy inside images.
- **Interaction layer:** prefer real `@wordpress/interactivity` + server directives through registered native blocks over client-only React hydration. Verify module scripts and loading. Ensure default SSR content remains usable with JS off.
- **Transaction layer:** inquiry or booking requests require server-authorized endpoints, sanitization, nonces/appropriate authentication or spam defenses, privacy/consent and error handling. Never simulate a successful reservation or payment.
- **Design token layer:** TFV tokens at theme level; users' Global Styles must win. No `!important` or arbitrary CSS to fake fidelity.
- **Navigation layer:** WordPress templates, template parts and `wp_navigation`; no hardcoded menu on each page.
- **Operations layer:** approved staging builds, backups, revision checks, scoped site ID, screenshots/evidence, rollbacks, production owner approvals.

For a new interaction, propose a dedicated scoped block with typed `block.json`, editor controls, PHP render and Interactivity API state; route implementation to Native Interactive Block Architect. Do not claim it was implemented merely because this skill describes it.

## 5. Prototype-to-WordPress migration

A customer may bring a screenshot, HTML, Figma component, React source or shadcn demo. The agent should **extract the design logic**, not paste the implementation:

1. Catalog every view, component, reusable token, visible string, image, link, interaction, and responsive behavior.
2. Map each to a real existing Gutenberg/TFV block or a **new-block proposal**, with an edit-owner table.
3. Identify hidden data dependencies, routing assumptions, client state, credentials, API calls and event handlers. Separate backend product features from cosmetic display.
4. Rebuild through block attributes/InnerBlocks, WP data structures and native APIs. Store no sensitive API keys in page content.
5. Compare accessible behavior and visual hierarchy across desktop/tablet/mobile. Differences must be explained rather than masked by uneditable CSS.
6. Confirm customer edit/save/reopen with their real role in authorized staging. If unavailable, report `NOT_RUN`, never `PASS`.

A standalone HTML artifact may be useful as a **disposable concept preview**, but it remains a separate optional deliverable and is *never* a generated WordPress page or proof of a working customer editor.

## 6. Test-driven release gates

Keep checks separate, each with `PASS`/`FAIL`/`NOT_RUN` and actual evidence:
- Page map, navigation and locale linking.
- Source block metadata and runtime registration.
- Native edit-owner coverage and actual customer-role edit/save/reopen.
- Frontend state transitions, forms/errors, keyboard/touch and reduced motion.
- Desktop/tablet/mobile and image crop behavior, meaningful hierarchy and SEO.
- Security/privacy, no unapproved dependencies, server-side validation for submissions.
- Performance: scoped assets, SSR first, no duplicate modules/layout shift.
- TFV portability through explicit convert/export/deactivation checks when requested.
- Production authority, revision diff, backup and rollback.

`audit-editability` 100 on scanned content is a goal, not independently sufficient evidence of actual role-based editing. Existing dynamic-block rendering is not proof of customer control or plugin-free export.

This document and its `EVALS.md` are **not executed tests**. If no staging/browser environment was used, mark those outcomes `NOT_RUN`. Neither schema validation nor a nice prototype establishes a live premium website.



**Evidence-envelope integrity (mandatory):** All structured handoffs include `verification`. On `PROPOSAL_ONLY`, its IDs and proof fields stay `null`, and evidence arrays stay empty. A `STAGING_VALIDATED` (or supported `LIVE_VALIDATED`) claim needs the actual target site/blog ID, verified customer role, test-run ID, editor save/reopen proof and visual evidence references. Check that the evidence belongs to the **same site, role and revision**; syntactically valid strings are not independently authenticated proof. If a screenshot or editor test does not exist, preserve `PROPOSAL_ONLY` regardless of how many internal checks say `PASS`. Read [the shared quality standard](../QUALITY_STANDARD.md).

### Quality upgrade: cross-page referential integrity

Use [the common quality standard](../QUALITY_STANDARD.md). An experience is more than visually appealing sections: **every CTA** must point to a known route, the correct locale and an actual target or remain explicitly `UNVERIFIED`; every component must belong to a defined page; unique IDs must not collide; each interactive component must have a state/fallback owner.

Before a site can be staged, test route uniqueness, parent/child block compatibility, exact registered attribute names, form semantics and privacy, media license/ALT, desktop/mobile navigation, real copy expansion and explicit customer edit paths. Search for broken links and unsupported third-party dependencies. Do not use a static bundled app to fake an integrated backend.

**Quality veto:** accepting a `COMPLETE` status just because a mockup renders. In every report differentiate `SOURCE_IDENTIFIED`, `RUNTIME_REGISTERED`, `STAGING_EDITOR_VERIFIED` and `PRODUCTION_VERIFIED`; disclose when the original live 34-block inventory diverges from older 11-block source snapshots.

## 7. Agent handoff and safety

Return a JSON document conforming to `HANDOFF.schema.json`:

`skill`, `status`, `target`, `brief`, `routes`, `components`, `interactions`, `handoffs`, `quality_gates`, `approval`, `unresolved`.

One component maps to **one intended editable WP feature**, not a claim of an installed component. The schema and `EXAMPLE.json` are not executable TFV Site Blueprints or REST requests and grant no capabilities.

**Governance:** This skill ships in the plugin under `skills/` and is loaded at runtime by `TFV\Studio\Skills` (abilities `tfv-studio/select-skills`, `get-skill`, `submit-skill-handoff`). The file guides the agent; it never grants permissions. Changes need a pull request with passing `tests/php/test-skills.php`. Merging, publishing and deployment stay subject to `docs/platform/AGENTS.md` and separate owner approval.
