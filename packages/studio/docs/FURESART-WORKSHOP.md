# FuresArt → TFV Dynamic Studio | Living Workshop & AI Handoff

> **START HERE, EVERY TIME.** This is the single human-and-AI continuity log for the FuresArt design-element initiative. Update **this same Markdown file on EVERY implementation or audit step**, together with `design-elements/furesart-map.json` when the element catalog changes. Do not create a competing plan, forget earlier decisions, or start the design process from scratch.
>
> **Slogan:** “Gutenberg’in JavaScript’ten ne eksiği var?” The objective is native, fully editable Gutenberg design freedom with the visual power of a bespoke JavaScript website.

**Project status:** active, PRs #87, #88, #89, #90 and #91 merged; sequential component implementation with a completed cross-site source reconnaissance. Source reconnaissance does not replace per-site deep QA. **Active source:** ACHT 2800 (`tasarimlar/acht2800`), editorial poster G01, winter/summer experience switch and local estimator pattern source-implemented; browser/editor and photographic parity checks open. **Next unit of work:** validate poster and room cards with saved Gutenberg draft; then audit ACHT dining section. GÖLGE remains awaiting independent parity; G08 language routing stays with core wp_navigation when site routes are configured. **Live site:** not touched by this work. **Updated:** 2026-11-18.

## 1. Exact mission (non-negotiable)

- **NOT** a web-page/site importer, HTML converter, pixel screenshot embedder, language translator, or automatic copy of a FuresArt website into WordPress.
- **YES:** inspect our real FuresArt HTML/CSS/JS, identify its art direction, spatial layers, transitions, responsive decisions and behaviors, translate *the underlying capabilities* into reusable, accessible, editable Gutenberg native blocks, styles, patterns, controls and component recipes.
- The translated element must work for **future customers and unrelated brands**, not just reproduce a hard-coded single FuresArt demo. One source visual grammar can become several portable capabilities.
- Do not implement a new block if core Gutenberg, an existing registered TFV block, a block style or editable pattern already delivers the same composition and interaction. Visual fidelity has to be **demonstrated**, not assumed.
- Users, **not only AI**, must edit text, images (Media Library IDs + alt), layout, typography, color, motion, interaction data, URLs, order and breakpoint-dependent behavior in the WordPress editor. `audit-editability` target **100**.
- Never solve fidelity by pasting custom HTML, a site script, hard-coded CSS overrides or an entire external page into content. JS inside a purpose-built plugin block's `viewScript` is allowed when justified, progressive, accessible and tested.
- Design and emotional meaning matter: compare original's hierarchy, photography, negative space, tension, narrative pace and audience-specific language. “It renders” is not a fidelity test.
- No live WordPress write, release publish, merge or automatic deployment on behalf of an agent without separate owner authorization. Test in disposable WordPress and an isolated preview first. Do not assert success on the basis of CI starting.

## 2. Canonical sources and durable identifiers

| Role | Correct location |
|---|---|
| Original design demos | `furesat/furesart/tasarimlar/<slug>/` |
| Active plugin source | **`furesat/tfv-nexus/packages/studio/`**, NOT the legacy `furesat/tfv-dynamic-studio` repository |
| Single AI + human workflow ledger | **`packages/studio/docs/FURESART-WORKSHOP.md`** (this file) |
| Machine-readable source → Gutenberg contracts | `packages/studio/design-elements/furesart-map.json` |
| Technical design guide | `packages/studio/docs/FURESART-DESIGN-ELEMENTS.md` |
| Agent startup instructions | `AGENTS.md`, `packages/studio/AGENTS.md`, `packages/studio/includes/ai-guide.md` |
| Registered native blocks | `packages/studio/src/blocks/<block>/` plus built block manifests |
| Native pattern definitions | `packages/studio/patterns/furesart-library.php` |
| Agent discovery | `tfv-studio/get-design-elements` (check actual installed abilities before using it) |

- Source inventory was inspected against FuresArt `main` commit `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8` on 2026-11-18. Original catalog `source_ref` still pins the earlier baseline; individual newly audited records must include their **own** `source_ref` when audited at a later commit.
- GitHub state must be rechecked **at the start of every session**. On 2026-11-18: Nexus PRs #84, #87, #88, #89, #90 and #91 merged; follow-up #85 for MCP router priority was still open and its full PHP 8.3 browser suite was failing on a UI timeout after MCP initialise's 30/30 checks passed. **Do not mistake that CI issue for a resolved release gate.**
- Existing implemented candidates: `tfv/kinetic-marquee`, `tfv/editorial-split`, `tfv/feeling-explorer`/`tfv/feeling-item`, `tfv/cinema-scene`, plus patterns. Their presence in Git is **not** proof that every customer's live Studio has them or that original-vs-native screenshots match.

## 3. Agent restart protocol, exactly this order

1. Read root `AGENTS.md` and `packages/studio/AGENTS.md`. Then read **this whole ledger** (mission, matrix, active site, last log entry, next step). Do not start by designing a site.
2. Check GitHub `main`, open PRs and outstanding CI. Detect merges/branch drift, inspect the current code and whether another PR already implements the next item.
3. Read `design-elements/furesart-map.json` and `get-design-elements` if the installed ability is available. Never infer “installed” from the catalog alone.
4. Confirm the **one active source site** and its pinned commit. Inspect original `index.html`, `style.css`, `app.js` and design notes; if styles/scripts are inline, inspect those too. Record selectors and state transitions, not just visual guesses.
5. Pick **one smallest reusable capability**. Compare against current core/TFV blocks; record a `reuse / extend / new native block` decision with a why and an editor contract.
6. On a reviewable feature branch implement that capability with block metadata, editor UI, CSS, server render/view behavior, pattern/demo (when useful), AI catalog and tests. Each independent component gets its own stable element ID.
7. Validate source build, ZIP package, PHPCS, isolated WP single/Multisite PHP tests, Gutenberg parse/save/reopen, real interaction/keyboard/touch/mobile/reduced-motion, screenshots and editability audit. Mark each result `passed`, `failed`, `not-run` or `blocked` and cite a run/report; do not invent green checks.
8. **Before committing**, update the active site's matrix row, `Next exact action`, dated log entry and any catalog record. The `FuresArt workshop continuity` PR check will reject catalog/pattern edits with no corresponding ledger edit. A change affecting FuresArt elements without a ledger update is incomplete.
9. Open/update a draft PR; communicate links and proven status. Do not merge, publish, deploy or send an unverified production ZIP autonomously. On interruption, the next agent resumes from the last log entry and the next action below.

**Progress labels:** `INVENTORIED` → `SOURCE_AUDITED` → `MAPPED` → `IMPLEMENTED` → `WP_TESTED` → `VISUALLY_VERIFIED` → `RELEASE_READY`. These labels refer to individual capabilities, **not** the entire source site. `BLOCKED` or `NOT_RUN` can coexist with work in progress.

**Definition of done for a capability:** stable ID + pinned source selectors/behavior + reuse decision + every required Gutenberg control + no Custom HTML + media ID/alt + no-JS/reduced-motion support where applicable + responsive/focus behavior + WP save/reload + `audit-editability=100` + original-vs-staging screenshots/evidence + explicit known gaps. For existing blocks, judge the *composition* and not merely the registry entry.

## 4. Source-site queue

Exactly 20 folders exist at the inspected FuresArt source ref. Inventory does **not** equal audit.

| Source site | State of reusable element work | Next note |
|---|---|---|
| GÖLGE `golge` | G01/G02/G04/G07 IMPLEMENTED; G03/G05/G06 PATTERNS; QA OPEN | G08 core wp_navigation site-language routing pending actual target sites |
| CCT Erinnerung `cct-erinnerung` | MAPPED / native blocks implemented, visual QA open | Feeling Explorer vs original side-by-side |
| CCT Art of Driving `cct-art-of-driving` | PARTIALLY MAPPED | Kinetic rhythm / experience switcher / tour data |
| BLAU STEIN `blau-stein` | PARTIALLY MAPPED | Editorial specimen, product filtering |
| ACHT 2800 `acht2800` | **ACTIVE, POSTER + SEASONS + THREE ROOM CARDS + RATE PATTERNS, QA OPEN** | Next dining split and generic card→estimator selection |
| Deniz Yıldızı `deniz-yildizi` | SOURCE RECONNAISSANCE | Audit |
| EISWERK 2800 `eiswerk2800` | SOURCE RECONNAISSANCE | Audit |
| FIRN 2800 `firn2800` | SOURCE RECONNAISSANCE | Audit |
| Hatice Ninenin Mantıları `hatice-ninenin-mantilari` | SOURCE RECONNAISSANCE | Audit |
| KAMM 2800 `kamm2800` | SOURCE RECONNAISSANCE | Audit |
| KANAT `kanat` | SOURCE RECONNAISSANCE | Audit |
| Kırıntı `kirinti` | SOURCE RECONNAISSANCE | Audit |
| Kıvrık `kivrik` | SOURCE RECONNAISSANCE | Audit |
| Köşe `kose` | SOURCE RECONNAISSANCE | Audit |
| Lebzelter `lebzelter` | SOURCE RECONNAISSANCE | Audit |
| MIL24 `mil24` | SOURCE RECONNAISSANCE | Audit |
| POF `pof` | SOURCE RECONNAISSANCE | Audit |
| QUARTA `quarta` | SOURCE RECONNAISSANCE | Audit |
| Riedenhaus `riedenhaus` | SOURCE RECONNAISSANCE | Audit |
| St. Hippolyt `st-hippolyt` | SOURCE RECONNAISSANCE | Audit |

Source discovery of other sites is now recorded in the machine-readable catalog. GÖLGE G01/G02/G04/G07 are source-implemented, while its G08 routing requires verified live site language URLs and should use native WordPress navigation, not copied inline translation JS. **Native implementation now advances site-by-site through ACHT.** Every remaining site still requires real editor, CSS, interaction and screenshot QA before claiming conversion. Existing mappings can be refined when discovered cross-site patterns warrant reuse; never create duplicates just because the design brand differs.

## 4A. Cross-site source reconnaissance (not implementation)

FuresArt source pinned to `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8` was inspected for all 20 site folders. In this pass 17 previously less-documented designs gained two source-selector-grounded machine-readable candidates each (**34 new catalog mappings**). The two CCT designs already have native mappings, and GÖLGE has its eight detailed work items. **Candidate status does not mean native code exists.** Original designs are fictional concept studies unless verified otherwise, and photo/illustration licensing is never transferred by this audit.

| Site | Emotional/structural identity | Two strongest reusable element candidates |
|---|---|---|
| `acht2800` | Mountain elevation as an operating coordinate and calm alpine lifestyle, not a generic ski hotel | `alpine-altitude-stage`, `seasonal-stay-controls` |
| `blau-stein` | Museum photography, mineral taxonomy, indexed accession system and careful photo credit provenance | `specimen-cabinet`, `specimen-dialog` |
| `deniz-yildizi` | Open-coast restaurant story, illustrated wave rhythm, light aqua and food red | `coastal-menu`, `terrace-story` |
| `eiswerk2800` | Ice and altitude, winter hospitality and experiential room/meal choices | `winter-activities`, `winter-rate-preview` |
| `firn2800` | Architectural quiet, mountain data labels and modular lodging estimator | `mountain-statband`, `mountain-quote` |
| `hatice-ninenin-mantilari` | Hand-drawn mantı still life, familial prose, editorial dishes and illustrative demo order | `illustrated-family-table`, `family-menu-selection` |
| `kamm2800` | Topographic field-guide, altitude measurements and expedition typography | `topographic-field-notes`, `villa-quote` |
| `kanat` | Bird-shop categories and care information with an accessible filter and cart demo | `bird-collection`, `bird-cart` |
| `kirinti` | Bakery pieces, hearty combo sections and local demonstration basket | `crumb-bakery-story`, `crumb-cart` |
| `kivrik` | Simit illustration, tightly focused product story and demo product selection | `simit-illustration`, `simit-selection` |
| `kose` | A pharmacy-themed editorial concept: restrained typographic manifesto, notes, searchable questions | `pharmacy-manifesto`, `pharmacy-faq` |
| `lebzelter` | Traditional facade, brewery/tavern and deliberately different type direction routes | `heritage-type-route`, `tavern-stay` |
| `mil24` | Roadside assistance as industrial operations board rather than luxury template | `vehicle-picker`, `assistance-request` |
| `pof` | Art-directed poğaça illustrations, kitchen story and reversible menu demo basket | `pastry-gallery`, `pastry-cart` |
| `quarta` | Viennese nocturne, classical dining theatre and fine typographic hierarchy | `vienna-nocturne`, `viennese-menu` |
| `riedenhaus` | Vineyard editorial, tasting narrative and six-room guesthouse | `vineyard-bottle-story`, `weinstube-guesthouse` |
| `st-hippolyt` | Monumental stone architecture, date-indexed documentary history and quiet visual pauses | `church-chronicle`, `chapel-photo-dialog` |

**Cross-site candidates for true reusable implementation:** shared demo stay estimator (ACHT, EISWERK, FIRN, KAMM, GÖLGE); editable filterable product/collection experience (BLAU STEIN, KANAT, KÖŞE); accessible local basket preview (Hatice, KANAT, Kırıntı, Kıvrık, POF); typography route presets (Lebzelter); documentary timeline and media detail (St. Hippolyt); vehicle-type service selector (MIL24). These are **not** current plugin capabilities merely because they are catalogued. Scope each as a native feature with accessible interactions and source-specific QA before saying it works.

## 4B. Shared collection interaction slice (source not fully converted)

Reusable native `tfv/collection-explorer` implements a genuine progressive search + category filter for specimen/care listings. It maps to BLAU STEIN's specimen cabinet and KANAT's species collection with independent Gutenberg editor fields and media-picker controls; both are **source implementations requiring browser and customer editability QA**. Native `<details>` replaces modal-only interaction for keyboard/no-JS resilience. It **does not** import a store, cart, payment, verified goods, exact stock or original photo licence. The source patterns contain explicitly illustrative records and intentionally omit unlicensed imagery.

## 4C. Local demo basket feature slice

The reusable native `tfv/demo-basket` is now source-implemented. Four intentionally different native block patterns cover Hatice Nine's family menu, Kırıntı bakery, Kıvrık simit and POF poğaça. The visitor can add choices, see local-only quantities and a sample total, and dismiss the accessible native dialog. Nothing is submitted, stored, ordered or paid for; no real inventory is claimed. Client edits items, text, price, image/alt and labels in Gutenberg. **PHP, browser interactions, no-JS behavior and visual source-to-native comparisons still need CI/staging QA.** It is **not** an ecommerce or real ordering platform.

## 5. Prior site: GÖLGE / Desert House (QA backlog)

**Design brief:** a fictional 12-room desert-edge hotel. The chosen visual metaphor is **Eşik / Threshold**: arriving through architecture, light, shade and silence; no giant marketing headline. The source explicitly describes a *demo* estimator, not a real booking or payment engine. Photos are atmospheric illustrative references rather than verified pictures of an operating hotel.

**Source files to inspect:** `tasarimlar/golge/index.html`, `style.css`, `app.js`, `design-notes.md`. The eight motifs below have source-grounded records in the JSON catalog. These are **not proof of native implementation or visual fidelity**:

| Order | Candidate / source evidence | Reuse vs missing native capability | Planned editor contract | State |
|---|---|---|---|---|
| G01 | Threshold arrival: `.hero`, `.hero-left`, `.hero-shade`, `.entry-form` | Existing `tfv/hero` has a single content zone; `tfv/editorial-split` does not layer two corners over one background. **New `tfv/threshold-stage`** | Media Library ID/alt, 5 focal positions, overlay strength/style, minimum height, mobile order, 2 separately editable native `core/group` regions, optional form manually inserted | IMPLEMENTED IN SOURCE, EDITOR & VISUAL QA OPEN |
| G02 | Three-plane courtyard: `.courtyard`, `.courtyard-story`, `.courtyard-photo`, `.courtyard-aside` | Two-column split cannot reproduce three staggered planes; **new `tfv/story-triptych`** | Three native core/group regions; photo core/image with alt, CSS grid tracks, photo aspect ratio, gap and mobile-first controls | IMPLEMENTED IN SOURCE, VISUAL QA OPEN |
| G03 | Passage/doorway chapter: `.transition`, `.transition-view`, `.transition-copy` | Reuse existing `tfv/editorial-split` | `furesart-golge-doorway` native editable split pattern | PATTERN IMPLEMENTED, VISUAL QA OPEN |
| G04 | Alternating room editorial: `.room`, `.room-reverse`, `.room-copy dl` and `[data-select-room]` | New `tfv/room-story` reusable dynamic block; 3 re-orderable instances in a core/group, linked to demo estimator by exact room name | Gutenberg text/photo/spec/facts/price, optional reverse, responsive stack and preview-only selection; image source must be supplied with rights | IMPLEMENTED IN SOURCE, BROWSER & VISUAL QA OPEN |
| G05 | Food chapter: `.table-section`, `.table-photo`, `.menu-entries` | Reuse native split + core image/text | `furesart-golge-dining` pattern, editable menu copy and image | PATTERN IMPLEMENTED, VISUAL QA OPEN |
| G06 | Night bookend: `.night`, `.night-photo`, `.night-wording` | Reuse existing `tfv/cinema-scene` | `furesart-golge-night` pattern, image intentionally unset until appropriate licensed photo | PATTERN IMPLEMENTED, VISUAL QA OPEN |
| G07 | Demo estimator: `#entryForm`, `#bookingForm`, `syncFields()`, `nightsBetween()`, `ensureCapacity()`, `update()` | **New `tfv/stay-estimator` native Gutenberg block**, separate from email inquiry; no backend | Editable room/extras pricing, dates, guests, currency, capacity, disclaimer, local calculations, accessible error message | SOURCE IMPLEMENTED, REAL-BROWSER QA OPEN |
| G08 | Language/menu: `[data-de][data-tr]`, `setLang()`, `#mobileNav` | Reuse WP language-site routing and native menu; avoid duplicating inline translation JS | Native language labels/routes, focus states and breakpoint controls | INVENTORIED |

**Next exact action (Step 022):** validate ACHT 3 cards and poster in disposable WP Gutenberg save/reopen, keyboard/mobile 3/2/1 columns, image/fact/price edits, anchor links. Add generic optional card→estimator room preselection only when scoped and tested. Audit `.dining` and `.menu-list` using `tfv/editorial-split` + core blocks instead of duplicating a block. Real screenshot/photography and editability=100 QA remain pending.

## 5A. ACHT 2800 / Alpine Almanac (recovered workshop section)

Fictional eight-room mountain villa in Kärnten, 3 Lärchenkammer, 3 Schneefenster, 2 Gipfelstube. The source `.hero` is a 47/53 typography/photo split with a round `08` stamp; native `tfv/editorial-poster-stage` is source-implemented in PR #94, with licensed photo yet to be supplied. Source `setSeason()` switches activity descriptions only; native `tfv/seasonal-explorer` preserves this without changing room rates. Local-only `tfv/stay-estimator` uses example nightly €189/€249/€329, optional breakfast €22 and dinner €45 per guest/night, maximum 21 nights. No reservation, live availability or true hotel claim.

## 5B. ACHT three-room native card composition

Original `.rooms-grid` comprises 3 illustrated cards, labeled 3/3/2 units, with room area, guest count, copy, price and `.room-pick` room-selection buttons. Existing `tfv/cards` and independent `tfv/card` cover the native editable 3-column source layout and mobile 3/2/1 composition. New native Gutenberg pattern `furesart-acht-room-categories` includes source-grounded content without reusing external images, and group anchor `#zimmer` matches the poster CTA. Cards link to `#acht-stay-preview` but do **not** preselect a radio option in the estimator. This is a recorded source-interaction gap; don't claim exact functional parity until an explicit native binding is added and tested.


## 6. One-step change record (append entries, never overwrite evidence)

| Step/date | What changed | Source / code / PR | QA evidence | Next handoff |
|---|---|---|---|---|
| 000 · 2026-11-18 | Established durable workflow ledger and 20-source queue; existing CCT/FuresArt work remains the baseline | `furesat/furesart` main `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8`; Nexus main initially `3b43021038758cf62f03bc3a905a18eb2618c6bc` | Source repo/tree checked. Editor and browser QA for this ledger change **not run** | GÖLGE G01 reusable-layout feasibility |
 
| 001 · 2026-11-18 | Source-audited GÖLGE and recorded eight native mappings with exact selectors, JS behavior, editable fields, candidates and pinned source revision; none falsely marked as implemented | `design-elements/furesart-map.json`, FuresArt `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8` | Source read; WP save/reopen, interaction, accessibility and screenshot QA **NOT RUN** | Step 002: G01 threshold/corner dock Gutenberg feasibility |
| 002 · 2026-11-18 | Introduced a CI continuity gate: JSON IDs and pinned audited source must remain valid; changes to FuresArt registry or patterns require an accompanying update to this exact MD log | `.github/workflows/furesart-ledger.yml` | Static validation only; new CI will execute on PR. **No editor/runtime verification** | Step 003: G01 original-vs-native corner-stage feasibility |
| 003 · 2026-11-18 | Compared existing single-zone `tfv/hero` and two-zone `tfv/editorial-split` architecture to GÖLGE source `.hero-left` / `.entry-form`. Implemented `tfv/threshold-stage` with two editable native Gutenberg regions, media library and responsive overlays. Added native insertable `furesart-golge-threshold` pattern and PHP source contracts | `src/blocks/threshold-stage/*`, `patterns/furesart-library.php`, `design-elements/furesart-map.json`, `tests/php/test-design-elements.php` | Source-level implementation. WP build/e2e, visual fidelity and editability **NOT YET RUN** | Step 004: validate G01 in isolated Gutenberg; then G02 courtyard triptych |
| 004 · 2026-11-18 | Added native `tfv/story-triptych` G02 with three independently editable core/group planes and mobile/crop controls; reused existing `tfv/editorial-split` for G03/G05 and part of G04 and `tfv/cinema-scene` for G06; added five reusable GÖLGE patterns, AI mappings and PHP assertions. G04 selectors/dynamic capacity are still pending | `src/blocks/story-triptych/*`, `patterns/furesart-library.php`, `design-elements/furesart-map.json`, `tests/php/test-design-elements.php` | Code submitted for PR CI; editor round-trip, visual screenshot match and editability audit **not yet verified** | Step 005: validate then G07 estimator |
| 004a · 2026-11-18 | Addressed PHPCS gate on native renderer alignment; format-only change, no functional claims | `src/blocks/threshold-stage/render.php` | Previous package CI failed PHPCS; new run pending. No WP/visual release claim | Step 005: WP editor save/reopen and future estimator |
| 004b · 2026-11-18 | Fixed escaped PHP namespace in G01/G02 integration assertions discovered by all four PHP Multisite runs | `tests/php/test-design-elements.php` | Package/PHPCS passed at prior SHA; Multisite parser failed; corrected source pending rerun | Rerun PHP Multisite 7.4, 8.3, 8.4 and 8.5 |
| 005 · 2026-11-18 | Sequential source reconnaissance of 17 additional FuresArt designs; logged **34 source-grounded native-element proposals** with selectors, seen JS functions, editable contracts and cross-brand reuse candidates. CCT and GÖLGE existing mappings preserved | `design-elements/furesart-map.json`, FuresArt `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8` | Sources inspected; only reconnaissance. **No new native code from these 17 sites, no browser parity or editor QA claimed** | Step 006: finish testing GÖLGE native G01/G02 and build shared estimator before moving to next source |
| 006 · 2026-11-18 | Added reusable `tfv/stay-estimator` Gutenberg block with editable room categories, capacity, nights, extra prices, currencies and visitor labels, plus a GÖLGE-specific explicitly fictional example pattern. Local-only JS, no payment/booking/network or visitor data storage. Cross-mapped common Alpine cost-preview candidates | `src/blocks/stay-estimator/*`, `patterns/furesart-library.php`, `design-elements/furesart-map.json`, `tests/php/test-design-elements.php` | Source implementation, **browser behavior and saved-editor state NOT RUN**; CI to run on PR | Step 007: verify 3 native blocks in WP, then G04 room story |
| 007 · 2026-11-18 | Carried forward G01/G02 renderer and PHP test lint fixes into the cross-site estimator branch, and aligned estimator defaults with WordPress coding style | `tests/php/test-design-elements.php`, `src/blocks/*/render.php` | Prior G01/G02 branch had a PHP parser failure from escaped namespaces; this branch corrects it. CI not run yet | Open separate cross-site PR; run package and Multisite |
| 008 · 2026-11-18 | Adjusted estimator's WordPress PHP coding-standard alignment to unblock the package gate | `src/blocks/stay-estimator/render.php` | Prior package CI: 0 errors and 22 formatting warnings; corrected source pending CI | Rerun PR #88 package, isolate any remaining PHP/JS faults |
| 009 · 2026-11-18 | History-preserving merge with current `main` after #87 merge; copied cross-site source reconnaissance, estimator block, pattern, tests and reconciled all dated workshop log entries. | PR #88, `src/blocks/stay-estimator/*` and catalog | Full CI and browser QA pending | Run #88 package/Multisite checks and merge only after code validation |
| 010 · 2026-11-18 | Corrected 11 remaining PHPCS key-alignment warnings in nested room/extras/config arrays of `tfv/stay-estimator` | `src/blocks/stay-estimator/render.php` | Previous #88 package failed only 11 spacing warnings; fix submitted, new CI pending | Validate package then WP tests; merge #88 on acceptable gates |
| 011 · 2026-11-18 | Built reusable native `tfv/collection-explorer` for BLAU STEIN and KANAT: editable object/care entries, taxonomy/search, alt/credits and native expandable details, with two distinct no-inventory patterns; never an ecommerce checkout | `src/blocks/collection-explorer/*`, `patterns/furesart-library.php`, `design-elements/furesart-map.json` and PHP assertions | Source code implemented; no browser or actual-photo provenance QA performed | PR package/Multisite validation, merge when acceptable; continue GÖLGE G04 and subsequent sites |
| 012 · 2026-11-18 | Forward-ported shared stay estimator PHPCS fixes from PR #88 to the next BLAU STEIN/KANAT collection slice so branches remain testable independently | `src/blocks/stay-estimator/render.php` | PR #89 CI pending; no production or browser claims | Review collection block and CI after PR #88 merge |
| 013 · 2026-11-18 | Preserved full development branch history and merged current main (PR #88) into collection branch. Fixed Collection Explorer WordPress PHPCS issues: two variable alignments and expanded media API array. | PR #89; `src/blocks/collection-explorer/render.php` | Previous #89 package failed on 1 array declaration error + 2 warnings; corrected source pending CI | Validate package/Multisite and merge source slice when acceptable |
| 014 · 2026-11-18 | Implemented reusable `tfv/demo-basket` with local in-document quantity state, native keyboard/Escape dialog, configurable editable menu items and explicit fictional disclaimer. Created 4 separate native patterns for Hatice, Kırıntı, Kıvrık and POF and registered their stable source mappings | `src/blocks/demo-basket/*`, `patterns/furesart-library.php`, `design-elements/furesart-map.json`, `tests/php/test-design-elements.php` | Source implementation; **PHP CI, no-JS, live browser and visual fidelity NOT YET RUN** | Step 015: CI and merge; then continue GÖLGE G04 / other source motifs |
| 015 · 2026-11-18 | Reconciled basket feature branch with merged PR #89 while preserving history and living MD log. | Native demo basket branch and current `main` | PR CI pending, browser QA not yet run | Finish CI; merge basket PR when acceptable |
| 016 · 2026-11-18 | Corrected 20 PHPCS alignment warnings on the local-only Demo Basket renderer before #90 merge | `src/blocks/demo-basket/render.php` | Prior PR #90 package failed on formatting only; resubmitted for CI. No browser fidelity claim | Recheck package/Multisite and merge #90 when acceptable |
| 016a · 2026-11-18 | Reconciled default array keys to exactly one-space column alignment on the longest `removeLabel` key, matching WPCS expected widths | `src/blocks/demo-basket/render.php` | CI running on revised commit | Validate then merge #90 |
| 017 · 2026-11-18 | Re-inspected GÖLGE `.room-list`, `.room-reverse`, `.room-copy dl`, `[data-select-room]`, exact 5/4/3 room facts and prices from pinned source. Existing `tfv/editorial-split` could not express a semantic facts list + optional native demo selection with faithful alternation. Implemented reusable `tfv/room-story` with independent Gutenberg attributes, RichText narrative, Media Library photo/alt, 10 editable facts, specimen price caption, alternate layout and linked local `tfv/stay-estimator` choice. Created three reorderable GÖLGE native instances in core/group and linked estimator anchor. **Photographs intentionally omitted pending licensing** | GÖLGE source `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8`; `src/blocks/room-story/*`, `patterns/furesart-library.php`, `design-elements/furesart-map.json`, PHP assertions; PR forthcoming | Source implementation and source-to-structure audit only; CI WP tests, browser interaction, editor/save, screenshots **NOT RUN** | Step 018: CI and editor/runtime QA; G08 language/menu next |
| 018 · 2026-11-18 | PR #91 merged native GÖLGE Room Story to main (`90ab1477c31cb38cc6652f1515eba0bc7924caf9`). Package/PHPCS, ledger and WP Multisite PHP 7.4/8.4/8.5 passed; PHP 8.3 separate UI check still unresolved at merge. G08 language/menu decision: reuse WordPress `wp_navigation` + real language-site routes when configured, no new inline translation JS or unverified destination links | PR #91, source GÖLGE pinned | CI passed as specified; manual browser screenshot parity, actual GÖLGE WP editor and live-language routing **NOT RUN** | Next site ACHT, first reusable winter/summer interaction |
| 019 · 2026-11-18 | Inspected ACHT.2800 actual inline `setSeason()` and three activity cards; discovered season does **not** change stay rates. Built reusable `tfv/seasonal-explorer` (editable seasonal activities/labels, optional photo and caption, aria-pressed season buttons, both-seasons no-JS fallback); reused `tfv/stay-estimator` with exact 8 fictional rooms (3/3/2), example rates 189/249/329, extras 22/45 per guest/night, 21-night maximum; added two insertable native Gutenberg patterns and catalog contract | FuresArt ACHT pinned `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8`, `src/blocks/seasonal-explorer/*`, patterns, catalog and PHP test | Source inspection and implementation; browser/UI and cross-device parity **NOT RUN**, PR CI pending | Step 020: validate, then ACHT axial hero and continue next site |
| 019a · 2026-11-18 | Matched ACHT source `.terrain{background:var(--wine)}` and white editorial columns with an **optional** reusable `wine` visual-tone preset, plus neutral paper and night choices. Kept the plugin component brand-independent and did not copy source-wide CSS or photographic hotlinks | `src/blocks/seasonal-explorer/{block.json,edit.js,style.scss,render.php}`, `patterns/furesart-library.php` | Code/source comparison; visual browser screenshot still pending | PR CI and WordPress saved-editor verification |
| 019b · 2026-11-18 | Corrected four PHPCS failures found in first ACHT package run: two inline associative arrays in season renderer and missing key/operator spaces in ACHT pattern | `src/blocks/seasonal-explorer/render.php`, `patterns/furesart-library.php` | Original package run failed PHPCS on four formatting sniffs; new revision queued; no browser parity claim | Recheck updated CI before merge |
| 019c · 2026-11-18 | Pinned ACHT winter and summer three-item wording inside the reusable Gutenberg pattern instead of relying only on global block defaults, preserving source meaning across future library releases. Added PHP assertions for both groups and wine design option | `patterns/furesart-library.php`, `tests/php/test-design-elements.php` | Source-content assertion written; WP CI pending | Verify 3/3 seasonal items and isolated editor controls |
| 020 · 2026-11-18 | Compared ACHT source `.hero`/`.hero-copy`/`.hero-heading`/`.hero-art`/`.hero-stamp`/`.hero-caption` versus `tfv/hero` and `tfv/editorial-split`: existing blocks cannot present the layered printed poster and editable circular stamp with mobile/photo region behavior as native controls. Created cross-brand `tfv/editorial-poster-stage`, custom editor attributes and RichText, server renderer and responsive SCSS; new ACHT sample pattern with 47/53 layout, 3-line h1, factual `08 / 2800` index, circular photo stamp, `#zimmer` CTA and source truth disclaimer. **External source image intentionally omitted.** | FuresArt ACHT pinned `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8`; `src/blocks/editorial-poster-stage/*`, `patterns/furesart-library.php`, `design-elements/furesart-map.json`, PHP tests; upcoming PR | Source audit and source implementation, editor save/reopen, visual screenshots and production test NOT RUN; CI pending | Step 021: CI + isolated editor QA; then evaluate native room grid |
| 020a · 2026-11-18 | Fixed 32 WordPress PHP coding-style array alignment warnings in native Editorial Poster server renderer after first package CI. JS/CSS build had passed; no browser verification claimed | `src/blocks/editorial-poster-stage/render.php`, PR #94 | Previous package job failed on WPCS warnings only; re-run pending | Recheck PHP package and WP Multisite |
| 020b · 2026-11-18 | Corrected prior no-op alignment attempt after inspecting git blob diff; removed one actual gap space on all 32 flagged default/media associative-array lines | `src/blocks/editorial-poster-stage/render.php` | Actual source differences verified locally by exact string comparison; GitHub CI pending | Package PHPCS and Multisite gate |
| 021 · 2026-11-18 | PR #94 Editorial Poster merged to main `819522ce3ecbeac3e37f729611552eed52c24b2c`; package+PHPCS and Multisite 7.4/8.4/8.5 passed, PHP 8.3 HTTP UI suite failed, screenshots/editability audit pending. Audited ACHT source `.rooms-grid`/`.room-tag`/`.room-pick`; reused existing `tfv/cards` with 3 individually editable `tfv/card` children instead of new block, sample 3+3+2 room metadata/rates, parent `#zimmer` anchor resolving hero CTA and links to `#acht-stay-preview`. **No automatic room selection on card click**. Reconstructed detailed ACHT workshop section lost during Step 020 doc replacement | ACHT pinned `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8`; `patterns/furesart-library.php`, `design-elements/furesart-map.json`, `tests/php/test-design-elements.php` | Source content verified; code CI pending; browser screenshot/editor manual QA NOT RUN | Step 022: native cards in saved WP editor, then dining section |

**Log format on every later step:** `Step ID / date / pinned source ref / exact selectors or functions / decision / created or reused native controls / changed paths / test command + actual result + link / remaining gaps / next smallest action / PR`. If code changes but the log does not, the work is **not complete**.

## 7. Recovery prompt for any future AI

> Continue the existing FuresArt → TFV Studio native Gutenberg workshop. First read `AGENTS.md`, `packages/studio/AGENTS.md`, **all of `packages/studio/docs/FURESART-WORKSHOP.md`**, and `packages/studio/design-elements/furesart-map.json`. Verify main/PR/CI status and current source ref. Work on **only the active site and next exact action**, reusing native core/TFV elements before creating a new block. Never import the demo website or silently rewrite existing components. Update the same Markdown ledger, catalog, tests and PR each step. Distinguish implementation from editor/visual verification. Do not merge or deploy without express approval.
