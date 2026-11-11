# TFV Dynamic Studio: GitHub → WordPress deployment

This repository is the **source of truth for plugin code**, not for WordPress pages, menus, database records, media uploads, or the commercial Easy MCP AI plugin. Those require separate backup and content procedures.

## Current setup

- Plugin repository: private `furesat/tfv-dynamic-studio`.
- WordPress Multisite: `https://tfvtech.art`.
- Plugin folder: `tfv-dynamic-studio` (currently network-activated).
- `.github/workflows/build.yml` already lints, builds, and produces an installable ZIP on pull requests and pushes.
- `.github/workflows/deploy-wordpress.yml` adds a **manual, opt-in** deployment from `main`. It never runs on push, pull request, or merge.

## Host prerequisites

The following must be checked for **each** deployment target. Nothing in this workflow assumes they are available:

1. An SSH account with permission to change WordPress plugin files.
2. WP-CLI (`wp`) and `unzip` on the remote host.
3. A known absolute WordPress installation root containing `wp-config.php`.
4. An installed, **network-active** TFV Dynamic Studio plugin.
5. Adequate disk space for a separate copy of the plugin files.
6. A tested, independent backup of the **database and uploads**. This workflow only backs up plugin **code**.

Use a separate staging copy of WordPress Multisite first. Do not experiment on the production site.

If the hosting account offers only FTP/SFTP without an SSH shell and WP-CLI, this workflow **will not work** as written. Use the build artifact and the WordPress admin ZIP installer, or design an explicitly reviewed alternative deployment path.

## GitHub configuration

After this change is merged, go to the GitHub repository's **Settings → Environments** and create environments called `staging` and `production`. For each environment, add:

| Type | Name | Meaning |
| --- | --- | --- |
| Secret | `WP_SSH_HOST` | The target server's SSH hostname |
| Secret | `WP_SSH_USER` | Dedicated deploy SSH user |
| Secret | `WP_SSH_PRIVATE_KEY` | Deploy-only private SSH key |
| Secret | `WP_SSH_KNOWN_HOSTS` | Pinned and independently verified SSH host public key entry |
| Variable | `WP_SSH_PORT` | SSH port, defaults to `22` if blank |
| Variable | `WP_ROOT` | Absolute WordPress root path, e.g. `/home/account/public_html`; no spaces or `..` |
| Variable | `TFV_DEPLOY_ENABLED` | Must equal exactly `true` before deployment is allowed |

Generate a **dedicated, restricted** SSH key for deployment. Never commit passwords, tokens, private keys, `wp-config.php`, database dumps, or real WordPress uploads into this repository. Obtain and verify the server's SSH host fingerprint through a trusted channel before adding `WP_SSH_KNOWN_HOSTS`. Do **not** blindly trust a host key downloaded during the workflow.

Protect the `production` environment with required reviewers **if your GitHub plan/repository visibility supports that feature**. For private repositories on some plans, required reviewers are unavailable. Regardless of plan, this workflow requires an explicit manual run, matching confirmation phrase, and per-environment enabled flag. These are safeguards, not a substitute for restricted repository access.

### Run a deployment

1. Make sure the code was reviewed and merged into `main`, and that the normal build workflow passes.
2. Open **Actions → Deploy TFV Dynamic Studio (manual) → Run workflow**.
3. Select `staging`, then enter the exact phrase `DEPLOY STAGING`.
4. The workflow validates PHP/JS, packages a ZIP, and waits for any configured environment protections.
5. It checks SSH identity, the server root, the existing plugin, and multisite network activation.
6. It copies old plugin code to `$HOME/.tfv-plugin-backups/`, installs the new ZIP using WP-CLI, and verifies version and network activation. If installation or verification fails, it attempts to restore previous plugin files automatically.
7. Test WordPress admin, frontend, block editor and MCP abilities on staging. Only then repeat with `production` and `DEPLOY PRODUCTION`.

If `TFV_DEPLOY_ENABLED` is missing or not `true`, the deployment fails **before** attempting to contact the server.

## Backups, limitations and recovery

- The remote code snapshot is kept at `$HOME/.tfv-plugin-backups/tfv-dynamic-studio.<UTC timestamp>`. Clean up old snapshots only after backups are verified.
- Recovery covers plugin **files**, not WordPress database changes, uploads, external systems, custom table migrations, or cached pages.
- A PHP fatal error could prevent WP-CLI verification; restore the preserved plugin folder via SSH if the automatic recovery itself fails.
- Deployment uses `wp plugin install <zip> --force` and checks that the plugin remains **network-active**. It deliberately refuses to change a different installation, absent plugin, or inactive plugin.
- Updating the plugin does not automatically synchronize the content of `tfvtech.art` with GitHub.
- Source changes made directly inside WordPress's plugin files could be overwritten by a future deployment. Use pull requests for code changes.
- For production, additionally plan full-site database/uploads backups, a restore test, and a maintenance window where appropriate.

## Manual installation fallback

When SSH/WP-CLI is unavailable, the existing **Build plugin ZIP** workflow already produces `tfv-dynamic-studio.zip` as a downloadable artifact. An administrator may install/replace it via WordPress **Network Admin → Plugins** after first backing up the site. This is a manual action and is not performed by the GitHub workflow.

## Scope of the next phase

Once staging connectivity is verified and a deployment has completed successfully, consider adding a content export/backup process and a separate source-control policy for theme and MCP integration configuration. Do **not** commit third-party plugin source or credentials without permission.
