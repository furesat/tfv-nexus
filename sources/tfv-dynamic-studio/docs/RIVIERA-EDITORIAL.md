# Riviera Editorial · original premium coastal kit

Version target: **TFV Dynamic Studio 0.5.4** · slug: `riviera-editorial`

## Design intent

Mediterranean travel / boutique hospitality, not a recolor of Alpine Atelier.
The brand is built around a sea-ink / parchment contrast, Cormorant Garamond
display typography, accessible Manrope body copy, clay-red action details,
and generous asymmetric editorial compositions.

References (art direction only; no licensed template files or assets taken):
- [Palmera](https://www.framer.com/marketplace/templates/palmera/)
- [Veya Stays](https://www.framer.com/marketplace/templates/veya-stays/)
- [ORA Luxury Stay](https://www.framer.com/marketplace/templates/ora-luxury-stay/)

## Anatomy

| Gutenberg pattern | Purpose |
| --- | --- |
| `tfv/riviera-hero` | Asymmetric split hero, portrait image, two CTAs |
| `tfv/riviera-story` | Typography-led editorial introduction |
| `tfv/riviera-stays` | Two editable categories, no fictional prices |
| `tfv/riviera-moments` | Three photographic experiences |
| `tfv/riviera-journal` | Large image + offset storytelling |
| `tfv/riviera-manifesto` | Deep-colored brand statement |
| `tfv/riviera-inquiry` | Real TFV inquiry form + editable contact copy |

Six editable pages: **Startseite, Aufenthalte, Erlebnisse, Journal, Über uns, Kontakt**.
Header and footer use native WordPress navigation, while layouts are
regular WordPress blocks that site owners can edit and replace.

## Safest way to try it

1. Ensure plugin version 0.5.4 is installed on a **staging site**, not the current live CCT site.
2. Open **TFV Studio → Library & Theme**; choose **Riviera Editorial**.
3. Install as **draft**. `safe_draft` prevents changes to the public front page,
   current design preset and live header/footer.
4. Open individual draft pages to review and replace demo photography, room
   descriptions, contact information, privacy notice and sender email.
5. Verify keyboard navigation, screen readers, phone widths and image aspect ratios.
6. Apply design/header/footer and publish deliberately **only after approval**.

All images reference bundled TFV demos with intentionally replaceable alt text.
Neither real availability nor room rates are shown. This is a theme/site-kit
package, not a functioning booking engine. The form uses the plugin's existing
inquiry capability, subject to its email configuration.

## QA contract

- `npm run lint:php`
- `npx wp-scripts lint-js src`
- `vendor/bin/phpcs`
- `npm run package`
- `WP_ROOT=/path/to/disposable-wordpress php tests/php/run.php riviera`
- `node tests/e2e/theme-builder.mjs` in an isolated WordPress + Playwright site

The GitHub workflow covers lint/package; it does **not** substitute for
a real Gutenberg validation / multi-device screenshot review.
No live deployment, content deletion or merge is part of this PR.
