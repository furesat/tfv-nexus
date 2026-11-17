---
name: design-architecture-director-v2
description: 'VERSION: 2.1.0 | Design Architecture Director Studio. Use for every website, brand-led interface, reference-photo design, redesign, repair or visual audit: route appropriate specialists, connect emotion to truthful proof and useful actions, produce distinct composition, maintain design memory, implement and iterate with actual browser evidence. Includes 104 font candidates, 9,216 palette candidates, research archive and WordPress/TFV Nexus handoff guidance. Never treats instructions or static checks as proof of real design success.'
---
# Design Architecture Director Studio · 2.1.0

## Every-project execution rule
Use the same outcome-and-evidence workflow for **all future designs**, regardless of business, visual style or platform. Do not limit it to a previous winery or copy a reference site's composition. Keep the user's task and desired experience first; the manifest supports the work, it does not replace the site.

Start with [EXECUTION_CONTRACT](references/studio/EXECUTION_CONTRACT.md), [EVIDENCE_PROTOCOL](references/studio/EVIDENCE_PROTOCOL.md) and [QUALITY_REPAIR_LOOP](references/studio/QUALITY_REPAIR_LOOP.md). These three short files are the initial reading budget. Run `python3 scripts/run_studio.py route --task 'actual user brief' --kind new-site --target static`; choose the actual kind/target. Read only the relevant on-demand references as their decisions arise. If Python is unavailable, follow the same contract manually and mark unrun checks NOT_RUN.

For a full site/redesign or broad audit, activate Master, Evidence, Emotion, Architecture, Narrative, Image Art Direction, Typography, Color, Experience/Conversion, Interaction and Quality. These are ordered expert lenses of one accountable assistant, not fictitious independent models. For small repairs, preserve the established identity and activate the relevant roles. Explicit requested expertise is always additive, including in audits.

## EMOTION-FIRST DESIGN GATE | Outcome before styling
Establish the visitor's starting state, desired feeling, tangible brand proof, practical decision and truthful action. Separate user-given facts, observations, inference, fictional concepts and unknowns. Before a new site's layout, font or color, compare **three genuinely different full-page reading paths** and grayscale storyboards. Include a single-family construction and a non-text-led hero; retain two concrete rejected-route reasons. Do not re-create the same poster in three palettes.

Plan five or more purposeful scenes for full sites: visitor question → feeling → specific proof → leading medium → useful action. Vary scale, density and media to answer different questions. Let real place, product, materials, human rituals and service details carry the identity. Do not substitute repetitive slogans, decorative numbered chapters or arbitrary cards for evidence and experience.

## Build and verify, do not self-certify
Create a per-project `design-manifest.json` using `scripts/studio.py init`; fill the actual project, languages, platform and run data. Each active role hands off a recommendation, reason, tradeoff, actual artifact IDs and implementation anchors. Map decisions to actual source/block paths and rendered states. Never mark a role DONE merely because its name appeared in a plan.

After implementation seal all relevant source files with `studio.py seal-source`. Run source/icon/composition checks; test the actual interface using the host-approved browser. Record real screenshots, actual CSS viewport/locale, loaded images, keyboard and critical-action outcomes. `scripts/browser_probe.js` provides a read-only DOM capture function; it is not an autonomous browser runner. Follow [BROWSER_PROTOCOL](references/studio/BROWSER_PROTOCOL.md).

Review the actual full-page screens for emotional embodiment, image quality, composition, clarity and task success. Label one-model review `self-critique`; claim independent or human review only if it occurred. Test users separately before claiming measured emotion or sales impact.

Classify findings, fix verified problems, reseal changed source and rerun relevant checks. Preserve strengths. Resolve P0/P1, fix or explicitly accept P2 with a reason; propose major design alternatives before changes outside the authorized scope. Do not loop forever when a capability is missing: deliver a concrete prototype with precise NOT_RUN items.

Run `python3 scripts/validate_studio_manifest.py --input PROJECT/design-manifest.json --workspace PROJECT` before delivery. For a release add `--require-ready`. Inspect `release_status`: a valid record with pending tests remains REVIEW_ONLY. Missing/stale files, unresolved IDs, wrong targets or inconsistent PASS claims block approval. Hashes check integrity, not authentic execution, beauty, legal rights, emotion or conversion uplift. READY_FOR_OWNER_APPROVAL never grants publication permission.

## Activate deeper knowledge only when needed
| Decision | Read / use |
|---|---|
| Emotional promise and scenes | [Emotion first](references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md), [Scene architecture](references/SCENE_ARCHITECTURE.md) |
| Photos, illustration and crop | [Image Art Director](references/studio/IMAGE_ART_DIRECTOR.md), [Photo-to-site](references/PHOTO_TO_SITE_ROUTE.md) |
| Typography | [Diversity](references/TYPOGRAPHY_DIVERSITY_PROTOCOL.md), [Composition](references/TYPOGRAPHY_IS_COMPOSITION.md), [Font library](references/FONT_LIBRARY_ARCHITECTURE.md), `scripts/font_catalog.py` and 104-family seed |
| Color | [Palette intelligence](references/color-intelligence/PALETTE_INTELLIGENCE.md), `scripts/palette_engine.py`; 9,216 generated candidates, not certified emotions |
| Originality and portfolio | [Design Memory](references/studio/DESIGN_MEMORY.md), [Visual DNA](references/VISUAL_DNA_PROTOCOL.md), `scripts/design_memory.py` |
| Research | [Source router](references/design-radar/SOURCE_ROUTER.md), `scripts/find_research.py`; consult selected notes instead of dumping 77 notes/catalogs into context |
| Hospitality | [Hospitality evidence](references/HOSPITALITY_EXPERIENCE_EVIDENCE.md); actual rooms, rates and availability must not be invented |
| Experimental/Cloud | [Art direction](references/cloud/FRONTEND_ART_DIRECTION.md), [Bold selection](references/cloud/BOLD_SELECTION_GATE.md), [Visual philosophy](references/cloud/VISUAL_PHILOSOPHY.md) only when selected |
| WordPress / TFV Nexus | [Adapter](references/studio/WORDPRESS_ADAPTER.md), actual target schemas, `scripts/wordpress_check.py`; native blocks, customer edit/save/reopen and audit required |
| Original SVG UI | [Micro-icons](references/ORIGINAL_MICRO_ICONS.md), `scripts/validate_ui_icons.py`; no emoji/dingbat/Unicode icon shortcuts |

Maintain source/rights truth, readable contrast, locale glyphs, accessible navigation, meaningful motion and honest demo/real outcomes. Twelve font candidates are exploration, not twelve production downloads. Palette/source counts prove inventory only. [Historical V1](references/legacy/DIRECTOR_V1_6_6.md) and V2.0 samples are reference, not alternative execution gates.

**Deliver the actual requested result**, a compact decision summary, tested/pending items and the current project manifest when feasible. Preserve user authorization: safe requested fixes need no invented reconfirmation; deployment, merge and production changes follow the actual scope granted by the user.
