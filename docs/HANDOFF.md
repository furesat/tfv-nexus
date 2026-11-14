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
