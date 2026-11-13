# Studio 0.11.1 — independent sites and central network permissions

Date: 2026-11-13 (Europe/Vienna). Parent: `f5bb10650b248db655059fc18ad42fe6b93ae040`.
User authorization: explicitly requested source integration and merge into TFV Nexus.
Target: `furesat/tfv-nexus`, active plugin source `packages/studio/`.
No production site, plugin installation or deployment was changed.

## Behavior

- Existing create-site language requests remain supported. Independent sites use a slug (or /slug/ path), supported locale, existing administrator user ID and explicit visibility.
- WordPress creates only the new site and assigns its own site administrator. No Super Admin is granted and existing roles/content/language maps are preserved.
- Reserved/invalid paths, existing content or site collisions, invalid users, changed previews, missing network capabilities and missing exact confirmation fail closed.
- Core installation mode is restored after `wpmu_create_blog`, before durable backup/audit/notice writes. A browser test caught the missing post-redirect receipt before this fix.
- Network Admin → TFV Network Manager → AI & MCP Permissions owns the optional TFV profile/modules policy for existing and future sites and the network AI write switch. A disabled MCP bridge exposes no TFV tools even with Full selected. Local settings are not overwritten and can be restored by releasing the override.
- General Easy MCP tools, credential scopes and WordPress role/confirmation checks remain unchanged. Search discouragement does not provide private access. Site-creation rollback remains manual.

## Validation

Disposable local WordPress 6.9.8, PHP 8.3.36, SQLite Database Integration, Twenty Twenty-Five, Easy MCP AI 2.4.1. Browser: Playwright Chromium.

| Check | Result |
|---|---|
| Full Studio PHP suite — single site | 1,467 assertions, 0 failed |
| Full Studio PHP suite — Multisite | 1,733 assertions, 0 failed |
| Live MCP through Easy MCP AI (`tests/mcp/platform.mjs`) | 30 passed, 0 failed |
| WordPress editor (`tree-markup.php` + `tree-editor.mjs`) | 19 cases, 141 blocks, all valid |
| New network admin browser suite | 6 workflows passed, no JavaScript errors |
| PHPCS: WordPress + PHPCompatibilityWP 7.4+ | clean |
| Official `scripts/build-zip.sh` | success; 274 runtime files |
| ZIP integrity and source diff whitespace | passed |

New repeatable regression tests: `packages/studio/tests/php/test-independent-sites.php` and `packages/studio/tests/e2e/network-permissions.mjs`. Run PHP tests with WP_ROOT/WP_HOST on a disposable instance. Run browser tests on a fresh disposable Multisite with WP_BASE_URL/WP_PASS (optional WP_USER/PW_CHROMIUM); the browser fixture creates browser-lab-0111 and intentionally leaves it for inspection. Never point these tests at production.

ZIP SHA-256: `3ea1ab8e231650d0bcd1b16853713c7c6e7af1c9b8e9d7f2745ff988768fd529`. The ZIP is generated, not substituted for source. All pre-existing source, build configuration, JavaScript/SCSS, tests and provenance remain in the repository.

## Limits and recovery

No production installation, MySQL/MariaDB deployment-equivalent suite, OAuth client grant flow or PHP 7.4 runtime test was performed. PHP 7.4 compatibility was checked statically. The local SQLite adapter logged upstream Easy MCP cron SQL limitations; cron was disabled for the browser run. No upstream files were changed.

Rollback for this GitHub change: revert the merge commit and rebuild the previous ZIP. On WordPress, restore the previous plugin files if necessary; network settings are optional and no migration overwrites site content. Creating a site requires separate runtime authorization and is not undone by reverting this commit.
