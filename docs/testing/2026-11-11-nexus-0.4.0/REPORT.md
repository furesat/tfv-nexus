# TFV Nexus 0.4.0 – test results, 2026-11-11

Branch: `claude/serene-cannon-vigem4`. Disposable local environment only; nothing was installed or changed on tfvtech.art.

Environment: WordPress 7.1.4, PHP 8.3.6, SQLite, Twenty Twenty-Five, Easy MCP AI 2.4.1, TFV Dynamic Studio 0.10.0, Node 22, Chromium (Playwright).

| Suite | Result |
|---|---|
| Nexus integration, single site (`tests/run.php`) | **138 passed, 0 failed** |
| Nexus integration, Multisite, main site | **138 passed, 0 failed** |
| Nexus integration, Multisite, second site | **138 passed, 0 failed** |
| Live MCP through Easy MCP AI (`tests/mcp.mjs`) | **26 passed, 0 failed** |
| Block editor validation of `edit-block-tree` output (`tests/editor-markup.php` + `tests/editor.mjs`) | **15 cases, 102 blocks, all valid** |
| Studio PHP tests with Nexus active | **1284 assertions passed, 0 failed** |
| PHPCS (WordPress + PHPCompatibilityWP 7.4+) | clean |
| PHP warnings/notices in `debug.log` after the suites | none (only the expected refusals that Easy MCP AI logs under `WP_DEBUG`) |

## New in 0.4.0 and how it was checked

- **Batch** (`ops`): four operations saved as exactly one revision; later operations see the result of earlier ones; a batch with one bad operation saves nothing and names the failing operation; dry run; limits (empty, more than 50). Also over live MCP.
- **`customize-template`**: saves the editable copy of the theme's header, WordPress then serves it with identical content and the same area; a second call returns the same copy; `edit-block-tree` changes it and the change is served; an editor is refused; deleting the copy restores the theme file; unknown and malformed IDs are refused.
- **Lint of the real result**: the editability check now runs on the content the operations produce, not on an approximation of the arguments.
- **Editor validation** (new suite): every operation's output is parsed by the block editor in Chromium. It found a defect in the ported Block MCP code: `wrap-in-group` wrote `wp-block-core-group`, which the editor rejects for core blocks. Fixed to `wp-block-group`; recorded in `THIRD-PARTY-NOTICES.md`.
- **Schema**: every input property now has a type; the three PHP warnings from `rest-api.php` seen during the first live run are gone.

## Not tested

- PHP 7.4 at runtime, WordPress 6.9–7.0, MySQL/MariaDB, PHP-FPM.
- OAuth connection from ChatGPT or Claude (API token used).
- Approving a paused call in the browser and repeating it.
- `customize-template` on page templates (`wp_template`) and on themes other than Twenty Twenty-Five; only the header template part was exercised.
- Visual check of pages in the Site Editor after template edits (markup validity was checked, not rendering).
- Any installation on tfvtech.art.
