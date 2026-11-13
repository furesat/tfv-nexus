# Change record: TFV Dynamic Studio 0.11.0 on tfvtech.art – 2026-11-13

| | |
|---|---|
| Intent | Update TFV Dynamic Studio to 0.11.0 (platform modules merged in, card-link colour fix, one rule set for audit and guard) |
| Approval | Owner, in the session, after confirming a database and plugins backup ("Merge edelim canlıya al yedek aldim") |
| Source | `furesat/tfv-nexus` `main` at `f5bb106` (PR #8); `packages/studio`, built with `scripts/build-zip.sh` |
| Artifact | `tfv-dynamic-studio.zip`, 273 files, 1,769,635 bytes, SHA-256 `727190a444eecb5357170d9e72a632bf3165b88acda888e5ebcca5f973c32549` |
| Target | tfvtech.art Multisite (sites 1–6), plugin network-active; WordPress 7.1.4, PHP 8.5.12, MariaDB 10.11.19 |
| Before | Studio "0.10.1" (build of 2026-11-11 17:49 UTC, not in any repository), Easy MCP AI 2.4.1, Kadence Blocks 3.9.0 |
| Method | Easy MCP AI `wp_install_plugin` with `force: true` from a temporary public HTTPS copy of the ZIP; the site reported the same SHA-256; the temporary copy was deleted afterwards |
| Time | 2026-11-13 17:02 UTC (plugin file time on the server) |

## Checks after the update

| Check | Result |
|---|---|
| Plugin | 0.11.0, still network-active |
| All 59 published pages of the five public sites (DE, EN, FR, HR, root) | HTTP 200 before and after |
| Visible text and number of TFV blocks per page | identical on all 59 pages |
| Page HTML | identical on 23 pages; on 36 pages +100 bytes: the inlined card CSS of 0.10.2 (`.tfv-card .tfv-card__link` instead of `.tfv-card__link`), nothing else |
| Card links on the 9 pages that have them | dark ink colour of the design; no JS errors; no horizontal overflow on any of the 36 pages |
| Home page DE, desktop screenshot | unchanged layout: hero, six tour cards, story, vehicles, footer |
| `audit-editability`, main site | 29/100 before and after, same 17 findings (hand-written Global Styles CSS with `!important`, `cct-*` classes); the new rules found nothing additional |
| Easy MCP AI connection | working after the update; no ability was opened (no profile saved) |
| PHP error log | not available: the site has no `error_log` and no `WP_DEBUG_LOG` |

## Behaviour that changed on the site

- **Editability guard is on.** A general MCP write (e.g. `wp_update_custom_css`, or page content with `<style>`, `!important`, Custom HTML) is paused for approval or refused. This site's design relies on 43 KB of hand-written CSS, so an AI workflow that edits that CSS directly will stop. Switch: TFV Studio → MCP & Guard → Editability guard.
- **Skills bridge is on.** Easy MCP AI's server instructions list the TFV skills.
- New abilities exist but are not opened in Easy MCP AI until a profile is saved on TFV Studio → MCP & Guard.

## Rollback

The previous build is not in any repository. Rollback is the owner's backup of `wp-content/plugins/tfv-dynamic-studio` (no database change was made by the update: Studio 0.11.0 adds options only when a profile or module switch is saved, and the guard log when an MCP write happens).
