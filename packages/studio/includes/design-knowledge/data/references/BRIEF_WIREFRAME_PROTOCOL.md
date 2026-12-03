# v1.2 Creative Brief, Grayscale Wireframes and Anti-Clone

## 0. Conversational interview, NEVER a blocking form
If important preferences are unknown and the user wants to choose, ask up to three short questions: (a) desired feeling, (b) one visual reference they like, (c) one design they want to avoid. If the user wants immediate output, make explicit inferred assumptions and continue. A task may ask zero questions. Track the distinction between user-confirmed preferences and your own inferred creative assumptions.

## 1. Three BLACK AND WHITE structural plans
Keep the same verified product facts and tasks for every candidate. Do not choose colors, fonts, surface textures, hero photos or emojis yet. Name the composition's zones and describe the actual reading path. These are wireframes, not pretty marketing copy.

## 2. Seven signature fields
Each route should define `hero_geometry`, `product_layout`, `section_flow`, `spatial_family`, `font_display`, `font_body`, `palette_logic`. A hypothetical route's example:

```json
{"hero_geometry":"catalog-first","product_layout":"indexed-grid","section_flow":"catalog-filter-first","spatial_family":"commerce","font_display":"outfit","font_body":"noto sans","palette_logic":"photo-led"}
```

Use honest stable categories. Never game a signature checker with invented synonyms. Hero geometry, product layout and section flow make up the structural spine. Each candidate pair must have at least TWO of these three different AND at least FOUR differences across the seven fields. Font family names are candidates, not verified hosted assets.

## 3. Portfolio similarity
Read `PORTFOLIO_MEMORY.json` to learn four code-reviewed past layouts; this is a limited starting corpus, not a real-time repository crawler. Compare the selected route against these **approximate** signatures with weights 25/20/15/15/10/10/5, total 100. At >=75, or if hero/product/section flow all match, reject the selected route as an unintended clone; at 60-74, warn. Explicit user-directed brand continuity may need manual review, not a fabricated bypass.

## 4. Honest follow-through
Regenerate a structurally weak route before spending time polishing typography and color. A textual structural score does not establish rendered uniqueness. After real code exists, compare mobile and desktop screenshots, typography glyphs, color semantics, focus and layout. If not actually tested say NOT_RUN. In WordPress, keep client content editable with native registered blocks and tokens.

Each wireframe MUST include an ASCII thumbnail with positioned blocks, not just a prose claim. It cannot replace actual browser screenshots.
