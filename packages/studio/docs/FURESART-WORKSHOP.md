# FuresArt → TFV Dynamic Studio | Living Workshop & AI Handoff

> **START HERE, EVERY TIME.** This is the single human-and-AI continuity log for the FuresArt design-element initiative. Update **this same Markdown file on EVERY implementation or audit step**, together with `design-elements/furesart-map.json` when the element catalog changes. Do not create a competing plan, forget earlier decisions, or start the design process from scratch.
>
> **Slogan:** “Gutenberg’in JavaScript’ten ne eksiği var?” The objective is native, fully editable Gutenberg design freedom with the visual power of a bespoke JavaScript website.

**Project status:** active, one-source-site-at-a-time. **Active source:** GÖLGE (`tasarimlar/golge`), G01 native component implemented; editor and image parity checks remain open. **Next unit of work:** validate G01 and implement G02 Courtyard Triptych from GÖLGE. **Live site:** not touched by this work. **Updated:** 2026-11-18.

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
- GitHub state must be rechecked **at the start of every session**. On 2026-11-18: Nexus PR #84 merged; follow-up #85 for MCP router priority was still open and its full PHP 8.3 browser suite was failing on a UI timeout after MCP initialise's 30/30 checks passed. **Do not mistake that CI issue for a resolved release gate.**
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
| GÖLGE `golge` | **ACTIVE, G01 IMPLEMENTED (QA OPEN)** | Native `tfv/threshold-stage` created; G02 Courtyard Triptych next |
| CCT Erinnerung `cct-erinnerung` | MAPPED / native blocks implemented, visual QA open | Feeling Explorer vs original side-by-side |
| CCT Art of Driving `cct-art-of-driving` | PARTIALLY MAPPED | Kinetic rhythm / experience switcher / tour data |
| BLAU STEIN `blau-stein` | PARTIALLY MAPPED | Editorial specimen, product filtering |
| ACHT 2800 `acht2800` | INVENTORIED | Audit after GÖLGE |
| Deniz Yıldızı `deniz-yildizi` | INVENTORIED | Audit |
| EISWERK 2800 `eiswerk2800` | INVENTORIED | Audit |
| FIRN 2800 `firn2800` | INVENTORIED | Audit |
| Hatice Ninenin Mantıları `hatice-ninenin-mantilari` | INVENTORIED | Audit |
| KAMM 2800 `kamm2800` | INVENTORIED | Audit |
| KANAT `kanat` | INVENTORIED | Audit |
| Kırıntı `kirinti` | INVENTORIED | Audit |
| Kıvrık `kivrik` | INVENTORIED | Audit |
| Köşe `kose` | INVENTORIED | Audit |
| Lebzelter `lebzelter` | INVENTORIED | Audit |
| MIL24 `mil24` | INVENTORIED | Audit |
| POF `pof` | INVENTORIED | Audit |
| QUARTA `quarta` | INVENTORIED | Audit |
| Riedenhaus `riedenhaus` | INVENTORIED | Audit |
| St. Hippolyt `st-hippolyt` | INVENTORIED | Audit |

Finish one site's source audit and deliver its reusable components in traceable slices before switching the active site. Existing mappings can be refined when discovered cross-site patterns warrant reuse; never create duplicates just because the design brand differs.

## 5. Active site: GÖLGE / Desert House

**Design brief:** a fictional 12-room desert-edge hotel. The chosen visual metaphor is **Eşik / Threshold**: arriving through architecture, light, shade and silence; no giant marketing headline. The source explicitly describes a *demo* estimator, not a real booking or payment engine. Photos are atmospheric illustrative references rather than verified pictures of an operating hotel.

**Source files to inspect:** `tasarimlar/golge/index.html`, `style.css`, `app.js`, `design-notes.md`. The eight motifs below have source-grounded records in the JSON catalog. These are **not proof of native implementation or visual fidelity**:

| Order | Candidate / source evidence | Reuse vs missing native capability | Planned editor contract | State |
|---|---|---|---|---|
| G01 | Threshold arrival: `.hero`, `.hero-left`, `.hero-shade`, `.entry-form` | Existing `tfv/hero` has a single content zone; `tfv/editorial-split` does not layer two corners over one background. **New `tfv/threshold-stage`** | Media Library ID/alt, 5 focal positions, overlay strength/style, minimum height, mobile order, 2 separately editable native `core/group` regions, optional form manually inserted | IMPLEMENTED IN SOURCE, EDITOR & VISUAL QA OPEN |
| G02 | Three-plane courtyard: `.courtyard`, `.courtyard-story`, `.courtyard-photo`, `.courtyard-aside` | Test `tfv/editorial-split` + core groups before new block | Independent image/story/aside, overlap/track proportions, caption and focus order | INVENTORIED |
| G03 | Passage/doorway chapter: `.transition`, `.transition-view`, `.transition-copy` | Existing `tfv/editorial-split` may cover | Image, ratio, quote, accent and breakpoint order | INVENTORIED |
| G04 | Alternating room editorial: `.room`, `.room-reverse`, `.room-copy dl` | Check `tfv/cards` but avoid forcing original magazine layout into card grid | Reorderable room items, media, facts, alternating visual order, capacity, disclosure | INVENTORIED |
| G05 | Food chapter: `.table-section`, `.table-photo`, `.menu-entries` | Prefer editorial split + native lists | Editable menu/price list, image, image/text split, accessible label | INVENTORIED |
| G06 | Night bookend: `.night`, `.night-photo`, `.night-wording` | Test existing `tfv/cinema-scene` with no fake media | Photo/overlay, kicker, gentle motion toggle, typography, story and CTA | INVENTORIED |
| G07 | Demo estimator: `#entryForm`, `#bookingForm`, `syncFields()`, `nightsBetween()`, `ensureCapacity()`, `update()` | **Missing functional price-preview behavior.** Never pretend an `inquiry-form` makes a booking | Editable room/extras pricing, dates, guests, capacity, tax disclaimer, calculation, errors, explicit *preview only* flag | INVENTORIED, SEPARATE FUNCTIONAL PHASE |
| G08 | Language/menu: `[data-de][data-tr]`, `setLang()`, `#mobileNav` | Reuse WP language-site routing and native menu; avoid duplicating inline translation JS | Native language labels/routes, focus states and breakpoint controls | INVENTORIED |

**Next exact action (Step 004):** run release candidate build and disposable WP editor save/reopen for G01 `tfv/threshold-stage`, including an inserted right-hand `tfv/inquiry-form` only on a real inquiry demo. Verify desktop/mobile screenshot geometry and `audit-editability=100`. Then decide G02 three-column courtyard native `core/group`/`tfv/editorial-split` vs a new re-orderable `tfv/story-triptych` block. No claim of visual parity until comparison.

## 6. One-step change record (append entries, never overwrite evidence)

| Step/date | What changed | Source / code / PR | QA evidence | Next handoff |
|---|---|---|---|---|
| 000 · 2026-11-18 | Established durable workflow ledger and 20-source queue; existing CCT/FuresArt work remains the baseline | `furesat/furesart` main `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8`; Nexus main initially `3b43021038758cf62f03bc3a905a18eb2618c6bc` | Source repo/tree checked. Editor and browser QA for this ledger change **not run** | GÖLGE G01 reusable-layout feasibility |
 
| 001 · 2026-11-18 | Source-audited GÖLGE and recorded eight native mappings with exact selectors, JS behavior, editable fields, candidates and pinned source revision; none falsely marked as implemented | `design-elements/furesart-map.json`, FuresArt `3e8799a6c9e0bb0d04abc16a283d929d57acc1f8` | Source read; WP save/reopen, interaction, accessibility and screenshot QA **NOT RUN** | Step 002: G01 threshold/corner dock Gutenberg feasibility |
| 002 · 2026-11-18 | Introduced a CI continuity gate: JSON IDs and pinned audited source must remain valid; changes to FuresArt registry or patterns require an accompanying update to this exact MD log | `.github/workflows/furesart-ledger.yml` | Static validation only; new CI will execute on PR. **No editor/runtime verification** | Step 003: G01 original-vs-native corner-stage feasibility |
| 003 · 2026-11-18 | Compared existing single-zone `tfv/hero` and two-zone `tfv/editorial-split` architecture to GÖLGE source `.hero-left` / `.entry-form`. Implemented `tfv/threshold-stage` with two editable native Gutenberg regions, media library and responsive overlays. Added native insertable `furesart-golge-threshold` pattern and PHP source contracts | `src/blocks/threshold-stage/*`, `patterns/furesart-library.php`, `design-elements/furesart-map.json`, `tests/php/test-design-elements.php` | Source-level implementation. WP build/e2e, visual fidelity and editability **NOT YET RUN** | Step 004: validate G01 in isolated Gutenberg; then G02 courtyard triptych |

**Log format on every later step:** `Step ID / date / pinned source ref / exact selectors or functions / decision / created or reused native controls / changed paths / test command + actual result + link / remaining gaps / next smallest action / PR`. If code changes but the log does not, the work is **not complete**.

## 7. Recovery prompt for any future AI

> Continue the existing FuresArt → TFV Studio native Gutenberg workshop. First read `AGENTS.md`, `packages/studio/AGENTS.md`, **all of `packages/studio/docs/FURESART-WORKSHOP.md`**, and `packages/studio/design-elements/furesart-map.json`. Verify main/PR/CI status and current source ref. Work on **only the active site and next exact action**, reusing native core/TFV elements before creating a new block. Never import the demo website or silently rewrite existing components. Update the same Markdown ledger, catalog, tests and PR each step. Distinguish implementation from editor/visual verification. Do not merge or deploy without express approval.
