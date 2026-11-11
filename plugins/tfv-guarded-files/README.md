# TFV Nexus: Guarded Files

**Working brand:** TFV Nexus. **Code:** TFV Guarded Files v0.2.0. **Status:** development-only prototype. Tested only in disposable local staging; not merged or deployed to production.

This is an independent WordPress companion plugin next to the unchanged Easy MCP AI 2.4.1 upstream source in `research/easy-mcp-ai/upstream/`.

## Why this exists

Upstream Easy MCP AI already ships privileged, selectively enabled:
- `wp_privileged_files_read_query`: read, list, outline, search source under wp-content.
- `wp_cli_run`: restricted in-process WP-CLI-style router, not shell access, disabled by default.

TFV Nexus adds a **source-code change control plane** instead of duplicating those upstream features. Its six WordPress Abilities API tools are:

| Ability | Operation |
| --- | --- |
| `tfv-guarded-files/list-file-changes` | Read actor/site-scoped operation manifests, no source bytes |
| `tfv-guarded-files/inspect-file` | Read SHA-256, file size, extension, no source bytes |
| `tfv-guarded-files/preview-text-replace` | Preview exactly one literal replacement against the inspected checksum |
| `tfv-guarded-files/preview-file-change` | Preview a full-file replacement against the original checksum |
| `tfv-guarded-files/apply-file-change` | Apply an approved preview under an exclusive path lock, with private backup |
| `tfv-guarded-files/rollback-file-change` | Restore from that private backup if the live checksum still matches |

## Approval workflow

**Agents cannot approve their own file changes using MCP.** After preparing a preview:

1. The AI gives the owner its exact change summary and the 64-character preview token.
2. The owner opens **WordPress → Tools → TFV Nexus** on the same network site and signs in as the **same user** who owns the MCP grant.
3. The owner pastes the token, reviews file path, checksum, and bounded old/new excerpts, and explicitly clicks **Approve** or **Reject**. Preview tokens last **10 minutes**; they cannot be renewed through the approval page.
4. Only now can the AI call the apply tool, presenting the token and exact confirmation string.
5. Apply revalidates the same user, site, original checksum, file allowlist, PHP syntax/JSON, write opt-in and locking before replacing the file.
6. A backup ID and new checksum are returned for restore. Review the frontend before ending the change.

The WordPress Admin POST action requires a logged-in admin session and a nonce. MCP only exposes the six abilities, not this approval action. A preview returned to an AI **does not** imply a human has approved it.

## Fail-closed configuration

Default: **no allowed folders, writes disabled, backup directory not configured**. **The code refuses all direct file writes on WP_ENVIRONMENT_TYPE=production, even when the write flag is set.** WordPress defaults to production when no environment is defined. On an isolated **staging** site only, an administrator can add to wp-config.php:

```php
define( 'WP_ENVIRONMENT_TYPE', 'staging' );
define( 'TFV_GUARDED_FILES_ALLOWED_ROOTS', array( 'themes/my-child-theme' ) );
define( 'TFV_GUARDED_FILES_BACKUP_DIR', '/srv/private/tfv-mcp-backups' );
define( 'TFV_GUARDED_FILES_PHP_CLI', '/usr/bin/php' );
define( 'TFV_GUARDED_FILES_WRITE_ENABLED', true );
```

The backup directory must already exist, be writable, have **0700** permissions, and be **outside WordPress and the web document root**. It must never be in GitHub, uploads, or a publicly accessible directory. PHP CLI must be an executable absolute path, and PHP must permit proc_open. If these requirements fail, PHP file preview/apply fail closed.

Allowed folders must be explicit, e.g. `plugins/my-custom-plugin` or `themes/my-child-theme`; broad `plugins/` access is rejected. Requires WordPress administrator; in Multisite, **Super Admin + manage_network_plugins**. Each tool must additionally be enabled in Easy MCP AI → Tools → Abilities, and permitted for that AI connection.

## File operation limits

- Existing regular files only, under allowlisted theme/plugin roots. No file creation, directory edits, symlinks, traversal, hidden files, uploads, vendor, node_modules, archive formats, or modification of the MCP/security plugins.
- PHP, CSS, JS, JSON, HTML/HTM only, maximum 256 KiB. PHP syntax is checked by a real local PHP CLI binary; JSON syntax is checked by json_decode.
- Original checksum is required and rechecked immediately before changes. A per-file private advisory **flock** prevents two TFV Nexus requests from updating the same target simultaneously.
- The replacement is staged in the target directory and renamed into place. Original source and an operation manifest are saved outside webroot with restrictive permissions, without overwriting an existing backup.
- Rollback only restores bytes when the current file still has the recorded applied SHA-256. History lists manifests for the current actor/site and never returns original file contents.

**Important limits:** Production direct file writes are hard-disabled in this prototype. Advisory locks do not serialize SSH, FTP, plugin auto-update or another tool's filesystem writes. PHP lint does **not** guarantee runtime correctness. If WordPress cannot boot after an edit, the MCP rollback operation will also be unavailable, so off-server backups and SSH/manual recovery remain mandatory. Preview excerpt is not a complete diff. Prototype has no automatic GitHub parity enforcement or deployment promotion. The approval UI has passed a disposable Chrome workflow; deployment-equivalent infrastructure and Easy MCP transport still require testing.

## Validation status

Targeted development tests: PHP 7.4/8.3/8.5 isolated 61/61 and syntax 6/6 each; real WordPress 6.9.8 Multisite with SQLite on PHP 7.4/8.3 59/59 each; Chrome approval workflow 9/9. Apply and rollback now revalidate the canonical path and live SHA after lint/backup I/O. See [evidence and outstanding gates](../../docs/testing/2026-11-11/REPORT.md) and [reproduction instructions](tests/wordpress/README.md).

## End-of-development validation checklist

Keep tests until the user explicitly requests final testing. Then:
- PHP 7.4 / 8.3 syntax + local lifecycle/security tests, including production guard (`php tests/run.php`).
- Native WordPress and Multisite registration; permissions on a separate site; browser nonce and approval.
- Concurrent worker race, stale previews, symlink/path traversal, invalid JSON/PHP, backup permissions, failed write, rollback recovery.
- Verify staging/production routing, site health, plugin state and frontend after staging change.
- No production installation until all gates and explicit owner approval.

**Prefer GitHub PR → CI → reviewed deploy for production changes.** Direct edits through Nexus are intended as a staging/emergency mechanism, not uncontrolled production code deployment.
