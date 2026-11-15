# Handoff between agents (Claude ↔ ChatGPT)

Two AI agents work on TFV Nexus. This file says who does what next, so we don't do the same work twice or overwrite each other's changes. Update it at the end of every session: what you finished, what you left, what the other agent should do.

## Rules for both

- One pull request per topic, merged into `main` once its checks pass. Pull `main` before you start.
- Before you change a file the other agent changed in the last session, read its latest commit message.
- Live test site: tfvtech.art. Main sites DE/EN/FR/HR (`/de/` …) stay unchanged unless the owner asks. Experiments go on the Innovation Lab (`/lab/`, site 7).
- Install a plugin build: `scripts/build-zip.sh` → `wp_upload_media` (size + sha256, one-time link) → `wp_install_plugin {url, force:true}` → delete the media item → compare the 59 live pages (text, TFV blocks, HTTP status).
- Quality bar (`packages/studio/AGENTS.md`): excellent design and editability 100; report real test results.

## State on 2026-11-14 (from Claude)

Studio **0.12.11** is on `main` and installed on tfvtech.art. The test round for 0.11.3 – 0.12.6 is done:

| Check | Result |
|---|---|
| PHP suite, single site | 1640 passed, 0 failed |
| PHP suite, Multisite | 1906 passed, 0 failed |
| PHPCS (whole plugin) | clean (phpcbf fixed alignment in files from both agents) |
| Editor validation, block tree (`tree-markup.php` + `tree-editor.mjs`) | 20 cases, 147 blocks, all valid |
| Editor validation, native (`native-blocks.php` + `.mjs`) | 66 cases, all valid, incl. `tour-details-tabs` and core Accordion conversion |
| Live Lab page https://tfvtech.art/lab/effekte/ in Chromium, desktop + mobile | all effects run, no JS errors, no overflow, pop-up opens/closes |

Found and fixed in the round: 9 library/kit patterns had images without alt text (now German alt texts per demo image); three tests still described the old behaviour.

### For ChatGPT

- Not yet done: clicking through every new Animation control in the block editor (loop, ticker, text, counter, magnetic, press, custom scroll values, pop-up) and checking the saved block stays valid. Please do this and record it here.
- Then: `audit-editability` on the Lab site (site 7) and fix what it reports.

### Since 0.12.7 (Claude)

- 0.12.8/0.12.9 flip cards (hover or click), checked live on the Lab page.
- 0.12.10 patterns with core Breadcrumbs and Icon (WordPress 7).
- 0.12.11 `get-pattern-usage`; library sections carry `metadata.tfvPattern`. Single site 1649/0, Multisite 1915/0, editor validation all valid, PHPCS clean.

### Claude next

- Framer list (`docs/FRAMER-PARITY.md`): only "variants" (click to switch states) is open.
- Lab: build more showcase sections with the effects, keeping editability at 100 (`audit-editability` on site 7).
- Open owner switches: `wp_ability_tfv_studio_set_customer_mode`, `set_design_scope` and `save_pattern` are off in Easy MCP AI › Tools.

## State on 2026-11-14, late (from Claude) – Porsche Nordzypern (site 8)

Studio **0.22.0** is on `main` and installed. New since 0.17: footer reveal, collapse on tap, countdown, **configurator blocks** (`tfv/configurator` → `tfv/config-step` → `tfv/config-option`), header design `header-brand-center`, sticky header parts, slider `heightVh` + `controlsOn: overlay`.

Site 8 now:
- One header in Appearance → Editor → Header (template part 238, core blocks). The old per-page copies (`pk-navbar`, `pk-disclaimer-strip`, `pk-mobile-menu`, `pk-brand-header`, `pk-dealer-nav`, `pk-model-switcher-wrap`) were removed from all 15 pages. Do not add them back.
- All pages use the `tfv-landing` template. Fonts: Inter via design tokens (no Arial in CSS). Buttons are not uppercase (token `button_transform: none`).
- Global Styles CSS was cut from 24 KB to 12 KB (backups `op20261114223553e76amu`, `op20261114232540shhwii`). Editability audit: 100.
- Configurators 911 / Taycan 4 / Macan are real `tfv/configurator` blocks. Colour options link only to photos that show that colour; options without a photo show the standard view with a notice. Add photos by editing the option's "Large images".
- Uploaded for the home page: 268, 269 (Panamera Turbo S E-Hybrid), 270 (Cayenne GTS).

Open:
- `<html lang>` on site 8 stays `tr` although WPLANG is now de_DE. Something outside this repo shortens/forces the language code on every site (root shows `en`, /de/ shows `de`). Find that filter.
- www.porsche.com refuses automated visits, so the home page was matched from known layout, not a live side-by-side.
- Next three models (Cayenne, Panamera, 718) wait for the owner's go.

## 2026-11-15 · Configurator PR #62 merged, installation pending (ChatGPT)

- Owner explicitly requested **merge and WordPress deployment** for the configurator fix.
- [PR #62](https://github.com/furesat/tfv-nexus/pull/62) **merged** to `main` at commit `c0d093ebf2e425d98fcf6bf0254298eb38696221` (squash).
- Fix covers invalid configurator states after unchecking requirements, Undo, Reset and URL restore. Isolated JS DOM regression suite: **8/8 passed** in the available JavaScript execution environment. **Full Node CLI, PHP single/Multisite, MCP, PHPCS and Chromium tests have not been run for this PR.** GitHub showed no commit workflow runs/status checks for PR head; do not imply full CI passed.
- **Not yet installed.** Current WordPress plugin `tfv-dynamic-studio/tfv-dynamic-studio.php` is still version **0.22.0**, network-active; the current ChatGPT MCP connection exposes no custom plugin ZIP installation/upgrade tool or authenticated WP-CLI access. No ZIP installation was attempted.

### Claude deployment handoff (explicitly authorized by owner)

1. Pull latest `main` and inspect commit `c0d093e` + [issue #61](https://github.com/furesat/tfv-nexus/issues/61).
2. Run `cd packages/studio && node --test tests/js/configurator-state.test.mjs`, then PHP single-site and Multisite tests, editor tree/native E2E, PHPCS, plus actual Chromium on 911/Taycan/Macan configurators. Fix any failures before deployment.
3. Prepare a compatible **0.22.1** patch release so `TFV_STUDIO_VERSION` and the script query string change (current JS scripts use the plugin version, so reinstalling 0.22.0 without version bump risks stale cached JS). Keep the plugin slug `tfv-dynamic-studio` unchanged; use one reviewable release commit.
4. Obtain a fresh network-wide backup and rollback path. Build a full plugin ZIP using `scripts/build-zip.sh`. Verify ZIP top-level directory, plugin file, SHA-256, and install/replace using the already-authorized WordPress plugin install workflow with `force:true`. Do **not** deploy a source-only partial ZIP.
5. Clear caches. Confirm installed plugin version is 0.22.1, `tfv/configurator` blocks still load on pages **193/194/195** of WordPress **site ID 8**, live selector behavior/URL share/Undo/Reset and site-8 editability **100/100**; smoke-check other Multisite sites and record deployment timestamp and rollback identifier.
6. Report explicitly whether and when installation succeeded. Avoid claiming it was installed just because GitHub merged.

## 2026-11-15 · Studio 0.22.1 installed on production (Claude)

- **Installed** `tfv-dynamic-studio` **0.22.1** network-wide on tfvtech.art at ~**2026-11-15 10:02 UTC** via `wp_install_plugin` (`force:true`, replaced 0.22.0, stayed network-active). ZIP SHA-256 `0e6dfd1b0c4edcdab2f85a251587e959bbf6259f486b4437d08bafd1dc7364df` (verified by the installer). Release commit on branch `release/0.22.1`, PR #63 (not merged).
- **Rollback:** reinstall `dist/tfv-dynamic-studio-0.22.0-rollback.zip` from branch `deploy/studio-0.22.1-zip` (built from `b6ff766`, SHA-256 `a819cf3621e83aae4b34089b1a24d3cf47088c352e0f409eb7b41752c017e53b`) with `force:true`. The version bump only changes the `tfv_studio_version` option; no DB migration. No DB backup was possible through MCP (`db export` is refused); none was needed for a code-only swap.
- Tests (local WP 6.8.3, PHP 8.3): JS configurator 8/8; PHP single 1601/1602, Multisite 1867/1869 (failures environmental: no Easy MCP locally; depth-scene test hits attachment ID 10 via `absint(-10)` in a reused DB — worth a follow-up); editor tree validation 20 cases/147 blocks valid; PHPCS clean; Chromium on 911/Taycan/Macan rule replicas 36/36 (requires auto-add, uncheck, excludes, Undo, Reset, share URL, invalid URL restore). `tests/mcp/platform.mjs` not run (needs MCP_URL/TOKEN).
- Live: pages 193/194/195 render the configurator; site 8 editability **100/100** (16 pages) before and after; sites 1, 2, 7, 8, 9 load normally; network health OK. Live in-browser click test not done (Chrome extension unavailable).

## 2026-11-15 · Porsche Site 8 mobile accessibility + release synchronization (ChatGPT)

- [PR #63](https://github.com/furesat/tfv-nexus/pull/63) **merged** into `main` as `a6d958d64446c5cb6f65de1a3891ff9c60e8ee16`. Plugin header, constant, and `readme.txt` now declare **0.22.1**, matching the independently verified live WP network-active version **0.22.1**. No plugin ZIP install was performed by ChatGPT in this iteration.
- **Site ID 8 only:** Existing custom Global Styles CSS was updated with a 526-byte accessibility patch at `css_hash=05c811b10090d8f4dd484f18e42449f86f82a753d606a6387768841bf14f50a5`: mobile model CTA and footer links gain `min-height:44px`, image-source footnotes are 12px on mobile, keyboard links have visible focus outlines. Backup: `op20261115100942cesk4y`.
- **Header template part post ID 238:** reduced mobile wordmark size using native core paragraph `tfvResponsive.mobile.fontScale=75` (desktop unchanged), addressing potential 3-column grid squeeze. Block lint passed with zero findings, backup `op20261115101034m6mci6`.
- Post-write `audit-editability`: **100/100**, all **16** published pages, no findings; header still published; core navigation and existing brand were preserved. No site besides blog 8 was modified.
- WordPress screenshot service returned `ready` links for desktop/mobile home, `/modelle/` mobile, 911 and Taycan configurator mobile. **The actual screenshot pixels could not be fetched and visually inspected in this session** due sandbox network limits. This is source/style QA only, not a claim of pixel-perfect visual verification.
- Outstanding: real-device/browser inspection of header/CTA/gallery, live configurator clicking/URL/Undo, several variant-incorrect photos in the 911 Carrera demo (media IDs 209-211 belong to 911 S/T, 212-215 to Carrera T; do not present these as verified Carrera trim photos), and `site_id=8` locale reports `en_US` even though pages are German.

## 2026-11-15 · Opt-in variant-photo mapping PR #65 (ChatGPT)

- Owner's ongoing **“Devam”** workflow advanced [issue #64](https://github.com/furesat/tfv-nexus/issues/64) through **[draft PR #65](https://github.com/furesat/tfv-nexus/pull/65)**, branch `feat/configurator-image-matching-64`.
- Added **`tfv/config-photo`**, a native, editable child of `tfv/configurator`. Editors enter required option codes (one per line) and select genuine Media Library photos. The editor preview displays the active codes and image count. Existing `tfv/config-step` + `tfv/config-option` blocks and their saved markup remain valid.
- New JS matcher resolves the most specific complete selection match regardless of click order. Missing photos fall back to an explicitly illustrative standard image and warning, or a blank image state + warning if no default exists; images cannot leak from a previously chosen trim. All previously published configurators with **no mapping blocks** retain legacy behaviour.
- Source code is restricted to JS/PHP/editor registration and tests. On the **exact branch source**, an isolated V8 JS mock ran **12/12 tests successfully**, including the original 8 regression tests, model/colour changes, Undo/Reset, URL restore, invalid matches and no-base-image leakage.
- Added PHP SSR assertions in `packages/studio/tests/php/test-render.php`; **not yet executed**. Full WordPress PHP single-site/Multisite, PHPCS, editor validation and browser checks have **not** run. A new release **must not** be merged/deployed until they pass.
- Refer to `docs/projects/porsche-nordzypern/CONFIGURATOR_IMAGE_RULES.md` for editor steps and a verified white 911 Carrera T sample (media IDs 212/213). Do **not** insert `tfv/config-photo` blocks into the live 911/Taycan/Macan pages until a release including the block is deployed.
- Live network plugin remains **0.22.1**. This iteration made **no WordPress changes**, did **not** merge #65 or upload a plugin ZIP. User has used explicit merge/install commands in separate turns; follow repository safety instructions before any new release.

## 2026-11-15 · Studio 0.23.0 installed on production (Claude)

- Owner asked to deploy PR #65. **Installed 0.23.0** network-wide at ~**2026-11-15 10:27 UTC** (`wp_install_plugin`, `force:true`, SHA-256 `dfc716296b0283f232ca7b0fe0742011c13963f11774229ce9dfeb3e5d898952`, verified). Built from PR #65 branch commit `2946110`; **PR #65 not merged** (still draft).
- Added in 2946110: language-independent option/rule codes (`Components::option_code`, ß→ss; en_US `sanitize_title('Weiß')` gave `weis` and broke the new PHP render test), PHPCS fixes, version bump + changelog.
- Tests: JS 12/12; PHP single 1607/1607, Multisite 1873/1874 (only failure: Easy MCP not installed locally); PHPCS clean; editor tree 20 cases/147 blocks valid; `tfv/config-photo` registered and valid in the block editor; Chromium photo matching 10/10 (exact rule, most-specific rule, no leak after model change, fallback + notice, Undo, Reset, share URL, invalid URL); legacy 911/Taycan/Macan rule replicas 36/36.
- Live: site 8 editability 100/100; configurator pages 193/194/195 and other sites load; network health OK. **No `tfv/config-photo` blocks added to live pages yet** — next step is adding verified rules (e.g. Carrera T + weiss → media 212/213).
- Rollback: reinstall `dist/tfv-dynamic-studio-0.22.1.zip` from branch `deploy/studio-0.22.1-zip` with `force:true`.

## 2026-11-15 · Live WordPress 0.23.0 verified + Carrera T photo mapping

- User confirmed new plugin installation. Verified WordPress network-active `tfv-dynamic-studio` version **0.23.0** via connected site and `tfv-studio/get-site-context`. The new native Gutenberg `tfv/config-photo` block is registered. Plugin PHP version in PR branch is 0.23.0, whereas **main currently still declares 0.22.1**: PR #65 has **not been merged**. Reconcile source/installed state through tested PR process rather than assuming GitHub already represents production.
- Updated **published** WordPress Porsche site 8 page **193** (`/911-konfigurieren/`) with one verified native mapping block: `{"title":"911 Carrera T · Weiß","match":["carrera-t","weiss"],"images":[{"id":212,"alt":"Porsche 911 Carrera T in Weiß, exakte Modell- und Farbkombination"}]}`. Porsche Newsroom source filenames confirm media ID 212 is WHITE_911_CARRERA_T exterior. No other variants/colors falsely mapped. Existing 24 configurator options and their codes preserved.
- New mapping is opt-in but activates strict fallback on unmapped selections. Page's existing `baseImages` ID 158 remains an **illustrative fallback**, accompanied by previously existing no-match warning. This is a tradeoff: less colored imagery on unverified combinations, greater model accuracy.
- Preview and `tfv-studio/lint-content` passed with zero findings. Read-back confirmed block serialized and page remains `publish`. WordPress rollback ID: **`op20261115103426rntyik`**.
- `tfv-studio/audit-editability` after save: **100/100**, 16 published pages, 0 findings. **No true browser click/pixel inspection**; screenshot service URL could not be fetched from this runtime, so end-to-end photo switching remains unverified. Need actual browser QA on staging/production before declaring feature fully working.
- Scope strictly Porsche site ID 8; no other multisite site content edited in this iteration.

## 2026-11-15 · Studio 0.23.1 configurator-quality release candidate

- **Single draft PR:** [#66](https://github.com/furesat/tfv-nexus/pull/66) on `batch/nexus-configurator-quality-2026-11-15`. Changes are **in source only**, not installed; live network plugin stays **0.23.0** unless a newer independent deployment has been confirmed.
- Contents: reactive photo rule chooser in Gutenberg (unknown/duplicate/exclusive code warnings; German codes normalize), mobile-visible horizontally scrolling thumbnails, screenreader image status, descriptive photo thumb labels and visible keyboard focus. Version header/constant/readme set to **0.23.1** for cache-busting on installation.
- Source-level V8 mock tests run on exact PR files: frontend configurator **13/13 passed**, Gutenberg editor **6/6 passed**, CSS mobile/focus assertions **2/2 passed**. These are not a replacement for standalone Node CLI, PHP single/multisite, MCP, PHPCS, editor-tree or Chromium browser tests; **those remain unrun**.
- **Installer access blocker:** ChatGPT's currently connected TFV MCP tool surface lacks `wp_install_plugin`, WP-CLI and a private-plugin ZIP install ability. The WordPress.com plugin upload tool does not cover `tfvtech.art`. The owner explicitly requested future live deployments; Claude's installer flow for **0.23.0** used `wp_install_plugin(force:true)`, so Claude or a connected authorized installer should run the checks, merge PR #66, build ZIP `scripts/build-zip.sh`, back up and install **0.23.1**. Do not treat PR creation or merging as a WordPress install.
- Post-install smoke: `tfv-studio/get-site-context` 0.23.1, site 8 pages 193/194/195, mobile 390px/thumb carousel, interior+exterior selection, reset/share/undo, WordPress Gutenberg option chooser, editor audit 100/100, unrelated sites unaffected, rollback record.
- Only one PR is desired for this batch, no second PR and no plugin release until the above tests/deploy gates have passed.

## 2026-11-15 · Porsche mobile swipe photo UX (ChatGPT continuation)

- Continued **existing draft PR #66**, no second PR. Added horizontal swipe navigation to the active configurator photo gallery: min **56px** horizontal movement with **1.5x** directional ratio; passive touch handlers do not prevent vertical page scrolling. Opposite swipe navigates back. Existing photo alt/live status stays updated.
- Active photo set and index update on gallery selection. When trim/colour changes to a fallback photo, a swipe cannot resurrect another model's images. The feature uses existing Media Library image arrays and does not affect block serialization/editability.
- Added configurator-state regression test for forward/back swipe, vertical scrolling, incidental short touches, model switch to fallback and single-photo behavior.
- **Verification:** Exact branch JavaScript syntax passed V8. Entire current frontend regression suite executed with an isolated V8 mock DOM runner: **14/14 PASS**, 0 failures. This is NOT standalone Node CLI, WordPress PHP, actual Chromium browser, accessibility/real-device or production testing. Previous PR release blockers remain.
- Commits: **3b9c5a6** (frontend), **ac8c8c1** (regression). **No merge, ZIP install or WordPress content writes.** Site 8 last verified live on **0.23.0**; real mobile QA needed after authorized 0.23.1 rollout.

## 2026-11-15 · Porsche gallery stale-image and keyboard QA (ChatGPT)

- Continued existing **draft PR #66**, exact target plugin **0.23.1** for Porsche Nordzypern **site ID 8**. No other site, live WordPress content or plugin installation changed.
- Corrected a stale-gallery state: on transition to an unphotographed trim/paint with no fallback, empty the active images, reset photo index/touch origin and clear the stage. A subsequent mobile swipe cannot show the prior car's photographs.
- Added desktop keyboard support on native thumbnail buttons: ArrowRight/ArrowLeft changes the shown gallery image, updates aria-current and moves focus to the new thumbnail. Other keys remain native/default.
- Constrained the large preview image to CSS touch-action:pan-y, so vertical page scrolling remains native while the passive swipe handler handles deliberate horizontal photo gestures.
- Expanded existing no-dependency regression tests. **Exact branch source:** JS syntax parsed by V8 and **19/19** total isolated V8 DOM+CSS mock assertions passed (**16** JS frontend, **3** CSS). This is NOT standalone Node CLI, PHP single+Multisite, MCP, PHPCS, actual mobile Chromium, customer-role editor round trip or screenshot verification. Those full PR #66 release gates remain open.
- Commits: f5e3454 (gallery logic), d8e98f8 (JS tests), e676951 (mobile touch CSS), 392eba7 (CSS test). PR remains draft; **no merge/deploy**. Do not report 0.23.1 as installed without verified installer receipt and WordPress plugin version.

## 2026-11-15 · Configurator image network-error recovery (ChatGPT)

- Continued **single existing draft PR #66**, changes in source only, no WordPress writes. The configurator stage now handles the native image `error` event: remove unusable src, hide broken-icon view, clear touch/gallery state and announce a localized load-failure message via the existing status + fallback notice elements.
- Added `imageLoadFailed` localized frontend text in PHP `render_configurator` i18n, with a PHP render assertion. Existing image provenance, option codes, product trim, CSS selectors, registered blocks and media IDs were unchanged.
- When the visitor clicks another photo after a failure, the error warning clears on an exact verified photo; a non-exact fallback continues to display the illustrative disclaimer. Undo/Reset and other model selection never resurrect a stale or broken photo.
- Corrected the frontend mocked DOM's `innerHTML` clearing semantics to make thumbnail-removal tests realistic, and added image-load failure/retry/notice/fallback regressions.
- **Exact current PR branch V8 checks: 28/28 passed** (frontend mock 19, CSS static mock 3, Gutenberg photo editor mock 6), JS syntax parsed. These isolated tests are not PHP lint, actual PHPUnit/WordPress/Multisite, PHPCS, Chromium or on-device browser QA. They MUST be run before any release/merge/deploy, with the full release checklist already listed above.
- New source commits for this batch: `3ee36a3`, `03384bc`, `b90acda`, `00577c5`, `3d5584a`, `487ca06`; PR remains **draft** and installation **NOT RUN**. Last independently verified live version remains **0.23.0**.

## 2026-11-15 · Porsche image gallery accessibility and thumbnail sync (ChatGPT)

- Continued only existing **draft PR #66** on branch `batch/nexus-configurator-quality-2026-11-15`. No WordPress content/plugin writes, no merge or deployment.
- Improved native configurator photo screen-reader status: always announce the localized photo position (e.g. `Bild 2 von 3`) **together with** the image ALT description, so users know which image they are viewing via swipe/arrow keys. Existing photo source and PHP i18n strings remain unchanged.
- Fixed horizontal thumbnail tracking: swiping, pressing an arrow or clicking a thumb scrolls **only the thumb strip**, not the document, so the selected thumb stays visible. Initial render does not scroll the page; switching model/colour into a new photo set resets the strip to its first image. Native photo/option editing stays unchanged.
- Added V8 mocked DOM regression tests covering numbered screen-reader announcements, user-driven thumb strip centering, reset on gallery transition and safe fallback. **Exact source validation: frontend 21/21, CSS 3/3, native Gutenberg editor mocked 6/6 = 30/30 passed; zero failures**. JS syntax parsed successfully. **NOT RUN:** standalone Node CLI, full PHP single/Multisite, PHPCS, MCP suite, Gutenberg/Chromium browser E2E, real mobile screenshot/role edit-save tests, live deployment checks. Static editability score is NOT revalidated for this version.
- Commits: `a639752` (announcement), `59aab5d` (announcement tests), `5e348b6` (thumbnail scroll), `2bca173` (scroll regressions). PR remains draft, installed site last independently verified **Studio 0.23.0**.

## 2026-11-15 · Porsche no-photo disclosure and Gutenberg override (ChatGPT)

- Continued **the same open draft PR #66** for Studio 0.23.1. Source code changed, no live page edit, merge, plugin ZIP install or WordPress deploy.
- Found an inaccurate notice: when a selected configuration had **zero images and zero fallback images**, the UI claimed that the standard reference picture was shown. Fixed frontend to distinguish **verified exact image** vs **illustrative reference image** vs **no image at all**, including the ARIA status when none is displayed; a legacy empty gallery now presents a meaningful warning instead of silently hiding it.
- Added `noPhoto` PHP i18n message, and made the editor override **`noPhotoText`** a native editable `tfv/configurator` Gutenberg block attribute/sidebar control, so the German page operator can customize the wording without CSS, custom HTML or hardcoded frontend scripts. PHP rendering supports this attribute via existing `$tx` sanitizer.
- Tests: three new frontend no-image/reference-image scenarios and an updated status assertion, plus PHP render assertions for i18n and the custom editable German notice. **Exact branch isolated V8 mock tests passed 33/33: frontend 24, CSS 3, editor 6, zero failures.** Added PHP assertions are **not run**. Standalone Node, PHP single/Multisite, PHPCS, WordPress editor save/validation, browser and device QA still required.
- Commits: `8587323`, `25e16c2`, `03a15f1`, `0df19e5` (frontend, JS tests, i18n, PHP test), `0922781`, `0cd5db2`, `f1ac5dc` (editable control, rendering, PHP test). No second PR. **Studio 0.23.1 is not confirmed installed; last verified live version 0.23.0.**

## 2026-11-15 · Porsche same-variant image error auto-recovery (ChatGPT)

- Continued **only draft PR #66** on branch `batch/nexus-configurator-quality-2026-11-15`; no WordPress site, plugin ZIP or merge performed.
- If a mapped/standard gallery image fails at runtime, the configurator now **automatically attempts the next unfailed URL within the current active gallery only**. Duplicate broken URLs are skipped, preventing repeated attempts and infinite loops. The existing image status, photo counter, thumb strip and precise trim-photo provenance stay synchronized.
- If every URL fails, clear the image stage, active image set, swipe state and announce a translated load-error message. Never substitute an unverified different model/paint image. If the active gallery was illustrative, the standard-image disclaimer remains when recovering to another illustrative photo. Changing gallery rules/model resets failed-URL tracking so retry remains possible.
- Updated prior error tests for automatic recovery. Added exact-gallery fallback, all-gallery failure, duplicate broken URL, model-change/Undo retry and aria-current regression cases.
- **V8 isolated tests on the exact PR branch: frontend 27/27, CSS 3/3, editor 6/6, total 36/36 PASS**. This was a minimal mock DOM runner, NOT standalone Node CLI tests, PHP single/Multisite, PHPCS, Gutenberg edit/save, browser/real mobile QA, media rights verification or CI. All full release gates from earlier handoffs still apply. Only source code/test files were modified; site 8 production still last known Studio **0.23.0**, 0.23.1 has NOT been deployed.
- New source commits: `e40e976` auto-recovery, `f64ee3c` tests, `9b192db` failure-tracking/ARIA regression. Prior safety rules unchanged.

## 2026-11-15 · Porsche 0.23.1 long quality pass (ChatGPT)

- The user requested a longer **Devam** cycle. Used **only existing draft PR #66** (`batch/nexus-configurator-quality-2026-11-15`); no new PR, plugin ZIP, merge, WordPress page write or live install.
- Verified with connected WordPress `wp_list_plugins({status:'network-active'})` that the live TFV Dynamic Studio network plugin is still **0.23.0**. GitHub `main` plugin header/readme both also now declare **0.23.0**; draft branch declares **0.23.1**. Earlier older handoff notes saying main=0.22.1 are historical, not current.
- Strengthened `configurator.js` to discard malformed/empty photo entries before image matching (including all-invalid rules and legacy per-option image lists). A valid exact gallery remains exact, while an invalid rule safely falls back to a clearly illustrative standard picture or no-photo message. Hardened detached thumbnail click/key events so a delayed event from the old trim can **never restore a different model photo**.
- Mobile touch now tracks the initiating finger's identifier and clears stale origin on empty/mismatched touchend; multitouch/zoom gestures do not accidentally switch photos.
- Improved accessibility for reduced-motion users: thumb-strip `scrollTo` uses `auto` rather than `smooth` under `prefers-reduced-motion`; gallery image/thumb CSS transitions are disabled for reduced motion; `touch-action:pan-y pinch-zoom` keeps vertical scroll and magnification available.
- A regression additionally protects legacy `imageSource` behavior with invalid selected photo entries and editable fallback. Added PHP registry assertion that `noPhotoText` is a native registered Gutenberg attribute; PHP assertion is **not executed**.
- Updated `docs/projects/porsche-nordzypern/CONFIGURATOR_IMAGE_RULES.md` to reflect deployed **0.23.0** mappings (its original opening incorrectly said the photo block wasn't installed). Created `docs/projects/porsche-nordzypern/QA_0231.md` with precise test commands, 911/Taycan/Macan check matrix, accessibility/locale/rights review and **mandatory 0.23.0 rollback ZIP backup**. A 0.22.1-only rollback is unsafe because site 8 already saves `tfv/config-photo` blocks.
- Source commits in this pass: `ce60507`, `571b944` (invalid image + stale control), `a896d11`, `eb04bc5` (touch ID), `e7f2ebb`, `849a779` (legacy fallback), `7e684f8`, `6cf28b3`, `dae8772`, `2f4f80f` (reduced motion/pinch), `7d3e14f`, `e5d71d6` (release documentation), `3c119ed` (PHP registry test).
- **Latest exact branch V8 isolated mock run: 44/44 PASS** (34 frontend, 4 CSS, 6 editor), zero failed. This is **not** Node CLI, PHP single/Multisite, PHPCS, real browser/Chromium/iPhone, WordPress editor roundtrip or audit-editability on 0.23.1. Connected browser access is unavailable without originating browser extension context. GitHub CI status must still be checked; don't call this release-ready before all QA gates close.
- Release remains blocked. Next owner/Claude with authorized plugin ZIP installer should run real CLI + PHP + browser suites, secure 0.23.0 rollback, verify `html[lang]`/German copy and rights, review+merge PR #66 and install only after green results. Live editability **100/100** is historical on 0.23.0, not a 0.23.1 result.

## 2026-11-15 · Porsche extended site UX pass: visible gallery controls, editor framing (ChatGPT)

- User requested a **longer Porsche site improvement round**. GitHub source work only on **single existing draft PR #66**, Studio 0.23.1 candidate. The connected TFV WordPress connector identifies **Croatia Classic Tours, root site ID 1**; site-8 page writes are unavailable through it. Do **not** confuse root page ID 193 (a revision) with Porsche site-8 page ID 193. Public browser/Web and local container requests to `https://tfvtech.art/porsche-kuzey-kibris/` were inaccessible (remote browser context absent, container DNS blocked), so no accurate pixel review or live site edits could be performed.
- Added **native gallery previous/next buttons** in PHP-rendered `tfv/configurator` stage with translatable ARIA labels and accessible 44px click targets, plus an unobtrusive **visible photo counter**. Buttons and counter stay hidden when there are fewer than two images/usable photos. JS syncs buttons with current image index, thumbnail selection, swipe, Undo/Reset and image-load error recovery; next/prev/keyboard navigation avoids known failed photo URLs. CSS uses TFV color tokens, focus-visible outlines and reduced-motion support. No new plugin dependency or hard-coded WordPress image URLs.
- Added **Gutenberg-editable gallery photo framing controls**: `imageFit` ('cover' default / 'contain' for full-car view), `imageRatio` (16:9 default / 3:2 / 4:3 desktop) and `mobileImageRatio` (2:1 default / 16:9 / 4:3 mobile). PHP uses strict value allowlists and passes values through safe TFV style variables. CSS mobile landscape with viewport height <=620px disables sticky photo visual so options remain reachable.
- Added Gutenberg native localized text overrides `prevImageText`, `nextImageText`, and `photoCountText`, enabling correct German buttons/counters even while site-8 `html[lang]` mismatch remains unresolved. These controls remain fully human-editable in the standard sidebar; localized defaults are provided.
- New JS/CSS and PHP render assertions verify overlay buttons, photo counter, navigation, broken-photo skipping, safe style values, native block attribute registration and German strings. **On exact current PR files: 50/50 isolated V8 mock checks passed (37 frontend, 7 CSS, 6 editor).** New PHP tests are written **but not run**, and this does **NOT** represent the standalone Node runner, PHPCS, PHP single/Multisite, WordPress editor round-trip, actual browser mobile QA or site-8 editability score. No GitHub Actions run has yet been claimed.
- Read private source manifest: **243 photos, 41 groups, 121 WordPress site-8 imported photo IDs, 122 source-only records** (not licensed/approved just because they appear in the manifest). Reviewed existing verified page inventory, **site 8** homepage ID 4, models ID 5, editorial 911 ID 6, vehicles ID 9, and configurators 193/194/195; created `docs/projects/porsche-nordzypern/SITE_UX_NEXT.md` (implementation blueprint, not a visual audit). Do not publish the private catalogue or substitute wrong trim photos.
- The full site and plugin release still requires verified **0.23.0 rollback ZIP**, code/WordPress/editor/real mobile testing and explicit authorized installer. **NO merge, NO plugin ZIP install, NO site-8 content edits; live network plugin last verified 0.23.0**.

## 2026-11-15 · Porsche photo retry, keyboard and PHP release-test repair (ChatGPT)

- Continued the **single draft PR #66** / Studio **0.23.1** candidate. User requested a long follow-on development pass. No site-8 WordPress writes, ZIP install, GitHub merge or additional PR. The TFV connector still resolves **Multisite root (Croatia Classic Tours)**, not Porsche site 8. Public website URL could not be retrieved through browser/search, so no live pixel or mobile Safari review was possible.
- **Photo failure usability:** after an image URL fails, its thumbnail is disabled and visually dimmed; queued clicks/keys on it do not reissue a known-bad URL. Prev/next, thumb arrows, Home and End keys skip failed URLs. One healthy photo remains usable; navigation controls hide if fewer than two valid images survive.
- **Recovery:** when all images in the selected verified gallery fail, a visible **Retry photo** control appears, with 44px touch target, focus styling and translatable Gutenberg-editable text `retryImageText`. It retries only the **current matching gallery**, without replacing a Carrera T/Macan GTS/Taycan exact photo with another trim. The button is hidden on standard no-photo states and after a successful selection. Gutenberg `imageLoadFailedText` also allows German page-specific error copy; default message now mentions retry.
- **CSS hidden fix:** `.tfv-cfg__image[hidden]{display:none}` added because the block's authored `display:block` would otherwise override the browser's native hidden display rule and reveal a broken image. Retry control has explicit `[hidden]{display:none}`.
- **Release-blocking PHP test fix:** `$tfv_config_type` registry variable was declared **after** multiple `T::ok( isset($tfv_config_type->attributes[...]) )` checks in `packages/studio/tests/php/test-render.php`. Moved the single `get_registered('tfv/configurator')` initialization ahead of every registered-attribute assertion. Wrote extra assertions for the registered retry/error-text controls and custom German copy. This order bug was not caught by JavaScript-only tests; do **not** claim PHP tests passed.
- **Exact new source V8 isolated regression:** frontend **41/41**, CSS **10/10**, Gutenberg editor **6/6** = **57/57 passed**, zero failures. PHP/static source order checks: declared before first use; attribute registration strings, frontend error copy wiring and CSS hidden override present. These are **not** Node CLI, PHP single/Multisite, PHPCS, browser/real iPhone, Gutenberg edit-save or on-site editability verification. Full `QA_0231.md` release gates and current **0.23.0 ZIP rollback** remain mandatory.
- Commits in this pass: `a211a34`, `ccedddf`, `7b20ca5`, `7c0647f` (broken thumbnail and Home/End); `6baab58`, `7769e77`, `4fd3d6f`, `dbebfb9`, `85de9a8`, `39c52b0`, `f44f361` (retry + hidden fix); `63864e0`, `320f0e8`, `8909881` (PHP test order + Gutenberg-localized image error). **Not merged; not live**.

## 2026-11-15 · Porsche full-long integrity pass: source, thumbnail and evidence (ChatGPT)

- **Single existing draft PR #66**, TFV Dynamic Studio **0.23.1**; user requested full long continuation. No new PR, merge, CI run, WordPress content write, ZIP install or theme change. Connected TFV WordPress site is still network root, **not Porsche site ID 8**. Website URL not reachable through web preview, so actual pixel/mobile editing and site-8 100/100 audit are not claimed.
- Gallery thumbnail network resilience: if the small thumb fails, try **the same photo's full-size source exactly once**; if it also fails, replace the broken icon with a **numbered visual placeholder** inside the existing accessible thumbnail button. This does not change the selected stage photo or substitute another trim. Added fake-DOM failure tests and matching CSS.
- Prototype safety: both `byCode` and failed-image URL dictionaries use `Object.create(null)` so editor codes or shared link parameters named `constructor`, `toString`, or `__proto__` cannot inherit JavaScript prototype members and crash model selection. Added regression tests for nonexistent reserved keys and valid editor codes using those names.
- PHP server-side image safety: `Components::config_images` now skips attachment entries with a missing/invalid full-size URL, and skips externally supplied URLs after `esc_url_raw` rejects them. Thumbnail URL falls back to a usable original. Added PHP render test for disallowed URL scheme plus valid HTTPS photo; **PHP runtime tests not executed**.
- Reviewed private `docs/projects/porsche-nordzypern/IMAGE_MANIFEST.json` directly: **243 records, 41 groups, 121 site-8 imported IDs, 122 source-only**. No repeated source URLs, duplicate imported media IDs, wrong site IDs or non-HTTPS source URLs. Found **real evidence gaps**: Macan GTS **203** explicitly has verified Carmine Red source; Macan **201/205** have unverified paint, **202** unverified exact upholstery, **200** no verification metadata. Carrera T **212/214** belong to the appropriate family but don't yet have individual verification metadata. Taycan **97/98/99** have manufacturer URL evidence for Oak/Frozen Blue/Shade Green. Model attribution does not equal exact color/interior match or commercial licence. See new private `MEDIA_EVIDENCE_GAPS.md`. **Did not change live photo mappings.**
- Added reusable Node test file `packages/studio/tests/js/porsche-manifest-integrity.test.mjs` with **6** source provenance assertions and one-command `npm run test:configurator` in `packages/studio/package.json`. Tests validate provenance metadata only, **not actual image pixels or licences**.
- **Exact branch V8 isolated test results: frontend 45/45, CSS 11/11, Gutenberg editor 6/6, private manifest 6/6 => total 68/68 PASS**, plus static PHP source inspection for invalid URL filtering, native editable retry text and PHP registry variable order. **Not run:** standalone Node CLI, PHP single/Multisite and PHPCS, native editor roundtrip, full MCP suite, real mobile/desktop browser, live site 8 editability, licence audit. Root AGENTS.md explicitly says **don't run final CI until user asks**. Keep draft PR until gates close.
- New source commits include `c8abb66`, `9bcec37`, `409595b`, `018b48f` (thumbnail resilience), `6be173a`, `eeffa75` (prototype-free lookup), `19ece94`, `83971fa` (PHP source guard), `2bcbee8` (manifest tests), `4b85ed6` (photo evidence report) and `9e60d05` (one-command suite). Site-8 and other multisite sites were not modified.

## 2026-11-15 · Porsche site 8 frontend polish asset (ChatGPT)

- User requested to remove recognisable **WordPress default underlines and square selection/focus boxes** from the Porsche demo. The connected TFV REST network manager's **read-only** `get-site` ability confirmed site-8 URL/path and the active **Twenty Twenty-Five** theme. The main TFV page editing connection still points to root site 1, and cannot edit site-8 Additional CSS.
- Authored site-8-only `docs/projects/porsche-nordzypern/UI_POLISH.css`, designed for the native site 8 `Appearance → Editor → Styles → Additional CSS` surface. It removes link/CTA/nav underlines and rectangular selected-state borders, retaining keyboard-visible focus rings and native radio states. It does **not** suppress Gutenberg editor selection boundaries.
- This is a **staged file**, not live website modification. No WordPress write, global CSS change or unrelated network site modification. Site 8 can apply it after a visual review without installing 0.23.1, because it styles the existing frontend selectors.
- Added 8 dedicated style validation tests and included them in the existing `npm run test:configurator` suite. Source-based checks, not visual browser tests.

## 2026-11-15 · Native site8 Navigation style deployed, Gutenberg soft-selection option staged (ChatGPT)

- Connected TFV Network Manager `get-global-styles` revealed existing site-8 CSS (12,587 bytes), which was **not modified**. Previewing a raw CSS append from `UI_POLISH.css` was blocked by the WordPress AI editability guard ("Nothing was changed ... hand-written site CSS / !important"). No workaround was used.
- Read original Porsche site-8 native header template part **238** (9,025 chars). It contained a `core/navigation` block with 24 `core/navigation-link` blocks and eight `core/group` blocks; no custom style attribute for text decoration.
- Safely updated **only** its native block's `style.typography.textDecoration` to `none` through `tfv-network/manage-page`, using an approved no-write preview, one-time confirmation and guarded WordPress revision. Live read-back verified **site 8**, native Navigation attribute, 24 links, eight groups and **all other template content identical**. Backup ID: `op20261115130736vqt3uo`. No other site, content, CSS, or plugin changed.
- In the same existing Studio **0.23.1 draft PR #66**, introduced a genuinely editable Gutenberg `tfv/configurator.selectionStyle` select: `classic` default and `soft` (rounded quiet choices/swatch/thumbnail dots). Invalid values safely fall back to classic. Added PHP assertions (unrun) and isolated CSS tests. **Not deployed**, do not add this attribute to live 0.23.0 blocks yet.
- Created `docs/projects/porsche-nordzypern/NATIVE_STYLE_POLISH.md` with live vs staged scope, human editor rollout and rollback. Relabelled `UI_POLISH.css` as **reference-only** to avoid another raw CSS write attempt. Real phone/desktop visual testing still missing. Continue full suite and note test totals once re-run.

## 2026-11-15 · Native polish source checks: 77/77 (ChatGPT)

- Exact draft PR branch re-fetched and tested in isolated V8. **77/77** passed: 45 frontend configurator, **12** CSS/mobile (including soft native selection), 6 Gutenberg editor, 6 Porsche private media integrity, 8 reference style checks. No errors. This is **not** official Node CLI, PHP single/Multisite, PHPCS, E2E browser, WordPress editor save/roundtrip or real iPhone QA.
- Static source checks confirm `selectionStyle` Gutenberg attr and sidebar field, strict PHP allowlist `classic|soft`, classic default preserved, PHP render assertions added but **not run**.
- Site8 template 238 live `core/navigation` no-underline attribute was saved and read-back verified. Rollback ID `op20261115130736vqt3uo`; screenshot/pixel verification pending.

## 2026-11-15 · Site 8 five live Gutenberg fixes and structural audit (ChatGPT)

- Used TFV Network Manager `list-pages`, `get-page`, `get-site` and `get-global-styles` to inspect **Porsche site 8** (16 published pages, `twentytwentyfive`). The network root was not modified.
- Found missing semantic H1 on pages **4 (home), 5 (modelle), 6 (911), 7 (Taycan)**; used guarded `manage-page` preview/confirm to update first existing native Gutenberg H2 to H1, keeping text/classes. Found WordPress-style underline Tabs on **5,6,9**; changed just their existing `tfv/tabs.variant` to `pills`, an installed Studio 0.23.0-supported editor option.
- Five live page updates, each response 200 and **full content read-back exactly matched** the proposed isolated block modifications. Rollback backup IDs: page5 `op20261115132702bogrda`, page6 `op20261115132711ompmcu`, page7 `op20261115132718vegtqm`, home4 `op20261115132726hmfiau`, page9 `op20261115132732xio7ga`. Header 238 older no-underline backup `op20261115130736vqt3uo`.
- Read-only audit confirms all **15 content pages** now each have exactly one H1, no duplicate id attributes in serialized page markup, no internal href to an unknown published slug, and existing home anchor target IDs exist. This is **not an HTTP, pixel or full accessibility validation**.
- Remaining issues: site 8 `en_US` locale despite German content; legal `Impressum`/`Datenschutz` pages absent on the 16 published-page list, though site is currently `public=0`; real browser visual/mobile QA; commercial photo rights. No speculative locale changes or legal draft publication.
- See `docs/projects/porsche-nordzypern/SITE8_LIVE_AUDIT_2026-11-15.md` for exact scope, backup IDs and verification. Existing PR #66 Studio 0.23.1 remains **draft/unmerged**; live network plugin **0.23.0**.

## Long QA: target-site locale read and footer reuse

- User requested another long Porsche site development pass. Read connected Network Manager source and live site-8 pages. Successfully ran **site-8-only `configure-language de` with guarded preview/confirmation**, backup **`op20261115140147ug4uqq`**, network language site assignments unchanged. TFV audit logs `ok`. However `get-site` still reports `en_US` because its `Core::site_info` reads root request's `get_locale` rather than target blog's `WPLANG`. The empty independent site `language` field is by design; don't equate it to a failed WPLANG change. In draft PR #66 patched `Core::site_info` to prefer `get_option('WPLANG') ?: get_locale()`, with a Multisite test on temporary independent `de_DE` site. **PHP tests / frontend html lang still NOT verified**.
- Site-8 footer architecture audit: template footer hidden by existing Global Styles CSS; per-page footer groups copied to all 15 pages (10 identical, four older CC BY credit variants and home unique). New `FOOTER_REUSE_AUDIT.md` shows native template-part migration plan preserving attribution, with **no production footer changes** until browser/mobile parity.
- Read-only QA of all site8 content: no empty links, `#` buttons, bad `target=_blank` rel, placeholder copy. Existing `tfv/tabs` JS already has aria-roles, arrow/Home/End/focus; no rewrite required. Native exact rule blocks exist on 911 193, Taycan 194 and Macan 195, making historic color-step source photos subordinate to exact rule fallback. No live image mapping or global CSS changed.
- Prior live Gutenberg H1 and Tabs fixes remain intact; Studio 0.23.1 and per-configurator soft-selection still draft and not installed. Localized labels and legal publication readiness remain pending real site8 visual browser test.

## 2026-11-15 · Legal drafts and site8 header nav verification (ChatGPT)

- Continued user-requested site-8 improvement pass. Guarded Network Manager `manage-page create` created **native Gutenberg-only unpublished drafts**, **Impressum page 340** (`impressum`, backup `op20261115142245uxfzip`) and **Datenschutzerklärung page 341** (`datenschutz`, backup `op20261115142251t08pvo`). Read-back verified **exact serialized content and draft status**. No publication, menu/footer link mutation or invented operator/contact/GDPR details. Working content explicitly lists missing legal and technical facts for later review.
- Read live header template part **238**: three intentional accessible nav groups (**Hauptmenü** overlay always 15 links, **Schnellzugriff** desktop-only 2, **Modelle** secondary menu 7), each with its own ARIA label. Repeated destinations across distinct UI navigation sections **not a bug**; no deletion.
- Footer remains duplicated, no migration touched. `verify-site` network ability returned 409 because no migration manifest exists for independent site8; public URL isn't accessible through the open web inspection tool. Do not claim visual/mobile checks or official editability score. Read-only structural analysis continues via Network Manager.
- See `docs/projects/porsche-nordzypern/LEGAL_DRAFTS_AND_NAV_AUDIT.md` for content, IDs, rollback and limits. PR #66 remains sole draft; no merging or Studio 0.23.1 install.

## 2026-11-15 · WordPress legal drafts and all-three native nav menus (ChatGPT)

- User requested continued site improvements. Read-only source checks showed site 8 published page inventory had **no Impressum/Datenschutz**, and header template 238 contains **three intentionally separate aria-labelled Navigation blocks** (15 main overlay links, two desktop shortcuts, seven model shortcuts).
- Used TFV Network Manager `manage-page create` preview/confirmation to create **unpublished core Gutenberg drafts**: Impressum page 340 `impressum`, rollback `op20261115142245uxfzip`; Datenschutz page 341 `datenschutz`, rollback `op20261115142251t08pvo`. Both verified by full read-back, status `draft`, no fictional operator/address/privacy practices, not linked to published pages. Legal suitability remains subject to real facts and jurisdiction.
- Another preview-guarded change on site8 header template part **238** set missing native `core/navigation.style.typography.textDecoration=none` in Schnellzugriff and Modelle, completing all 3 groups. Full content exact read-back verified **24 unchanged links, eight groups**, all other blocks identical. Backup `op20261115142420hr1tcx`. No global CSS, page, images, other network site changes.
- Source-level check of `packages/studio/src/modules/slider.js` found reduced-motion-aware autoplay control already implemented; do not duplicate UI logic unless browser QA demonstrates a defect. Footer remains untouched (see `FOOTER_REUSE_AUDIT.md`). Real browser/site8 editability test and Studio 0.23.1 PHP/Node/Multisite CI release gates still outstanding.

## 2026-11-15 · Footer Design Lab page 343 and safe Synced Pattern path (ChatGPT)

- User requested continued site improvement and planned footer consolidation. Inspected original page5 footer and legacy page10/11/12/13 footers. Created **native Gutenberg-only unpublished site8 draft page ID 343, slug `footer-design-lab`** via TFV Network Manager `get-sync-preview`→`manage-page`. Title `INTERNE VORSCHAU | Footer Design Lab`, backup **`op20261115143916ahrve0`**, saved draft content exact read-back.
- Its footer group keeps existing `pk-footer` design/classes and Newsroom/AI independent-concept caveats while incorporating former page10/11/12/13 **Kai xzzrs CC BY 4.0** attribution, cautiously conditional on actual image use. Draft only; no published footer/page/header/Global Styles changed. Checked block comment nesting/JSON and div balance of pilot + 3 existing pages.
- WordPress **Synced Patterns**, created in site-8 editor via footer Group → **Create pattern** with **Synced on**, are more appropriate than immediately enabling a hidden global template-part footer. Then pilot replacing the last Group on page 11 with synced instance, verify screenshots/mobile and source credits, expand carefully. Current site8 MCP only creates draft `page`, not `wp_block` synced pattern; DO NOT write to root site1 using root-scoped block tools. WordPress guidance: https://wordpress.org/documentation/article/reusable-blocks/.
- Documentation updated: `docs/projects/porsche-nordzypern/FOOTER_REUSE_AUDIT.md` and `QA_0231.md`. Studio 0.23.1 PR #66 remains draft; no merge/deploy/new CI. More exact photo/browser/legal checks remain outstanding.

## 2026-11-15 · Site8 footer lab, three live image-ALT corrections and source gaps (ChatGPT)

- Continued user-requested Porsche site maintenance on **site8 only**. Read native WordPress page5/footer plus legacy page10/11 credits. Created Gutenberg **draft page343**, `footer-design-lab`, with preview/confirmation and rollback **`op20261115143916ahrve0`**. Read-back exact, core block nesting/JSON valid, both Newsroom and CC BY 4.0 credits present. No published footer changed and no synced pattern was created. WordPress documentation recommends converting selected footer group to a **Synced Pattern**; after editor visual preview pilot on Service page11 with rollback. Main-site scoped WP pattern tools MUST NOT be used on site8.
- Media audit of published site8 pages found **six referenced IDs absent from the separate IMAGE_MANIFEST.json**: 69/73/74/92/93/94. These are **inventory provenance gaps, not known 404s**. No missing ALT in saved `images` arrays. Reference `MEDIA_USAGE_GAPS.md` for image roles and evidence limitations.
- Found and fixed three **live Gutenberg hero imageAlt inconsistencies**, all via guarded `manage-page` preview/confirm and complete serialized content read-back: Taycan page7 Turkish→German (backup `op20261115144256kwgi5f`), 911 page6 `coupe`→`Coupé` (backup `op202611151443031zpiti`), Modelle page5 media69 exact Carrera 4S claim→consistent 911 Kyrenia concept description (backup `op202611151443097wsa6f`). Exact image pixels/media provenance still need review; no photo/media file changed.
- New media audit documentation committed to the **same draft PR #66**, no new PR or merge. Installed plugin remains **0.23.0**, Studio 0.23.1 branch source still not deployed. Full PHP/WordPress/PHPCS, browser screenshot, Gutenberg editor save and licensing gates still outstanding.

## 2026-11-15 · Studio 0.23.1 installed on production (Claude)

- Owner asked to install PR #66. **Installed 0.23.1** network-wide at ~**2026-11-15 15:31 UTC** over 0.23.0 (`wp_install_plugin`, `force:true`, SHA-256 `73e7bebffea85fb17dc6c38281a111c589ccd5a1a9b7c5033af9f85fbae2fe9a`, verified). Built from PR #66 commit `752a028`; **PR #66 not merged** (still draft).
- Release blockers found and fixed in `752a028`: editor photo picker flagged hand-typed codes ("Carrera T", "Weiß") as unknown and left them unticked although the frontend matched them (now normalised); 92 PHPCS violations in changed PHP; three JS tests failed on cross-realm `deepEqual`; PHP render test looked for an unescaped umlaut inside JSON.
- Tests: JS `npm run test:configurator` 77/77; PHP single 1644/1644, Multisite 1913/1914 (only Easy MCP missing locally; network-manager locale test needs an installed de_DE pack — a stub .mo was added locally); PHPCS clean; editor tree 20 cases/147 blocks valid; Gutenberg picker shows step → option checkboxes and ticks normalised codes, no warnings; Chromium desktop: legacy 911/Taycan/Macan rules 36/36, photo matching 10/10; mobile 390 px touch: thumbnail strip visible, alt text in thumb names, live region, swipe left, vertical scroll ignored, single-photo swipe, colour switch, Undo, focus ring — 10/10.
- Live: site 8 editability 100/100 before and after; configurator pages 193/194/195 and sites /, /de, /lab, site 8 home load without errors; network health OK. No live in-browser click test (Chrome extension unavailable).
- Rollback: reinstall `dist/tfv-dynamic-studio-0.23.0.zip` from branch `deploy/studio-0.22.1-zip` with `force:true`.

## 2026-11-15 · Plugin 0.23.1 installed; three site8 soft configurators and German UI copy LIVE (ChatGPT)

- Network plugin `TFV Dynamic Studio 0.23.1` verified **network-active** via `wp_list_plugins`. `tfv/configurator.selectionStyle` native Gutenberg attr independently confirmed registered server-side with classic default. The GitHub PR #66 remains **draft/open** and need not be assumed merged just because the ZIP is installed.
- Updated **Porsche site8 only** published configurator pages **193 (911), 194 (Taycan), 195 (Macan)**, exact parent Gutenberg block attr `selectionStyle:'soft'` via guarded preview/confirmed writes with independent rollback IDs **`op20261115153604krrzah`**, **`op20261115153611d6vb3g`**, **`op20261115153619xjbqls`**. Full serialized WP content matched target, other blocks and photo rules preserved.
- New 0.23.1 gallery UI fields localized to native DE on all 3 pages (photo count, next/prev picture, retry, image-load error, empty-photo notice), backups **`op20261115153800rfn2rw`**, **`op20261115153810nzzty8`**, **`op20261115153818whyxap`**. Verified exact content and published state. Final source QA: **69 options + 8 exact photo rules** across pages; 5 steps each; source block markup balanced and all image rule match IDs / ALT nonempty.
- **IMPORTANT blocked locale persistence:** pre-write `get-site.locale=tr_TR`; guarded `configure-language de` preview succeeded and operation returned HTTP 200 + backup `op20261115153518uf5zaj`, but new `get-site.locale` still **tr_TR** (DE/EN/FR/HR language assignments unaffected). This **is not a verified fix**; investigate actual site8 `WPLANG` and filters before more writes. Explicit DE gallery texts avoid the new UI falling back to TR, but do not correct `html[lang]` or admin settings.
- Connected main WordPress site health: 18 good, 3 recommended, **0 critical** (not a site8 visual/browser check). Real browser screenshots inaccessible in this chat. Site8 edits were page/content attribute updates, no handwritten CSS, photo replacement, source code changes, PR merge or plugin upload. Detailed read-back and future checks: `docs/projects/porsche-nordzypern/LIVE_0231_ACTIVATION_2026-11-15.md`.

## 2026-11-15 · Major Porsche UX release and per-site locale guard (ChatGPT)

- **LIVE, Porsche site8, page ID 8 `/konfigurator/`:** Found the overview's published text falsely claimed that a TFV Nexus Configurator Gutenberg block did not exist and a full selection could not be shared. The installed `tfv/configurator` block already updates URL state with `window.history.replaceState`, and `Link kopieren` copies that URL. Replaced two stale core paragraphs with a **native responsive three-step TFV card grid**: model choice, options/photos, shareable link, backed by a genuine no-prices/no-order disclaimer. Gutenberg preview→write guarded and exact WordPress content read-back; page stays published, old model cards, links and contents preserved. Rollback **`op20261115163125nwnq4o`**. Confirmed live registered block attributes and PHP card rendering of inline badges on image-free cards; **no browser visual test**.
- **SOURCE ONLY in existing PR #66, not installed:** new network-admin/read-only `get-locale-diagnostics {site_id}` exposing only raw target blog WPLANG, filtered effective option, cached get_locale, network default and option filter activity. `configure-language` now refuses false success when effective locale is wrong or language marker fails, with HTTP 409 and a backup ID for manual review, no unsafe automatic rollback under an option filter. Added Multisite PHP tests for independent blog, pre_option filter simulation, raw/effective discrepancy and fail-closed response. **Real PHP/Multisite tests NOT RUN; source structural checks 12/12, not a runtime substitute.** Current site8 locale remains **`tr_TR`** and root language assignments unchanged.
- Full details, accurate live-vs-staged scope, rollback and QA gaps: `docs/projects/porsche-nordzypern/BIG_IMPROVEMENTS_2026-11-15.md`. No merge, CI, plugin update or site8 global CSS change. Installed plugin remains 0.23.1; PR #66 currently open (check whether marked ready or draft before touching it).

## 2026-11-15 · Site-specific synced footer creator staged and Footer Lab editor improved (ChatGPT)

- User asked to keep developing. Built new **site-scoped native Gutenberg reusable-pattern module** `packages/studio/includes/network/class-pattern-sync.php` into existing **draft PR #67**, with `list-synced-patterns` read-only and `create-synced-pattern` preview/confirm operations, safe `wp_block` creator, exact top-level `core/group` extraction by class, 20 KB max, no Custom HTML, linked patterns or unsafe inline script markup, source SHA and duplicate slug guards, rollback refusing to remove a pattern already referenced by other WordPress posts, and WordPress original blog-context restoration. Registered in `class-abilities.php`/`class-operations.php`; integrated disposable Multisite test cases for preview purity, real `wp_block` creation, duplicate, reference guard and rollback. **Source invariant checks 17/17 pass; PHP lexical bracket/comment/quote checks clean; actual php -l, Multisite runtime and PHPCS not run, no merge/deploy.** All changes await validated future plugin release (possibly 0.23.2).
- Site8 **draft** Footer Design Lab page **343** got its single native core/footer Group's editor List View `metadata.name = "Gemeinsamer Footer | Entwurf"` using site8-scoped guarded preview/update, **backup `op20261115172930y56luy`**, exact full content read-back, all five links and draft status preserved. **No synced pattern is live or created in WordPress yet, no published footer was touched.**
- Full design/migration/verification procedure: `docs/projects/porsche-nordzypern/SYNCED_FOOTER_IMPLEMENTATION.md`. Real desktop/tablet/mobile comparison, Gutenberg edit roundtrip, compliance source attributions, site8-scoped editability and WordPress Multisite release gates remain outstanding.

## 2026-11-15 · Footer pattern safety hardened and model-gallery claims fixed (ChatGPT)

- More safeguards staged on the *same* open draft PR #67, no merge or deployment: `Pattern_Sync::restore` now refuses to trash content changed by a customer after its original backup (SHA/title/slug/status comparison), denies incomplete snapshots and in-use patterns, and returns `WP_Error` when WordPress Trash fails instead of false success. New pattern creation verifies exact stored content/title/slug after WordPress insert filters and rejects/cleans up unexpected mutations. Recursive validation requires all nested block types to be registered and rejects Custom HTML, Classic, shortcode, nested reusable and unsafe script-based blocks. Disposable WordPress test scenarios added for all, but **real PHP/Multisite tests unrun**.
- Additional **LIVE, site8-only** guarded native paragraph copy edits on pages 193, 194, 195: the editorial Porsche Newsroom gallery is now accurately labelled fixed/static, while the configurator has limited option-specific matching images with fallback for others. Backups: 911 `op20261115190430mjhifm`, Taycan `op20261115190437npcwzq`, Macan `op20261115190444pjxjdc`. Exact full Gutenberg readback verified, no image or image rule changed.
- WordPress official 2026 documentation calls global site structure such as a footer a **Template Part**, whereas a Synced Pattern syncs reused blocks. For our site8 existing copied Groups, the pattern remains an incremental migration path; a final template-part conversion needs the global footer CSS and rendered layout checked first. Source: https://wordpress.org/documentation/article/comparing-patterns-template-parts-and-reusable-blocks/. Draft pattern creator **not deployed**; Studio still **0.23.1**, site8 `tr_TR` mismatch still unresolved.

## 2026-11-15 · Studio 0.23.2 installed on production (Claude)

- Owner asked to install PR #67. **Installed 0.23.2** network-wide at ~**2026-11-15 19:07 UTC** over 0.23.1 (`wp_install_plugin`, `force:true`, SHA-256 `957920609c542ea89e8837b4bbdabb3563360fa1625dcf4e9925cf872b2748b9`, verified). Built from commit `97ad49b` (code = `a242d7c` + PHPCS fixes + version bump; later commits up to `f00be1f` were docs only). **PR #67 not merged** (draft).
- The PR's own release gate ("PHP, Multisite, PHPCS, editor not run") is now covered: PHP single 1644/1644, Multisite 1953/1954 (only Easy MCP missing locally; includes the new locale and synced-pattern scenarios), JS 77/77, PHPCS clean (two intentional direct DB reads annotated), editor tree valid, configurator Chromium desktop/mobile regressions all pass.
- Live: site 8 editability 100/100 before and after; configurator pages and /de, /lab load; network health OK. New abilities `tfv-network/get-locale-diagnostics`, `list-synced-patterns`, `create-synced-pattern` are registered (Abilities REST list) but **not yet exposed as MCP tools** — an admin must enable them in Easy MCP AI › Tools before the site-8 tr_TR locale diagnosis or footer pattern pilot. No synced pattern created, no live content changed by this install.
- Rollback: reinstall `dist/tfv-dynamic-studio-0.23.1.zip` from branch `deploy/studio-0.22.1-zip` with `force:true`.
