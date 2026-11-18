# TFV Design Compiler v1 (experimental)

For future agents and module handoffs, maintain the existing [FuresArt → TFV Studio living workshop and handoff](FURESART-WORKSHOP.md) after each stage. Do not create or reference a second continuity ledger.

Status: **draft-only, not a production-ready site converter**. The versioned input is validated against `includes/design-ir.schema.json` using the existing TFV JSON Schema validator. Unknown keys fail closed. The first compiler lives in `includes/class-design-compiler.php`; its **Nexus-native MCP entry points** are `tfv-studio/preview-design` (read-only) and `tfv-studio/compile-design` (dry-run or new draft). They are automatically discovered by Nexus from the registered WordPress Abilities API after the updated Studio module is deployed.

## Studio's native block catalogue: integration with the FuresArt workshop

Merged into TFV Nexus `main` via [PR #92](https://github.com/furesat/tfv-nexus/pull/92), merge `caa0586d0e409ae4ea005c94ec33269c0e05e135`. The FuresArt component workshop keeps its **single** 20-site / 51-entry catalogue, with the native GÖLGE and ACHT blocks also on `main` after #93-#95. The compiler runs through Nexus' registered WordPress Abilities and site delegation, **not** its own MCP server. Source capture remains a separately invoked browser/CLI workflow, not an MCP ability that remotely fetches arbitrary URLs.

- `tfv-block` IR nodes can request a **registered, attribute-valid** TFV Studio component such as `tfv/editorial-poster-stage`, `tfv/seasonal-explorer` or `tfv/room-story`, using editor-exposed attributes. This serializes independent native blocks, **not an HTML clone**.
- `design-element` source IDs are deliberately **fail-closed** unless the catalog entry's status is exactly `implemented`. ACHT's source-implemented-but-still-unverified mappings are **not** automatically considered pixel-perfect or suitable for direct source-ID conversion. Do not weaken this gate to make the catalogue appear completed.
- `tfv/cards` with editable `tfv/card` child blocks, and other nested components, require their approved Gutenberg pattern/InnerBlocks route. Compiler v1 intentionally rejects unverified arbitrary children within `tfv-block` nodes.
- A green CI run means structural integration/WordPress-level tests passed. Browser source-to-target screenshot fidelity at desktop/tablet/mobile, commercial media licensing, full editability and live production installation are **not** established by CI.

## Why this architecture

We want to preserve **design quality and customer editability at the same time**. Flattening an external CSS/React prototype into a Gutenberg Custom HTML block would look similar initially, but it would fail the customer's editability requirement. Silently dropping CSS/JS would be even worse.

The pipeline is:

1. **Capture**: Use a browser to render the external HTML/React source and export a versioned, JSON-safe design intermediate representation (IR).
2. **Analyze**: Classify semantic content, layout, source CSS, scripts, media and behaviors. Unknown mappings are explicit *blockers*.
3. **Compile**: Convert supported nodes to native Gutenberg blocks or explicitly registered TFV blocks. The compiler **does not execute source JavaScript or CSS**.
4. **Review**: Compare original and WordPress output in desktop/tablet/mobile viewports; validate editor round-trip, interactivity, keyboard accessibility, Core Web Vitals, images and fonts. Require `audit-editability` score 100 for delivery.
5. **Import**: When compilation has zero known blockers, `mode=draft` creates a **new draft**. No publishing, theme replacement, existing post overwrite or cross-site changes.

## Minimal developer workflow

Use a trusted source page in a local/staging environment, with Playwright and Chromium installed:

```sh
node bin/capture-design.mjs https://staging.example.com ./design-ir.json main
```

If there is no `main`, the adapter falls back to `document.body`. For offline fixtures, a `file://` URL is also accepted. To map a source anchor/button intentionally into `core/buttons`, mark it `data-tfv-button` (and use `data-href` on button elements). Ordinary navigation links remain unsupported instead of silently becoming buttons; standalone loose text remains unsupported rather than being silently rearranged. The adapter opens the page in headless Chromium; source JS executes **only in that separate browser process**, not inside WordPress. Avoid credentials or sensitive production URLs.

Take the resulting JSON to **TFV Nexus native MCP**, specify the intended `site_id` on every call, and invoke the read-only `tfv-studio/preview-design` ability first. The documented payload below may also be used with the write-classified `compile-design` ability in `dry_run` mode, but read-only MCP delegation should use `preview-design`:

```json
{
  "document": {
    "schema": "tfv.design-ir.v1",
    "nodes": [
      {
        "type": "section",
        "children": [
          { "type": "heading", "level": 1, "text": "A Journey Worth Taking" },
          { "type": "paragraph", "html": "Made for <strong>curious people</strong>." },
          {
            "type": "buttons",
            "items": [{ "text": "See tours", "url": "https://example.com/tours" }]
          }
        ]
      }
    ]
  },
  "mode": "dry_run"
}
```

Response: `markup` (serialized Gutenberg), `ready_for_draft`, `report.converted`, `report.blockers` with path and reason, `report.visual_fidelity = "unverified"`.

Use `tfv-studio/compile-design` with `{ "document": ..., "mode": "draft", "title": "Preview", "site_id": <authorized ID> }` to create a NEW draft through Nexus write delegation. A blocker causes HTTP 409, and no draft is written. `mode=publish` is deliberately unsupported. Restoring/undoing is simply discarding the new draft.

**This is not an automatic pixel parity guarantee.** Even when `ready_for_draft=true`, neither visual QA nor WordPress editor validation has been run. The current compiler never reports an editability score.

## v1 mapping contract

| IR node | Gutenberg target | Notes |
|---|---|---|
| `section`, `group` | `core/group` | Semantic `section`/div, nested InnerBlocks |
| `heading` | `core/heading` | Levels 1-6, safe inline markup, CSS `text-align`, `font-size` and `line-height` become editable native styles |
| `paragraph` | `core/paragraph` | Safe inline tags, CSS `text-align`, `font-size` and `line-height` become editable native styles |
| `buttons` | `core/buttons` | Editable button label and URL |
| `list` | `core/list` | Unordered list with `core/list-item` children |
| `columns` + 2-4 `column` children | `core/columns` | Optional validated percentage widths |
| `image` | `core/image` | Requires valid local Media Library ID and alt text |
| `tfv-block` | Registered `tfv/*` block | Attributes validated against registered block schema; child mapping is not supported yet |
| `design-element` | Registry-mapped `tfv/*` block | Requires implemented ID from `design-elements/furesart-map.json`; reports source revision |
| Any unknown node | Blocker | Never silently discarded |

Source pages may mark a known native mapping with `data-tfv-element="tfv.kinetic-marquee.v1"` and `data-tfv-attrs='{"text":"..."}'`; the adapter emits the stable ID rather than embedding foreign JS. Source CSS still requires explicit review.

The first CSS bridge accepts **inline `text-align: left|center|right`, bounded `font-size` (px/rem/em) and unitless `line-height` (0.8 to 3) on heading or paragraph nodes**. It maps them to editable WordPress `textAlign` and `style.typography` block attributes with matching saved HTML. All declarations are consumed or reported as blockers. For example, `{ "type": "heading", "level": 2, "text": "Hallo", "source_style": "text-align:center" }` becomes a Gutenberg heading with its editable center alignment. It never copies arbitrary CSS or `!important`, and class-based, responsive or animated styling still requires a separate mapping. The PHP tests and Gutenberg editor fixture cover this rule.

The capture adapter also treats styles/classes on the selected capture root and its ancestors as blockers. Otherwise inherited body typography, colors and width could be lost while the compiler incorrectly claimed it had mapped the page.

A narrowly scoped responsive mapping is also supported: **only** `@media (max-width: 600px) { .class { text-align: center|left|right } }` on captured headings/paragraphs. It maps to existing `tfvResponsive.mobile.textAlign`, editable in Responsive Studio and rendered at the same 600px breakpoint. Other breakpoints and responsive properties still block conversion; substituting a different breakpoint would change the design.

The CSSOM adapter now also recognizes simple `.class { text-align:...; font-size:...; line-height:... }` rules when **every declared property is supported**, the selector is used only on captured headings/paragraphs, and no conflicting CSS rule exists. It converts these declarations into the same native Gutenberg settings. Unsupported selectors, media queries, pseudo-classes, scripts, inherited/global styling, nested styled descendants, and repeated/cascaded rules remain explicit blockers. A manually annotated TFV component never suppresses unrelated source CSS blockers. See class-based positive and negative HTML fixtures under `tests/e2e/fixtures/`.

CSS classes and inline/computed styles beyond those explicitly supported typography properties, transitions, responsive rules, animations, scripts, DOM handlers, missing media mappings, unknown components, and external dependencies are **not assumed equivalent**. They trigger blockers until a separately implemented and tested native mapping exists.

This first step does *not* implement CSS-to-theme.json translation, JavaScript-to-Interactivity-API translation, React component source analysis, or automatic TFV block generation. Those are future modules, not features claimed by this PR.

## Extension contracts

Add source adapters independently, all emitting the `tfv.design-ir.v1` schema. Add a component mapping only if it has:
- A concrete WordPress block or supported `tfv/*` target
- Editable schema for customer-controlled content and styling
- Safe source-asset mapping, never downloading arbitrary code in PHP
- Unit test, editor round-trip validation and desktop/mobile visual comparison
- Behavior, accessibility and reduced-motion parity evidence
- No reliance on unsanitized Custom HTML blocks

Keep `Core_Converter` independent. It converts existing TFV blocks **out to core blocks**; the Design Compiler converts **external source IR in to blocks**.

## Source vs WordPress comparison (non-destructive)

Run `node bin/compare-design.mjs https://source-preview.example https://wordpress-staging.example/preview ./comparison` after building a draft. The helper captures source and WordPress at **1440px, 768px and 390px**, compares semantic text/image coverage, typography and geometry, **samples screenshot pixels every 4px** with a channel tolerance of 20, and stores paired full-page screenshots plus a JSON report. Set `TFV_PIXEL_MAX_DIFFERENCE=0.03` for a default max sampled mismatch of 3%; page-height mismatch is also checked. Nonzero semantic differences or pixel drift above the configured threshold cause exit code 1. For a logged-in draft preview set `PLAYWRIGHT_STORAGE_STATE` to a test user's Playwright storage-state JSON. Never commit credentials or state files.

**Sampled pixel similarity is not proof of complete design or interaction parity.** Manual screenshot review, keyboard/motion tests and the full Gutenberg editability audit are still required.

A dedicated offline source fixture at `tests/e2e/fixtures/compiler-source.html` runs through Chromium DOM capture, the PHP compiler, and the sampled pixel-comparison self-test in CI. This covers the supported direct-inline typography bridge, not CSS classes, React behaviors or actual staging parity.

## Verification status and release gates

- `WP_ROOT=/path/to/disposable/wp php tests/php/run.php design-compiler` covers unit/integration behavior.
- `php -l includes/class-design-compiler.php && php -l includes/class-abilities.php` covers PHP syntax.
- `node --check bin/capture-design.mjs` checks capture-adapter syntax.
- `tests/e2e/native-blocks.mjs` validates compiler fixtures from `tests/e2e/design-compiler-native.php` in the actual Gutenberg editor. The isolated kit preview workflow runs this via headless Chromium. Passing means the tested markup is editor-valid, **not** that arbitrary source designs are pixel-perfect.
- `tests/e2e/css-compare.mjs` and browser screenshots compare source and converted preview.
- Run `audit-editability` on the draft site, and require **100/100** for customer delivery.

Nexus 2.4.1-tfv.1 dynamically discovers WordPress registered abilities on the main-site MCP server; the gateway requires an explicit authorized `site_id`, checks network delegation, actor capability and OAuth scopes, and restores blog context. Do not bypass this gateway or install a separate MCP server. The live Studio version will NOT expose these new abilities until this Nexus repository branch is reviewed, merged and deployed with explicit authorization.

No live WordPress site was modified by the code in this branch. GitHub is the proposed source change. Rollback: decline the PR or revert its merge commit; imported draft pages are separately removable.

## Next modules

1. Reusable CSS analyzer -> WordPress theme.json/block styles and responsive controls, with precise computed-style diff and font/media handling.
2. Component registry for source elements -> existing TFV blocks, reusable generated components (reviewed, versioned, safe).
3. Behavior mapping to the WordPress Interactivity API; isolate custom JS when necessary.
4. Automated screenshot/interaction diff at 1440px, 768px and 390px with configurable thresholds. Avoid claiming 100% visual fidelity on screenshots alone.
5. Multi-page/site plans, asset upload review, translation-safe URLs, rollback and no-write previews.

The release gate is **design excellent + editability 100**, not merely “the compiler returned some HTML.”

## Native nested TFV blocks: manual card grids (experimental)

The first **reviewed InnerBlocks contract** is `tfv/cards` (manual source) containing 1–12 `tfv/card` children, each with independently editable WordPress block attributes. The compiler checks the registered parent `allowedBlocks` and child `parent` metadata before serializing. The three ACHT room categories (3/3/2 rooms) use the existing card grid controls for 3/2/1 desktop/tablet/mobile columns, not new bespoke source CSS or one flattened HTML blob.

Example normalized IR:

```json
{
  "schema": "tfv.design-ir.v1",
  "nodes": [{
    "type": "tfv-block", "name": "tfv/cards",
    "attributes": {"source": "manual", "layout": "grid", "columns": 3, "columnsTablet": 2, "columnsMobile": 1},
    "children": [
      {"type": "tfv-block", "name": "tfv/card", "attributes": {"title": "Lärchenkammer", "price": "189 €"}},
      {"type": "tfv-block", "name": "tfv/card", "attributes": {"title": "Schneefenster", "price": "249 €"}},
      {"type": "tfv-block", "name": "tfv/card", "attributes": {"title": "Gipfelstube", "price": "329 €"}}
    ]
  }]
}
```

Unregistered/mis-parented children, foreign images lacking a local WordPress media ID + alt, missing titles, styles/behavior that cannot be mapped, oversize card lists, mixed collection/manual content, and orphan `tfv/card` fail closed. Card actions require a safe URL. Purely image-less editor cards are allowed; this does **not** imply photography parity or a completed ACHT source migration. PHP save/reopen and browser editor tests verify block structure, but source screenshots, interaction parity and actual user editability audit remain required before delivery.
