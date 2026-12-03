# Web delivery constraints and honest verification

## WCAG 2.2 is a standard, style galleries are not
For applicable WCAG 2.2 Level AA criteria, check 4.5:1 normal text, 3:1 large text, 3:1 nontext UI contrast where applicable; check exceptions, image text, focus, keyboard navigation, target sizing/spacing, reflow and forms. The source is https://www.w3.org/TR/WCAG22/. Do not call a design compliant solely from token calculations. Native platform guidance is different from web CSS pixels.

## Minimum real-view QA plan
- 320, 375, 768, 1024, 1440 CSS px, plus short height.
- Text expansion, 200% text resize and 400% applicable reflow.
- Keyboard-only journey with visible focus; ESC/recovery paths where needed.
- Pointer and touch controls with meaningful labels.
- Reduced-motion behavior and responsive navigation.
- Real product/brand content, no fabricated prices/reviews, copyright and ALT provenance.
- Check empty/loading/error/success for interactive flows.
- Color modes and contrast, non-color indicators for state.
- For WordPress specifically, registered native Gutenberg blocks and actual client editing, save/reopen; a pretty HTML screenshot is not proof of editability.

## Honest status vocabulary
- `PROPOSAL_ONLY`: source-backed idea, not implemented or observed.
- `STATIC_CHECKED`: code or formulas checked; does not certify visual appearance.
- `BROWSER_CHECKED`: actual visual rendering at stated widths, with evidence.
- `STAGING_VERIFIED`: real isolated implementation plus recorded tests.
- `LIVE_VERIFIED`: actual deployed target tested with permission.
- `NOT_RUN`: test not performed. Never claim PASS by intuition.

Release hard-blockers: unauthorized writes, false factual claims, inaccessible core task, fabricated payment or bookings, broken keyboard path, missing essential content, unlicensed assets and nonexistent promised functionality. No aesthetic score excuses a blocker.

## Original SVG micro-icon hard gate
Read `ORIGINAL_MICRO_ICONS.md`. UI and brand marks must not rely on emoji, decorative symbol glyphs or Unicode arrows. Draw an original, coherent icon system using small vector shapes. Set names/labels correctly (`aria-hidden` for decorative icon beside readable text; accessible name for icon-only controls). Validate HTML with `scripts/validate_ui_icons.py` when code is available, then run manual browser and keyboard checks. The linter is a static heuristic, not legal/accessibility or artistic certification.
