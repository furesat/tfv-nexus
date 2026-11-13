# WordPress Inventory: TFV / Croatia Classic Tours

**Observed read-only:** 2026-11-10 via the connected TFV WordPress tools. This is a partial inventory of the currently connected site, not a verified census of every multisite blog.

## Runtime
- URL: https://tfvtech.art
- WordPress site name: Croatia Classic Tours
- WordPress version: 7.1.4
- Current site's configured language: en-US
- Theme: Twenty Twenty-Five according to saved templates and existing documentation; confirm runtime active theme in a later read.
- TFV Dynamic Studio: **0.7.1**, network-active (observed).
- Easy MCP AI: **2.4.1**, network-active (observed).
- Kadence Blocks: **3.9.0**, network-active (observed).
- Five network-active plugins observed in total (Akismet, Easy MCP AI, Hello Dolly, Kadence Blocks, TFV Dynamic Studio).

## Pages and media on current connected site
- `wp_list_pages(status=publish)`: **3 published pages** total as exposed by this connection:
  - ID 54, Croatia Classic Tours home, permalink https://tfvtech.art/.
  - ID 657, ADRIA LAB interactive experience (unlinked test page).
  - ID 662, ADRIA LAB German experience (unlinked test page).
- `wp_list_media(per_page=1)`: **95 media items** reported. This is an item count, not evidence that each is correctly used.
- `wp_list_templates(type=template_part)`: **29 template parts** reported; include local header/footer variants.
- `wp_list_menus`: no classic menus; block navigation entries include ID 4 (Navigation), ID 656 (ADRIA LAB private-page navigation), ID 663 (ADRIA LAB German).

## Multisite caution
- Existing runbook identifies network site IDs: 1 root, 2 DE, 3 EN, 4 TR archived, 5 FR, 6 HR.
- Those IDs are from the *repository's migration documentation*, **not newly verified through `get_sites()`** in this session.
- Historical repository migration documents may describe earlier main-site page counts and URL collisions (e.g. /en/, /fr/, /hr/). Do not assume those counts remain current after recent migrations.
- Currently connected read-only WordPress tools do not expose an authoritative network site listing, so each language site's live content, ID and status require separate verification.
- Root site reports language en-US. Do not equate this with all language sites.

## Existing GitHub deployment
- Private plugin repo: https://github.com/furesat/tfv-dynamic-studio.
- `.github/workflows/build.yml`: build / ZIP workflow.
- `.github/workflows/deploy-wordpress.yml`: manual, explicitly gated staging/production workflow with SSH/WP-CLI prerequisites and plugin-code backup only.
- `docs/DEPLOYMENT.md`: confirms repository is source of truth for **plugin code only**, not content, menu/database/media state.
- Full database and uploads backup + tested restoration is still required before any content deployment.

## Next inventory pass
1. Obtain authoritative all-site list: site ID, domain, path, public/archive state, locale, active theme, front-page post ID.
2. For each site enumerate pages, posts, collections, menus, templates/template parts, Global Styles, images/media and translations.
3. Record stable source-to-target mapping, internal URLs, redirect rules, language switcher and SEO metadata.
4. Produce an export manifest with checksums, verified server-side page counts and backup references.
