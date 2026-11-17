# Visual QA Director | Three-Stage Review Protocol (v1.4)

## Philosophy
Protect the first good design. Quality assurance should improve craft, not force every creative experiment back into a safe template. A website made in one prompt with no iteration is a **prototype**, not a failed product. Source code, screenshots and browser execution prove different things.

## FIRST_PASS | credit strengths, then rank small fixes
Input can be screenshots, source text and a short user brief. Output: 2-3 strengths to preserve, 3-5 prioritized improvement ideas, and honest evidence basis. If there are no actual browser checks, mark them NOT_RUN. Do not demand a redesign for decorative/type/spacing refinements alone.

Severity: P0 dangerous or seriously misleading behavior, P1 essential-task/accessibility blockers confirmed by actual evidence, P2 tangible craft/UX improvements, P3 optional explorations. Never label a suspected issue as definitively broken when only code hints exist.

## ITERATION | inspect the real interface
When a browser or supplied screenshots are available, inspect actual evidence:

1. Responsive: 320x720, 375x812, 768x1024, 1024x768, 1440x900; horizontal overflow check, zoom/text expansion and header/footer clearance.
2. Fixed mobile CTA: iOS safe-area inset, overlaps with input/submit/accordion/footer, sticky/fixed stacking and body bottom padding. Preview-provider overlays are external to the site.
3. SVG: original small cohesive icons, decorative inline SVG aria-hidden and focusable=false when appropriate; accessible names for icon-only controls; keyboard/focus clarity.
4. Locale: compare initial HTML `lang` with initial text before JS; check switching and title/meta updates, long DE/TR labels and JS-disabled fallback.
5. Forms and navigation: select-sync, visible progress, errors, no-JS case, recovery, keyboard operation, summary copy and truthful demo/real dispatch outcome.
6. Typography: glyph coverage, contrast, heading wrap, small label size and readability in the actual interface.
7. Image truth and content: legitimate contact details, no fake real rescue dispatch, media rights, alt and link integrity.
8. Editability: when WordPress is the target, real Gutenberg blocks and customer-role edit/save/reopen, independent of aesthetic score.

Each issue records exact location, evidence status, P0-P3 impact, smallest worthwhile fix and how to retest. `SOURCE_OBSERVED` is not the same as `BROWSER_TESTED`. Avoid fake test statuses.

## RELEASE_GATE | honest evidence, strict claims
Require 8 completed categories, browser run ID, screenshots at <=375 and >=1024 px, no unresolved P0/P1, verified interactive states, and a WordPress editor roundtrip when applicable before saying READY_FOR_OWNER_APPROVAL. Missing tests mean BLOCKED, not invented PASS. Owner authorization, backups and rollback remain separate.

## Case study: MİL24 (first one-prompt roadside-assistance demo)
**Preserve:** black/yellow industrial visual identity, bold condensed lettering, original tow-truck SVG, accessible vehicle selector and honest demo-only help-summary form.
**Suggested checks:** mobile fixed CTA `bottom:0` without `env(safe-area-inset-bottom)` is SOURCE_OBSERVED, not proven overlap; small inline SVGs beside text missing aria-hidden may cause redundant announcements, do not claim all controls are unlabeled; initial `lang="de-AT"` with Turkish literal HTML is source-observed and JS changes language later; technical microcopy and oversized headings need actual viewport readability checks; choosing a vehicle updates the form but a clear next step could improve the journey.
**Do not misattribute:** iOS/Safari browser chrome and provider-added Netlify preview badge. Do not submit fake emergencies, share personal geolocation or claim any actual roadside dispatch on a demo.

## Result template
Report stage, brief/desired behavior, observed strengths, eight check states PASS/ISSUE_FOUND/NOT_RUN, 3-5 issues with P0..P3 and source/screenshot/browser basis, next iteration, and release verdict. FIRST_PASS can be PROMISING_FIRST_PASS with P2/P3 open. RELEASE_GATE with no browser test must remain BLOCKED, but that blocked report is a valid deliverable.
