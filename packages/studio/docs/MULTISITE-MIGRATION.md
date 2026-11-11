# Croatia Classic Tours: Multisite migration inventory (read-only)

Observed through existing TFV / Easy MCP AI read tools on 2026-11-10. **No sites created and no live pages changed.**

| Path | Existing main-site page | Risk before creating a subsite |
|---|---|---|
| `/` | Home page **54** | **Critical**, preserve home and existing tour pages |
| `/en/` | Page **247**, English landing | **Collision**, do not create `/en/` subsite without manual plan |
| `/fr/` | Page **32**, French landing | **Collision**, do not create `/fr/` subsite without manual plan |
| `/hr/` | Page **33**, Croatian landing | **Collision**, do not create `/hr/` subsite without manual plan |
| `/de/` | Page **97**, German page (permalink seen as `?page_id=97`) | **Inspect existing page and permalink/rewrite rules before any DE network site** |
| `/tr/` | No top-level main-site page found at inspection | Confirm with full inventory before allocating |

Subpages already exist under `/en/`, `/fr/` and `/hr/`. Examples: page **294** `/en/ueber-uns/`, page **300** `/fr/ueber-uns/`, page **306** `/hr/ueber-uns/`; page **299** `/en/datenschutz/`, **305** `/fr/datenschutz/`, **311** `/hr/datenschutz/`. Tour pages also exist, including **282–293** in FR and HR. Current main site is English-locale and uses page 54 as front page.

## Mandatory manual migration sequence

1. Confirm actual `get_sites()` network inventory, complete `wp_posts` hierarchy, canonical URLs, attached media and custom menus. Capture a complete database, upload-directory and theme snapshot with an independently tested restore procedure.
2. Export all current language pages with parent-child relationships, slugs, meta, featured/media attachments, navigation and links. Do not alter prices, dates, booking records or published text semantics.
3. On staging only, assign distinct target blog IDs and locales. **Never create a site at a path already served by main-site pages without an explicit cutover strategy.**
4. Copy candidate pages as **drafts** using confirmed Network Manager previews, map attachment IDs per target site, check rendering and Gutenberg round-trips.
5. Review all translated `page_id` mappings; preserve matching language page, fall back to language homepage where missing. Check language switcher inside mobile navigation, logo homepage, `hreflang`, canonical, sitemaps, search indexing and historical inbound URLs.
6. Prepare per-URL 301 redirect map, export a rollback manifest and test redirects on staging. Confirm WordPress site resolution and rewrite rules before editing live network paths.
7. Plan a separate production maintenance window. Cutover requires an explicit human-approved migration and independent restore test. **This PR never performs live migration.**

## Non-goals of first release

No automated URL/site cutover, site deletion, global template/Global Styles rewrite, bulk plugin updates, user deletion or Super Admin assignment.


## Layout dependencies in the staged rollout

Before enabling a genuine language subsite at `/en/`, `/fr/` or `/hr/`, inspect the root site's existing page hierarchy and reserve routes. After draft pages are mapped, transfer Gutenberg navigation posts with `sync-layout`; only then copy matching header/footer template parts that reference those menu IDs. Apply user Global Styles only if both sites use the same active block theme. The module refuses to guess page IDs or hard-coded media URLs and does not perform a URL cutover. Review the logo-home link, mobile menu, site-wide typography, hreflang and historical redirects on staging separately.
