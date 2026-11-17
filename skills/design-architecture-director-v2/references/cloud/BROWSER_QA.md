# Browser QA Method | Evidence, Not Hype

Research: Anthropic `webapp-testing` (Playwright reconnaissance). This Cloud Skill ships **no bundled browser, third-party node dependencies or live access**. Use an available browser/Playwright environment if and only if actually present.

## Reproducible test sequence
1. Open the actual local or staging page in Chromium (or target browser); for JS applications wait until meaningful content is rendered. Inspect DOM after network/application settle.
2. Screenshot at 320×720, 375×812, 768×1024, 1024×768 and 1440×900, with full-page variants. Compare actual content across viewports.
3. Record `document.documentElement.scrollWidth` and `clientWidth` for overflow; identify actual culprit instead of concealing it via `overflow-x:hidden`.
4. Inspect fixed mobile CTA overlap against focused input, FAQ, bottom footer and safe-area insets.
5. Check keyboard focus order, modal Escape and restoration, icon accessible names, `aria-hidden` decorative SVG, target size, reduced-motion and text zoom.
6. Test initial HTML language before JavaScript, later market-switch language/URL/title, and expanded locale copy.
7. Test form invalid, valid, success and recoverable error states; never claim demo form contacts real services.
8. Capture console errors, network failures, actual image sizes and false trust claims.
9. Report `BROWSER_TESTED` only with a real run reference and observed evidence; otherwise `SOURCE_OBSERVED`, `SCREENSHOT_OBSERVED` or `NOT_RUN`.

## Progressive review contract
FIRST_PASS: preserve creative identity and find up to 3–5 impactful fixes; do not demand exhaustive browser QA for user sketches.
ITERATION: fix measured defects while preserving what works.
RELEASE_GATE: require mobile+desktop proof, accessible functional paths, genuine service truth, 8 quality checks, no P0/P1 and explicit owner approval. Never equate a source linter with browser testing.
