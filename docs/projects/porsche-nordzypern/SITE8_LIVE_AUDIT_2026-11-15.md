# Porsche site 8 · Live Gutenberg QA and corrections

**Date:** 2026-11-15 · **Project:** Porsche Nordzypern (independent concept demo) · **Site:** `https://tfvtech.art/porsche-kuzey-kibris/`

This report distinguishes confirmed WordPress **content/attribute** inspections from live **visual browser** testing. All updates were performed through TFV Network Manager `manage-page` on **site ID 8**, with an approved preview and one-time confirmation for each update. No custom HTML/CSS, theme templates or other network site was modified by this quality pass.

## Confirmed issues and live corrections

| Site 8 WordPress page ID | Issue found in published native blocks | Correction in WordPress | Verified WordPress backup ID |
|---|---|---|---|
| **4** Startseite | Main hero started with an H2, **no H1** | First carousel hero heading `Macan. Neu gedacht.` changed to native core H1, preserving exact text, class and all other page blocks | `op20261115132726hmfiau` |
| **5** Modelle | Main hero began with H2, native `tfv/tabs` used squared/underline selection | First heading `Finden Sie Ihr Fahrerlebnis.` set to H1 and native Tabs style `underline → pills` | `op20261115132702bogrda` |
| **6** 911 Carrera | Main hero began with H2, native `tfv/tabs` used underline | First heading `Mit jeder Kurve näher am eigenen Gefühl.` set to H1 and Tabs style `underline → pills` | `op20261115132711ompmcu` |
| **7** Taycan | Main hero began with H2, **no H1** | First heading `Geschwindigkeit ist mehr als eine Zahl.` set to native H1 | `op20261115132718vegtqm` |
| **9** Fahrzeuge | `tfv/tabs` still used underline tabs | Switched native Tabs style `underline → pills` | `op20261115132732xio7ga` |

A previous, separate live edit to **header template 238** set native core Navigation `style.typography.textDecoration = none`, backup `op20261115130736vqt3uo`. It preserved 24 navigation-link blocks and eight group blocks.

**Save verification:** after each update, fetched the site-8 page again and compared the **complete serialized Gutenberg content** with the expected single-block change. All five saves returned HTTP 200 and read-back exact match; navigation and other block counts did not change.

## Completed read-only structural audit

- **16** published pages plus one internal image catalogue draft were listed through the site-8 Network Manager. The 15 regular content pages were inspected; header template 238 was inspected separately.
- **15/15 content pages** now have exactly **one H1**. No duplicate HTML IDs detected.
- No broken internal site-8 path in the inspected literal `href` targets (based on existing published page slugs). Note that this does **not** prove external HTTP responses or accessibility on every browser.
- Home page gallery anchors `/modelle/#panamera-turbo-s` and `/modelle/#cayenne-electric` both point to HTML IDs found in the target page's Gutenberg content.
- No missing `alt` attribute in the explicit HTML `<img>` tags seen in the inspected page source. Dynamic gallery media should still be inspected separately for accurate descriptions.
- The three previously underlined native `tfv/tabs` parent blocks now declare `{"variant":"pills"}` and remain directly editable in the Gutenberg sidebar.
- Original image gallery matching, custom blocks, image IDs, page slugs, menu links and independent-concept disclaimer were not changed in this pass.

## Remaining issues to address, not silently modified

1. **Site locale mismatch:** site 8 uses `en_US`, while its public-facing headings and copy are German. Correct this only through the **site-specific WordPress language setting**, after ensuring the Multisite language-to-site mapping will not be overwritten. Do not call the network `configure-language` ability blindly: it may affect language network assignments.
2. **Legal publication readiness:** the 16 published pages list does not include a dedicated `Impressum` or `Datenschutz` page. The site is currently configured with `public=0` (private/demo). Before public launch, verify the legal requirements and draft accurate pages using approved legal details. Do not invent a real dealership identity, contact address or privacy policy.
3. **Live visual and interactive QA pending:** native markup was inspected, not browser pixels. Test carousel H1 visibility, pill styling, mobile menu, keyboard focus, thumbnail carousel, contrast, mobile Safari and image HTTP errors using an authorized browser session. A native block style is not a promise of perfect visual rendering.
4. **Studio 0.23.1** is still only in existing draft PR #66. The installed network plugin last verified as **0.23.0**; its new per-configurator `selectionStyle: soft` control is not yet available live. Do not add 0.23.1-only block attributes before the validated release.
5. External Porsche photo commercial reuse and exact trim/paint source evidence require a separate approval process. See `MEDIA_EVIDENCE_GAPS.md`.

## Future verification

Read `get-page` for site8 pages **4,5,6,7,9,238** to confirm native H1, `tfv/tabs.variant=pills`, and `core/navigation.style.typography.textDecoration=none`. For rollback use the specific backup IDs above only after a fresh preview/authorization. Do not globally revert unrelated concurrent customer edits.

**Scope conclusion:** five native content fixes were saved and read-back verified live on **site 8**. No main-site or other Multisite changes, new plugin installation or theme/vendor CSS mutation were performed.

## Follow-on QA: per-site locale and footer architecture

- **Site 8 German locale:** A guarded `configure-language` operation was successfully applied to **independent Porsche site 8 only** with `language=de` (`WPLANG=de_DE` in operation source), rollback **`op20261115140147ug4uqq`**. TFV audit reports `configure-language: ok`, and previously assigned network language sites DE=2/EN=3/FR=5/HR=6 remained **unchanged**. The existing network `get-site` endpoint **still returned `en_US` and an empty language string** after the successful save: `locale` is currently built using cached `get_locale()` from the root REST request, while `language` intentionally remains empty for an **independent** site. The endpoint's old value is not evidence the site option reverted. Fixed `Core::site_info` in Studio 0.23.1 draft PR #66 to prefer target site's `get_option('WPLANG')`, and added a Multisite PHP test. **Actual frontend `html[lang]`, PHP/WordPress tests and new endpoint output cannot be verified until the plugin update or a site-8-scoped browser is available. Do not claim them verified.**
- **Footer duplication:** native `wp:group` footer is individually copied into all 15 content pages. Ten pages share identical 1,292-byte footer; four older pages have separate CC BY coat-of-arms attribution footers (1,079 / 1,074 bytes), while home page uses a richer unique footer. The global site CSS contains `.wp-site-blocks>footer{display:none}`, so the actual WordPress shared footer template part is hidden. See [`FOOTER_REUSE_AUDIT.md`](./FOOTER_REUSE_AUDIT.md) for staged native template-part migration strategy; **no footer/CSS migration was attempted on live** due unavailable browser visual comparison and legal credit differences.
- **Configurator model-photo audit:** pages 193/194/195 have native `tfv/config-photo` mapping blocks; installed plugin/branch code prefers the exact matching rule and otherwise a visibly illustrative standard fallback. Historical `imageSource` color/interior choices do **not** override explicit-rule fallback while photo rules exist. Therefore no risky reset/removal of legacy image IDs was done.
- **Other source checks:** no empty anchors, fake `#` buttons, unsafe blank-target links or placeholder strings were found in the 15 content pages inspected. JS tabs already support arrow/Home/End keys, `tablist`/`tab`/panel relationships, selection states and focus management, so no unnecessary replacement of working tab scripts was made.
- **Visibility warning:** `public=0` means search engines are discouraged; it is not password protection. Site still requires actual legal `Impressum`/`Datenschutz` and imagery-rights verification before public marketing.

## Follow-on native drafts and complete header no-underline

- WordPress site8 created **two unpublished draft pages**: Impressum ID **340**, slug `impressum`, backup `op20261115142245uxfzip`; Datenschutzerklärung ID **341**, slug `datenschutz`, backup `op20261115142251t08pvo`. Both contain explicitly provisional **Gutenberg core heading/paragraph blocks**, no invented real company, legal or data-processing assertions. Read-back content matched the proposal, and status was `draft`. Not in published nav/footer.
- The header's other **two native Navigation groups** were also configured with `style.typography.textDecoration = none`, making all three consistent (Hauptmenü, Schnellzugriff, Modelle). Guarded preview then write, exact read-back verified all 24 links, eight group blocks unchanged; backup **`op20261115142420hr1tcx`**. No CSS overrides were deployed.
- Header navigation destinations repeat intentionally across menus for different viewports and quick access. Do not delete before seeing desktop/mobile rendered layouts. [Full legal/nav audit](./LEGAL_DRAFTS_AND_NAV_AUDIT.md).
