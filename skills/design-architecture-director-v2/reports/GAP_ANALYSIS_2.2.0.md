# Gap analysis: Design Architecture Director 2.1.0 → 2.2.0

Audited on 2026-11-19. Sources: `main` at c329282, the Skill folder (228 files), CI workflow `design-studio-skill.yml`, the Studio-side Skill copy in `packages/studio/skills/design-architecture-director/` (not modified), and the only Skill commit in history (#83, 2.1.0). The version was read from the files: `VERSION: 2.1.0` in SKILL.md, VERSION.md, router and manifest template. Baseline: `check_package.py` PASS; 92 unit tests OK; `node --check` OK.

## What genuinely worked in 2.1
- **Evidence-integrity manifest** (`studio_contract.py`): sealed source digests, typed browser artifacts, decoded screenshots, route/locale coverage, stale-evidence invalidation, and REVIEW_ONLY / BLOCKED / READY gates. Executable and tested (`test_v21_contract.py`).
- **Honest boundaries** were already explicit: self-critique labels, NOT_RUN, "integrity is not beauty".
- **Craft knowledge**: typography composition and diversity protocols, the 104-family font seed, a palette engine with 9,216 generated candidates, image art direction, photo-to-site, scene architecture, original SVG micro-icon policy and validator, Design Memory with a 17-project portfolio baseline.
- **Structural anti-clone**: `validate_directions.py` compared declared signatures and visual DNA with `PORTFOLIO_MEMORY.json`.
- **Task-aware routing** for eleven handoff roles (`run_studio.py`).

## Gaps found
| Area | Finding | Type |
|---|---|---|
| Purpose before visuals | Emotion plan covered visitor and promise, but there was no measurable business objective, no cultural context or barriers per segment, no proof-asset status and no brand-expression evidence. The "three directions" rule was not tied to objectives. | Incomplete |
| Scientific breadth | Research was design-practitioner heavy (NN/g, Smashing, Webflow, Apple, Baymard). Behavioural science, decision research, conversion methodology, brand and authenticity research, cultural variation and regulation were largely absent. | Missing |
| Evidence strength | The seven catalogues used seven schemas with access flags only. No strength rating, limitations or "do not apply when". Popular claims (choice overload, social proof, colour emotion) could not be distinguished from replicated findings. | Missing |
| Research → decisions | Notes were "consulted", but no rule mechanism forced a decision about them for a context. | Instruction-only |
| Specialist roster | Eleven roles. Brand Strategist, Behavioral Researcher, UX Researcher, Information Architect, Visual Artist, Accessibility Expert and Design Engineer existed only implicitly. No challenge protocol was enforced. | Incomplete |
| Decision traceability | Implementation anchors existed in the manifest, but decisions were not traced to objectives, needs, traits or evidence. | Missing |
| Generic-template detection | Portfolio clones were checked, but the generic AI landing-page formula, cliché copy and vague navigation were not. | Missing |
| Dark patterns | No claims register, no banned-tactic list, no HTML scan for fake urgency or social proof. | Missing |
| Evaluation honesty | P0-P3 severity existed, but there was no criterion rubric, no evidence-basis labels per judgement, and nothing stopped numeric "scores". | Incomplete |
| Cross-context evaluation | No scenario fixtures or check that different briefs yield different designs. Examples covered a bakery, a desert house and a hotel scene arc only. | Missing |
| Claude packaging | Only a ChatGPT ZIP. The version sat inside the description; frontmatter was not validated against Agent Skills rules. | Missing |
| Duplication | `run_studio_v2_0.py` and `validate_studio_manifest_v2_0.py` (legacy, kept for history); ROUTER.md, LIBRARY_MAP.md and the EXECUTION_CONTRACT overlap; cloud/BASE_SKILL_V1_4 and legacy/DIRECTOR_V1_6_6 repeat older instructions. | Duplication (kept, labelled legacy) |
| Executable verification | Design Memory "latest five projects", browser execution, emotional response and legal rights were instruction-only. They are inherently unverifiable offline. | Inherent limit |

## How 2.2.0 addresses them
| Gap | Implementation | Verified by |
|---|---|---|
| Purpose | `design-plan/2.2` WHO/WHY/FEELING/PROOF/ACTION/EXPRESSION; `design_plan.py` | `test_intelligence.PlanValidator` |
| Breadth and strength | 74-record register with strength, limits, applicability, non-application and verification state | `evidence.py validate`, `EvidenceLibrary` tests |
| Research → decisions | 41 rules with contexts, contraindications and hard flags; mandatory rule ledger | ledger and contraindication tests |
| Specialists | 14 perspectives mapped to the 11 manifest roles; activation, leadership, challenges, provenance honesty | `Routing` tests, challenge and provenance tests |
| Traceability | `decisions[]` with typed basis refs resolved against objectives, needs, traits and evidence | traceability tests |
| Generic and clone | `anti_generic.py` plus portfolio memory integration | formula, cliché and clone tests |
| Dark patterns | `ethics_scan.py` plan and HTML modes | ethics tests (EN/DE/TR) |
| Evaluation honesty | Eight-criterion rubric, basis labels, no numeric scores, repair protocol | evaluation and repair tests |
| Cross-context | Six scenarios, grader, differentiation check, real Claude runs | `evals/grade.py`, CI step |
| Claude packaging | `package_studio.py --target claude`, frontmatter validation | packaging tests, `check_package.py` |

## Deliberately not changed
Manifest schema 2.1, its validator and release gates; legacy V2.0 and V1.6.6 files (history); WordPress adapter (future phase); the Studio-side copy under `packages/studio/` (owned by the plugin's rules).

## Remaining gaps (honest)
- Most evidence records (57/74) cite from the author's knowledge and were not fetched. DOI resolution was blocked by the build environment's network policy (`evidence.py check-urls` = NOT_RUN).
- No ChatGPT/OpenAI model run, no installed-Skill run in either product UI, no human expert review, and no browser-rendered design was produced (out of scope: no websites).
- Context-tag inference is keyword-based. Plans must confirm tags; misclassification is caught only through rule-ledger review.
- The anti-generic gate is text and structure based and cannot see visual sameness.
- Design Memory remains a dated snapshot until refreshed from the live portfolio.
