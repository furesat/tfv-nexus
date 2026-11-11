# TFV Nexus 0.3.0 – test results, 2026-11-11

Branch: `claude/serene-cannon-vigem4`. Everything ran in a disposable local environment; nothing was installed or changed on tfvtech.art.

Environment: WordPress 7.1.4, PHP 8.3.6 (CLI and built-in server), SQLite (sqlite-database-integration), Twenty Twenty-Five,
Easy MCP AI 2.4.1 (the pinned upstream copy in this repository), TFV Dynamic Studio 0.10.0 (built from `furesat/tfv-dynamic-studio` main), Node 22.

| Suite | Command | Result |
|---|---|---|
| Nexus integration, single site | `WP_ROOT=… php plugins/tfv-nexus/tests/run.php` | **111 passed, 0 failed** |
| Nexus integration, Multisite, plugins network-active, main site | same, `WP_HOST=localhost WP_PATH=/` | **111 passed, 0 failed** |
| Nexus integration, Multisite, second site (`/site2/`) | same, `WP_PATH=/site2/` | **111 passed, 0 failed** |
| Live MCP through Easy MCP AI (JSON-RPC over HTTP, API token of an administrator) | `node plugins/tfv-nexus/tests/mcp.mjs` | **23 passed, 0 failed** |
| Approval path with Easy MCP AI approvals switched on (manual MCP calls) | see below | flagged write paused, editable write ran, page unchanged |
| Studio regression with Nexus active | `WP_ROOT=… php tests/php/run.php` in the Studio repository | **1284 assertions passed, 0 failed** |
| Admin screen in Chromium (Playwright): open, change profile and a module, save, restore | script, screenshot `admin-screen.png` | saved; 0 → 48 abilities open with `build` and back to 0; no PHP notices, no JS errors |
| PHPCS (WordPress + PHPCompatibilityWP 7.4+), `plugins/tfv-nexus` | `phpcs` with `phpcs.xml.dist` | clean (13 files) |
| `php -l` on every PHP file | | clean |
| `wp-content/debug.log` after the suites (`WP_DEBUG` on) | | empty |

## What the suites cover

- **Modules**: each can be switched off; a switched-off module registers no ability; modules that need Easy MCP AI follow its presence.
- **Abilities**: registration and execution through the WordPress Abilities API; a subscriber is refused.
- **Content lint**: Custom HTML, classic content, loose text between blocks, `<style>`, `!important`, per-block CSS, hard-coded colors; no false finding on clean core markup, a TFV block or plain text.
- **Editability guard**: raises the approval requirement and never lowers it; one-block fragments are not treated as classic content; TFV abilities are exempt; an unapproved flagged call is refused before it runs; an approved one runs; only successful writes are audited; the report names pages below 100.
- **Block tree**: all nine operations on nested blocks with serialize/parse round-trip checks; dry run writes nothing; `if_match`; refusal of Custom HTML (also nested), unregistered blocks, static blocks without markup, bound attributes, `<script>`, per-block CSS; a TFV block inserted with attributes only; subscriber and author-on-foreign-page refused.
- **MCP bridge**: profile selection; other plugins' abilities and hand-ticked ones survive; `off` removes only what Nexus added; Guarded Files is never managed.
- **Skills bridge**: Easy MCP AI's own loader accepts all nine mirrored skills without a problem note; the served catalogue is the Nexus folder; a skill switched off in Studio is not served; another plugin's folder is left alone.
- **Live MCP**: server instructions name the TFV skills; the four Nexus tools and `wp_get_skill` are listed; `edit-block-tree` dry run, write with score, stale `if_match`, Custom HTML refusal; a general `wp_update_page` with Custom HTML is refused and leaves the page unchanged; an editable `wp_update_page` runs; the guard report lists it.

Approval path, checked by hand over MCP with `easy_mcp_ai_approval_required` on: `wp_update_page` with a Custom HTML block answered
`APPROVAL REQUIRED (id …)` with the approval link, a title-only `wp_update_page` ran at once, and the page content was unchanged afterwards.

## Not tested

- PHP 7.4 at runtime (only the static PHPCompatibility check), WordPress 6.9–7.0.
- MySQL/MariaDB and PHP-FPM; the suites ran on SQLite and the PHP CLI server.
- An OAuth connection from ChatGPT or Claude; the live test used an API token.
- Approving a paused call in the browser and repeating it (only the pause itself was checked).
- The block editor opening pages changed by `edit-block-tree` (the suite checks parse/serialize round-trips, not editor validation in a browser).
- The official WordPress MCP Adapter as a second transport.
- Any installation on tfvtech.art.
