# Porsche site 8 · TFV Dynamic Studio 0.23.1 live activation

**15 November 2026, latest site-8-scoped Network Manager read/write.** This is a runtime block-content audit, not a rendered desktop/iPhone screenshot, full PHP suite, accessibility score or pixel QA.

## Verified installed plugin and native editor registration

- Network-active WordPress plugin `tfv-dynamic-studio/tfv-dynamic-studio.php` is **0.23.1**. This is **installed live**, independently of the still-open draft GitHub PR #66.
- Registered server block type `tfv/configurator` exposes **`selectionStyle` string with default `classic`**, and the new localized gallery caption/error/retry text attributes, all role `content`. The existing gallery CSS includes the `.tfv-cfg--soft-selection` class and maintains keyboard `:focus-visible` outlines.
- The WordPress server Site Health tool returned **18 good, three recommendations, zero critical** for the *connected main-network site context*. These checks are **not** an independent Porsche-site 8 mobile browser audit.

## Three live configurators upgraded to native soft selection

Each update changed **only** the parent Gutenberg `<!-- wp:tfv/configurator {...} -->` attributes in the named site-8 published page, using an approved `get-sync-preview` then one-time `manage-page` write. Every save returned HTTP 200, with exact serialized-content readback, unchanged non-parent blocks, photo rules and published status.

| Page | Native selectionStyle `soft` saved | Localized gallery copy saved | Options | Exact photo rules |
|---|---|---|---:|---:|
| **193 · 911 Carrera** | backup `op20261115153604krrzah` | `op20261115153800rfn2rw` | 24 | 2 |
| **194 · Taycan** | `op20261115153611d6vb3g` | `op20261115153810nzzty8` | 23 | 3 |
| **195 · Macan** | `op20261115153619xjbqls` | `op20261115153818whyxap` | 22 | 3 |

New editable Gutenberg parent attributes in all three pages:

- `selectionStyle = soft`
- `photoCountText = Bild %1$d von %2$d`
- `prevImageText = Vorheriges Fahrzeugfoto`
- `nextImageText = Nächstes Fahrzeugfoto`
- `retryImageText = Foto erneut laden`
- `imageLoadFailedText = Dieses Foto konnte nicht geladen werden. Bitte erneut versuchen oder eine andere Ansicht wählen.`
- `noPhotoText = Für diese Konfiguration ist noch kein Foto hinterlegt.`

**Post-save source audit:** 3/3 pages published; 5 native configurator steps on each; 69 options total, eight nonempty exact-match photo rules total. All required rule match codes exist among the actual option codes; every exact-rule photo has an image ID and ALT. WordPress serialized block comments and JSON are balanced, with no malformed nesting. **This is not proof that the actual photographs match paint or trim or are legally reusable.**

## Unresolved language-setting persistence mismatch

Despite German page content, Network Manager `get-site` currently reports **`locale: tr_TR`**, independent-site `language: ""`, `public:0`.

On this turn the guarded `configure-language` plan explicitly said `Configure locale for blog 8 to de_DE`; executing it returned HTTP 200 and rollback **`op20261115153518uf5zaj`**, and DE/EN/FR/HR network site assignments remained unchanged. **Immediate read-back still reported `tr_TR`**, so the locale change is **not verified/effective**, despite write success. Earlier attempts reported a similar discrepancy. Do **not** claim German WordPress locale was fixed. Independent-site `language:''` is intentional and separate from site locale.

What to investigate in the WordPress runtime before retrying: site-8 `WPLANG` option, network default language, `pre_option_WPLANG`/`pre_update_option_WPLANG` filters, caches under `switch_to_blog(8)`, and any competing writes or locale plugins. Don't route around AI write/permissions guards. The site-8 UI is protected against wrong-language default gallery copy by the explicit German `tfv/configurator` overrides listed above, but this does not fix HTML `lang` or all editor/localization strings.

## Still outstanding before marking visually finished

- Real site-8 browser checks at desktop/tablet/iPhone sizes: selection round markers, focus contrast, buttons, gallery swipe/keyboard, image error recovery, and true Gutenberg editor save/reopen.
- Site8 `html[lang]`, complete locale persistence, legal Impressum/Datenschutz review (draft pages 340/341), exact manufacturer photo and copyright rights.
- `php tests/php/run.php` on a **disposable WordPress Multisite**, standalone Node/PHPCS and GitHub CI. The existing branch isolated test suite is not equivalent to those.
- Synced Gutenberg footer pattern creation is not complete; draft Footer Design Lab page **343** remains nonpublic. The existing footers must not be removed until a safe site-8 native synced-pattern workflow and rendered visual comparison are verified.

**No plugin upload, PR merge, source code changes or network-root site edits were made during this activation pass.**
