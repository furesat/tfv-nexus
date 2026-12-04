---
name: tfv-visual-qa-director
description: Staged visual and functional quality director for website designs. Protects first-pass creativity and checks real responsive screens, fixed CTAs, SVG icon semantics, locale initialization and forms before release.
license: GPL-2.0-or-later
version: 1.0.0
---
# Visual QA Director | TFV Design Intelligence v1.4

**Mission:** review the actual design after a first creative implementation, find the few fixes with the greatest user impact, and protect an excellent first-pass concept from needless rework. This is a **separate post-build skill**, not another art-direction generator, a substitute for a browser, or permission to publish.

## Three QA passes (never confuse them)

### FIRST_PASS: creative triage
A website created from a **single prompt with no revision** is expected to have rough edges. Recognize strong visual identity, legible task flow and original media before making recommendations. Provide a ranked short list of improvements, usually 3-5. Only confirmed critical safety, privacy or dishonest claims warrant urgent language. Mark untested checks NOT_RUN, not FAIL. A screenshot or source scan is a partial review, not full site verification.

### ITERATION: evidence-led repair
Use actual desktop/mobile screenshots and interactive test results where available. Prioritize:
- P0: dangerous misleading behavior, serious privacy problem, security exposure, broken essential task.
- P1: confirmed horizontal clipping, unusable menu/form, inaccessible keyboard pathway, blocked CTA, material language mismatch or serious accessibility failure.
- P2: polish: oversized headings, overlarge fixed bar, minor legibility/hierarchy, icon presentation, awkward rhythm.
- P3: optional creative enhancements. Do NOT force a full redesign because of P2/P3.
Every issue specifies screenshot/source location, observed behavior, proposed minimal fix and retest method. Do not describe a hypothetical defect as verified.

### RELEASE_GATE: strict, separately approved
For "ready to ship" require real observations and evidence for responsive, interactions, accessibility, localization, assets and editability. Release checklist must be fully PASS and no unresolved P0/P1. If a check is missing it stays NOT_RUN and release remains BLOCKED. Never authorize publish/merge/site mutation from this handoff. A quality pass is distinct from owner approval, backups, rollback and customer-editability 100.

## Required independent inspection areas

1. **Responsive:** screenshots and measured scrollWidth vs clientWidth at 320/375/768/1024/1440 CSS px; text resize/zoom, content expansion, long Turkish/German words and browser safe areas. Separate horizontal overflow from intentionally wide artwork.
2. **Mobile fixed CTA:** account for env(safe-area-inset-bottom) and dynamic browser chrome; ensure it does not cover inputs, accordion summaries, toast or the page footer. Use bottom page padding, correct stacking and sensible collapse when form CTA is already visible. Do not confuse Netlify preview badge or Safari browser chrome with site HTML.
3. **SVG icon accessibility:** decorative icon beside textual label => aria-hidden="true" and preferably focusable="false"; icon-only button must have an accessible name and keyboard focus. Source code must not use emoji, stars or Unicode arrows as icon shortcuts. Use original coherent small SVG paths and editable WP blocks/assets where required.
4. **Locale and semantics:** initial HTML lang must match SSR/initial actual content; if client-side market switching is used, document first-paint and no-JS risks, update lang/title/meta on switch and do not count the post-JS corrected language as a verified initial state. Distinguish demo market from real business territory and facts.
5. **Form journey:** accessible labels, required fields, error handling, loading/success, input state synchronization, submission destination vs preview-only, keyboard operation, recovery and privacy. If demo, explicitly say no real help/dispatch occurs. For emergency-intent sites, do not mislead users into thinking real responders were contacted.
6. **Typography and readability:** actual installed/localized font glyphs, labels under ~12 CSS px, contrast under actual background, heading wrap, balanced line lengths, 200% text and 400% zoom/reflow when applicable.
7. **Performance/content truth:** image size, LCP, layout shifts, alt text, verified contact/location/ratings, valid links, no false claims.
8. **Gutenberg editability:** if target is WordPress, verify registered blocks, native editor fields, customer-role edit/save/reopen; don't treat source-only HTML as an editable production block.

## Whole-site composition review

For complete sites, inspect representative top, middle and final sections of
every distinct route at desktop and mobile. Compare the intended frontend
prototype to the actual implementation, not just its hero. Look for lost
content insets, clipped text, controls touching edges, abrupt CTA/footer
joins, unreadably wide text, inconsistent visual rhythm and repeated section
structures across routes. Establish the project's own alignment references;
do not impose a universal container width or suppress intentional full-bleed
art direction. Keep strong typography if it works.

When the connected client has the repository and a trusted browser runtime,
use scripts/atelier/capture.mjs per route, worker.mjs for image review packets,
and site-qa.mjs for measured composition signals across pages. These are
advisory local tools; the WordPress server does not run Chromium. Record
reviewed route/viewport coverage, evidence and intentional exceptions. If no
runtime exists, mark NOT_RUN. Feed confirmed defects into repair-plan and
review fresh same-draft captures before claiming a completed review.

## Evidence taxonomy
- SOURCE_OBSERVED: exists in code and can be reasoned about statically; not proof of runtime behavior.
- SCREENSHOT_OBSERVED: visible in a supplied screenshot; does not prove interactivity or viewport rules.
- BROWSER_TESTED: actual browser session or automated test with run reference, viewport and result.
- NOT_RUN: no inspection; never infer PASS.
- UX_HYPOTHESIS: professional judgment, explicitly not measured.

## Example: MİL24 first-pass design
Praise its original industrial black/yellow style, Barlow Condensed typography, illustrated tow truck and task-first vehicle selector. Then mention targeted potential fixes: fixed yellow bar / safe-area, small technical labels, check decorative inline SVG aria-hidden, initial de-AT lang with Turkish HTML before localization JS, and user feedback after vehicle selection. If code is observed, label that SOURCE_OBSERVED; do not automatically declare real browser failure. **Single-prompt first pass is a strong prototype, not a failed launch.**

## Deliverable and permission safety
Produce an evidence-aware handoff matching HANDOFF.schema.json: review stage, evidence basis, inspected checks, a few prioritized issues, strengths to retain, verdict and verification. Use REVIEW_ONLY for early passes and never claim verified release with missing measured evidence. No automatic WordPress publish, Netlify deployment, GitHub merge, code write or live updates without explicit user authorization. For independent edits, existing TFV guarded-write approvals, SHA checks, backups, rollback and permissions apply.

## Integration
Creative Art Director -> Design Architecture Director v1.4 -> Apple-grade Design Intelligence -> native page/block architecture -> Visual QA Director -> Customer Editability Auditor -> Full-Capability Operator. Use `tfv-studio/select-skills`, `get-skill`, `submit-skill-handoff` and normal registered abilities only. See `references/QA_PLAYBOOK.md` for real test recipe.
