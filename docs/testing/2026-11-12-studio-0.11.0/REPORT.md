# TFV Dynamic Studio 0.11.0 (platform modules merged in) – test results, 2026-11-12

Branch: `claude/serene-cannon-vigem4`. The former TFV Nexus plugin is gone; its modules are part of Studio. tfvtech.art was only read (plugin list, versions); nothing was installed or changed there.

## Local, disposable sites

WordPress 7.1.4, PHP 8.3.6, SQLite, Twenty Twenty-Five, Easy MCP AI 2.4.1, Chromium (Playwright).

| Suite | Result |
|---|---|
| Studio PHP tests incl. the platform tests (`tests/php/run.php`), single site | **1466 assertions passed, 0 failed** |
| Same, Multisite (plugins network-active) | **1693 assertions passed, 0 failed** |
| Same, single site, plugin installed from the built `tfv-dynamic-studio.zip` (273 files, 1.7 MB) | **1460 assertions passed, 0 failed** |
| Platform tests alone (`run.php platform`) | 169 assertions |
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

## Second round, 2026-11-13

### Updating an older Studio in place, with Kadence Blocks active

The case the live site is in: an older Studio is active, Kadence Blocks 3.9.0 next to it, and the plugin files are replaced by 0.11.0. Old version: Studio 0.10.0, built from `main` of `furesat/tfv-dynamic-studio`. Before the update a tour-operator kit was installed and published (eight pages, header, footer, menu, front page), two design tokens were overridden, a tour was added to the collection, and a page made of Kadence row, columns and heading with a TFV hero inside was created. A script recorded the rendered HTML of all nine pages, the design and settings options, the front page, the template parts, the global stylesheet, the audit score and Easy MCP AI's ability list; then the plugin folder was replaced and the same script ran again.

| Check | Single site | Multisite, second site |
|---|---|---|
| Rendered HTML of the nine pages | identical | identical |
| Stored content of the nine pages | identical | identical |
| Design tokens, settings, front page, template parts, global stylesheet | identical | identical |
| Collection entries | identical | identical |
| Editability score | 100 before and after | 90 before and after (a finding that was on that test site already) |
| Easy MCP AI's enabled abilities | unchanged: the update opened nothing | unchanged |
| TFV blocks | none removed, none added | same |
| Abilities | none removed, seven added | same |
| PHP warnings/notices | none | none |
| Studio PHP tests after the update | 1460 passed (after removing the seeded kit; the suite expects a clean site) | 1687 passed |

Kadence content and the platform modules: the lint has no finding on the Kadence page, the guard does not flag a general write of it, `edit-block-tree` works inside Kadence columns, `name-sections` names the Kadence row from the heading in it.

Still different from the live site: its Studio reports 0.10.1 with a file date that is older than the 0.10.1 made in this repository, so it is a build this test did not have; and the live database is MariaDB.

### One rule set for the lint and the audit

`Guard\Content_Lint` no longer has rules of its own. `Editability::content_findings()` holds them; the audit uses it for saved posts and the lint for markup that is about to be written. The audit gained the four rules only the lint had (`<style>`, `<script>`, `!important` in content, per-block CSS, hard-coded colours in block styles); the lint now also reports the audit's image, alt text, shortcode and inactive-block findings, without stopping a write for them. All library patterns and kits still score 100.

## What changed for an agent

- Tool names: `wp_ability_tfv_nexus_*` became `wp_ability_tfv_studio_*`; the start skill is `tfv-studio`.
- The platform abilities now go through Studio's ability system: input validation (`tfv_invalid_input`), `site_id` on Multisite, audit log entries for writes, REST fallback.

## Not tested

- PHP 7.4 at runtime, WordPress 6.9–7.0.
- Multisite on MySQL/MariaDB (Multisite ran on SQLite, MySQL on a single site), including the in-place update.
- Updating the exact Studio build that runs on the live site (it is not in either repository under that file date).
- OAuth connection from ChatGPT or Claude.
- Studio's remaining Playwright suites (`tests/e2e/run.mjs` and others).
- Any installation on tfvtech.art.
