# Porsche site 8 · Footer reusability and disclosure audit

**15 Nov 2026 · Read-only content audit.** Site: `https://tfvtech.art/porsche-kuzey-kibris/`, ID **8**, Twenty Twenty-Five. No live footer migration or CSS write was made in this audit.

## Verified architectural problem

The current site appends a separate **core/group footer-shaped section** to every page. That means the customer must edit the same navigation and source credits in many individual pages. The current Global Styles CSS includes `.wp-site-blocks>footer{display:none}`, which hides the theme's **actual shared footer** rather than using a reusable native `wp_template_part`. This is a maintenance and consistency problem, even though the copied Gutenberg groups themselves remain editable.

| Pages | Source-group shape | Notes |
|---|---|---|
| **5, 6, 7, 8, 9, 172, 173, 193, 194, 195** | Identical final `pk-footer` group, ~1,292 serialized bytes on each of 10 pages | Includes Porsche Newsroom / AI concept image-source disclosure, explicit warning that commercial reuse rights are not asserted |
| **10** | Older `pk-footer`, 1,079 bytes | Preserves CC BY 4.0 coat-of-arms attribution, but lacks later Newsroom-specific disclaimer |
| **11, 12, 13** | Identical older `pk-footer`, 1,074 bytes | Same coat-of-arms attribution; important not to erase the credit when consolidating |
| **4** homepage | Independent complex custom footer section | Contains a broader link grid and extended image/source credits; should not be replaced with a shorter footer without UX review |

These were inspected using the actual **site-8** network-manager `get-page` payloads, not guessed from the public screen. The native site-8 layout inventory confirms an existing `footer` template part, but that does **not** mean this site's hidden default footer currently replaces the page-level copies.

## Recommended incremental migration, without blind global edits

1. **Prepare canonical footer as real WordPress template part.** Preserve homepage-level navigation hierarchy, the independent-demo/no dealership statement, copyright/source credits and both publisher and coat-of-arms credit where relevant. All copy and links must be native Gutenberg blocks, not raw HTML or site-owned handwritten CSS.
2. **Design review in staging:** inspect full-width desktop, 768px tablet, 390px and 320px phones, contrast, keyboard focus and the mobile menu. Confirm no duplicate footer appears when the native template part is enabled.
3. **One-page pilot:** pick a noncritical page (e.g. page 11 Service) and replace only its duplicated last `core/group` with a native, editable `core/template-part` strategy. Use a guarded WordPress revision and `manage-page` rollback. Verify preview and visible DOM compared with the old layout before continuing.
4. **Expand by content group**, preserving the distinction between model/editorial photo rights statements and the logo/coat attribution. If footer-specific legal credits differ per page, retain those in the page body as a separate, appropriately labelled Gutenberg paragraph.
5. **Remove the theme-footer-hide rule only through an approved native WordPress Style workflow.** The connected editability guard has already refused handwritten Global Styles CSS. Do not bypass it, append more override CSS or simultaneously remove all copied footer blocks.
6. Add final **Impressum/Datenschutz** links only after real publisher details, data processing, analytics/cookie and hosting disclosures are verified. Currently these legal pages are not published, and the site's `public=0` merely discourages indexing; it is **not authentication/password protection**.

## Blockers / acceptance

- No full browser computer view was available to establish visual equivalence, so no footer consolidation was attempted on production.
- Native Gutenberg 100/100 editability after migration, no duplicate footer in HTML, consistent source/legal attribution and links on all pages, WP core template-part edit/save roundtrip.
- Existing site-8 `tfv/configurator` pages must not be modified by this footer task, and Studio 0.23.1 candidate PR #66 must remain separate from live page approvals.

**Do not mark migrated until every page is re-read and visually validated.**
