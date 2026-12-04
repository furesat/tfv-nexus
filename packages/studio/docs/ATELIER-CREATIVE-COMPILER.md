# Atelier Creative Compiler v1

The connected artist is free to explore original HTML, CSS and JavaScript in
the isolated Creative Sandbox. The compiler does not import arbitrary source
HTML or execute source scripts in WordPress. It produces a separate
presentation layer over native customer-editable content.

## Routes

- Editability-first: existing tfv.design-ir.v1 native compiler.
- Owner-selected design-first: tfv.creative-layout.v1 creative compiler.
- Unsupported interactions, scripts, canvas/WebGL and other features:
  explicit reviewed-component-needed blockers. Never silently flatten a design.

The new read-only ability tfv-studio/atelier-preview-creative requires
run_id from the actual site/actor's owner-selected, completed design-first
project choices. It returns scoped CSS, native block markup and a content
map. No CSS application, draft creation, publication or deployment.

## Input document

Use layout nodes with unique lowercase slug IDs. Each group has ordered
children; each slot references exactly one content region. Each customer
content region must appear exactly once. Native text, headings, lists,
links/buttons, Media Library images and semantic groups/columns are
supported by the existing Design Compiler. No arbitrary HTML or JS fields.

Example:

    {
      "schema": "tfv.creative-layout.v1",
      "layout": {
        "id": "scene",
        "kind": "group",
        "tag": "section",
        "styles": {
          "base": {
            "display": "grid",
            "grid-template-columns": "minmax(0, 2fr) minmax(0, 1fr)",
            "gap": "clamp(16px, 4vw, 72px)"
          },
          "mobile": {"grid-template-columns": "1fr"}
        },
        "children": [
          {"id": "opening", "kind": "slot", "content_id": "headline"},
          {"id": "detail", "kind": "slot", "content_id": "story"}
        ]
      },
      "content": [
        {
          "id": "headline",
          "document": {
            "schema": "tfv.design-ir.v1",
            "nodes": [{"type": "heading", "level": 1, "text": "Zeit und Erinnerung"}]
          }
        },
        {
          "id": "story",
          "document": {
            "schema": "tfv.design-ir.v1",
            "nodes": [{"type": "paragraph", "text": "Ein neuer Blick."}]
          }
        }
      ],
      "unresolved_features": []
    }

Styles are property/value maps, not arbitrary CSS rules. The compiler
supports grid, flex, positioning, spacing, size, typography, gradients,
borders, geometric transforms and clipping through a bounded property and
function vocabulary. Tablet and mobile declarations use 1024px and 600px
breakpoints. Selectors are generated from the document fingerprint and node
IDs; the caller cannot supply selectors, URL functions, CSS escapes,
declaration delimiters, custom properties, strings, !important or at-rules.
Values must still be inspected for browser support, responsiveness,
readability, clipping and layout interference. This lexical grammar is not
a comprehensive CSS semantic validator.

The content bridge uses existing native Gutenberg blocks inside generated
group wrappers. The wrapper classes survive ordinary content edits, but
layout changes or recompilation may require coordinated CSS replacement.
Verify Gutenberg block validation and the actual customer role's ability
to edit, save and reopen every content field. An initial preview is not
evidence of that round trip.

## Integration and safety

1. Preserve the selected owner direction and real prototype image in the
   Atelier journal.
2. Translate the concept into this structured layout document; explicitly
   list unrepresented source features. The compiler does not analyze pixels
   or automatically discover omitted requirements.
3. Preview via atelier-preview-creative. Return any blockers to the artist
   or reviewed component implementation route.
4. For small documents, record handoff route creative-compiler and
   creative_layout in atelier-transition. The journal stores the document
   hash and compiler status; it does not apply the output.
5. On isolated staging, separately authorize native draft content and scoped
   styles through existing guarded operations. Preserve unrelated CSS, use
   current hashes, and keep the rollback record.
6. Compare actual responsive captures to the original. Check navigation,
   links, forms, keyboard, contrast, customer editing and save/reopen.
   Correct defects and repeat. Do not equate no declared blockers with
   actual fidelity. All existing publication and deployment gates remain.

## Interactive component adapters

Call `tfv-studio/atelier-components` to discover the reviewed adapters and
actual registered schemas on the target. A creative content region may
contain exactly one `document` or `component`. A component has an ID, a
separate content object and a presentation object.

- `gallery.v1`: local image IDs, alt text and captions; grid/masonry/slider/
  carousel and lightbox. Autoplay stays off in this adapter.
- `depth-scene.v1`: headline, local poster and alt text; optional 2.5D tilt.
- `inquiry.v1`: customer-editable form labels, selection options, consent
  and success text; delivery configuration remains outside the component.

A new component must be implemented and reviewed in source, with explicit
field validation, editor controls and functional tests. Registration alone
does not prove accessibility or customer editing. No arbitrary scripts,
remote image URLs or caller-defined form recipients enter this adapter.

## Self-correction

After the draft is implemented through authorized tools, record build-review
with its real page ID, distinct screenshot attachment and observations.
Record repair-plan with reason and 1-12 specific corrections; apply the
authorized fixes separately in staging. Revisit the same draft with a fresh
capture, up to four recorded repair rounds. Record finish-review only after
a new review of the current draft. The journal checks saved page content and
capture hashes, not all stylesheet or browser state. Review completion is an
actor-reported conclusion, not publication approval. Actual responsive,
functional, accessibility and customer-role evidence is still mandatory.

## Remaining work

- Browser-to-layout adapter and pixel/interaction coverage tests.
- Additional reviewed component adapters and bespoke motion implementations (including advanced WebGL), not arbitrary JS injection.
- Full content manifest across pages, navigation, forms and collections.
- Actual single-site and Multisite integration, editor/browser, PHPCS and
  staging tests. No production installation has been performed by this work.
