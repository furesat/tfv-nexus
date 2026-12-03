# Scene Architecture & Soul-to-Experience | Core v1

## The design failure this solves
KAMM 2800 corrected the repetitive colored italic serif interruption but inherited another AI cliché: all-caps Archivo Black, DM Mono section numbers and monumental poster headings in most sections. A genuine alpine host experience became an expedition campaign. Its first mobile hero showed almost solid dark color, even though the HTML contains a mountain image hidden under dark overlays. A `photo-present` code check would have passed, but the guest sees very little mountain. This is a **source-informed artistic critique**, not a claim of measured customer behavior.

### Design principle
A website is NOT a stack of remarkable posters. It is an ordered sequence of user experiences. Choose what the visitor should FEEL, LEARN and DO in each scene, and then choose the strongest medium for that specific job: photography, a human face, actual room specifics, prose, diagrams, pricing, interactive tool, food close-up, map or silence. The media grammar may change between sections while the overall identity remains coherent.

A site's brand soul is the relationship between PROMISE and PROOF. At each scene ask: (1) What question does the visitor have? (2) What is the evidence or useful answer? (3) What emotion is intended? (4) What truthful next action is available? (5) Which medium conveys these with least friction? **Do not put a two-line marketing slogan in every section.**

## Content-first scene planning
Before choosing typography and palette, create a compact `scene_arc` of 5–9 meaningful sections for a complete site. The sequence is flexible and may include shorter sites where the brief requires it. For each scene define:
- `visitor_question`: actual task/uncertainty, not a poetic page title.
- `scene_role`: orient, immerse, humanize, demonstrate, compare, evidence, explore, decide, convert or recover.
- `dominant_medium`: photography, people, craft-detail, typography, editorial-prose, illustration, map, interface, diagram or video.
- `headline_mode`: none, quiet, descriptive, expressive-single, poster-display, typographic-data (not identical across all scenes).
- `evidence`: factual property/service information, specific image, actual features, or explicitly placeholder/demo. Mark `VERIFIED`, `DECLARED`, `DEMO` or `UNKNOWN`.
- `emotional_intent` and `user_action`: distinct, honest and relevant.
- `tempo`: immersive, intimate, quiet, dense, practical, playful or cinematic.
- `brand_material`: a place/people/object/process-specific tangible anchor, not adjectives like premium or authentic.

## Diversity without chaos
For 5+ scene full pages: use >=3 distinct dominant mediums and >=3 distinct headline modes; no more than 50% of scenes may use **poster-display**, and no more than 2 adjacent scenes may use the same dominant medium. A meaningful system can repeat modules where appropriate, especially room grids and utility forms. **Cohesion is not literal repetition**; reuse type tokens, image treatment, spacing and interaction language, not the exact poster formula.

A useful hotel has a clear property feel, real or explicitly illustrative rooms, amenities, dining/experiences, and a reachable booking/date/pricing entry. A home page may still be cinematic and unconventional, but it must not bury the guest's task. A creative concept for a fictional site must disclose that facts, rooms and prices are illustrative and never suggest a real booking was made.

## Frame-by-frame creative direction
Sketch 3 grayscale full-page storyboards, NOT 3 hero screenshots. Each storyboard should differ in at least 3 of: first frame medium, middle proof scene, interaction/booking position, tempo curve, image role and emotional arc. Compare their silhouette at mobile width (320/375). If blurred grayscale pages look identical, revise. Example paths:
1. **Hospitality and warmth:** outside cold landscape → host/door/wood warmth → actual room scenes → shared meal → quiet view → dates/booking.
2. **Guest task first:** dates/party → room inventory → details and price → stay atmosphere → honest booking preview.
3. **Destination atlas:** annotated real place → seasons and safety → sensory stay photo → room choice → kitchen ritual → dates.
These are thinking exercises; NEVER hardcode these as generic layouts for every hotel, and do not force an equal number of sections on all sectors.

## First screen QA
A hero must show the intended STORY, not merely a successful CSS image request. When imagery carries emotional promise, review its visible proportion after overlays, crop and mobile toolbar/safe area; confirm that the user can see the place or person. Diagnose opaque overlays from rendered screenshots, NOT an imagined CSS ratio. When typography is the genuine brand asset it can dominate, but a generic mountain resort doesn't become distinctive simply by making its heading taller.

## Commercial and human outcome
After 5 seconds, can a stranger describe: (i) where/what it is, (ii) what is special and credible, (iii) which action to take? This is a **proposed diagnostic** until tested on real people. For accommodation, ensure room and date workflows are reachable and pricing conditions legible; absence of honest details undermines trust. Never claim guaranteed conversion uplift or invent scarcity, reviews, location, weather, hospitality services or prices.

## Practical release checks
Use `python3 scripts/validate_scene_arc.py --plan examples/hotel-scene-arc.json` as a *structural* gate. Then capture **real** mobile/desktop screenshots, run reading order and 320px reflow checks, test actual form and accessibility, and compare scene rhythm to a 5-second first-impression test when participants are available. Source parsing can flag possible overuse of poster headings or pseudo-archive indices; it cannot prove image visibility or emotional effect.

## Evidence notes
- NN/g: imagery and coherent visual identity, https://www.nngroup.com/articles/imagery-in-visual-design/
- NN/g: scale, contrast, balance and Gestalt, https://www.nngroup.com/articles/principles-visual-design/
- Smashing: compositional flow and rhythm, https://www.smashingmagazine.com/2015/04/design-principles-compositional-flow-and-rhythm/
- Smashing: art direction as precise meaning communicated spatially, https://www.smashingmagazine.com/2018/04/art-directing-web-css-grid/
- Baymard: boutique-hotel room info and specialness, https://baymard.com/research-articles/new-research-travel-accommodations
- Baymard: booking search visibility with different boutique-site context, https://baymard.com/research-articles/travel-accommodations-booking-search
- W3C reflow (not self-certified), https://www.w3.org/WAI/WCAG22/Understanding/reflow.html
