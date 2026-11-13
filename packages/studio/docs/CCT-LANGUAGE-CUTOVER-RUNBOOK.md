# Croatia Classic Tours: staged language-network cutover (2026-11-10)

> **DRAFT / NOT APPROVED FOR PRODUCTION.** This implementation has not been run against tfvtech.art. It does not deploy or publish anything on installation. The previous main-site pages and all three pre-existing Redirection rules must remain intact until human approval.

## Invariants

- Main-site ID 1 retains the original pages, and pages 137 and 27 remain untouched.
- Target IDs are **2 DE, 3 EN, 5 FR, 6 HR**. Site 4 (TR) remains archived.
- The target domain/path is never changed. All changes require network Super Admin, network write permission, **get-sync-preview**, a user-bound expiring token, and exactly `CONFIRM ACTION-NAME`.
- Network Admin must first opt in to AI writes. A token is single-use. Every mutation produces an audit entry and an operation backup. All blog switches use `Core::on_site` and its try/finally restoration.
- `migrate-section` `mode=publish` copies the whole tree as drafts first and publishes all pages together only when every image was copied and no link still points to the old `/cct-xx/` section. Otherwise the pages stay drafts and the result's `publish_blocked` says why. Re-running updates the same pages in place.
- `prepare-site` copies theme mods, TFV design options, locale, title and activates **TFV Dynamic Studio** when necessary; it **never activates Easy MCP AI**. It leaves the target private/non-indexed unless `activate_site` passes the HTTP verification gate.
- `sync-site-layout` copies every published menu, customized header/footer template part and saved Global Styles in dependency order in one confirmed step, remapping links to the published target pages. Each resource keeps its own backup; one rollback undoes the whole step.
- `manage-page` creates, edits, publishes, unpublishes, trashes or restores any page on any network site and can set the front page, each with a backup.

## 0. Maintenance preparation

1. Verify the six production blog IDs, paths, archive status, WP and PHP versions from `tfv-network/list-sites`.
2. Back up the **entire database**, all `wp-content/uploads` directories, plugin files, theme files, rewrite rules, active plugin lists, network options and Redirection's 3 rules. Restore the backup into an isolated staging multisite and **test a complete restore**.
3. Run the PHP integration test suite, PHPCS, ESLint and Playwright against the disposable staging multisite. Require a clean build and review the PR diff. No production requests during development or PR review.
4. Double-check page 54 remains front page on site 1, the DE section comprises 54, 163-175, EN begins at 247, FR at 32 and HR at 33, and site 4 is still archived.

## Preview and confirmation protocol

For each operation, invoke `tfv-network/get-sync-preview` with `{"action":"ACTION","payload":{...}}`. Inspect `changes`, `warnings`, the token and the exact `confirmation` string. Then call `tfv-network/ACTION` with only `{"preview_token":"TOKEN","confirmation":"CONFIRM ACTION"}`. Save the returned `backup_id` in an external change log. If any operation fails, stop instead of retrying a stale token.

Rollback any successful step with `get-sync-preview` action `rollback-operation`, payload `{"backup_id":"op..."}`, followed by `tfv-network/rollback-operation`. Check for concurrent content edits before attempting a rollback. Never use direct SQL or hard delete.

## 1. English staging first

1. On site 3, preview then confirm `prepare-site` with `{"source_site_id":1,"target_site_id":3,"language":"en","title":"Croatia Classic Tours","activate_site":false}`. Verify WPLANG, blog_public, plugin activation, TFV design options and theme mods. No archive toggle.
2. Preview then confirm `migrate-section` with `{"source_site_id":1,"source_root_page_id":247,"target_site_id":3,"mode":"draft","overwrite_policy":"replace"}`. Review all 14 source-to-target rows, missing media, unresolved links, internal links, slugs, template IDs, and the front-page option. Use `skip` instead if existing old target pages must be preserved.
3. Review target Gutenberg blocks and each image in wp-admin. Confirm that `/en/reisen/istrien-classic/` and the other six German-slug URL paths are represented by corresponding draft pages. Source pages are unchanged.
4. When the draft review is fine, run the same `migrate-section` payload with `"mode":"publish"`. Check `published: true`; if `publish_blocked` is not empty, fix the listed media/links and run it again.

## 2. Prepare French, Croatian and German (staging only)

Once EN staging succeeds, repeat with `target_site_id=5, language=fr, source_root_page_id=32`; then `target_site_id=6, language=hr, source_root_page_id=33`; and last `target_site_id=2, language=de, source_root_page_id=0`.

Root-section mode strictly selects the existing static home page and seven named top-level sections (`reisen, ueber-uns, reiseberichte, faq, kontakt, impressum, datenschutz`). It does not copy `/tfv-dynamic-studio-demo/` (137) or `/klassikauto-touren/` (27). Each target home is the imported section home.

## 3. Layout, translation and accessibility (staging)

1. After the pages are published, preview/confirm `sync-site-layout` with `{"source_site_id":1,"target_site_id":3}`. It copies menus first, then header/footer, then Global Styles, and reports each resource. Pass `"overwrite":true` to replace existing target customizations, or `"include":["navigation"]` to limit the scope. Single resources can still be copied with `sync-layout`.
2. Create `link-translations` groups for all fourteen corresponding paths with only DE, EN, FR and HR site ID/post ID records. No TR entries. The switcher uses these groups and adds `?tfv_lang=CODE` so a request to the destination site writes a one-year SameSite=Lax language cookie and redirects to the clean permalink.
3. Inspect header, footer, menu links, logos, responsive/mobile navigation, text content, Gutenberg block validation, canonical and `hreflang=de,en,fr,hr,x-default` as appropriate. The `x-default` URL must match EN.

## 4. Verification and old URL redirects (later release)

Before redirecting, `tfv-network/verify-site` must return `ready=true`, `error_count=0` on all target public URLs. It checks HTTP status, titles, canonical, hreflang inventory, same-site broken links, and image src/HTTP errors. Also manually inspect the original three Redirection plugin rules and their precedence.

Only then preview/confirm `redirect-section` for EN (1/247/3), FR (1/32/5), HR (1/33/6), DE (1/0/2). Each rule requires HTTP 200 on its exact target. The original source pages become drafts, not deleted, and built-in 301 rules are stored in the network option `tfv_nm_legacy_redirects_v1`. Existing Redirection plugin rules are never changed. The root `/` is excluded from the 301 table because language negotiation requires 302.

Verify samples of old parent pages, old tour pages, legal pages, and direct old HTTP 301 targets. Confirm no redirect chains, loops, or accidental 404s.

## 5. Language-negotiated network root (last)

When all language sites are public, not archived and independently verified, preview/confirm `configure-root-redirect` with `{"enabled":true}`. The feature is **off by default**.

Check `GET /` with `Accept-Language: de` → 302 /de/, `en` → /en/, `fr` → /fr/, `hr` or `bs` or `sr-Latn` → /hr/, `it` → /en/. Cookie `tfv_lang` overrides. Check `Vary: Accept-Language`, `Cache-Control: private`, 302 (never 301), a no-header language chooser, and exclusion of admin, login, REST, cron, sitemap, feed, preview and non-root paths. Test on edge/cache/CDN as well.

## 6. Rollback order

1. **Disable** the root 302 with a confirmed `configure-root-redirect` change (or rollback its backup).
2. Roll back each `redirect-section`, returning the old source pages to their original statuses and restoring the original built-in redirect table.
3. Roll back translation groups and `sync-site-layout` / `sync-layout` in reverse dependency order.
4. Roll back each `migrate-section` from its backup. Newly created draft pages and cloned image attachments go to trash; saved options, previous page metadata and mappings are restored. For a partial migration failure, inspect the available operation backup and stop to review it.
5. Roll back the `prepare-site` options and activation status per target, and re-check site archive/public flags.
6. Clear CDN caches and validate a set of old root, tour and legal URLs.
7. If any rollback conflicts with intervening edits or produces inconsistent IDs, **stop** and restore the independently tested full DB/uploads backup. Never force-delete live content.

## Unimplemented or unverified in this PR

- **Not implemented:** full non-image attachments; guaranteed third-party/unregistered SEO metadata; automatic translated-page group generation; guaranteed conflict-safe rollback under concurrent edits.
- **Not yet verified:** 4-language real WordPress 7.1.4/PHP 8.5 staging execution, WordPress-editor block validity, full media remapping, Playwright smoke tests, real PHP integration tests, network-aware redirect precedence and CDN behavior. Run these before any live rollout.
- `verify-site` is intentionally read-only. It can expose an HTTP-readiness report but cannot by itself mark draft pages as published.
- Section backup snapshots are bounded by existing Network Manager retention (80 entries). Export/retain backup records before performing many successive operations.
