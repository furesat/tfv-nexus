# Visual-First Architecture 2.3.1

Read [ART_DIRECTION_CONSTITUTION](ART_DIRECTION_CONSTITUTION.md) FIRST. The original 2.2.4 Design Director system remains fully required: routed research, full purpose brief, 14 specialist perspectives, 3 substantively different directions, behavior_contract, wireframe_text, semantic clone checks, evidence decisions, anti-generic and house-style critique, and honest claims.

## Non-negotiable sequence

THINK -> FULL PLAN -> AESTHETIC DECISION REGISTER -> REAL ARTBOARD IMAGE -> REAL WEB CODE -> REAL BROWSER SCREENSHOT -> COMPARE -> REPAIR -> SECOND SCREENSHOT -> RECOMPARE -> REVIEW -> STANDARD QA.

1. Validate the existing design-plan.json. Run: python3 scripts/visual_first.py init --plan PROJECT/design-plan.json --project PROJECT.
2. Fill the newly generated PROJECT/visual-first/art-direction.json in depth. For each of ten design areas, record the aesthetic choice, emotional hypothesis, specific beauty rationale, brand fit, rejected convention, self-critique, implementation and evidence or honest artistic judgement. Record real use, adaptation or rejection of the ten relevant research sources. This is a declared procedure, not proof the files were read.
3. Run: python3 scripts/visual_first.py prepare --project PROJECT. If BLOCKED, fix every outstanding decision. Check: python3 scripts/visual_first.py gate --project PROJECT --phase render.
4. Read PROJECT/visual-first/generate-desktop.txt and use a REAL image generator to render a 1440x900 website UI artboard. No text-only mockup substitute, placeholder or simulated image. Save the artifact.
5. Run: python3 scripts/visual_first.py attach --project PROJECT --reference PROJECT/visual-reference.png --source image_gen. Run: python3 scripts/visual_first.py gate --project PROJECT --phase build. Missing image, unprepared ledger or plan changes block.
6. Implement real responsive and accessible semantic HTML/CSS/JS/React from the selected plan AND image. Never serve the artboard as a raster wallpaper with invisible hotspots. Only the design, not the fabricated content, is taken from the image. Icons: NO emoji or icon packs. Where useful, create original project-specific SVGs.
7. Capture the live local site in the same 1440x900 viewport using a browser tool. Run: python3 scripts/visual_first.py compare --project PROJECT --actual PROJECT/website-01.png --site-root PROJECT/SITE_SOURCE --capture-details 'Chromium at 1440x900 on http://localhost...'. A claim of capture is still DECLARED, not cryptographically verifiable.
8. Inspect overlay-desktop-round-01.png and diff-desktop-round-01.png; critique font, scene, material, colour, whitespace, real text, light, emotional quality and task. Fix actual code, not the initial reference.
9. Capture PROJECT/website-02.png and compare again with details. Same screenshot bytes and unchanged website source cannot count as a repair iteration. Repeat further rounds as needed.
10. Run: python3 scripts/visual_first.py review --project PROJECT --decision approve --notes 'Specific critique and remaining limitations' --changes 'Specific code corrections made'. Then gate --phase release --site-root PROJECT/SITE_SOURCE, plus existing validators, browser, mobile, accessibility and ethical review. The CLI only verifies authored review, not independent human approval. --require-human intentionally blocks where independent human verification cannot be established by an offline CLI.

Reference image is an aesthetic target, plan is the source of truthful claims and user behavior. Pixel distance is a DIAGNOSTIC, NOT proof of beauty or actual emotional outcomes. Mark missing image/browser/source/license checks NOT_RUN. Never claim a fake browser screenshot or image generation. No invented price, user review, award, history, availability or delivery claims.

Economical default: one high-quality desktop UI artboard after conceptually testing three directions. Mobile artboard generation is optional, real mobile QA is not.

Scope: This extends Design Director Studio only, NOT TFV Nexus WordPress runtime.
