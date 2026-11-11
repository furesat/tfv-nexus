# TFV Network Abilities for Easy MCP AI 2.4.0

> AI agents: call `tfv-studio/get-ai-guide` first. It holds the full workflow and the rules for customer-editable sites (source: `includes/ai-guide.md`). Run `tfv-studio/audit-editability` before delivering a site.

The existing Easy MCP AI connector publishes WordPress Abilities from **TFV Dynamic Studio**. No new MCP server or modified Easy MCP AI files are necessary. All tools use the prefix `tfv-network/` and are available **only to the authenticated Super Admin**. The REST fallback is `POST /wp-json/tfv-network/v1/run/{name}` with authenticated WordPress credentials, proper REST nonce when cookie authentication is used, and server-side permission checks.

| Read abilities | Description |
|---|---|
| `list-sites` | Paginated site discovery (`page`, `per_page`) |
| `get-site` | Site ID, host/path, locale, theme, status |
| `get-network-health` | Health and language-path collision inventory |
| `list-languages` | Supported locale codes and assigned site roots |
| `get-sync-preview` | Preview any supported write action, returns one-time token and exact confirmation string |
| `get-audit-log` | Network write journal |
| `get-layout-inventory` | Read-only header/footer part slugs, saved navigation IDs and theme Global Styles |
| `list-drafts` | Read-only paginated draft-page discovery on any selected network site |
| `get-cutover-status` | **Start here.** Per DE/EN/FR/HR site: prepared, migrated, published, layout, translation links, public, legacy redirects and the exact next ability to call |
| `get-page` | One page on any site: content, block outline, template, featured image, SEO meta, link, translation group |
| `list-navigation` | Menus of any site with their top-level links and indexes |
| `list-pages` | Read-only page inventory of any network site: `site_id`, `status` (publish, draft, pending, private, future, trash, any), `page`, `per_page`; returns status, parent, front-page flag and link |

| Write abilities | Effect |
|---|---|
| `create-site` | Confirmed new empty site, collision-blocked; no rollback deletion |
| `update-site` | Site title and/or status flags `archived` (0/1) and `public` (0/1), with rollback; never domain/path; the main site cannot be archived |
| `configure-language` | Assign WordPress and TFV locale |
| `link-translations` | Save validated same-language page map |
| `sync-design` | One-way TFV preset/tokens only, protected target |
| `sync-content` | One-way Gutenberg page draft and attachment remap |
| `migrate-content` | Same as draft content sync, never live cutover |
| `rollback-operation` | Restore supported network backup by ID |
| `sync-layout` | Confirmed single Site Editor resource copy, same-theme only, with target protection and rollback |
| `publish-page` | Publish one reviewed draft with preview, exact confirmation, audit and rollback |
| `migrate-section` | Copy a whole page tree to a language site with media/link remapping; `mode` `draft` stages, `publish` also publishes when nothing is unresolved |
| `prepare-site` | Copy locale, theme mods and TFV design to a language site |
| `sync-site-layout` | Copy all menus, customized header/footer and Global Styles in one step, links remapped, one rollback for all |
| `manage-page` | Create, edit, publish, unpublish, trash, restore any page on any network site, or set the front page |
| `cutover-language` | One call: prepare site, copy and publish the section, copy layout, link translations; stops at the first failure and names the next step; one rollback for all |
| `link-translations-auto` | Translation groups built from migration manifests (same path on each language site) |
| `manage-navigation` | Create, rename, delete menus; add, remove, reorder top-level links on any site |
| `update-site-settings` | Title, tagline, front/posts page, posts per page, search visibility, timezone, date/time format, site icon |
| `upload-media` | Upload an image, PDF or other allowed file to any site from a URL or base64 |
| `redirect-section` | 301 old section URLs to verified new ones |
| `configure-root-redirect` | Turn the root language redirect on or off |

## Payload keys for `get-sync-preview`

| Action | Payload |
|---|---|
| `create-site` | `language`, `title` |
| `update-site` | `site_id`, optional `title`, `archived` (0/1), `public` (0/1) |
| `configure-language` | `site_id`, `language` |
| `link-translations` | `group`, `entries: [{language, site_id, post_id}]` |
| `sync-design` | `source_site_id`, `target_site_id`, optional `overwrite` |
| `sync-content` / `migrate-content` | `source_site_id`, `target_site_id`, `post_id`, optional `overwrite` (sync-content) |
| `sync-layout` | `source_site_id`, `target_site_id`, `kind`, `slug` (header/footer) or `source_post_id` (navigation), optional `overwrite` |
| `publish-page` | `site_id`, `post_id` (an existing draft) |
| `migrate-section` | `source_site_id`, `source_root_page_id` (0 = main-site root), `target_site_id`, `mode` (`draft`/`publish`), `overwrite_policy` (`skip`/`replace`) |
| `prepare-site` | `source_site_id`, `target_site_id`, `language`, optional `title`, `activate_site` |
| `sync-site-layout` | `source_site_id`, `target_site_id`, optional `include` (`navigation`, `template-part`, `global-styles`), `overwrite` |
| `manage-page` | `site_id`, `operation` (`create`, `update`, `publish`, `unpublish`, `trash`, `restore`, `set-front`), `post_id` (not for create), optional `title`, `slug`, `content`, `excerpt`, `status`, `parent`, `menu_order`, `template`, `meta` (tfv_*, Yoast/Rank Math title, description, focus keyword, canonical; `null` deletes), `featured_image` |
| `cutover-language` | `language`, `target_site_id`, `source_root_page_id` (0 = main-site root), optional `source_site_id`, `title`, `mode` (default `publish`), `overwrite_policy`, `sync_layout`, `layout_overwrite`, `link_translations` |
| `link-translations-auto` | optional `site_ids` |
| `manage-navigation` | `site_id`, `operation` (`create`, `rename`, `add-link`, `remove-link`, `move-link`, `delete`), `navigation_id`, `title`, `label`, `url` or `page_id`, `index`, `to` |
| `update-site-settings` | `site_id`, `settings` object |
| `upload-media` | `site_id`, `url` or `data` (base64, ≤ 10 MiB) + `filename`, optional `title`, `alt` |
| `redirect-section` | `source_site_id`, `source_root_page_id`, `target_site_id` |
| `configure-root-redirect` | `enabled` |
| `rollback-operation` | `backup_id` |

Write abilities run only when **Network Admin → TFV Network Manager → AI & MCP Permissions** allows AI writes; otherwise previews work but execution is refused.

## Safe two-call flow

Call `tfv-network/get-sync-preview` with an `action` and `payload`, e.g.:

```json
{"action":"configure-language","payload":{"site_id":2,"language":"de"}}
```

Review returned `warnings` and `changes` with the user. Only after explicit approval call `tfv-network/configure-language`:

```json
{"preview_token":"<token from preview>","confirmation":"CONFIRM CONFIGURE-LANGUAGE"}
```

Actions are validated by JSON Schema and server-side rechecks. A token is tied to one action, one user and a ten-minute window. **AI writes are disabled by default** and must be enabled by a Super Admin in Network Admin → AI & MCP Permissions. The admin interface also requires its own nonce and confirmation. Once AI writes are enabled, an AI agent may run both calls itself; it should still tell the user about every `LIVE CHANGE` warning and keep the returned `backup_id` for rollback.

The first version deliberately does not expose the tools `delete-site`, `delete-user`, `grant-super-admin`, `mass-update-plugins` or any arbitrary SQL/PHP runner.


## Publish reviewed drafts with ChatGPT / Claude (0.4.1-rc1)

This action makes a **live** page public. The existing `sync-content` and `migrate-content` tools still create drafts only. It does not translate, change menus, assign a homepage or rewrite links.

1. Find target-site draft IDs: `tfv-network/list-drafts` with `{"site_id":2,"page":1,"per_page":25}`.
2. Review the target page in Gutenberg, checking language, links, images, tour dates, prices and SEO.
3. Request `tfv-network/get-sync-preview` with `{"action":"publish-page","payload":{"site_id":2,"post_id":123}}`.
4. Show the returned warnings and changes to the user. **Only after explicit approval**, call `tfv-network/publish-page` with `{"preview_token":"<returned token>","confirmation":"CONFIRM PUBLISH-PAGE"}`.

The result includes site/page ID, published URL and network backup ID. It requires an authenticated Super Admin with network permission and target-site `publish_pages` / `edit_post`, plus the enabled Easy MCP AI ability `wp_ability_tfv_network_publish_page` and the Network Manager AI-writes switch. Expired, stale, replayed or incorrect tokens are rejected; drafts with missing parent, URL conflicts or invalid status cannot publish.

To unpublish an unchanged page, preview `rollback-operation` with the backup ID, obtain new approval, then call `tfv-network/rollback-operation` with `CONFIRM ROLLBACK-OPERATION`. Crawlers and caches may have already seen the public URL, and a page edited after publishing cannot be automatically reverted.

## Gutenberg Site Editor assets

- `tfv-network/get-layout-inventory` (read-only): `{"site_id":1}`. Returns the currently active theme, header/footer slugs and areas, published `wp_navigation` IDs, and whether a user Global Styles override exists.
- `tfv-network/get-sync-preview` (read-only): `{"action":"sync-layout","payload":{"source_site_id":1,"target_site_id":2,"kind":"navigation","source_post_id":123}}`. For a header/footer use `"kind":"template-part","slug":"header"`; for theme styles use `"kind":"global-styles"`. Include `"overwrite":true` only to explicitly replace a target override.
- `tfv-network/sync-layout` (write): `{"preview_token":"<token>","confirmation":"CONFIRM SYNC-LAYOUT"}`. Runs once, only for the authenticated Super Admin and with AI network writes enabled.
- `tfv-network/rollback-operation`: preview and confirm a recorded `backup_id`. Restores a previous Site Editor post and map state.

The underlying WordPress Gutenberg post types are `wp_navigation`, `wp_template_part`, and `wp_global_styles`. Asset IDs differ between sites and are never implicitly reused. A target's active theme must match the source. The tools intentionally reject source-site URL and ID references that cannot be safely remapped.

## Design tools on every site

On Multisite every `tfv-studio/*` ability (pages, sections, blocks, design presets and tokens, collections) accepts an optional `site_id`, so an AI agent can edit the design of any language site, e.g. `{"site_id":3,"post_id":12,"block":"tfv/hero","attributes":{"heading":"…"}}`. Without `site_id` it works on the current site. The user's capabilities are checked on that site.

## Errors

Refusals carry `data.next_action` with the ability to call next (for example a stale preview, a missing linked page or a target customization that needs `overwrite`). `migrate-section` returns `next_action` when publication was held back.
