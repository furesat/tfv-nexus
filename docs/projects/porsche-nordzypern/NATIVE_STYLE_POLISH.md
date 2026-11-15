# Porsche Nordzypern · native Gutenberg interaction polish

**15 November 2026** · Porsche Multisite **site ID 8** · `twentytwentyfive`.

## Applied on the live Porsche site

**Header template part 238:** The existing core `navigation` block was updated with its **native Gutenberg typography attribute** `style.typography.textDecoration: "none"`. This is an editable Navigation design setting, not a custom stylesheet. The header still contains all **24 navigation links** and eight group blocks. Read-back verified the setting and unchanged remaining header content. The network manager created a rollback backup: `op20261115130736vqt3uo`.

No other network site, post, page, plugin, custom CSS, or styling setting was changed by this live step. This affects the **header's navigation** only, not all inline links site-wide. The site is a private concept demo, so real customer-facing browser screenshots and Safari QA remain pending.

## Staged in Studio 0.23.1, not live

The parent `tfv/configurator` Gutenberg block now exposes **Selection appearance**:

- **Classic outlined options** (`selectionStyle = classic`): existing look and default for backwards compatibility
- **Soft selections with round markers** (`selectionStyle = soft`): subtler selected option backgrounds, round color markers and image thumbnail dots, no heavy square selection border. Keyboard focus remains visible

This is a genuine Gutenberg attribute/sidebar select, not CSS pasted into a customer page. PHP restricts values to `classic` or `soft`, and a scoped class `tfv-cfg--soft-selection` turns on the bundled plugin styling. Other sites and existing configurators keep their current look until individually opted in.

After release **0.23.1** passes Node/PHP/Multisite/browser/edit-save tests and is installed with a verified 0.23.0 rollback backup, update the **parent Configurator blocks** in site-8 pages **193 (911), 194 (Taycan), 195 (Macan)** via the regular WordPress block editor, select `Soft selections with round markers`, save each page's revision and check radio/checkbox state, tab focus and mobile thumbnails.

## Why the original CSS asset was not deployed

The reference stylesheet `UI_POLISH.css` was produced earlier for the same design goal. An attempt to add it to site-8 **Global Styles custom CSS** was **rejected by the connected WordPress editability guard**, which refuses handwritten CSS and `!important` rules. **Nothing was written**, and the guard was not bypassed. Treat that file as a **visual reference only**, not as the recommended deployment path.

For *remaining text links outside the header*, use the native WordPress **Site Editor → Styles → Elements → Links → Typography → Text decoration** control where supported, or edit individual native Navigation/Link blocks. Do not add `*:focus{outline:none}` or remove focus visibility; avoid changing legal/credit link affordances without accessibility review. Existing site-8 Global Styles CSS was kept unchanged.

## Verification and rollback

1. **Header navigation:** read site-8 template part 238 in `tfv-network/get-page` and verify `core/navigation.style.typography.textDecoration = none`. To undo, use network rollback `op20261115130736vqt3uo`, with an explicit fresh approval, or revert the template-part revision in WordPress.
2. **Before 0.23.1:** verify the site still runs Studio **0.23.0**. No new Configurator block attr should be saved to a 0.23.0-only editor.
3. **After 0.23.1:** test `classic`, `soft`, invalid attribute and keyboard navigation. PHP tests and real Gutenberg editor roundtrip are **still required**. Existing source-level V8/CSS checks are not production verification.
4. Site-8 page screenshots on mobile and desktop remain needed to confirm link decoration and chosen selection appearance. Do not declare them pixel-verified from saved markup alone.

No plugin deployment or PR merge was performed when this report was written.

## Latest staged test record

Exact PR #66 isolated source tests: **77/77 passed** (45 configurator JS, 12 CSS/mobile, 6 Gutenberg editor mocks, 6 private media manifest, 8 site style reference). Added PHP render checks for classic default, soft opt-in and invalid attribute fallback, but no actual PHP/WordPress runtime was executed. A live site8 template update was confirmed in source; screenshots and editor visual roundtrip remain outstanding.
