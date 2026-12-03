## New mandatory emotion-first layer

This release starts every site with a verifiable visitor experience promise rather than a font, palette or hero. Read `references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md` and 13 new research cards. `examples/desert-emotion-plan.json` is an end-to-end sample. Run `python3 scripts/validate_emotion_plan.py --input examples/desert-emotion-plan.json`. All earlier skills, fonts, palettes and references are still included. This is an editorial workflow, not automated neuropsychology or conversion proof.

# Design Architecture Director v1.2 | ChatGPT / Agent Skills Bundle

This is an independent, portable Agent Skills package adapted from the research Skill developed in TFV Nexus PR #77. **No WordPress, TFV Nexus, GitHub or paid font connection is required.** It contains exactly one top-level folder named `design-architecture-director`, with `SKILL.md`, 27 original research notes, source catalog, methodology, examples and offline validators.

## Installation paths

### ChatGPT Skills (eligible workspaces)
Open ChatGPT's **Plugins → Skills** tab, choose **Create → Upload from your computer**, and select the supplied ZIP, if that feature is offered for your account/workspace. ChatGPT may scan the package before installation. As of the 2026 ChatGPT Help Center documentation, native ChatGPT Skills upload is offered to eligible **Business, Enterprise, Healthcare and Edu** accounts, subject to workspace configuration. It is **not guaranteed** on personal Plus, Free, Go or Pro plans.

### Personal ChatGPT Plus/Pro alternative
Create a **ChatGPT Project**, add `chatgpt-project/KNOWLEDGE.md` as a project file, and paste the contents of `chatgpt-project/INSTRUCTIONS.md` into Project instructions. This path requires no native Skill upload and keeps the 27 source notes consolidated into a single file rather than exceeding Project file limits. Alternatively use the instructions + knowledge inside your own custom GPT if your plan permits.

Use example message: “Bu projede Design Architecture Director yöntemiyle üç farklı sanat yönetimi ve web mimarisi tasarla. 27 kaynağın hepsini değerlendir, seçimi marka ve kullanıcı göreviyle gerekçelendir.”

### Codex / Agent Skills / API
The ZIP has the standard `SKILL.md` structure and one top-level directory, suitable for Agent Skills-compatible runtimes. Extract to your tool's supported skills directory or upload through its supported Skills interface. Availability and execution depend on your product.

## Included
- `SKILL.md`: workflow and selection trigger.
- `references/SOURCE_INDEX.md` + `source-catalog.json`: exact 27 records/25 URLs.
- `references/sources/*.md`: 27 individual original analysis notes and exercises.
- `references/ARCHITECTURE_LAB.md`: 8 composition geometries and 12 web architecture families.
- `references/TYPOGRAPHY_COLOR.md`: 9 type voices and 10 color strategies.
- `references/DESIGNERS_EYE.md`: critical review and anti-generic checks.
- `references/ACCESSIBILITY_DELIVERY.md`: honest web QA criteria.
- `references/BRIEF_WIREFRAME_PROTOCOL.md` + `PORTFOLIO_MEMORY.json`: interview, wireframes and code-reviewed anti-clone baseline.
- `references/ORIGINAL_MICRO_ICONS.md`: mandatory original SVG micro-icon system, no decorative glyph shortcuts.
- `scripts/validate_ui_icons.py`: rejects common Unicode emoji/glyph icon substitutes in HTML, CSS and generated scripts.
- `assets/`: brief and decision-sheet templates.
- `examples/`: bakery examples and full source coverage ledger.
- `scripts/`: optional offline consistency checks with Python 3.10+ stdlib.
- `chatgpt-project/`: personal ChatGPT Project fallback instructions and a single consolidated knowledge file.

## Local tests
From the top-level `design-architecture-director` directory:
```bash
python3 scripts/check_package.py
python3 scripts/test_ui_icons.py
python3 scripts/validate_source_coverage.py examples/bakery-research-ledger.json
python3 scripts/validate_directions.py examples/bakery-directions.json
python3 scripts/test_anti_clone.py
```

These checks validate source IDs, proposal structure, and typed/portfolio anti-clone heuristics. They do not constitute design, performance, browser, font licensing or accessibility certification.

## Original references, rights and scope
Research URLs from Apple, W3C, Nielsen Norman Group, Webflow, Figma, IBM Carbon, AIGA, Google Design, Typewolf, Fonts In Use and other authors are external resources belonging to their owners. This ZIP contains **original notes, URLs and learning exercises only** and does **not** reproduce copyrighted articles, premium books, third-party imagery or font binaries. Revisit links if later revisions make them stale.

This is NOT the TFV WordPress plugin ZIP. No changes were made to the GitHub pull request or any live WordPress installation by generating this ChatGPT package.


**v1.3:** Adds Visual DNA critic to catch same typography roles and muted green/pastel treatments even when font names and hex codes differ. Five illustrative FuresArt cases, eight new tests. No screenshot-similarity guarantee.

## v1.4 Visual QA Director
After generating a functional design, read `references/VISUAL_QA_DIRECTOR.md`: first-pass praise + targeted improvements, second-pass evidence-led fixes, release-only verified checklist. No live browser capabilities are supplied by this ZIP.


## Typography-as-composition update 1.5.0
14 new research notes and stronger structural typography rules. See references/TYPOGRAPHY_IS_COMPOSITION.md and scripts/test_typographic_composition.py. Original 27 studies remain untouched.


### 1.6.0: Narrative / Hospitality expansion
New docs: `references/SCENE_ARCHITECTURE.md`, `references/HOSPITALITY_EXPERIENCE_EVIDENCE.md`, `references/narrative-research/` (15 public-source studies). Test: `python3 scripts/test_scene_arc.py` and validator `--plan examples/hotel-scene-arc.json`. All previous source libraries and validators kept. This is a separate ChatGPT Skill package, not a WordPress update.

## Embedded research library
The package includes 56 locally readable research notes. Start at `references/RESEARCH_LIBRARY.md`, use the optional `scripts/find_research.py` offline locator, and consult `references/research-library.json` if scripts are unavailable. No web account, paid access or external connector is needed to read original notes. Links to original articles remain for optional verification.


## Design Intelligence Radar wave 1 · 1.6.2

The package contains **77 original research cards** (56 inherited plus 21 primary-source page references verified on 2026-11-17). New: `references/design-radar/catalog.json`, one unique authored note per new page, `SOURCE_ROUTER.md`, and `WEEKLY_MONITOR.md`. Use `scripts/find_research.py` offline for retrieval. Existing visual system, original SVG, brave design, narrative, anti-clone, and QA checks are preserved. Historical inherited cards are not reverified; weekly monitoring is a separate task and never silently changes this artifact.

## Photo-to-Site pathway (1.6.3)
Photo/site-grounded briefs use `references/PHOTO_TO_SITE_ROUTE.md` and `assets/visual-to-site-prompt-tr.md`. This pathway extracts actual architectural/material/typographic evidence from every supplied photo, tracks claim confidence and creates brand-faithful but original layouts with truthful booking/demo boundaries. The included 8-photo example is **a grounded observation ledger only**: original user photographs are deliberately not redistributed. Test with `python3 scripts/test_photo_to_site.py`.


## Font Universe 1.6.4 (PR #79 adapted)
Font seçiminden önce `references/TYPOGRAPHY_DIVERSITY_PROTOCOL.md` ve `references/FONT_LIBRARY_ARCHITECTURE.md` oku. 104 çevrimdışı kategori adayı, 9 editoryal grup ve 16 konstrüksiyon lensi. Kataloğun tüm 1.938+ Google font ailesi için güncel listesi yerel ZIP içinde gömülü değildir; internet varken `python3 scripts/font_catalog.py sync --provider fontsource` ile Fontsource tam metadata dizini alınır. İnternet yokken sadece 104 seçki erişilebilir. Eş anlamlı görünümlü fontlarla aynı başlık dilini tekrarlama; 12 aday / 4 yapı / 3 gerçek sistem, 5 site rol karşılaştırması, DE/TR glif ve lisans doğrulaması yap. Kaynak PR: https://github.com/furesat/tfv-nexus/pull/79 (merge edilmedi).


## 1.6.5 Color Intelligence Universe
When no palette is supplied, consult `references/color-intelligence/PALETTE_INTELLIGENCE.md`, `PALETTE_MATRIX.md`, 12 research source cards and 9,216 original offline candidate palette records. Rank photographed identity, material, brand name, cultural context, emotion hypothesis and visitor conversion. Select a unique role-based palette only after contrasting 3 visually distinct options. Never override stated client colors. Run static WCAG role checks and real browser/photo QA before a production readiness claim. CLI: `python3 scripts/palette_engine.py select --brief "brief" --mood "feeling"`; viewer `tools/palette-universe.html`.
