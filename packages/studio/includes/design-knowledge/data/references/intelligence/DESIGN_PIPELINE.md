# Design Intelligence pipeline 2.2

Discover → Research → Understand Audience → Define Objectives → Select Evidence → Develop Directions → Critique → Design → Validate → Improve → Deliver.

One accountable Creative Director runs this pipeline, using specialist perspectives ([SPECIALIST_ORCHESTRATION](SPECIALIST_ORCHESTRATION.md)). The working record is `design-plan.json` (schema `design-plan/2.2`), created with `python3 scripts/design_plan.py init`. The 2.1 `design-manifest.json` still records implementation evidence and release state. The plan records *why*. The manifest records *what was built and observed*.

| Stage | Do | Output in design-plan.json | Exit check |
|---|---|---|---|
| 1 Discover | Read the brief, existing site/brand, assets, constraints, platform, languages. Label every fact USER_GIVEN, OBSERVED, RESEARCHED, INFERRED or UNKNOWN. | `task`, `purpose.context_tags` | Tags confirmed against the brief, not only inferred by keyword |
| 2 Research | Query the evidence library for the context (`scripts/evidence.py rules --tags ...`) plus legacy notes (`scripts/find_research.py`). Read at most six notes per open question. | `evidence.rule_ledger` | Each context rule decided: APPLIED / ADAPTED / NOT_APPLICABLE / OVERRIDDEN with a note |
| 3 Understand Audience | Segments, needs, barriers, cultural context, basis. If all inferred, write research questions. | `purpose.who`, `purpose.research_questions` | No segment without needs and barriers |
| 4 Define Objectives | WHY with measurable metrics; FEELING as hypothesis with reason and anti-feeling; PROOF assets with status; ACTION with offline alternative where needed; EXPRESSION traits with evidence and an architecture idea. | `purpose.*` | [PURPOSE_BRIEF](PURPOSE_BRIEF.md) complete before any visual choice |
| 5 Select Evidence | Cite register IDs (EV-...) or legacy IDs (AGDI-SRC, NARR, RD, EMO, PS) in specialist positions and decisions. Weigh strength and `do_not_apply_when`. | `specialists.active[].evidence_refs` | No evidence used where its own limits exclude it |
| 6 Develop Directions | At least three genuinely different routes for substantial work: reading path, hero medium and geometry, eight axes, nav labels, copy samples, strengths, risks. | `directions[]` | Differ on 5 of 8 axes; anti-generic gate; no pairwise clone |
| 7 Critique | Compare every direction on composition, visual rhythm, information order, imagery, typography, colour, interaction and emotional narrative. Specialists challenge each other. | `critique`, `specialists.challenges` | At least three challenges from three specialists, including the Quality Director |
| 8 Design | Choose; borrow consciously; trace every major decision to objective, need, trait, evidence or a written artistic judgement. Build with the 2.1 execution contract. | `selection`, `decisions[]` | All required decision areas traced |
| 9 Validate | Run automated checks; observe in a real browser; test with users where possible. Label each judgement with its real basis. | `evaluation[]`, `artifacts[]`, `experiments[]` | No numeric scores; NOT_RUN where not run |
| 10 Improve | Repair loop: weakness → proposal → apply → verify → keep or revert. | `repairs[]` | Every WEAK criterion has a repair; VERIFIED needs non-heuristic proof |
| 11 Deliver | Deliver the actual artifact, plan, manifest and an honest state: what is checked, observed, tested, measured and still NOT_RUN. | plan `stage`, manifest `release_status` | `design_plan.py validate` and `validate_studio_manifest.py` results reported as they are |

## Scale to the task
- **Substantial** (new site, redesign, broad audit): all stages and all fourteen specialists, three or more directions.
- **Narrow** (repair, typography, colour, interaction): stages 1, 2, 5, 8-11 with the specialists the router activates. Preserve the existing identity; do not invent three directions for a button fix (set `task.substantial: false`).
- **Experimental/cultural**: expression may lead (Visual Artist leads critique), but WCAG 2.2 AA, a plain escape route and honest claims are not negotiable (R-29, R-30).

## PLAN stage versus build handoff
At PLAN stage the validator requires purpose, rule ledger, specialists and challenges, directions, critique, selection, traced decisions, claims, evaluation and repairs. The 2.1 build handoffs (five or more scenes, grayscale storyboards, twelve font candidates across four constructions, three colour architectures, `considered_27`) can be drafted in the optional plan keys `scenes`, `typography` and `color`. They become required in `design-manifest.json` when the build is handed off. Track fact provenance in `task.fact_labels` and open items in `not_run`.

## Modes and expressive tags
`mode: experimental` (route `--mode experimental`) adds the opt-in Cloud art-direction references and lets the Visual Artist lead the critique. It usually pairs with the `experimental-cultural` or `expressive-priority` tag. Those tags make the first-viewport and focal-point defaults (R-02, R-08, R-10) contraindicated, so each needs its own ADAPTED entry with a reason. Hard rules still apply. Use `expressive-priority` only when the brief ranks artistic expression above the business objective. An artistic product that must sell (for example ceramics retail) stays in standard mode.

## What the pipeline does not do
It does not prove beauty, emotion or conversion. A valid plan means the reasoning is complete, traceable and honestly labelled. Rendered quality needs real screens. Emotional response needs visitors. Uplift needs a controlled experiment (R-18).

## Visual-First 2.3.2 addendum

After selected plan and behavior/anti-generic validation, apply the full decision-and-evidence process in [Art Direction Constitution](../studio/ART_DIRECTION_CONSTITUTION.md), then render a real image reference, implement from that reference, screenshot the browser, compare, repair and recapture. Ten aesthetic layers require emotionally specific rationales and rejected conventional choices. Never substitute popular/safe design recipes for visual artistry; remain truthful and accessible. Emoji and stock UI icon packs are forbidden; draw unique SVGs or use no icon. This does not replace any of the 14 specialist checks, evidence rules or existing QA.

## 2.3.2 VIRE
After the already validated three-direction design plan, see [VIRE_PROTOCOL](../studio/VIRE_PROTOCOL.md). Capture free intuition, generate a real artboard, conduct blind visual review before revealing intention, and choose KEEP/REFINE/REIMAGINE before full art-direction ledger and code. All behavioral checks still apply. Do not force novelty.

## 2.3.3 Artist's copy freedom

The design process is not visitor copy. Keep rationale, sources, caveats, NOT_RUN status and abstract emotional mechanism labels in the design plan / QA report, not as automatic decorative captions on the page. A poetic triptych, section number or explanatory label is allowed when genuinely authored for the brand and visitor, but never required. At review, ask whether removing each metadata-like label improves the artwork without removing useful information. This must not create a new mandatory aesthetic template.

## 2.3.4 Open possibility field before curated directions

The legacy three-or-more direction schema remains a formal comparison minimum, not the boundaries of what the creative director can imagine. Brief/research first; then permit unrestricted mental associations, emotional inversions, material and scale changes, unusual visitor roles and unexpected media. Record an open, optional creative trail only if it influences the choice; do not fabricate counts or require a concept quota. After intuitive exploration, present enough distinct, fully grounded routes for the established validator. Choose a strong idea even if it was the first. See [OPEN_POSSIBILITY](../studio/OPEN_POSSIBILITY.md). No user-visible mini-labels about the idea search.
