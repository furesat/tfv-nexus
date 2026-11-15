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

## 15 Nov: nonpublic Footer Design Lab pilot created

**Live WordPress write, site 8 only, without changing published pages:** created **draft page 343**, slug `footer-design-lab`, title `INTERNE VORSCHAU | Footer Design Lab`, with guarded Network Manager preview/confirmation. Backup ID **`op20261115143916ahrve0`**. The exact saved content was re-read and matches the proposal byte-for-byte. Draft contains only native Gutenberg H1, paragraph and `core/group` blocks, one existing `pk-footer` design copy, 5 link targets, no `<script>` or iframe, and both Porsche Newsroom editorial source caveat and existing `Kai xzzrs, CC BY 4.0` image-credit reference. It has **not been published** or added to navigation.

**Actual native block structure check:** inspected the draft alongside already published pages 4,5,11; all WordPress comment block tags were balanced, block-attribute JSON parsed, div opening/closing tags balanced, and the new draft has one H1. These were static source inspections, **not** a real Gutenberg visual/edit-save/preview E2E test.

### Safer consolidation choice: synced WordPress Pattern

Because the current site's true theme footer is hidden via Global Styles and page-level `pk-footer` groups are in use, a **Synced Pattern** is safer than immediately exposing/changing the global footer template part:

1. In **site 8** Gutenberg editor, open **draft page 343**, select **only the `pk-footer` Group** using List View. Use the block's menu **Create pattern** and enable **Synced**. Give it a distinguishable name such as `Porsche | Footer gemeinsam`. This creates a native WP synced `wp_block` pattern which clients can edit centrally. Do not include the draft lab's H1/instructions in the pattern.
2. Preview and screenshot the saved pattern on desktop and phone in the private draft. Check source credits, icon attribution, spacing, keyboard focus, exact model/menu links, and that the pattern works even while `.wp-site-blocks>footer{display:none}` is present. **No CSS guard bypass**.
3. Pilot on the **Service page 11** only, under a guarded revision: replace that page's duplicated final footer Group with an instance of the Synced Pattern. Compare markup and rendered screenshots. Keep all its existing source attributions; the new shared pattern intentionally includes both Newsroom and coat-of-arms source notes.
4. Expand in small groups only after visual and editability 100/100 QA; preserve any page-specific credits as separate page paragraphs. Remove each old footer **only after** verifying the new pattern is displayed once and is editable.
5. Leave the native template-part footer hidden until a separate global theme migration is actually tested. Do not simultaneously enable the template footer and install the pattern everywhere.

WordPress documents that **Synced Patterns update everywhere they are used** and can be created via **Create pattern → Synced** in the block editor: https://wordpress.org/documentation/article/reusable-blocks/. This uses Gutenberg rather than custom HTML/CSS.

**Current limitation:** the site-8 Network Manager supports a guarded draft **page** creation but does not expose a site-8-scoped `wp_block` / synced-pattern creator; root-scoped WordPress block tools target **site 1**, and must not be used. Therefore **only the native draft/pilot source** has been created. No shared synced pattern or production footer replacement has been falsely claimed.

## Current implementation boundary

**Site-8 draft page 343 is not a synced pattern yet.** The page is a safe editorial source for the pilot. The connector can create/edit this site's normal pages but cannot safely create a site-8 native `wp_block` from the main-site scoped tools. Conversion via the site-8 Gutenberg editor is still pending. No public page has its copied footer replaced, and the hidden theme-footer CSS remains intact.

## 15 November: staged automated Synced Pattern lifecycle

- Source in **draft PR #67** (not deployed): guarded, site-scoped `wp_block` creation from one existing `core/group` in a chosen site's native draft page, plus read-only inventory, fingerprinted preview and rollback safety. Target: site8 draft343 `pk-footer`. This can provide one centrally editable shared footer after a separate validated release and a one-page pilot.
- Site8 draft343 footer Group named `Gemeinsamer Footer | Entwurf` for customer List View. Preview/confirm, exact read-back, rollback `op20261115172930y56luy`; no public page changes.
- **No claim that a synced pattern has been created yet**, no mass replacement. Full source and release gates: `SYNCED_FOOTER_IMPLEMENTATION.md`.
