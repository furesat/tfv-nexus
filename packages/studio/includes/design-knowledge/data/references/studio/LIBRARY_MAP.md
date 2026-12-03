# Library map: current V2 portable paths, verify real files

- Foundational source archive: `references/source-catalog.json` and `references/sources/` (27 cards); combined topic retrieval `references/research-library.json` (77 pre-existing indexed research notes).
- Emotion: `references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md`, `sources/` (13 supplementary emotion cards), `EMOTION_DRIVERS.json` (30 idea lenses).
- Image: `references/PHOTO_TO_SITE_ROUTE.md`, `references/studio/IMAGE_ART_DIRECTOR.md`, visual evidence example `examples/lebzelter-photo-evidence.json`.
- Scene/narrative: `references/SCENE_ARCHITECTURE.md`, `references/narrative-research/index.json`.
- Fonts: `references/TYPOGRAPHY_DIVERSITY_PROTOCOL.md`, `references/FONT_LIBRARY_ARCHITECTURE.md`, `references/font-universe/seed-104.json`, script `scripts/font_catalog.py`, `tools/font-universe.html`.
- Colors: palette logic `scripts/palette_engine.py`, `references/color-intelligence/PALETTE_INTELLIGENCE.md`, `references/color-intelligence/PALETTE_MATRIX.md`, `references/color-intelligence/catalog-9216.json`, `tools/palette-universe.html`. 9,216 generated candidates, not 9,216 tested marketing claims.
- Quality: `references/VISUAL_QA_DIRECTOR.md`, `references/ORIGINAL_MICRO_ICONS.md`, scripts for static lint and QA.
- Experimental mode: `references/cloud/` optional art-direction and generative graphics approaches copied from older Cloud package.
- Historical instructions: `references/legacy/DIRECTOR_V1_6_6.md`, retained for backwards compatibility.

Run `python3 scripts/run_studio.py inventory` to get exact present paths; don't assume the file exists from a narrative description.
