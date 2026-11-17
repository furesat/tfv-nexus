# Visual QA Director | Reproducible Review Playbook

## Guiding principle
One-prompt creative prototypes should be celebrated for successful art direction. QA is **progressive**: FIRST_PASS is constructive, ITERATION is a targeted repair cycle, RELEASE_GATE is a strict evidence/approval checkpoint. NEVER fabricate browser runs or call the initial creative sketch a failure because a minor issue exists.

## Phase FIRST_PASS
Review screenshots, source files, and explicit user goals. List 2-3 strengths to retain, then 3-5 actionable issues. For each finding distinguish SOURCE_OBSERVED vs SCREENSHOT_OBSERVED vs UX_HYPOTHESIS. Never use fake metrics. Return PROMISING_FIRST_PASS or ITERATE; do not use READY_FOR_OWNER_APPROVAL.

## Phase ITERATION
Where browser tooling is available, test source **on a local/staging origin**. Prefer Playwright or an installed full browser test harness rather than HTML regex alone. Save screenshots for each checked viewport with exact width and a test run reference:
- 320x720, 375x812, 768x1024, 1024x768, 1440x900
- compare document.documentElement.scrollWidth and document.documentElement.clientWidth (numeric check only)
- inspect sticky CTA overlap using bounding rects against focused form inputs and footer, bottom safe area, mobile address bar
- at keyboard-only navigate header, category choice, form, copy feedback and FAQ details
- test preferring reduced motion, 200% text size, zoom/reflow where applicable
- inspect accessible names and aria-hidden on **decorative** SVG in links/buttons; never blanket-hide meaningful standalone images
- check initial HTML lang with JS disabled, then chosen market after switch
- submit invalid/valid forms; inspect validation, status and generated summary; ensure demo never claims actual dispatch
- test screen-reader output where possible, and color contrast against real computed colors

**Do not treat the provider-added "Powered by Netlify" overlay or iOS browser toolbar as site HTML.** Only blame source for source defects; the overlay may worsen visibility and is outside control of the design Skill.

## Findings
P0 safety/data trust blocker; P1 confirmed essential-task accessibility or blocking overlap; P2 tangible UX polish; P3 optional creative suggestions. Each finding contains actual evidence or states UX_HYPOTHESIS. Open P2/P3 do not automatically block a strong prototype; P0/P1 do block release.

## Phase RELEASE_GATE
Required browser-test run ID, screenshots >=2 including mobile <=375 and desktop >=1024, and exact 8 checks PASS with BROWSER_TESTED or other appropriate verified evidence; no open P0 or P1; if target is WordPress require a separate real customer-role edit, save, reopen PASS and editability audit. Otherwise keep release BLOCKED. The QA handoff itself never publishes; separate scoped owner approval, backups and rollback must still be satisfied.

## Source-specific checks for MİL24
- Fixed bar uses bottom:0 without safe-area padding in the original HTML. UX impact must be verified with browser screenshot.
- 25 SVG class=ico instances in source do not declare aria-hidden; labelled controls themselves mostly have text or aria-label. Don't mislabel all as inaccessible controls.
- HTML lang is de-AT although initial visible source content is TR. Client localization runtime changes lang and visible strings on load, so test both first paint and JS-disabled.
- Very large Barlow Condensed headlines serve the industrial personality; don't demand smaller typography by default unless actual overflow/readability fails.
- Form is explicitly demo-only with generated/copyable summary, no real rescue dispatch.
- The screenshots' Netlify trial badge is not in site source and must not be attributed to the page.

## No fabricated certification
A static issue scanner may tell us *what to inspect*, never prove mobile accessibility, overall usability, contrast, interaction correctness or visual uniqueness. Evidence references must identify independently available screenshots/test reports, not merely "looked good".
