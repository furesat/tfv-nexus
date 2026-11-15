# TFV Nexus · Precision photo matching in configurators (PR for #64)

**Status:** Opt-in proposal in branch `feat/configurator-image-matching-64`. Not deployed and not installed on WordPress yet.

## Editor usage

1. Open a page containing a native **Configurator** (`tfv/configurator`) block.
2. Inside it, insert **Configurator image match** (`tfv/config-photo`) as another child, alongside its existing **Configurator step** blocks.
3. Name the rule in the editor (e.g. "Carrera T · Weiß").
4. In the sidebar, enter **Required option codes**, one per line. Use the exact codes already shown in the option settings, e.g. `carrera-t` and `weiss`.
5. Select one or more **Large images** from the same WordPress site's Media Library. Attach precise German alt text that names the real variant, colour and angle.
6. Add more rules for other verified combinations. A rule with the most matching option codes wins; ties retain the first rule's image.
7. Set a **Standard image** at the parent Configurator as an explicitly illustrative fallback. If no exact combination rule matches, this image is shown with the existing "Vorschau…" warning. Without a default image, unmatched combinations show no car picture and display the warning.

**Example for site 8 after deployment:** Model option code `carrera-t` + colour option `weiss`, use existing WordPress media IDs **212** and **213**, which the private catalogue attributes to a **white Porsche 911 Carrera T**, not a generic Carrera. Do not reuse these two pictures for `carrera` unless the example nature is explicitly disclosed.

### Native block markup example (editor produces this automatically)

```html
<!-- wp:tfv/config-photo {"title":"Carrera T · Weiß","match":["carrera-t","weiss"],"images":[{"id":212,"alt":"Porsche 911 Carrera T in Weiß, Referenzfoto"},{"id":213,"alt":"Porsche 911 Carrera T in Weiß, weitere Ansicht"}]} /-->
```

**Important:** This is source-only documentation. Inserting the block on a live page **before the updated plugin has been installed** will trigger WordPress's unknown-block handling. Stage and test the plugin first.

## Backward compatibility

- Existing 911/Taycan/Macan configurators without a `tfv/config-photo` block retain the prior image-source selection logic and saved option codes.
- Image matching is opt-in. Once *any* image-match block is present, the new precise mapping takes precedence over legacy per-option photo swapping.
- Matching checks the selected codes from *all* steps; it is not dependent on the order the visitor clicked.
- A rule is not emitted when it has no valid source image or no valid codes. A stale or missing mapping cannot show unrelated photos as an "exact" match.
- All media references are WP-native editable gallery fields; no embedded Custom HTML, runtime network calls or hard-coded site URLs.

## Test and rollout checklist

- Native JavaScript V8 mock regression suite: **12/12** passing, including photo-match specificity, model switching, Undo, Reset, shared URL restore, missing base images and no stale-photo leakage.
- PHP render test cases were added; **full PHP tests, editor validation, PHPCS and real browser tests remain unrun** at this stage.
- Before merging or releasing: run `cd packages/studio && node --test tests/js/configurator-state.test.mjs`, single-site + Multisite PHP suites, PHPCS, editor tree/native validation and live Chromium/Playwright on staging.
- Deploy as a new patch/minor version with cache busting; never overwrite the already-live 0.22.1 without a tested release.
- Verify site 8 and unrelated Multisite blogs; ensure audit-editability stays **100/100**.
- For all Porsche image sources see the private `IMAGE_MANIFEST.json`. Porsche Newsroom photo availability does not grant commercial reuse rights.
