# Creative Brief, Wireframes and Anti-Clone Protocol (v1.2)

## Step 0: Interview only when it helps
Gather at most three high-yield answers if missing and the user is open to questions:
1. **What feeling must the brand create?** Allow user to choose 2-3 adjectives or explain.
2. **One reference you love, or what design language do you like?** A URL or short verbal example is enough.
3. **What must this site NOT look like?** Existing competitors, portfolio siblings or common AI design clichés.

Do not stop routine requested work to force a form or three questions. Ask conversationally only when those answers materially change the design. If the user says "just build it", use sensible diverse hypotheses and set creative_brief.source = INFERRED with an honest uncertainty list. Never hallucinate answers or fake an approved moodboard.

## Step 1: Content and IA before styling
Identify user journey and *verified* content, conversion, locale, media availability, device use and required editor controls. Pick navigation model first. Same business does not dictate same composition.

## Step 2: Three GRAYSCALE wireframes before fonts/colors
Draw three structurally different low-detail thumbnails or spatial plans, each with named zones in actual reading order. Verify that a blurred screenshot or black-and-white 320px wireframe would not match the others. Candidate structures may be catalog-first, magazine cover, index/list, museum archive, Swiss system, typographic poster, immersive narrative or dashboard. Retain semantic DOM order. Users can select a direction or skip choosing when the brief authorizes best-effort execution.

## Step 3: Meaningful structured signatures
Every candidate must declare:
- hero_geometry: split, typographic, full-bleed, catalog-first, editorial-cover, asymmetric-collage, index-first, dashboard, immersive, illustrated-scene or none
- product_layout: cards, editorial-list, comparison-table, masonry, immersive-story, indexed-grid, catalog-table, single-product or none
- section_flow: hero-catalog-story, catalog-filter-first, editorial-chapters, visual-journey, archive-index, tool-first, poster-campaign, dashboard-workflow, gallery-first or interactive-story
- spatial_family: editorial, poster, swiss, museum, commerce, cinematic, organic, brutalist, technical, experimental or architectural
- font_display, font_body: normalized **actual candidates**, not categories, with ownership/licenses/availability separately checked
- palette_logic: semantic strategy, not arbitrarily renamed colors

Compare actual STRUCTURAL fields for all three routes. Unique prose descriptions do not count. The candidate pair must differ in at least TWO of hero_geometry, product_layout and section_flow AND across at least FOUR of seven signature fields. If they don't, regenerate the weaker layout before styling.

## Step 4: Compare real portfolio evidence, not invented projects
Load `references/PORTFOLIO_MEMORY.json`. It includes four factual, code-reviewed FuresArt examples, with approximate signature labels and source paths. Use this as a **starter anti-clone memory**, not as a live tracker or a screenshot similarity model. A new studio/client may maintain its own verified signatures; never assume these four represent all the user's websites. Do not collect or store user private content without authorization.

Weighted structural similarity: hero 25 + product 20 + section flow 15 + spatial family 15 + display font 10 + body font 10 + palette 5 = 100. Similarity is approximate and reflects **structured declarations**, not visual/pixel similarity. **BLOCK** a selected route at 75/100 or more when compared with a memory entry; warn for 60-74. Also block structural identity even if changed color/font (matching hero + product + section flow). Three different background colors cannot override the same structure. If user explicitly asks for an existing brand system, treat that as a deliberate exception requiring an independently recorded user instruction and manual human review rather than silently bypassing.

The baseline memory is read-only: update it through an intentional review after a design is actually completed, not by auto-appending speculative concepts. Version it and record provenance/date.

## Step 5: Typeface choice after geometry
Explore unfamiliar type *families* using real type construction, not recycled DM Sans/Fraunces defaults. Existing repeated fonts are not forbidden globally, but repeating an established portfolio signature without brand rationale is a redesign prompt. Check language glyphs, widths, accessibility, font license and actual availability.

## Step 6: Critique, then make
Only after three grayscale wireframes pass structured diversity and the selected direction clears memory checks should the agent decide type, color, media grammar and build the site. Real screenshots, keyboard and a11y verification stay NOT_RUN until executed. This system does not certify originality or visual quality automatically.

## Mandatory tangible sketch
Every wireframe handoff contains an ASCII `ascii_thumbnail` with at least 60 characters showing major spatial blocks and reading order, independent of colors and fonts. This is a useful grayscale proxy, NOT a substitute for real mobile/desktop screenshots after implementation.
