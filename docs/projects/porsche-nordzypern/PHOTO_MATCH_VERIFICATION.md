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
