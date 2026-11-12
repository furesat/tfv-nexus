# TFV Dynamic Studio 0.11.0 (platform modules merged in) – test results, 2026-11-12

Branch: `claude/serene-cannon-vigem4`. The former TFV Nexus plugin is gone; its modules are part of Studio. tfvtech.art was only read (plugin list, versions); nothing was installed or changed there.

## Local, disposable sites

WordPress 7.1.4, PHP 8.3.6, SQLite, Twenty Twenty-Five, Easy MCP AI 2.4.1, Chromium (Playwright).

| Suite | Result |
|---|---|
| Studio PHP tests incl. the platform tests (`tests/php/run.php`), single site | **1460 assertions passed, 0 failed** |
| Same, Multisite (plugins network-active) | **1687 assertions passed, 0 failed** |
| Same, single site, plugin installed from the built `tfv-dynamic-studio.zip` (273 files, 1.7 MB) | **1460 assertions passed, 0 failed** |
| Platform tests alone (`run.php platform`) | 163 assertions |
| Live MCP through Easy MCP AI (`tests/mcp/platform.mjs`) | **30 passed, 0 failed** |
| Block editor validation of the block tree tools (`tests/e2e/tree-markup.php` + `tree-editor.mjs`) | **19 cases, 141 blocks, all valid** |
| Admin screen TFV Studio → MCP & Guard in Chromium: open, change profile and a module, save, restore | works, no PHP notices, no JS errors |
| PHPCS (WordPress + PHPCompatibilityWP 7.4+) | clean |
| ESLint (`wp-scripts lint-js src`) | clean |
| PHP warnings/notices in `debug.log` | none |

## Hosted trial site (MySQL 8.0, PHP 8.5, nginx, Twenty Twenty-Three)

The site ran the Nexus suite ZIP (Nexus 0.6.0 with bundled Studio 0.10.2) and a home page built for a brief. Switch to the merged plugin:

| Step | Result |
|---|---|
| Deactivate TFV Nexus, upload `tfv-dynamic-studio.zip`, activate Studio 0.11.0, delete TFV Nexus | done through the normal Plugins screens and REST API |
| Frontend after the switch | 200, same page height on desktop and mobile, 11 TFV blocks, no failed request, no JS error |
| Design tokens, collections, media, section names | unchanged (Studio's own options and content; nothing was migrated) |
| TFV Studio → MCP & Guard: profile `build` saved again | saved, no PHP notices |
| `audit-editability`, whole site | **100 / 100** |
| Live MCP suite | **30 passed, 0 failed** |
| Home page in the block editor | 47 blocks, none invalid |
| Card links and hero ghost button colours (0.10.2 fix) | still correct |

The ability profile had to be saved again because the Nexus-era option names (`tfv_nexus_*`) are not read by Studio. Nexus was never installed on a production site, so no migration code was written for them.

## What changed for an agent

- Tool names: `wp_ability_tfv_nexus_*` became `wp_ability_tfv_studio_*`; the start skill is `tfv-studio`.
- The platform abilities now go through Studio's ability system: input validation (`tfv_invalid_input`), `site_id` on Multisite, audit log entries for writes, REST fallback.

## Not tested

- PHP 7.4 at runtime, WordPress 6.9–7.0.
- Multisite on MySQL/MariaDB (Multisite ran on SQLite, MySQL on a single site).
- Kadence Blocks next to the platform modules.
- Updating a site that runs an older Studio in place (the trial site ran Studio only as a bundled copy; the local sites ran the development checkout).
- OAuth connection from ChatGPT or Claude.
- Studio's remaining Playwright suites (`tests/e2e/run.mjs` and others).
- Any installation on tfvtech.art.
