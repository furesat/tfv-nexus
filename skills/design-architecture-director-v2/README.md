# Design Architecture Director Studio 2.3.4

A research-driven design intelligence Skill for ChatGPT and Claude. It works like a coordinated design studio with one accountable director: it establishes audience, business objective, intended feeling, authentic proof, useful action and brand expression before any visual choice. It then applies graded evidence, compares genuinely different directions, blocks generic AI-template layouts and dark patterns, traces decisions and validates honestly.

It is a design *intelligence*, not a template generator. It does not deploy anything. WordPress/TFV Nexus integration is a separate future phase. The adapter notes and manifest contract are kept compatible.

## What is in the box
| Layer | Files |
|---|---|
| Entrypoint | `SKILL.md` (single canonical source for both hosts) |
| Pipeline and protocols | `references/intelligence/`: pipeline, purpose brief, specialist orchestration, evaluation rubric, anti-generic, ethical persuasion, plan schema |
| Evidence | `references/evidence-library/`: 74 graded records (strength, limitations, when not to apply), 41 operational rules, generated index |
| Retained 2.1 knowledge | 27 design sources, 77-card research library, emotion, narrative, design radar, colour (9,216 palette candidates), font universe (104 families), image art direction, typography composition, Design Memory, Cloud art-direction methods, legacy V1.6.6 |
| Executable tools | `scripts/run_studio.py` (routing), `design_plan.py` (plan init/validate), `evidence.py`, `specialists.py`, `anti_generic.py`, `ethics_scan.py`, plus the 2.1 manifest, QA, icon, typography, palette and font tools |
| Evaluations | `evals/`: six scenario briefs, grader with cross-scenario differentiation, committed model-run results |
| Tests | `python3 -m unittest discover -s scripts -p 'test_*.py'` |

## Install
Build both packages from the canonical source (deterministic, offline):
```sh
cd skills/design-architecture-director-v2
python3 scripts/check_package.py
python3 scripts/package_studio.py --target chatgpt --output ../../dist/design-architecture-director-studio-v2.3.3-chatgpt.zip
python3 scripts/package_studio.py --target claude  --output ../../dist/design-architecture-director-studio-v2.3.3-claude.zip
```
Both ZIPs contain one folder, `design-architecture-director-v2/`, with `SKILL.md` at its root (Agent Skills layout). The ChatGPT build adds `agents/openai.yaml` (display name and default prompt) and `chatgpt-project/`. The Claude build omits these OpenAI-only files. CI also publishes both ZIPs as workflow artifacts.

- **Claude (claude.ai / desktop):** upload the Claude ZIP as a custom Skill in the Skills settings (see Anthropic's Agent Skills documentation, https://docs.claude.com/en/docs/agents-and-tools/agent-skills/overview). **Claude Code:** copy the folder to `~/.claude/skills/` or a project's `.claude/skills/`. **Claude API:** upload via the Skills API.
- **ChatGPT / Codex:** add the ChatGPT ZIP or folder as a Skill following OpenAI's skills documentation (https://learn.chatgpt.com/docs/build-skills). If skills are unavailable in your workspace, create a Project, paste `chatgpt-project/INSTRUCTIONS.md` into its instructions, and upload the ZIP as knowledge. Scripts then cannot run, so follow the manual contract and mark checks NOT_RUN.

Menu locations and size limits change. Check the host documentation. Upload into either product was **not** performed while building this release.

## Use
Ask for the actual job: "Design the homepage for ...", "Redesign ...", "Audit this booking flow", "Fix the mobile hero contrast". The Skill:
1. routes the task: `python3 scripts/run_studio.py route --task '...' --kind new-site` gives context tags, specialists, lead, rules and files to read;
2. creates `design-plan.json` (`scripts/design_plan.py init`) and fills WHO/WHY/FEELING/PROOF/ACTION/EXPRESSION;
3. decides every applicable evidence rule, records specialist positions and challenges;
4. develops at least three directions for substantial work, critiques them on eight dimensions and chooses;
5. traces decisions, registers claims, builds and validates (`design_plan.py validate`, `anti_generic.py`, `ethics_scan.py`, the 2.1 manifest and browser protocol);
6. evaluates eight criteria with honest evidence labels, repairs weaknesses and delivers with exact NOT_RUN items.

## Honesty boundaries
- The fourteen specialists are perspectives of one model unless separate agents or people really contributed. The plan records which.
- Automated checks, heuristic judgement, browser observation, user testing and measured conversion are labelled separately. Numeric "quality scores" are rejected.
- Valid plans and manifests prove completeness, traceability and integrity. They do not prove beauty, emotion, legal rights or uplift.
- Evidence records say how they were verified. Most citations come from the author's knowledge and are flagged for verification before quoting numbers.

## Licence
CC-BY-4.0 for original Skill content. Upstream source notices are preserved in `references/`. Research is summarised in original words; no copyrighted collections are reproduced.

## New 2.3.3 Visual-First Gate
Plan and select as before; generate a real artboard for the chosen direction, implement it as responsive code, and compare a real screenshot. See `references/studio/VISUAL_FIRST_CONTRACT.md` and `scripts/visual_first.py`. It is a workflow plus offline verifier, NOT a bundled image or browser generation API.

## Visual-First 2.3.3: Art direction before visuals

Think → justified emotional choices (ten layers, relevant source reviews) → render a REAL UI reference image → code → browser screenshot → compare → repair → second screenshot → review. New offline tools: scripts/art_direction.py, scripts/visual_first.py and scripts/no_stock_icons.py. Read references/studio/ART_DIRECTION_CONSTITUTION.md. All legacy Studio evidence, semantic clone and site QA checks are still active. No bundled image generator or browser, and no modifications to TFV Nexus WordPress runtime.

## VIRE 2.3.3 (default on)

Visual Intuition & Reflection Engine inserts a distinct evaluation stage between actual image generation and site coding. Free first intuition is kept before full aesthetic justification; a blind review comes before intentional comparison. KEEP / REFINE / REIMAGINE protects good initial compositions. Existing art-direction checks are deferred until after a VIRE decision but not removed. Use `visual_first.py init --vire off` for the unchanged Visual-First 2.3.3 behavior. Read references/studio/VIRE_PROTOCOL.md and scripts/vire.py. Real image-generator and browser tools are NOT bundled. See A/B protocol in the VIRE reference; visual A/B outputs must be real, not mocked.

## 2.3.3: do not narrate the design on the page

Internal QA labels and generated-art claims are not visitor content. The user-facing site should communicate through its actual typography, imagery, space and genuine task. The existing icon lint now detects a small set of harmful creator-note leaks in visible HTML, including localized label attributes; genuine evocative copy remains allowed. Avoid decorative slash-separated labels unless artistically intentional. The exact three-word motif is not universally prohibited. See SKILL.md and VIRE_PROTOCOL.md.

## 2.3.4: Open Possibility

Explore an open possibility field before curating the established three-or-more formal comparison directions. No upper bound on creative routes, no mandatory 5-field intuitive form and no forced two-attempt cap on genuinely evidence-driven reimagination. One vivid free-form `vision` is sufficient to start the visual materialization gate. Optional `possibilities` can hold any number of *actually considered* alternatives, but only the chosen idea appears in the image-generation prompt. The VIRE image-first, blind review, KEEP/REFINE/REIMAGINE and Visual-First screenshot QA stay intact, along with all research, anti-generic, behavioral, ethics and icon validators. [Philosophy](references/studio/OPEN_POSSIBILITY.md).
