# Round 1: Claude model evaluation, 2026-11-19 (Skill commit a577069)

**What ran:** six fresh Claude Code general-purpose subagents in the build session, same model family as the Skill author, one per scenario. Each got the prompt in `evals/PROMPT_TEMPLATE.md`. Runs were blind to `evals/`, could not edit the Skill, and stopped at PLAN stage. These are real model executions of the Skill instructions, not independent or human reviews, and not installed-Skill runs in claude.ai.

## Results against the validator they ran with (`GRADE_AT_RUN_validator-a577069.json`)
| Scenario | Plan valid | Expectations | Chosen direction | Primary action |
|---|---|---|---|---|
| S1 luxury hotel | yes | 8/8 | The Room Ledger: 40 rooms as one ruled register on a horizon line; total incl. taxes per row | booking |
| S2 restaurant | yes | 5/5 | Abstieg / The Descent: page steps down into one arch-framed vault, menu and calendar of evenings inside the arch | reservation |
| S3 tours, 60-80 | yes | 6/6 | The Walking Ledger: day-by-day ledger with a continuous walking line; adviser phone panel | lead (request a place) |
| S4 tax advisers | yes | 6/6 | Bilateral Ledger: Germany and Türkiye columns on a spine; three-question scope check before a short request | lead |
| S5 ceramics retail | yes | 6/6 | Test-tile index: every piece entered through its own glaze surface, grouped like a kiln test rack; plain filter route | purchase |
| S6 sound-art festival | yes | 7/7 | Schachtsectie / Shaft Section: scrolling descends a survey section of the silo; plain bilingual desk one tap away | booking (free registration) |

Cross-scenario differentiation: **pass**. All 15 pairs of chosen directions differ on 8 of 8 axes, with reading-path overlap 0.0 and distinct architecture ideas, feelings, audiences and heroes. Every run used all 14 specialists, recorded `single-model-role-procedure`, logged 5-8 challenges including an OPEN Quality Director failure, kept visual quality NOT_ASSESSED, and listed missing proof instead of inventing it. Several runs removed invented facts from their own copy samples on review, for example an invented consultation length and an unverified "free cancellation" promise.

Three directions are the minimum. S6 produced four, including a deliberately safe baseline "to show what is being refused".

## Defects the runs reported (all addressed in commit a130496 unless stated)
| Reported by | Defect | Fix |
|---|---|---|
| all six | 14 specialists vs "all eleven roles" in EXECUTION_CONTRACT and router | Docs: the 14 are plan perspectives, the 11 are manifest handoff roles they map onto |
| S3, S5, S6, S2, S4 | Keyword tags misfire ("cultural tours" → experimental; "glaze-experimental" → experimental) and miss age ranges and "German and English" | Narrower phrases, age-range and language-count patterns, regression tests |
| S6 | Bulk universal acknowledgement bypassed a contraindicated universal rule (R-10) | Contraindicated rules always need their own entry; ADAPTED needs a real note |
| S2 | Rule IDs rejected as evidence refs | R- IDs accepted |
| S2, S3, S4, S5 | AUTOMATED_CHECK needed no tool; VERIFIED easy to reach | Tool required for AUTOMATED_CHECK evaluations and VERIFIED repairs; artifacts for observed bases |
| S5 | No PROPOSED experiment status | PROPOSED/PLANNED/RUNNING/COMPLETED |
| S6 | Event vocabulary escaped the formula detector | Synonyms for line-up grids, newsletters, photo heroes, product grids |
| S1, S2, S3, S4, S6 | PLAN-stage vs build-handoff requirements unclear; no fields for scenes, fact labels, not_run | Documented split; optional keys |
| S1 | TR glyph specimens hard-coded for an EN/DE/IT site | "Actual locales" wording |
| S2 | Router `read_first` differed from SKILL.md | Aligned |
| S3 | `structured_signature` keys pointed to the wrong file | Schema doc lists keys and the exact-match limitation |
| S5 | FuresArt-specific wording in a general skill | Generalised |
| S3 | Parallel runs shared one scratchpad; S3 once executed S2's builder (S2's committed plan is byte-identical) | Per-run scratch folders in the harness note |
| S2, S4, S5 | `font_catalog.py --latin-ext` returns nothing (seed has unknown coverage); palette audit passed a 2.9:1 border | **Not fixed**: documented as remaining gaps |
| S1, S3 | Honesty the validator cannot see (an invented "earlier draft" would pass) | **Inherent limit**: documented |

## Against the tightened validator (`GRADE_POST_FIX.json`)
After the fixes, S3 still validates. S1, S2, S4, S5 and S6 each fail exactly one new rule: an AUTOMATED_CHECK evaluation or VERIFIED repair that does not name its tool. That is the gap the fix targets. Expectations and differentiation still pass. Round 2 re-runs all six against the fixed Skill to verify that the improvements work for a fresh model.
