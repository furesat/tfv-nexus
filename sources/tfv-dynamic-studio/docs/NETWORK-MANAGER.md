# TFV Network Manager

Network Manager is a **module inside TFV Dynamic Studio**, not a separate plugin or MCP service. It boots only under WordPress Multisite and adds **Network Admin → TFV Network Manager**. Legacy TFV design, Gutenberg blocks, patterns and existing Easy MCP AI 2.4.0 remain untouched.

## Screens

1. **Network Overview**: paginated network count, WordPress/PHP status, `/de/`, `/en/`, `/fr/`, `/hr/`, `/tr/` URL collision inventory.
2. **Sites & Languages**: site list/status/domain/path/theme/locale; confirmed site creation, title update, per-site language assignment; core WordPress Network Users link.
3. **Translation Mapping**: confirmed mapping of two or more existing site/page IDs. Each site has its own blog ID and locale.
4. **Design Synchronization**: one-way **TFV preset/token** copy, plus one-by-one **header/footer template part, Gutenberg navigation, and user Global Styles** sync for matching block themes; existing target customizations are protected unless explicitly overwritten.
5. **Content Migration**: staged **unpublished Gutenberg page draft** with image attachment remapping, read-only draft discovery and a separate confirmed one-page publish action. No automatic live URL migration.
6. **AI & MCP Permissions**: separate default-off network write switch. It only affects MCP/REST writes; CSRF-protected Network Admin operations have their own confirmation.
7. **Audit Logs & Recovery**: network-level recent changes, snapshots and rollback where reversible.

## Safe execution

All network data is read with `get_sites` pagination and `switch_to_blog()` via `try/finally` for guaranteed context restoration. Every write requires an authenticated Super Admin with `manage_network_options`, or `manage_sites` for new sites. REST and Abilities re-check authorization at execution time.

Writes use `get-sync-preview` to create an actor-bound 10-minute token, followed by an exact `CONFIRM ACTION-NAME` confirmation. Preview data is normalized on the server and re-evaluated before applying. Tokens are consumed once. Create-site never overwrites an existing `/language/` page or site. Other changes are captured in network backup options and audit entries. No self-grant of Super Admin, deletions of sites/users, bulk updates or arbitrary PHP/SQL execution.

**Important limitations, not yet production-certified:** Domain/path editing, classic PHP theme templates/menus, unremapped embedded URLs and direct font/icon file transfers are disabled. Header/footer and Gutenberg navigation plus theme-compatible Global Styles are available as individual confirmed sync operations, not automatic live migration. The read-only URL collision report precedes a human-controlled migration. Site creation can only be reversed manually, and generated media files may remain after a page rollback. Raw embedded HTML asset URLs are not rewritten. Large network backup datasets need external offsite backup retention before deployment. Stored network audit entries are operational, not tamper-proof. Network write previews are not distributed-lock transactions across concurrent web workers; use one operator at a time until concurrency validation is complete.

## Review and publish a translated draft (0.4.1-rc1)

Use **Network Admin → TFV Network Manager → Content Migration → Find draft page IDs** to inspect drafts on the correct target blog. The **Publish reviewed draft** form accepts the target blog ID and its draft page ID. Review its language, block layout, links, images, menu integration, SEO, dates and prices before the explicit live-publishing confirmation.

MCP: `tfv-network/list-drafts` → `tfv-network/get-sync-preview` with `action=publish-page` and target `site_id` / `post_id` → after user approval `tfv-network/publish-page` with the actor-bound token and `CONFIRM PUBLISH-PAGE`. Network AI writes must be enabled separately. Super Admin and target-site publishing capabilities are checked server-side.

Only an existing `page` draft may publish. This cannot silently overwrite existing published content, modify the main site's front page, claim a reserved root language URL, publish beneath an unpublished parent, or use a conflicting slug. The backup supports another confirmed `rollback-operation` to draft if no one has edited the published page. Rollback cannot erase search engine indexing, cache exposure or shared links.

## Multisite compatibility

Single-site installations keep all old TFV features, and the Network Manager does not initialize. On Multisite, activate TFV Dynamic Studio **network-wide**. Easy MCP AI must discover its registered `tfv-network/*` Abilities. In Easy MCP AI, enable Abilities exposure for the authenticated Super Admin connection; network writes are also disabled by default until enabled in **AI & MCP Permissions**.

## Testing

- `php -l` on all added PHP files.
- `WP_ROOT=/path/to/disposable-wp php tests/php/run.php network-manager` for integration checks. The existing test runner resets test users; never run against production.
- `WP_NETWORK_ADMIN_URL=https://test.example/wp-admin/network WP_AUTH_STATE=/path/to/playwright-state.json node tests/e2e/network-manager.mjs` for read-only admin E2E. Requires Playwright and authenticated Super Admin storage state.
- GitHub Actions builds installable `dist/tfv-dynamic-studio.zip`, syntax-checks PHP, runs lint and code quality checks. Full Multisite browser/permission matrix must be validated on staging before release.


## Site Editor layout sync (0.4.0-rc1)

**Supported:** saved Gutenberg `wp_navigation` post, block-theme `wp_template_part` header/footer, and user `wp_global_styles` override. Not a classic menu/theme-file synchronizer.

Use **Design Synchronization → Discover resources** with the source blog ID, then select **Navigation**, **Header / footer** (supply the slug), or **Global Styles**. Enter target blog ID and preview. The preview lists the source resource and target status; confirm the exact phrase. For ChatGPT/Claude call `tfv-network/get-layout-inventory`, `tfv-network/get-sync-preview` with `action=sync-layout`, then `tfv-network/sync-layout` with the actor-bound token and `CONFIRM SYNC-LAYOUT`.

Sequence: copy mapped pages as draft, copy navigation by source `wp_navigation` ID, copy header/footer by template part slug, and finally Global Styles if desired. A referenced navigation must be mapped to the same target site first. Source-site page links without a target mapping fail closed, rather than link to another site's ID. The site-logo attachment ID is cloned to a target image ID. Saved embedded upload URLs cannot be safely inferred and are blocked. Same-theme validation prevents accidentally writing global styles for a different theme.

Target Site Editor overrides are preserved unless `overwrite=true` was explicitly previewed. A source/target fingerprint detects edits between preview and execution. Backups record original database posts and mapping, available through `rollback-operation`. Newly copied media files may require separate manual cleanup after rollback. Source sites and live URL routing remain untouched.

**Not automatic:** changes to classic PHP theme files, wp_nav_menu taxonomy menus, plugin-specific font files, uploaded media embedded in raw HTML, template-file edits, translations, URL cutovers, and bulk deployment. Review linked pages, redirects, responsive navigation, logo homepage, CSS and accessibility on an isolated Multisite staging instance.

**WordPress Site Editor ownership:** `wp_template_part` database records store the part slug (not `theme//slug`) and are attached to the destination theme with the `wp_theme` taxonomy. `wp_global_styles` records also require this taxonomy so WordPress's resolver recognizes them. The plugin does not write theme files or move live language URLs.
