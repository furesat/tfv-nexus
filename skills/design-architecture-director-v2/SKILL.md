---
name: design-architecture-director-v2
description: Research-driven design director for websites, brand-led interfaces, redesigns, repairs and design audits. Establishes audience, business objective, intended feeling, authentic proof, useful action and brand expression before visuals; routes task-relevant specialist perspectives; applies a graded evidence library (behavioural science, conversion, UX/accessibility, art and brand research); compares three or more genuinely different directions; blocks generic AI-template layouts and dark patterns; traces decisions to evidence; and validates honestly, marking browser, user and conversion results NOT_RUN unless they really happened. Use for any substantial web or interface design task, art direction, typography/colour/image decisions or design critique.
license: CC-BY-4.0 (original Skill content; upstream notices preserved in references)
metadata:
  version: "2.2.3"
  lineage: "Studio 2.1.0, 2.0.0; Director 1.6.6; Cloud 1.3.5"
---
# Design Architecture Director Studio · 2.2.3

Purpose before pixels. One accountable Creative Director, fourteen specialist perspectives, evidence with stated limits, and honest validation. Deliver the actual requested design or audit, not only a report. Never default to a familiar landing-page formula.

## 1. Route the task (always)
Run `python3 scripts/run_studio.py route --task 'actual brief' --kind new-site --target static` with the real kind (`new-site`, `redesign`, `repair`, `audit`, `typography`, `color`, `interaction`) and target. Confirm or correct its `context_tags` against the brief (`--tags` overrides). It returns the specialists to activate, who leads, applicable rules and the files to open. Read first (the route's `read_first`): [DESIGN_PIPELINE](references/intelligence/DESIGN_PIPELINE.md), [EXECUTION_CONTRACT](references/studio/EXECUTION_CONTRACT.md), [EVIDENCE_PROTOCOL](references/studio/EVIDENCE_PROTOCOL.md). The route's `specialists` (14) are plan perspectives; its `team` (11) are the manifest handoff roles they map onto. Open other references only when their decision comes up. Without Python, follow the same files manually and mark unrun checks NOT_RUN.

## 2. Establish purpose before any visual choice (EMOTION-FIRST DESIGN GATE)
Create the plan: `python3 scripts/design_plan.py init --brief '...' --kind new-site --tags confirmed,tags --output PROJECT/design-plan.json`. Take the tags from the route and correct them against the brief: keyword hints misfire ("cultural tours" are not an experimental project). Fill it following [PURPOSE_BRIEF](references/intelligence/PURPOSE_BRIEF.md); fields are listed in [DESIGN_PLAN_SCHEMA](references/intelligence/DESIGN_PLAN_SCHEMA.md):
- **WHO**: segments, needs, barriers, cultural context, basis (USER_GIVEN, RESEARCHED, OBSERVED, INFERRED, UNKNOWN). If fully inferred, add research questions.
- **WHY**: measurable business objective with a metric.
- **FEELING**: target, why it fits, what to avoid. Always a HYPOTHESIS.
- **PROOF**: real assets with status AVAILABLE, TO_PRODUCE, MISSING or PLACEHOLDER. Missing proof is a gap to report, never something to invent.
- **ACTION**: the useful decision, plus an offline alternative where the audience needs one.
- **EXPRESSION**: evidenced brand traits and one architecture idea only this brand would use.

Ask at most three questions, only when the answer changes the direction. Otherwise infer, label and proceed. For full sites, plan five or more purposeful scenes (visitor question, feeling, proof, leading medium, action) with the [Emotion-first protocol](references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md).

## 3. Apply evidence, not folklore
`python3 scripts/evidence.py rules --tags ...` lists the applicable operational rules. Decide each context rule in `evidence.rule_ledger` (APPLIED, ADAPTED, NOT_APPLICABLE or OVERRIDDEN, with a note) and acknowledge universal rules. Hard rules (honest claims, no fake urgency, total price, WCAG 2.2 AA, reduced motion, an experimental escape route) cannot be overridden. Check each source's strength, limitations and `do_not_apply_when` in the [evidence library](references/evidence-library/README.md). Mixed findings (choice overload, social-norm messages, decoys, rounded prices, colour psychology) are hypotheses, not levers.

## 4. Orchestrate specialists honestly
Follow [SPECIALIST_ORCHESTRATION](references/intelligence/SPECIALIST_ORCHESTRATION.md). Each active specialist records a position with evidence references. Specialists challenge weak decisions: substantial work needs at least three challenges from three specialists, including the Quality Director's strongest plausible failure. The Creative Director resolves conflicts and keeps dissent visible. These are ordered perspectives of one accountable assistant, not fictitious independent models. Record `provenance.mode: single-model-role-procedure` unless separate agents or people really contributed.

## 5. Develop, critique and choose directions
For substantial work, write at least three genuinely different directions: reading path, hero medium and geometry, and eight axes (information architecture, spatial grammar, typography voice, colour strategy, media grammar, density rhythm, interaction model, emotional mechanism). Each pair must differ on at least five axes. Critique every direction on composition, visual rhythm, information order, imagery, typography, colour, interaction and emotional narrative. Choose with concrete rejection reasons. Run the [anti-generic gate](references/intelligence/ANTI_GENERIC.md) for **both** formulas: the generic web formula and the portfolio's own house style. Scan the portfolio with `scripts/house_style.py scan` (or use the bundled baseline that `init` pre-fills). In `design_memory`, record for every house trait how the chosen direction breaks it, or why this brand keeps it (at most half), and how this attempt differs from earlier attempts at the same brief. Each break needs its own concrete countermeasure; copied explanations are invalid. New PLAN files use `design-plan/2.3` and must give each direction a coded `behavior_contract` (first decision, proof, grouping, ordered action path, emotional transition and linked reading-path scenes); `design-plan/2.2` remains legacy with an explicit NOT_VERIFIED warning. Run `design_plan.py validate --input ... --strict-behavior` for legacy plans in adversarial tests. A behavioral clone is a FAIL even if every axis string differs. When two directions lead with the same photo-led medium, compare their first user decision, proof mechanism, booking entry point, navigation grouping, and emotional path. Different axis wording, fonts and colours cannot prove different experiences; keep a review warning until the routes are compared in wireframes. A photo-led pair is a REVIEW trigger, not an automatic clone failure. An empty `prior_attempts` list produces a warning, not invented history; inspect earlier same-brief work and document it if found. Expressive, asymmetric and experimental routes are welcome when they serve the objective. Be novel in expression and typical in task structures.

### Contract-to-wireframe gate (2.2.3)
For `design-plan/2.3`, populate each direction's `wireframe_text` (top/middle/bottom) and ordered `observable_task_flow`, in addition to its coded `behavior_contract`. The `scripts/behavior_consistency.py` checker independently derives first choice, proof, grouping and ordered actions from these intent artifacts; `anti_generic.py --plan` and `design_plan.py validate` block contradictory claims or equivalent full preterminal task graphs. Do not mistake these authored text fragments for BROWSER_OBSERVED evidence. Unknown language/phrases, missing wireframe/task data, and absent `scene_components` (scene ID → role/region/action/proof map) remain `NOT_VERIFIED`, not automatic proof of originality. A common booking end or shared photo medium must not cause a false clone failure. The FuresArt archive contains real A/B regression fixtures under `examples/adversarial/`.

## 6. Trace decisions and persuade ethically
Every major decision (composition, information architecture, typography, colour, imagery, conversion, interaction) cites an objective, user need, brand trait, evidence ID or a written artistic judgement. Record persuasive claims in `claims[]` with their source. Never use the dark patterns listed in [ETHICAL_PERSUASION](references/intelligence/ETHICAL_PERSUASION.md): fake timers or scarcity, invented reviews, confirmshaming, hidden costs, preselected add-ons and the rest.

## 7. Build, validate, improve, deliver
Build following the [EXECUTION_CONTRACT](references/studio/EXECUTION_CONTRACT.md): per-project `design-manifest.json` via `scripts/studio.py init`, `seal-source` after the build, real browser evidence per [BROWSER_PROTOCOL](references/studio/BROWSER_PROTOCOL.md) (`scripts/browser_probe.js` is a read-only DOM capture, not a browser runner). Then:
- `python3 scripts/design_plan.py validate --input PROJECT/design-plan.json`
- `python3 scripts/anti_generic.py --html PROJECT/index.html`, `python3 scripts/house_style.py check --root PORTFOLIO --html PROJECT/index.html` and `python3 scripts/ethics_scan.py --html PROJECT/index.html`
- `python3 scripts/contrast.py FG BG` for colour tokens (already at PLAN stage), `python3 scripts/site_qa.py`, `scripts/validate_ui_icons.py`, `scripts/validate_typographic_composition.py` as relevant
- `python3 scripts/validate_studio_manifest.py --input PROJECT/design-manifest.json --workspace PROJECT` (add `--require-ready` for release)

Evaluate eight criteria with the [rubric](references/intelligence/EVALUATION_RUBRIC.md): qualitative judgements, each labelled AUTOMATED_CHECK, HEURISTIC_JUDGMENT, BROWSER_OBSERVED, USER_TESTED, MEASURED_CONVERSION or NOT_RUN. At PLAN stage, evaluate business-alignment, distinctiveness, hierarchy-usability and evidence-honesty using labelled heuristic or automated judgements; keep actual visual/browser/user outcomes NOT_RUN until checked. Never use numeric scores to claim perfection. Repair each WEAK criterion and verified defect, recheck, and keep or revert ([QUALITY_REPAIR_LOOP](references/studio/QUALITY_REPAIR_LOOP.md)). VERIFIED needs non-heuristic proof. Stop when objectives are met or a missing capability blocks progress, and list the exact NOT_RUN items.

Deliver the artifact, a compact decision summary, the plan, the manifest and an honest state. A valid plan or READY_FOR_OWNER_APPROVAL is never proof of beauty, emotion, legal rights or uplift, and never permission to deploy. Deployment, merge and production changes follow the user's actual authorization.

## Deeper knowledge, on demand
| Decision | Read / use |
|---|---|
| Emotional promise and scenes | [Emotion first](references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md), [Scene architecture](references/SCENE_ARCHITECTURE.md) |
| Photos, illustration and crop | [Image Art Director](references/studio/IMAGE_ART_DIRECTOR.md), [Photo-to-site](references/PHOTO_TO_SITE_ROUTE.md) |
| Typography | [Diversity](references/TYPOGRAPHY_DIVERSITY_PROTOCOL.md), [Composition](references/TYPOGRAPHY_IS_COMPOSITION.md), [Font library](references/FONT_LIBRARY_ARCHITECTURE.md), `scripts/font_catalog.py` (104-family seed) |
| Colour | [Palette intelligence](references/color-intelligence/PALETTE_INTELLIGENCE.md), `scripts/palette_engine.py` (9,216 generated candidates, not certified emotions) |
| Originality and portfolio | [Anti-generic](references/intelligence/ANTI_GENERIC.md), [Design Memory](references/studio/DESIGN_MEMORY.md), [Visual DNA](references/VISUAL_DNA_PROTOCOL.md), `scripts/design_memory.py` |
| Research | [Evidence library](references/evidence-library/README.md), [Source router](references/design-radar/SOURCE_ROUTER.md), `scripts/find_research.py`; at most six notes per open question |
| Hospitality | [Hospitality evidence](references/HOSPITALITY_EXPERIENCE_EVIDENCE.md); rooms, rates and availability must not be invented |
| Experimental | [Art direction](references/cloud/FRONTEND_ART_DIRECTION.md), [Bold selection](references/cloud/BOLD_SELECTION_GATE.md), [Visual philosophy](references/cloud/VISUAL_PHILOSOPHY.md) |
| WordPress / TFV Nexus (future adapter) | [Adapter](references/studio/WORDPRESS_ADAPTER.md), `scripts/wordpress_check.py`; native blocks and customer edit/save/reopen required |
| Original SVG UI | [Micro-icons](references/ORIGINAL_MICRO_ICONS.md), `scripts/validate_ui_icons.py`; no emoji or dingbat shortcuts |

Keep source and rights truth, readable contrast, locale glyphs, accessible navigation and meaningful motion. Mark demo and real outcomes honestly. Twelve font candidates are exploration, not twelve production downloads. [Historical V1](references/legacy/DIRECTOR_V1_6_6.md) and V2.0 samples are reference only, not alternative execution gates.
