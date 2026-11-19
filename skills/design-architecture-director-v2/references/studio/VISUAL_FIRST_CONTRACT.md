# Visual-First Architecture 2.3.0

The existing creative design process stays intact. After the three directions, critique, selection and actual \`design_plan.py validate\`, insert a **mandatory visual reference step before building a substantial site**.

**Order:** BRIEF → RESEARCH → THREE DISTINCT DIRECTIONS → BEHAVIOR-CONTRACT VALIDATION → SELECTION → VISUAL MOCKUP → REAL IMAGE GATE → CODE → REAL BROWSER SCREENSHOT → DIFF/OVERLAY → HUMAN CRITIQUE → REPAIR → EXISTING STUDIO QA.

1. Run \`python3 scripts/visual_first.py init --plan PROJECT/design-plan.json --project PROJECT\`. Read \`PROJECT/visual-first/generate-desktop.txt\`.
2. Use an **available image-generation tool** to create one photorealistic and well-composed 1440x900 website artboard for the chosen direction. The generated reference must actually be saved, not merely described. Don't generate three expensive artboards by default. For mobile, design responsively from semantic intent, and generate an optional mobile artboard if useful.
3. \`python3 scripts/visual_first.py attach --project PROJECT --reference PATH_TO_IMAGE --source image_gen\`. Source should be truthful. A local file and SHA are required. \`python3 scripts/visual_first.py gate --project PROJECT --phase build\` must return PASS.
4. Implement the design using semantic HTML, real CSS layout, real assets and working flows. The **plan** is authoritative for content/behaviors/claims; the **image** is the guide to composition, hierarchy, type scale, photography crop and visual rhythm. Never use the entire artboard as a full-page raster with invisible hotspots.
5. Capture a real browser screenshot in the same viewport. \`python3 scripts/visual_first.py compare --project PROJECT --actual SCREENSHOT.png\` requires Pillow and produces \`diff-desktop.png\`, \`overlay-desktop.png\` and \`comparison-desktop.json\`. A numerical difference is not proof of UX, authenticity or accessibility.
6. Inspect all major discrepancies and fix code. Run \`review --decision approve|revise --notes 'concrete findings...'\` for a truthful review assertion, then \`gate --phase release --require-human\` along with normal accessibility, semantics and deployment safety checks.

**Availability rule:** An installed Skill cannot itself guarantee a model has image generation, a graphical browser, or access to screenshot files. If a tool is unavailable, record the blocked step as NOT_RUN. Do not claim images, browser evidence or QA were produced when none exist. A plan edit invalidates the reference. No prices, reviews, availability, awards, history or delivery promises may be invented for a prettier mockup.

**Scope boundary:** This extends Design Architecture Director Studio only. TFV Nexus hosting, WordPress studio and other site-builder systems are not modified.
