# Porsche Nordzypern · Draft legal pages and native navigation audit

**15 Nov 2026 · Actual WordPress site ID 8** · Twenty Twenty-Five · Independent concept/demo. Legal guidance here is a *work queue*, not a final legal assessment.

## Created: Native Gutenberg-only unpublished legal review drafts

| Site-8 page | ID | Slug | Status | Rollback operation |
|---|---:|---|---|---|
| Impressum | **340** | `impressum` | **draft** | `op20261115142245uxfzip` |
| Datenschutzerklärung | **341** | `datenschutz` | **draft** | `op20261115142251t08pvo` |

Both were created through TFV Network Manager **guarded preview + confirmation** with site-8 scope; re-read by ID; both exact Gutenberg serialized contents verified, and draft status verified. Each page has core/heading and core/paragraph blocks only, exactly **one H1**, no Custom HTML or hard-coded CSS. They are **not published**, **not added to public footer or menu**, and **not valid completed legal statements**.

- **Impressum draft:** explicitly states independent concept status, no authorized Porsche dealer/offer, and lists operator identity, contact, required registration information and photo-rights verification as *pending*. No real entity or address was invented.
- **Datenschutz draft:** identifies missing controller/contact, hosting and logs, cookies and consent, form/configurator data flow, third-party services, retention and relevant rights as *items to investigate*. Does not claim that tracking, data transfers or vendor infrastructure definitely exist.
- Before public release: confirm who legally operates the website and the actual jurisdiction, collect verified company and data-processing facts, complete each draft, seek appropriate review and **then publish** and add working navigation/footer links. Do **not** assume Austrian registration merely because TFV also works in Austria.
- The site remains WordPress `public=0`: discourages indexing, **not** a password/private-access restriction. Even a demo that can be reached by URL requires appropriate review before public promotion.

## Header navigation: intentional responsive structure, not duplicate pages

Inspected the **live site-8 header template part 238** again after earlier native no-underline fix.

| Core navigation block | ARIA label | Behavior | Links |
|---|---|---|---:|
| Main expandable menu | `Hauptmenü` | `overlayMenu="always"` | **15** |
| Desktop shortcuts | `Schnellzugriff` | `overlayMenu="never"`, native responsive `hide.mobile=true` | **2** |
| Secondary model choices | `Modelle` | `overlayMenu="never"` | **7** |

24 navigation link blocks, some intentional repeated destinations across distinct menu groups. Each menu serves a different navigation purpose, so **no links were deleted**. The three navigation blocks have separate ARIA labels. No evidence of a broken destination in the serialized WordPress link attributes. Still check mobile layout and actual visibility in a browser before pruning.

## Native site architecture and next work

- Existing header change: core Navigation `style.typography.textDecoration = none`, backup `op20261115130736vqt3uo`.
- Site-8 page changes from previous turn: H1 on pages 4/5/6/7; tabs pills on pages 5/6/9; see `SITE8_LIVE_AUDIT_2026-11-15.md`.
- Footer consolidation remains a *staged proposal*, not deployed, because old pages have attribution differences. See `FOOTER_REUSE_AUDIT.md`; keep originals unless validated in actual browser.
- Locale `configure-language de` operation succeeded (backup `op20261115140147ug4uqq`) but network `get-site` still reports `en_US` due target-blog context reading issue patched in **unreleased PR #66**, not yet validated in actual WP. Do not assert a verified frontend `html[lang]`.
- External screenshot browsing is unavailable for this URL in the current context. Actual desktop/tablet/mobile visual audit, website editability score 100, legal review, image rights and full PHP/Multisite/PHPCS release gates remain outstanding.

## Acceptance

Before announcing launch readiness: each legal draft is replaced with verified information, published only after approval, linked in native navigation/footer; shared footer pilot validated; locale and `lang` verified by a site-8-scoped browser; complete Configurator 0.23.1 QA gates; maintain rollbacks for any updated blocks.


## All-three-menu live update

**Live full-menu polish (15 Nov 2026):** Native text decoration was confirmed as `none` on all three Navigation blocks (Hauptmenü, Schnellzugriff, Modelle) in header template part **238**. The earlier main-menu-only update was followed by one isolated, preview-guarded update of the other two groups, with backup **`op20261115142420hr1tcx`**. Read-back of the entire header matched the intended Gutenberg change; all **24** navigation links, eight core group blocks and surrounding content stayed byte-for-byte unchanged. The three navigation groups are **intentional responsive UI**, so no duplicate link removal was attempted.

The legal templates are **drafts only**. If the site operator proves to be an Austrian business, a relevant starting point is the [WKO website Impressum guide](https://www.wko.at/internetrecht/website-impressum); the site's actual operator and jurisdiction must be checked first. This is not a substitute for legal review.
