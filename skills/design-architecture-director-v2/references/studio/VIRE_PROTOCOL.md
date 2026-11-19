# VIRE 2.3.2 | Visual Intuition & Reflection Engine

Create freely. Observe independently. Change deliberately. Preserve what works.

This is an additive default-ON stage, never a rewrite. All original Studio behavior_contract, scene_refs, three-direction selection, semantic-clone validators, evidence research, 14 specialist perspectives, originality, accessibility and ethical QA remain. Previous version 2.3.1 still runs with --vire off.

## Exact order

RESEARCH & SELECT PLAN → FIRST INTUITION → REAL GENERATED ARTBOARD → BLIND VISUAL REVIEW → REVEAL FIRST IDEA → KEEP / REFINE / REIMAGINE → EXISTING TEN-LAYER ART DIRECTION → REAL CODE → REAL BROWSER SCREENSHOT → VISUAL COMPARISON → CODE REPAIR → SECOND SCREENSHOT → ORIGINAL QA → LEARNING.

1. Run scripts/visual_first.py init --plan PROJECT/design-plan.json --project PROJECT --vire on. Fill only the five intuitive visual fields in visual-first/vire/first-intuition.json. Do not justify every visual decision before seeing it. The plan already contains truthful facts and behavior constraints.
2. Run visual_first.py prepare --project PROJECT, then gate --phase render. Generate a real 1440x900 artboard from generate-desktop.txt with an actual image tool. The image must show meaningful page relationships, not merely the hero. No fake photos, placeholder UI or manufactured proof. Save the actual image.
3. Run visual_first.py attach --project PROJECT --reference ARTBOARD.png --source image_gen. This creates vire/blind-review-prompt.md and blind-review.json. A fresh reviewer ideally receives ONLY the image and blind-review-prompt.md, not first-intuition, plan or earlier justifications.
4. Observe the image on visible evidence: identity, atmosphere, genuine novelty, AI clichés, typography/colour/space cohesion, gaze, function vs style, strongest signature and damage from changing it. Record emotional interpretations as hypotheses. Complete vire/blind-review.json and run scripts/vire.py observe --project PROJECT. Blind prompt does not include initial intent. A single-model context is NOT guaranteed independent; label it honestly.
5. Only NOW reveal the original idea, complete vire/decision.json and run vire.py decide --project PROJECT. One of three verdicts:
   KEEP: preserve a strong design, no obligatory alternate.
   REFINE: targeted edits with signature protected.
   REIMAGINE: fundamental visible failure plus concrete proof why limited edits cannot help.
   For REIMAGINE run vire.py reimagine --project PROJECT, which archives first attempt, clears reference and starts a new idea. Bounded to two reimaginings to prevent novelty addiction.
6. For KEEP/REFINE, complete the existing art-direction.json reasoning register AFTER the observation. Run visual_first.py finalize-art --project PROJECT, then gate --phase build. The site must be semantically coded and responsive; do not use the whole artboard as a bitmap website. Preserve sharp source images on desktop.
7. Capture the real website at 1440x900. Run visual_first.py compare --project PROJECT --actual website-01.png --site-root PROJECT/site --capture-details 'browser URL viewport'. Inspect visible strengths and deviations as well as pixels. Repair actual source, capture a second image, rerun compare, and check mobile. Original no-emoji / no-stock-icon policies remain.
8. Run visual_first.py review --project PROJECT --decision approve --notes 'concrete visual review' --changes 'concrete source fixes', then gate --phase release --site-root PROJECT/site and all original validators. This writes a local vire/learning.json: initial idea, references, choices, findings, screenshot rounds, and final state. It is evidence, NOT a template to be reused.

## Visitor-facing copy is not a design audit (2.3.3)

VIRE's questions, evidence cards, decisions, visible emotional hypotheses, originality claims and provenance do not belong automatically in the public website. There are two separate products: (a) the immersive design and its purposeful visitor content, and (b) its internal traceable research/QA report. Never convert (b) into visible pseudo-editorial labels to prove diligence. Creative freedom includes the right to omit headings, eyebrow labels, slash-separated triptychs, section numbers and captions. Only use them when the brand's authentic voice, real user task or deliberately authored narrative benefits. The now-removed “REPETITION / TENSION / RELEASE”, “AN ORIGINAL VISUAL METAPHOR. NO AUDIO ANALYSIS.” and “ILLUSTRATION / NOT LIVE AUDIO” were examples of process commentary leaking into artwork. Their exact wording is not a universal bad-word list: semantic creative uses are allowed, but technical self-description should stay in provenance/credits, or an appropriate concise disclosure if real user protection requires it. A truthful accessibility label may still describe an illustration without turning that information into a decorative footer. Do not reimagine a strong composition solely to fix redundant microcopy: apply REFINE to copy alone, protect visual signature, compare only if actual screenshot tools are available.

## Testing and limits

A/B: Same brief, content, technical tools, dimensions and criteria. Arm A has --vire off, B uses --vire on. Save actual image reference and browser screenshots for BOTH before comparing composition identity, semantic behavioral originality, consistency, responsive, functionality, fidelity and cost. Qualitative aesthetic comments must describe visibly observed features, not fictitious numeric emotion scores.

Image generation, independent reviewer calls, browser capture, aesthetic user research and live A/B comparisons cannot be simulated by a passing Python unit test. Without actual outputs these are NOT_RUN. The offline script validates files and decisions; it does not see images or prove another reviewer was independent.

No extra apps, new servers, forced approval prompts, endless revision loops, generic design presets or TFV Nexus WordPress changes.