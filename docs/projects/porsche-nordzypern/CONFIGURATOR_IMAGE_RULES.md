# TFV Nexus · Precision photo matching in configurators (PR for #64)

**Current status (15 Nov 2026):** Native `tfv/config-photo` matching was released and verified on the WordPress network in **Studio 0.23.0** (also present on repository `main`). Porsche site **8** already uses editable mapping blocks on its 911, Taycan and Macan configurator pages; verified mappings are listed below. Further gallery UX, recovery and accessibility changes are staged only in **draft PR #66 / Studio 0.23.1**, not deployed. This file began as the historical PR #64 implementation proposal.

## Editor usage

1. Open a page containing a native **Configurator** (`tfv/configurator`) block.
2. Inside it, insert **Configurator image match** (`tfv/config-photo`) as another child, alongside its existing **Configurator step** blocks.
3. Name the rule in the editor (e.g. "Carrera T · Weiß").
4. In the sidebar, enter **Required option codes**, one per line. Use the exact codes already shown in the option settings, e.g. `carrera-t` and `weiss`.
5. Select one or more **Large images** from the same WordPress site's Media Library. Attach precise German alt text that names the real variant, colour and angle.
6. Add more rules for other verified combinations. A rule with the most matching option codes wins; ties retain the first rule's image.
7. Set a **Standard image** at the parent Configurator as an explicitly illustrative fallback. If no exact combination rule matches, this image is shown with the existing "Vorschau…" warning. Without a default image, unmatched combinations show no car picture and display the warning.

**Already-used editor example for site 8 (0.23.0):** Model option code `carrera-t` + colour option `weiss`, use existing WordPress media IDs **212** and **213**, which the private catalogue attributes to a **white Porsche 911 Carrera T**, not a generic Carrera. Do not reuse these two pictures for `carrera` unless the example nature is explicitly disclosed.

### Native block markup example (editor produces this automatically)

```html
<!-- wp:tfv/config-photo {"title":"Carrera T · Weiß","match":["carrera-t","weiss"],"images":[{"id":212,"alt":"Porsche 911 Carrera T in Weiß, Referenzfoto"},{"id":213,"alt":"Porsche 911 Carrera T in Weiß, weitere Ansicht"}]} /-->
```

**Important:** The `tfv/config-photo` block is already registered in the verified installed Studio 0.23.0, but any **new** block attribute or frontend behavior from draft PR #66 requires the tested Studio 0.23.1 release. Never add an unsupported attribute to a live page as part of an unpublished feature.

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

## Verified live mappings · 2026-11-15
**Evidence caution:** This table records matching rules saved in WordPress, **not** independently verified paint and upholstery for every photo. In particular, among Macan GTS images 200/201/202/203/205, only ID **203** has a recorded manufacturer-source verification specifically for Carmine Red. IDs 201/205 have unverified paint, 202 has unverified upholstery and 200 lacks separate evidence. See [`MEDIA_EVIDENCE_GAPS.md`](./MEDIA_EVIDENCE_GAPS.md). Treat these as pending visual/source checks, not a right to use the images commercially.


WordPress **site ID 8**, TFV Studio **0.23.0**, pages 193/194/195. All of the following are saved as editable native `tfv/config-photo` blocks.

| Page | Exact choice codes | Site-8 media IDs | Provenance |
|---|---|---|---|
| 911 #193 | `carrera-t` + `weiss` | 212 | White Carrera T exterior, Porsche Newsroom |
| 911 #193 | `carrera-t` + `weiss` + `int-schwarz` | 212, 214 | White Carrera T exterior plus black Carrera T interior |
| Taycan #194 | `limousine` + `oakgreen` | 97 | Taycan 4 at Levi (2025), Oakgrün Metallic; Porsche image 306738 |
| Taycan #194 | `limousine` + `frozenblue` | 98 | Taycan 4 at Levi (2025), Frozen Blue Metallic; Porsche image 307642 |
| Taycan #194 | `limousine` + `shadegreen` | 99 | Taycan 4 at Levi (2025), Shade Green Metallic; Porsche image 306771 |
| Macan #195 | `macan-gts` + `rot` | 200, 201, 203, 205 | Red Macan GTS press photo series, 2025/2026 |
| Macan #195 | `macan-gts` + `int-schwarz-rot` | 202 | Black-and-red GTS interior |
| Macan #195 | `macan-gts` + `rot` + `int-schwarz-rot` | 202 | More specific interior view on selected red GTS with black/red cabin |

Source reference:
- https://newsroom.porsche.com/en/press-kits/taycan.html (Porsche press photos for the exact 2025 Taycan 4 Levi variants)
- https://newsroom.porsche.com/en/2025/products/porsche-macan-gts-electric-40880.html (Macan GTS official introduction 21 October 2025)
- https://newsroom.porsche.com/en_US/model-range/911/911-carrera-T.html (Carrera T body/interior reference)
- Private source-to-WP ID mapping: `IMAGE_MANIFEST.json`

**Edits:** Three Taycan paint options added (old codes preserved), fifth Macan model `macan-gts` added with its standard `luftfederung` requirement. Misleading option label "Taycan 4 Sport Turismo" corrected to **Taycan Sport Turismo**, retaining option code `sport-turismo` for link compatibility.

**Validation:** All mapping codes exist on their respective pages; all mapped WordPress IDs appear in the canonical private image manifest. Isolated JavaScript execution against current branch source with all three live page block structures passed **21/21 scenarios** (12 regression + 9 live-data checks). This is **not** a live browser/pixel test. No other Multisite site was edited. Rollback IDs: Taycan `op20261115104743gqpzng` (original matching rules), Macan `op20261115104818vhi9ti` and `op20261115104846uuwrmu`, Carrera `op20261115105011mlke3e`, Taycan label `op20261115105135rxobje`.

**Important:** The user reported plugin 0.23.0 installed and this was verified through WordPress, but PR #65 still differs from `main`. Do not claim a merge or a completed full test suite. Commercial photo rights still need a separate license check.

## Release note: Studio 0.23.1 candidate (draft PR #66)

The 0.23.1 draft improves mobile swipe, thumbnails, keyboard navigation, screen-reader status, image-load recovery, filter validation, accurate missing-photo notices and native Gutenberg copy controls. No extra Porsche image IDs are added by this code-only change. See `QA_0231.md` for release gates, site-8 checks and rollback requirements. **Do not use a 0.22.1 ZIP as the only rollback**: it predates the installed `tfv/config-photo` blocks and would risk editing/serialization issues. Obtain and checksum a working 0.23.0 plugin backup before upgrading.
