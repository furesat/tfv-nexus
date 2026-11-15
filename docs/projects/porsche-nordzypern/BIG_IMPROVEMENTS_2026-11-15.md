# Porsche site 8 · Configurator UX relaunch and Network Manager locale safety

**Date:** 2026-11-15 · **WordPress:** `https://tfvtech.art/porsche-kuzey-kibris/` · site ID **8** · **Installed Studio:** 0.23.1 at the time of the changes.

## 1. Live redesign: Configurator overview page ID 8

**Problem verified from the live serialized Gutenberg page:** the overview still said the combined configuration could not be saved and that a dedicated TFV Nexus Gutenberg block had yet to be built. This was factually out of date: the three published configurator pages **193, 194, 195** already use `tfv/configurator` with `selectionStyle: soft`, and the module updates the current page URL query with the selected codes using `history.replaceState()`. The `Link kopieren` action copies the resulting URL. The demo **does not** provide binding vehicle prices or actual orders.

**Applied to published WordPress page ID 8 (slug `konfigurator`) using site-scoped preview and confirmation:**

- Replaced the outdated, single-paragraph instruction block with a concise accurate explanation.
- Added a **native, responsive `tfv/cards` grid** with three manually editable `tfv/card` steps: **01 Modell auswählen**, **02 Ausstattung entdecken**, **03 Link teilen**. Desktop columns=3, tablet=2, mobile=1; no images, no unhelpful decorative CTA buttons, minimal card style, no forced hover effects.
- Kept the existing three model/configurator cards and links unchanged.
- Explicitly maintained the independent concept demo disclaimer, no official prices, binding inquiry or order, and possible illustrative/variant photo mismatch.
- Clarified that the actual configurators **are already native editable TFV Nexus Gutenberg blocks**, not future placeholders.

**Verified server-side:** WordPress `manage-page` response 200; saved page exact serialized content reread and matched the single intended replacement. Status remains `publish`; existing URL and all original links remain. Six total `tfv/card` blocks (three original model CTAs + three new steps). One H1; no `core/html`, broken Gutenberg block nesting, or invalid block JSON. Verified **live registered** `tfv/cards` block schema supports `showImage=false`, `showBadge=true`, `showButton=false`, `layout=grid`, `hover=none`; its `tfv/card` children use content-role `title`, `text`, and `badge`. Checked `Render::card` source: text-only cards render their badge inline.

**Backup for exact rollback:** `op20261115163125nwnq4o`. No other site, image, existing gallery or global CSS was changed.

## 2. In-development platform fix: fail-closed Multisite locale setting

**Problem:** Porsche site8 reports `locale=tr_TR` even after multiple guarded `configure-language de` operations returning HTTP 200. The old `Operations::apply('configure-language')` called `update_option('WPLANG')` without confirming the effective value. This could incorrectly report success when option filters or another factor prevented persistence. The live site still has a language mismatch; do **not** claim it was fixed.

**Code staged in existing PR #66 (not deployed):**

- A new read-only **`get-locale-diagnostics {site_id}`** Network Manager ability, restricted to network admins and exact existing site ID, returns only these benign locale facts: **raw site-specific WPLANG database value**, filtered/effective `get_option('WPLANG')`, `get_locale()`, network-level WPLANG, whether the site is independent, and booleans for active option-filter hooks. The SQL table name comes only from WordPress's switched `$wpdb->options`; the option key is parameterized.
- `configure-language` now checks the effective WPLANG immediately after the update. If the value is wrong, it returns a typed HTTP **409 WP_Error** rather than logging an inaccurate success or changing `tfv_nm_language`. It also verifies the language marker update and reports an error when it fails. Saved operation backups are exposed to the operator for inspected/approved rollback; no blind recovery write is issued when effective locale filters make the previous database value uncertain.
- Multisite PHP regression tests added for an independent temporary `de_DE` blog and an injected `pre_option_WPLANG` filter. They assert the raw-vs-filtered discrepancy is visible, the incorrect locale attempt produces an error, and site context is restored.
- **Source structural QA only:** 12 checks on the exact branch passed; this is **NOT** a PHP syntax test, true WordPress Multisite integration run, PHPCS or GitHub CI. The current **installed Studio 0.23.1 does not yet expose the new diagnostic ability**. This change requires a future verified plugin update under a properly versioned patch release.

## 3. Still-open decisions and quality gates

1. **Site8 locale** `tr_TR`: after the diagnostic ability is installed in a new test build, compare raw and effective values and option filters. Do not retry live locale setting without knowing why previous confirmed attempts did not persist. Verify actual frontend `html[lang]` via browser.
2. **Footer architecture**: site8 draft `footer-design-lab` page ID **343** is a native Gutenberg staging copy, **not yet a synced pattern**. Existing page footers remain duplicated with different source credits. Do not globally replace or remove until a native synced `wp_block` pattern can be created safely under site8 context and desktop/mobile visuals are verified.
3. **Quality bar**: real `audit-editability` scoring and actual desktop/tablet/iPhone screenshots are still unavailable through this site8-scoped connection. Don't report 100/100 or visually approved. Legal draft pages 340/341 remain unpublished; verify their real publisher/data-processing facts before publication.
4. **Software validation**: PHP single/Multisite runners, Node CLI, PHPCS, E2E block roundtrip and final CI were **not run**, per repository release gate. Do **not** merge, deploy or relabel installed 0.23.1 as the patched future version without explicit release approval.

## Final live versus draft boundary

**LIVE:** revised overview page 8 with responsive steps, published, exact content verified; current Studio 0.23.1 and the three soft-style configurator pages from prior turns.

**NOT LIVE:** new locale diagnostics and fail-closed settings safeguards, future synced footer pattern, verified German site language, formal browser/editability and PHP/CI completion.
