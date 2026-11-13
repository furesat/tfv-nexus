# Change record: TFV Dynamic Studio 0.11.1 and 0.11.2 on tfvtech.art – 2026-11-13

Both updates were uploaded by the owner in wp-admin; the agent built the ZIPs and checked the site afterwards.

| | 0.11.1 | 0.11.2 |
|---|---|---|
| Intent | Other agent's changes (Depth Scene block, design contract) | Customer mode, design scope ability, section names follow headings |
| Source | `furesat/tfv-nexus` `main` at `345249e` (PR #12) | `main` at `c77df66` (PR #13) |
| Artifact | `tfv-dynamic-studio.zip` from `scripts/build-zip.sh` | `tfv-dynamic-studio.zip`, 286 files, 1,795,471 bytes, SHA-256 `c996978b173567c7e77580cdb8e984d5c2c7a72d6d374d17d5d112da815ffea6` |
| Method | Owner upload (Plugins → Add New → Upload, replace) | Owner upload, plugin file time 2026-11-13 22:36 UTC |
| Target | tfvtech.art Multisite, network-active; WordPress 7.1.4, PHP 8.5.12 | same |

## Checks after 0.11.2

| Check | Result |
|---|---|
| Plugin | 0.11.2, network-active; Easy MCP AI 2.4.1 network-active; Kadence Blocks 3.9.1 |
| All 59 published pages of the five public sites | HTTP status, visible text, number of TFV blocks and page size identical to the snapshot taken after 0.11.1 |
| New abilities | registered on the site; `wp_ability_tfv_studio_set_customer_mode` and `wp_ability_tfv_studio_set_design_scope` are **off** in Easy MCP AI › Tools |
| Database | nothing written by the update; customer mode writes only when an agent calls it on a page |

## Open

- The owner switches the two abilities on in Easy MCP AI › Tools (or saves a profile on TFV Studio → MCP & Guard). Until then agents cannot call them on this site.
- Live test of customer mode on a test page, desktop and mobile, after the switch.

## Rollback

Reinstall the 0.11.1 ZIP (build from `main` at `345249e`). 0.11.2 adds no options or tables; locks set by customer mode are removed with `set-customer-mode {mode:"open"}` or by "Edit pattern" in the editor.
