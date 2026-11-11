# TFV Nexus targeted compatibility and Multisite validation — 2026-11-11

PR: https://github.com/furesat/tfv-nexus/pull/2
Branch: `migration/complete-source-snapshot`
Baseline: `9293c824701e7f9d53a9bb9a4b44db8d5648f558`

## Executed results

| Test | Actual outcome |
| --- | --- |
| Remote frozen Studio subtree, independently read through GitHub Git Trees API | Exact `6aadf3fbadbd2d054485483acc1305f12cd90900`; 1,985 blobs; response not truncated |
| PHP 7.4.33 isolated lifecycle/security | 61/61 PASS |
| PHP 8.3.36 isolated lifecycle/security | 61/61 PASS |
| PHP 8.5.12 isolated lifecycle/security | 61/61 PASS |
| PHP syntax, each of those three runtimes | 6/6 PASS: the original five PHP files plus the new WordPress test driver |
| Real WordPress 6.9.8 Multisite, PHP 7.4.33 | 59/59 PASS |
| Real WordPress 6.9.8 Multisite, PHP 8.3.36 | 59/59 PASS |
| Chrome 157.0.8103.39, PHP 8.3.36 approval workflow | 9/9 PASS; screenshot visually inspected |

The WordPress tests use real core users, Super Admin capabilities, native Abilities API execution, database transients, browser cookies/nonces, admin POST handlers, and independent native PHP processes. No WordPress function stubs are used in this suite. Existing `tests/run.php` remains the separate stub-based 61-assertion suite.

## Reproduced finding and fix

Before the fix, `multisite-confirmed-finding.log` records **49 passed / 1 failed**. The failure is genuine: a validator child process writes an external deployment to the target PHP file after Nexus's first checksum check. Nexus then overwrites that deployment with the previewed content. The same ordering exists in rollback. A directory can also be replaced by a symlink while lint runs.

`unchanged_target()` now clears PHP stat/realpath caches and rechecks the canonical allowlist path, symlink restrictions, exact target path, writability and expected live SHA **after lint and backup I/O, immediately before replacement**. Apply and rollback both use it.

Regression tests verify external edits during apply lint and rollback lint are preserved, symlink swaps cannot redirect writes outside the allowlist, and an unwritable target directory fails without changing live source. Failed applies can leave a private `prepared` manifest and backup; they are retained as evidence and are not listed as completed changes.

This reduces the demonstrated race window. Advisory locks still cannot serialize SSH, FTP or another deployment tool. An external writer can race between the final check and rename; coordinate external deployments. These tests do not establish immunity to every filesystem race or power-loss durability.

## Multisite, approval and recovery coverage

- Two network sites; six native abilities; ordinary site admin/editor denied both by permission check and native ability execution; Super Admin permitted.
- Actor/site-scoped previews, history and rollback; foreign tokens unavailable; another site's approval form cannot expose the preview.
- Cookie login, real rendered approval forms, exact SHA/excerpts, escaped executable HTML, invalid nonce and anonymous rejection; valid approve/reject; expiration, confirmation and token replay.
- Stale previews and rollbacks; traversal, symlinks, security-plugin self-edit, dotfiles, dependencies, unapproved roots and archive types; invalid JSON/PHP and valid PHP through an actual lint child process.
- Private 0700 directory and 0600 backup/manifest files; insecure permissions; atomic write failure; persisted backup and actor/site audit state; exact rollback and replay refusal.
- Independent PHP worker holds the OS file lock; simultaneous approved apply processes produce exactly one winner, and the winner rolls back.
- A syntax-valid fatal PHP change is applied to an isolated active fixture. Frontend returns 500 and WordPress-dependent rollback cannot boot. An operator-style process restores bytes from the checksum-verified private backup without loading WordPress; frontend and plugin boot recover. The original applied manifest is retained; this external recovery deliberately does not pretend to be an in-plugin rollback.
- Real Chrome logs in, reviews the preview, approves, applies and rolls back; frontend loads and no page JavaScript exceptions occur. This automates a test owner's browser session; it does not certify real human consent or complete an independent review.

## Isolation and reproducibility

Host: macOS arm64. All build sources, binaries, WordPress installations, databases, fixtures and private backups live under the current Codex chat's `work/` directory. Test HTTP servers bind `localhost:18974` and stop after each run. No production WordPress or old Studio repository was changed; no tools were removed. No merge, deployment, workflow dispatch or final CI run was requested or performed.

PHP 7.4.33 was downloaded from the official PHP museum and its SHA-256 compared with PHP's release JSON: `924846abf93bc613815c55dd3f5809377813ac62a9ec4eb3778675b82a27b927`. It was compiled in place, never installed globally or started as a persistent service. Build flags and reproduction steps are in the test README. PCRE JIT is disabled for test processes because the host restricts executable JIT memory.

WordPress 6.9.8 and SQLite Database Integration 2.2.15 were downloaded from WordPress.org. WP-CLI prepared the disposable installation. Download digests are recorded in `downloads-sha256.json`; only the PHP source digest was independently matched against publisher release metadata. `setup.py` was actually run to create a second fresh installation before the final runtime runs.

Expected diagnostics include the intentionally triggered runtime fatal, an intentionally unwritable target/tempnam warning, and blocked WordPress update checks. They are not counted as successful operations. Credentials, preview tokens, browser profiles, databases and source backups are excluded from committed evidence.

## Remaining release gates

- Repeat against deployment-equivalent MySQL/MariaDB, web server/FPM, permissions, caching and recovery infrastructure. Current staging uses SQLite, not MySQL/MariaDB; PHP 8.5 was isolated-tested, not Multisite-tested.
- Exercise Easy MCP AI 2.4.1 transport/grant selection end to end. These tests execute the native WordPress Abilities API directly. The top-level `research/easy-mcp-ai/upstream/` directory is absent despite existing provenance metadata; upstream import, license/provenance and dependency/security review remain unresolved.
- Obtain independent security review, actual owner review and separately authorized release/final CI. Keep PR #2 draft and unmerged. Production direct file writes remain disabled.

Evidence: `php-matrix.json`, three `*-isolated-final.log` files, `multisite-php74.json`, `multisite-php83.json`, `browser-results.json`, `multisite-confirmed-finding.log`.
