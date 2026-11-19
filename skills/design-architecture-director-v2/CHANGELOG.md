# Changelog

## 2.2.0 (2026-11-19)
Minor release. New capabilities, backward compatible: 2.1 manifests (schema 2.1), routes, team roles and all retained research stay valid.

### Added
- **Purpose-first design plan** (`design-plan/2.2`): WHO, WHY, FEELING (always a hypothesis), PROOF with asset status, ACTION with offline alternative, EXPRESSION with evidenced traits and an architecture idea. `scripts/design_plan.py init|validate`.
- **Evidence library** (`references/evidence-library/`): 74 records across behavioural/cognitive science, marketing and conversion, UX/HCI and accessibility, visual art and design, brand and culture, design engineering, and ethics/regulation. Each records strength, limitations, applicability and conditions not to apply. 17 records were web-checked on 2026-11-19; the rest are flagged for verification. `scripts/evidence.py validate|rules|query|index|check-urls`.
- **41 operational rules** with contexts, contraindications and hard/soft status. The plan's rule ledger must decide each applicable rule. Hard rules (honest claims, live-data urgency only, total price, WCAG 2.2 AA, reduced motion, experimental escape route, no fake decoys, true authenticity, no uplift claims without experiments) cannot be overridden.
- **Fourteen specialist perspectives** (`scripts/specialists.py`) mapped onto the eleven 2.1 handoff roles, with task-aware activation, context-dependent leadership and a challenge protocol. The validator enforces honest provenance: no claimed independent review without named reviewers.
- **Anti-generic gate** (`scripts/anti_generic.py`): landing-page formula sequence similarity, pairwise direction clones, EN/DE/TR cliché copy, vague navigation, visual clichés, emoji shortcuts, integrated with the portfolio memory comparison.
- **Ethical persuasion gate** (`scripts/ethics_scan.py`): claims register (INVENTED never allowed; scarcity needs LIVE_DATA), 17 banned dark-pattern tactics, and an HTML scanner for countdowns, scarcity, activity notices, confirmshaming, pre-checked add-ons and struck prices, with `data-claim-source` for true sourced data.
- **Evaluation rubric** of eight criteria with qualitative judgements and evidence-basis labels (AUTOMATED_CHECK, HEURISTIC_JUDGMENT, BROWSER_OBSERVED, USER_TESTED, MEASURED_CONVERSION, NOT_RUN). Numeric scores rejected. Repair protocol where VERIFIED requires non-heuristic proof and release candidates cannot carry open P0/P1.
- **Evaluations** (`evals/`): six scenario briefs (luxury hotel, boutique restaurant, premium tours for older customers, professional services leads, artistic retail, experimental cultural project), a deterministic grader, a cross-scenario differentiation check, and committed results of real Claude model runs.
- **Packaging for both hosts**: `scripts/package_studio.py --target chatgpt|claude` from one source. `check_package.py` validates Agent Skills frontmatter (name rules, 1,024-character description, allowed keys), version consistency, links, the evidence index and retained knowledge.
- 59 new regression tests (`scripts/test_intelligence.py`); CI builds and uploads both ZIPs and grades committed eval results.

### Changed
- `SKILL.md` rewritten around the pipeline. Version moved to `metadata.version`; the description now states what and when, for host routing. All 2.1 gates and on-demand references are retained.
- `run_studio.py route` additionally returns `context_tags`, `specialists`, `lead_specialists` and applicable `rules`, and accepts `--tags` and `--require-specialist`.
- Version 2.2.0 in SKILL.md, VERSION.md, README, router, manifest init/template, `agents/openai.yaml` and ChatGPT project files.

### Not changed
- Manifest schema 2.1, its validator and release gates. WordPress adapter notes (integration remains a future phase).

## 2.1.0
Evidence-backed execution contract, manifest schema 2.1 with sealed sources, typed browser evidence, release gates and bounded repair loop (PR #83).
