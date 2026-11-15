# Porsche Nordzypern | Exact image match audit

**2026-11-15 · WordPress Multisite site ID 8 · Private AI handoff**

Scope: three published configurators, `911-konfigurieren` (193), `taycan-konfigurieren` (194), `macan-konfigurieren` (195). Compare with the **private** `IMAGE_MANIFEST.json`; a WordPress media ID is site-specific.

## Active native Gutenberg mapping blocks (latest readback)

| Page | Option codes required | WP photo IDs | Source confidence |
|---|---|---|---|
| 911, 193 | `carrera-t` + `weiss` | **212** (exterior), **214** (interior) | **High**: source paths explicitly contain `WHITE_911_CARRERA_T/Exterior` and `WHITE_911_CARRERA_T/Interior` |
| Taycan, 194 | `limousine` + `oakgreen` | **97** | **Series supported**: Porsche's Taycan 4 Levi press kit includes Oak Green Metallic. Exact original media-ID-to-colour correspondence still merits a file-level source check |
| Taycan, 194 | `limousine` + `frozenblue` | **98** | **Series supported**: the same press kit contains Taycan 4 Frozen Blue Metallic. Confirm specific image ID |
| Taycan, 194 | `limousine` + `shadegreen` | **99** | **Series supported**: the same press kit contains Taycan 4 Shade Green Metallic. Confirm specific image ID |
| Macan, 195 | `macan-gts` + `rot` | **200, 201, 203, 205** | **Group supported**: the canonical private catalog labels these Porsche Macan GTS press photos, with red supplied in live Gutenberg alt text. Verify paint image-by-image |
| Macan, 195 | `macan-gts` + `int-schwarz-rot` | **202** | **Group supported**: Macan GTS interior press photo, labelled black/red in WordPress |
| Macan, 195 | `macan-gts` + `rot` + `int-schwarz-rot` | **202** | **Live three-code mapping**, shows the interior photo for the more specific selected combination |

**Important concurrency note:** The Taycan and Macan mappings were created during another agent's overlapping live edits (10:47-10:48 on 2026-11-15). This task **did not overwrite them**. Treat the live WordPress page as the source of current state; read again before any write. The code repository feature PR may not yet reflect content edits.

Press kit supporting Taycan 4 paint options: https://newsroom.porsche.eu/en/press-kits/taycan.html . It lists Levi Taycan 4 model vehicles in oakgreenmetallic (S-GO 216E), frozenbluemetallic (S-GO 217E), shadegreenmetallic (S-GO 219E). **This establishes that the model/colour pair exists**, not which specific `porschepictures` source ID belongs to it.

## Photo IDs not yet safe to market as exact

| Case | Reason |
|---|---|
| 911 Carrera T white, photo **213** | Porsche image database ID 300105 is grouped under Carrera T/Cabriolet, but precise colour and body have not been conclusively associated with this file |
| 911 Carrera T blue, photo **215** | Explicit source filename `LUGANO_BLUE_911_CARRERA_T_CABRIOLET`: shown body is Cabriolet but no Cabriolet option is offered |
| Generic 911 colour assets 157–163/171 | Mixed Carrera/GTS/Targa source series. Exact variant cannot be assumed |
| Taycan generic 104–122, 206/207 | Mixed trims and body styles. Colour in the editor alone does not verify a precise `Taycan 4` match |
| Macan base/Turbo media 164–170 | Original image series includes base Macan and Turbo; exact trim requires confirmation |
| Macan GTS mapping media 200/201/203/205 | Catalog establishes **GTS**, but final commercial deployment requires actual red paint and generation verified for each image |

## Safety and QA procedure

- **Do not** add additional exact image-match blocks based on a generic vehicle-family caption. Match actual model + body + paint + optional interior.
- The source catalogue is in a private GitHub repository; do not publish it or confuse this network blog's media IDs with the WordPress root site's media.
- Use Gutenberg-native `tfv/config-photo` under the site's existing `tfv/configurator`. Preserve all existing option codes, dependencies, editability, and sibling blocks.
- In overlapping-agent sessions, always re-read the affected WordPress page *immediately before* preparing a write; never write a stale copy of another agent's edits.
- Before/after each write run `tfv-studio/lint-content`, guarded `get-sync-preview` → `manage-page`, readback and `audit-editability`. Latest audit: **100/100** across **16** pages on 2026-11-15.
- Last verified 911 two-image update backup ID **`op20261115104629ype3jn`**.
- Full interactive browser validation of image switching, Undo, Reset, URL restoration and mobile/desktop pixels is still outstanding. A screenshot service returning `ready` is not equivalent to inspecting pixels.
- Public Porsche press imagery does not automatically include a commercial-use license. The website is a concept, not an official Porsche dealer.

## Plugin source / release status

Live TFV Dynamic Studio is network-active at **0.23.0**; Gutenberg **`tfv/config-photo`** is registered. GitHub `main` remains at **0.22.1** while feature **PR #65** contains 0.23.0 and is not merged. The PR's latest checked head showed **no CI workflow runs, commit status checks or reviews**. Align source with the live install only after explicit merge approval and proper tests per `AGENTS.md`.

## 2026-11-15 · Post-merge review, #65

- [PR #65](https://github.com/furesat/tfv-nexus/pull/65) **merged** to `main`, squash commit `1bf9e740dc2f5141454f9beaca05fad82e0242e4`. GitHub `main` now declares Studio **0.23.0**, matching the already installed network-active WordPress plugin. No additional installation attempted.
- Another agent's existing live changes were preserved, not overwritten: **2** exact photo rules on 911 page 193, **3** on Taycan page 194, **3** on Macan page 195, all native `tfv/config-photo` blocks.
- **Macan page 195:** corrected the most-specific `macan-gts + rot + int-schwarz-rot` gallery to show both four exterior GTS views (IDs 200/201/203/205) and the interior view (202). Previously this three-code rule showed only the interior. Saved via guarded preview and Gutenberg lint, rollback ID `op20261115105446ksqeaz`.
- Post-save structural review: 8/8 rules reference existing option codes, no incompatible codes from the same radio step, no duplicate photo IDs; 911/Taycan/Macan preserve 24/23/22 options respectively; all pages stay published.
- `tfv-studio/audit-editability` returned **100/100**, 16 published pages and no findings.
- **Verification limit:** Porsche's official Taycan press kit establishes all three colour variants, but does not by itself establish the exact image-ID-to-paint correspondence for media IDs 97/98/99. Do **not** state those file-level matches are independently proven until the actual image files are visually examined. The same caution applies to the individual Macan GTS press images' paint appearance.
- Real browser screenshot pixel review and interactive click validation are not yet completed in this session; earlier staging/Chromium tests are logged in `docs/HANDOFF.md`, not newly reproduced here.

## Source-image verification · Porsche press kit direct links

**Verified on 2026-11-15** by comparing the private canonical manifest URL for each media item with the URL linked by Porsche's **official Taycan press kit** at https://newsroom.porsche.com/en/press-kits/taycan.html . Unlike matching only to gallery headings, these are the very same original image URLs (PorschePictures `thumbnail.cgi`, including source ID and `cs` parameter):

| WP site 8 ID | PorschePictures ID | Official Porsche press kit gallery | Status |
|---|---|---|---|
| **97** | `306738` | `Media Drive Levi: Taycan 4 - S-GO 216E - oakgreenmetallic`, image link 89 | **Exact source URL verified** |
| **98** | `307642` | `Media Drive Levi: Taycan 4 - S-GO 217E - frozenbluemetallic`, image link 90 | **Exact source URL verified** |
| **99** | `306771` | `Media Drive Levi: Taycan 4 - S-GO 219E - shadegreenmetallic`, image link 91 | **Exact source URL verified** |

Verification method: retrieve current `IMAGE_MANIFEST.json` mappings `wordpressMediaId → sourceUrl` from the private repository, then follow official Porsche press-kit image links 89/90/91. All three targets exactly match the source URLs (including image ID and content signature), and each link is within the corresponding **labelled colour** section. The original image bytes were **not fetched or visually inspected** in this tool environment; exact URL equality against Porsche's first-party captions nevertheless establishes image-provenance correspondence. WordPress media IDs remain scoped to site 8 and should not be confused with root-site IDs.

Earlier warnings that these **three** Taycan picture/paint mappings were only series-level and needed file-level source verification are superseded by this link-based exact-source verification. Macan GTS individual red image paint remains pending; do not generalize this conclusion to those pictures. Source imagery still requires applicable commercial-use rights.

## Official Macan GTS source-link audit · 2026-11-15

Using Porsche Newsroom's first-party press kit https://newsroom.porsche.com/en/press-kits/the-new-macan-gts.html and the canonical private manifest, compared **exact** thumbnail targets (source ID and `cs` signature):

| Site-8 WP media ID | PorschePictures ID | Official photo link | Provenance supported |
|---|---|---|---|
| 201 | `326293` | section *Highlights*, link #2 | Macan GTS. **Paint not separately established** |
| 202 | `326288` | section *Exterior design*, image link #6 labelled *Macan GTS, Interior* | GTS interior. Specific upholstery not independently established |
| 203 | `330472` | group *Macan GTS, Nizza, 2026, Carmine Red*, link #19 | **Macan GTS Carmine Red** image directly confirmed |
| 205 | `326297` | photo library *The new Macan GTS*, link #28 | Macan GTS. **Paint not separately established** |

Media ID **200** (source ID `330492`) and exact *red paint* of IDs **201/205** have not yet been matched to a first-party Carmine Red image link. Existing Gutenberg mapping `macan-gts + rot` currently includes all four exterior photos (200/201/203/205), so **the full four-photo set is still provisional as an exact-colour gallery**. Do not claim a pixel-level colour audit was done. The demonstrably Carmine Red item is **203**. Other pictures may remain as *model-family illustrative views* only after proper labeling.

Update to private `IMAGE_MANIFEST.json`: `verification` metadata attached to 201,202,203,205, encoding first-party source match plus the remaining colour uncertainties. No commercial reuse rights inferred.

## Structural responsive/link audit · 2026-11-15

Scanned raw editable Gutenberg content of all **15 published Porsche pages** plus header template part ID **238**. Compared all on-site URL slugs to the WordPress list of published pages and the canonical homepage: **zero unresolved internal page paths** found. This is a link-target structure check, not a live HTTP click test.

Site-8 mobile CSS includes minimum 44px tap targets for model CTAs and footer navigation and 12px photo-credit text at viewport widths under 600px. All model cards use responsive native column counts. **Actual screenshot pixels / browser layout still could not be accessed in this session**; no claim of visually reviewed mobile UI.

## Live Macan exact-paint correction · 2026-11-15

Because first-party Porsche Newsroom links conclusively verify **only image 203 (source 330472)** as belonging to the *Macan GTS Carmine Red* group, we tightened the **published** Macan configurator's exact-match photos on WordPress site ID 8:

- `macan-gts + rot`: **[203]** instead of [200,201,203,205].
- `macan-gts + rot + int-schwarz-rot`: **[203,202]** instead of [200,201,203,205,202].
- `macan-gts + int-schwarz-rot`: **[202]** unchanged.
- All six existing Macan GTS press photos [200,201,202,203,204,205] remain in the separate normal Gutenberg editorial photo gallery at the bottom of the page; **no media attachments were deleted**.
- Existing **22** options, all 3 photo rules, page status `publish`, and all other content preserved. Lint succeeded without findings.
- Guarded rollback backup: `op20261115110152o4ugnm`. Read-back confirmed the exact rules and preserved editorial gallery.
- Latest editability audit: **100/100**, all **16** published pages, no findings. Live interactive browser and mobile pixel QA remain pending.
