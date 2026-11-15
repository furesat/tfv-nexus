# Porsche Nordzypern | Image match verification matrix

**2026-11-15 · Site 8 · Internal AI reference, not a public gallery**

These findings compare the current WordPress configurator pages with the **private** `IMAGE_MANIFEST.json` media-to-source reference. A media ID is site-specific in Multisite; never resolve it by querying the network root's Media Library.

## Exact mappings already in WordPress

| Page | Selected option codes | WP media IDs | Evidence | Status |
|---|---|---|---|---|
| 911 Carrera, page 193 | `carrera-t` + `weiss` | **212 exterior**, **214 interior** | Source path `/911/992-II/Carrera-T/WHITE_911_CARRERA_T/Exterior/...` and `/Interior/...` explicitly identifies model and white exterior | Added live via editable `tfv/config-photo` block |

This rule is independent of the `int-schwarz` selection: the photos establish *white Carrera T* but do not constitute conclusive proof of every offered interior option. Never claim an exterior photo proves an interior finish.

Live 911 page rollback: **`op20261115104629ype3jn`** (two-photo update); original one-photo mapping rollback **`op20261115103426rntyik`**.

## Unverified, do not map as exact yet

| Model selector | Current source assets | What's missing |
|---|---|---|
| 911 `carrera-t` + `weiss`, optional **213** | Picture ID 300105, grouped with Carrera T / Cabriolet | File source does **not** itself establish colour or body. Don't add without examining photo/provenance |
| 911 `carrera-t` + `blau`, media **215** | File `LUGANO_BLUE_911_CARRERA_T_CABRIOLET` | Image shows **Cabriolet** but selector only says Carrera T; would wrongly imply coupé trim |
| 911 other trims / colours | Media 157-163/171 from mixed `Carrera / GTS / Targa` source group | Source metadata lacks precise version/paint; inspect original press photo and any caption |
| Taycan `limousine` + `eisgrau`, media **105** | Mixed `Taycan 4 / Taycan` source group, editor alt says Ice Grey | No conclusive trim/body match to **Taycan 4 Limousine** |
| Taycan `sport-turismo` / `cross-turismo`, media **206/207** | Group `Taycan Sport Turismo / Cross Turismo` | Per-image proof of the precise body type, colour and `4` trim |
| Taycan colours `weiss` / `provence` / `violett` | Media 104,106-110,114-115,118 and related | Confirm precise selected **body + trim + exterior paint** jointly |
| Macan `macan` + `weiss`, media **168/169** | Mixed `Macan / Macan Turbo` source group, editor alt White | Confirm trim is **base Macan**, not Turbo |
| Macan `macan` + `grau`, media **165/167** | Mixed `Macan / Macan Turbo` group, editor alt Grey | Same problem: trim unknown |
| Macan `macan-turbo` + `rot`, media **200/201/203/205** | All sourced from **Macan GTS 2025/2026** media group | GTS is **not** a selectable model on page 195; do not call it Turbo |

**Until verified:** do **not** add a `tfv/config-photo` rule to Taycan page **194** or Macan page **195**. A strict mapping would turn currently colourful image previews into default-image fallbacks, without raising model accuracy. Existing public pages have disclosures about illustrative images.

## Verification gate for adding a rule

For each distinct `model + color (+ optional body/interior)` match:
1. Obtain an original Porsche Newsroom **caption or descriptive filename** that establishes the exact vehicle variant and paint; visually inspect if uncertain.
2. Confirm the exact uploaded file belongs to **site 8** and matches its `wordpressMediaId` in `IMAGE_MANIFEST.json`.
3. Add matching option codes via native `tfv/config-photo` and an editable media gallery in Gutenberg. Capture source name and a truthful German alt text.
4. Use guarded preview → confirmed page write, check status stays `publish`, rerun `tfv-studio/lint-content` and `audit-editability` (target **100/100**).
5. Test real-browser model/colour switching, URL restore, Undo and Reset. The prior V8 mocks alone are insufficient for live visual confirmation.
6. Review Porsche press-photo commercial-use rights before public marketing. The site is an independent concept and not an official Porsche dealership.

## Release synchronization

- Installed network plugin **0.23.0** includes `tfv/config-photo` and is active.
- GitHub `main` still shows **0.22.1**. Feature PR **#65** (0.23.0) is ahead of `main`, unmerged. No CI runs, status checks or reviews were returned for the feature branch as checked on 2026-11-15.
- Merge requires full suite / review and explicit owner authorization under `AGENTS.md`; prior live installation does not itself constitute completed source QA.
