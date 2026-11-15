# Porsche site 8 · Media referenced outside the private image manifest

**15 Nov 2026, internal QA.** The site-8 read-only Gutenberg audit found **six media IDs referenced in published page content** but absent from `IMAGE_MANIFEST.json`. **Absence from the private manifest does not mean WordPress attachment is missing or the image URL is broken.** Some saved core image blocks contain local `/sites/8/` source URLs. Actual HTTP file availability, pixel identity, licence and source attribution require separate checks.

| Site-8 media ID | Native Gutenberg usage | Existing saved ALT evidence | Next review |
|---|---|---|---|
| **69** | Home page 4 `tfv/card`; Modelle 5 `tfv/hero` | Home card says a Porsche 911 at Kyrenia harbor at sunset, concept image | Verify exact source/pixels; do not claim the photo is Carrera 4S without additional evidence |
| **73** | 911 page 6 `tfv/hero` | 911 Carrera 4S Coupé | Verify model/trim and permitted source |
| **74** | Taycan page 7 `tfv/hero` and native `core/image` | Taycan electric sports sedan | Verify image source; existing German core/image description provides consistency |
| **92** | 911 page 6 native `core/image` | Silver-gray Porsche 911 rear view on coastal road | Confirm local uploaded attachment and license |
| **93** | 911 page 6 native `core/image` | Porsche cockpit with view toward Kyrenia harbor | Confirm this is representative vs precise model interior |
| **94** | Fahrzeuge page 9 native `core/image` | Fictional Porsche Nordzypern showroom, AI concept visualization | Confirm generated image source and correct independent-concept labeling |

**Noteworthy verified live copy correction on 15 Nov:**

- **7 Taycan:** `imageAlt` changed from Turkish `Porsche Taycan elektrikli otomobil` to German `Porsche Taycan, elektrische Sportlimousine`. Backup **`op20261115144256kwgi5f`**.
- **6 911:** `imageAlt` normalized from `Porsche 911 Carrera 4S coupe` to `Porsche 911 Carrera 4S Coupé`. Backup **`op202611151443031zpiti`**.
- **5 Modelle:** same media 69 was labeled `Porsche 911 Carrera 4S` in the hero while the home card described it as an illustrated Kyrenia harbor concept. Changed the hero ALT to `Porsche 911 im Hafen von Kyrenia bei Sonnenuntergang, Konzeptbild` for **cross-page internal consistency**, not as independent proof of visual subject. Backup **`op202611151443097wsa6f`**.

All three were made via guarded **site8** `manage-page` preview and confirmation, each HTTP 200, full serialized Gutenberg content **exactly re-read** afterward; each page remains published with the same block count. No actual photos were swapped, imported, deleted or licensed as part of this pass.

**Further media QA:** Among `tfv/gallery` and `tfv/config-option`/`tfv/config-photo` `images` entries inspected in the **15 published site8 pages**, no entries lacked a saved `alt` value. This does not validate the accuracy of the descriptions, which may describe an unverified trim/color; review media/rights in `MEDIA_EVIDENCE_GAPS.md`.

**Manifest update discipline:** Do not add these six IDs to `IMAGE_MANIFEST.json` by inventing Porsche press-source URLs or licence claims. Read actual site8 attachment records and their origin, identify visual pixels and rights, then add verified provenance with the existing ingestion schema.
