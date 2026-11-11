# TFV Nexus 0.6.0 (suite with bundled Studio 0.10.1) – test results, 2026-11-11

Branches: `claude/serene-cannon-vigem4` in `furesat/tfv-nexus` and in `furesat/tfv-dynamic-studio` (Studio 0.10.1). Disposable local environment only; nothing was installed or changed on tfvtech.art.

Environment: WordPress 7.1.4, PHP 8.3.6, SQLite, Twenty Twenty-Five, Easy MCP AI 2.4.1, Node 22, Chromium (Playwright).

## A. Only the suite ZIP installed (no separate Studio plugin on disk)

`STUDIO_DIR=… bash scripts/build-nexus-zip.sh` → `tfv-nexus.zip`, 282 files, 1.8 MB, TFV Nexus 0.6.0 with TFV Dynamic Studio 0.10.1.

| Suite | Single site | Multisite (network-active) |
|---|---|---|
| Nexus integration (`tests/run.php`) | **172 passed, 0 failed** | **172 passed, 0 failed** on the main site and on the second site |
| Studio's own PHP tests against the bundled copy | **1284 passed, 0 failed** | **1511 passed, 0 failed** |
| Live MCP through Easy MCP AI | **30 passed, 0 failed** | not run |
| Block editor validation | **19 cases, 141 blocks, all valid** | not run |
| Frontend of a Studio page (`create-page`, template `hotel-home`), desktop 1280 and mobile 390 | 7 TFV blocks rendered, 16 Studio assets loaded from `tfv-nexus/modules/studio/`, none failed, no JS errors, no horizontal overflow | not run |
| PHP warnings/notices in `debug.log` | none | none |

## B. Suite ZIP next to an active separate Studio plugin

| Check | Result |
|---|---|
| Which Studio runs | the separate plugin (`studio_source: standalone`); the bundled copy is not loaded |
| Nexus integration, Multisite second site | **164 passed, 0 failed** (before the module tests were added) |
| After deactivating the separate plugin | the bundled copy runs on the next request (`studio_source: bundled`), same content and settings |

## C. Development layout (Nexus and Studio 0.10.1 as separate plugins)

| Suite | Result |
|---|---|
| Nexus integration, single site and Multisite second site | **169 passed, 0 failed** each |
| Studio PHP tests, single site | **1284 passed, 0 failed** |
| Studio PHP tests, Multisite | **1511 passed, 0 failed** |
| PHPCS, Nexus and Studio | clean |

## Found and fixed while bundling

- **Activation on a new language site failed** (Studio Multisite tests: 10 failures with the first bundle). Studio activated itself by its own file path, which is not a plugin when it sits inside Nexus. Studio 0.10.1 adds `Plugin::basename()`, which names the host plugin when `TFV_STUDIO_HOST_PLUGIN` is set; Nexus sets it. Now 1511/1511.
- **Deleting the separate Studio plugin would delete Studio's options** (its `uninstall.php`) even though the bundled copy keeps running. Studio 0.10.1 skips the cleanup while a host plugin runs it. Checked by running the uninstall routine in both situations: separate only → options deleted (unchanged behaviour); bundled → options kept. This protection only exists in a separate plugin of version 0.10.1 or later.
- **PHP warning in Studio's `get-site-context`** for a collection that is not registered in the current request (seen five times in the Multisite run): fixed in Studio 0.10.1.
- One Studio test read `bin/build-zip.mjs`, a file no packaged copy contains; it now checks the shipped skills instead when run from a package.

## Not tested

- PHP 7.4 at runtime, WordPress 6.9–7.0, MySQL/MariaDB, PHP-FPM.
- OAuth connection from ChatGPT or Claude (API token used).
- Studio's Playwright suites (`tests/e2e/*`) against the bundled copy; only the page render above and the Nexus editor validation ran in a browser.
- Moving a site that has real content from the separate Studio to the bundled copy (the switch was exercised on test sites with test content).
- Updating the suite ZIP over an older suite ZIP through the WordPress updater.
- Any installation on tfvtech.art.
