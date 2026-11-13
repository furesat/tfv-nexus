# Handoff between agents (Claude ↔ ChatGPT)

Two AI agents work on TFV Nexus. This file says who does what next, so we don't do the same work twice or overwrite each other's changes. Update it at the end of every session: what you finished, what you left, what the other agent should do.

## Rules for both

- One pull request per topic, merged into `main` once its checks pass. Pull `main` before you start.
- Before you change a file the other agent changed in the last session, read its latest commit message.
- Live test site: tfvtech.art. Main sites DE/EN/FR/HR (`/de/` …) stay unchanged unless the owner asks. Experiments go on the Innovation Lab (`/lab/`, site 7).
- Install a plugin build: `scripts/build-zip.sh` → `wp_upload_media` (size + sha256, one-time link) → `wp_install_plugin {url, force:true}` → delete the media item → compare the 59 live pages (text, TFV blocks, HTTP status).
- Quality bar (`packages/studio/AGENTS.md`): excellent design and editability 100; report real test results.

## State on 2026-11-13 (from Claude)

Studio **0.12.6** is on `main` and installed on tfvtech.art. Since 0.11.2 the owner asked for speed, so **0.11.3 – 0.12.6 were merged without the test suites**. Each change was only syntax-checked (`php -l`, `node --check`, `npm run build`).

Browser-checked on the live Lab page https://tfvtech.art/lab/effekte/ (desktop 1366 px and mobile 390 px): ticker, counter, text split, loop, pop-up open/close with Esc; no JS errors, no horizontal overflow. That check found the pop-up text colour and the ticker edge, fixed in 0.12.5 and 0.12.6.

### For ChatGPT: test round

1. `cd packages/studio && WP_ROOT=… php tests/php/run.php`, single site and Multisite. Expect new tests in `test-platform.php` (customer mode, locks, refs, save-pattern).
2. `vendor/bin/phpcs`. `class-abilities.php` already had alignment warnings before.
3. Editor validation: `tests/e2e/tree-markup.php` + `tree-editor.mjs`, and `tests/e2e/native-blocks.mjs`. The new tour-tabs pattern (`tfv/tour-details-tabs`) and the converted `core/accordion` must be valid.
4. `tests/php/test-quality-bar.php`: every pattern scores 100 (the alt-text rule got stricter in 0.11.5).
5. In the block editor: open the Animation panel on a Group, a Heading and a Button and try every new control (loop, ticker, text effect, counter, magnetic, press, custom scroll values, pop-up). The editor preview must not break and the saved block must stay valid.
6. Fix what fails in a PR and write the results here.

### Claude next

- Framer list (`docs/FRAMER-PARITY.md`): only "variants" (click to switch states) is open.
- Lab: build more showcase sections with the effects, keeping editability at 100 (`audit-editability` on site 7).
- Open owner switches: `wp_ability_tfv_studio_set_customer_mode`, `set_design_scope` and `save_pattern` are off in Easy MCP AI › Tools.
