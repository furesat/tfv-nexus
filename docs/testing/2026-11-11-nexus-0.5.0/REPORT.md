# TFV Nexus 0.5.0 – test results, 2026-11-11

Branch: `claude/serene-cannon-vigem4`. Disposable local environment only; nothing was installed or changed on tfvtech.art.

Environment: WordPress 7.1.4, PHP 8.3.6, SQLite, Twenty Twenty-Five, Easy MCP AI 2.4.1, TFV Dynamic Studio 0.10.0, Node 22, Chromium (Playwright).

| Suite | Result |
|---|---|
| Nexus integration, single site (`tests/run.php`) | **164 passed, 0 failed** |
| Nexus integration, single site, plugin installed from the built `tfv-nexus.zip` | **164 passed, 0 failed** |
| Nexus integration, Multisite, main site | **164 passed, 0 failed** |
| Nexus integration, Multisite, second site | **164 passed, 0 failed** |
| Live MCP through Easy MCP AI (`tests/mcp.mjs`) | **30 passed, 0 failed** |
| Block editor validation (`tests/editor-markup.php` + `tests/editor.mjs`) | **19 cases, 141 blocks, all valid** |
| Studio PHP tests with Nexus active | **1284 assertions passed, 0 failed** |
| PHPCS (WordPress + PHPCompatibilityWP 7.4+) | clean |
| PHP warnings/notices in `debug.log` after the suites | none |

## New in 0.5.0 and how it was checked

- **`insert-pattern`**: a registered pattern is inserted at a position as editable blocks; a pattern with Custom HTML is refused; unknown pattern, bad position and stale `if_match` are refused; a synced pattern goes in as a `core/block` reference, or as an editable copy with `synced:false`; a page ID is not accepted as a pattern. In the editor suite a real Twenty Twenty-Five pattern is inserted and validated.
- **`name-sections`**: names come from the first heading inside a section as plain text and are made unique; existing names are kept unless `overwrite`; a section without a heading is reported as skipped; what a visitor sees is unchanged; a second run changes nothing; a TFV block is named from its `heading` attribute and still renders. Named blocks (core and TFV) are valid in the block editor.
- **Found on Multisite and fixed**: administrators there have no `unfiltered_html`, so WordPress stored `&` in a section name as `&amp;`. Names now avoid `&`, `<` and `>` (`Our rooms + suites`).
- **`scripts/build-nexus-zip.sh`**: builds the installable ZIP (18 PHP/doc files, no tests); the suite passes against a site running the unzipped copy.

## Not tested

- PHP 7.4 at runtime, WordPress 6.9–7.0, MySQL/MariaDB, PHP-FPM.
- OAuth connection from ChatGPT or Claude (API token used).
- Approving a paused call in the browser and repeating it.
- `customize-template` on page templates and on other themes.
- `insert-pattern` with patterns of themes other than Twenty Twenty-Five and with Kadence or other third-party block patterns.
- How the List View displays the names (the stored attribute and editor validity were checked, not the screen).
- Any installation on tfvtech.art.
