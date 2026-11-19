# Round 2: Claude model evaluation, 2026-11-19 (after round-1 fixes and the house-style gate)

**What ran:** six fresh Claude Code general-purpose subagents, same model family as the author, using the prompt in `evals/PROMPT_TEMPLATE.md`, each with its own scratch folder. Runs were blind to `evals/` and stopped at PLAN stage.

**Version caveat:** the runs started on commit a130496 (round-1 fixes). A usage limit paused them, and during the pause the house-style gate (b6aa69a) landed. Every run re-read the changed files and re-validated, so all six final plans satisfy the current validator, including `design_memory`. Several runs reported the mid-run change. The skill was not stable for the whole run, and these results should be read that way.

## Results (`GRADE.json`, current validator)
| Scenario | Valid | Expectations | Chosen direction | House traits broken / kept |
|---|---|---|---|---|
| S1 luxury hotel | yes | 8/8 | Room Register: ledger of 40 rooms with each room's photo, orientation and total incl. taxes | 7/7 broken. First draft repeated serif+sans over warm neutrals; changed to one sans family and neutral surfaces |
| S2 restaurant | yes | 5/5 | Unter dem Gewölbe: one arch geometry from the vault photo; menu with price second | 6 broken, serif+sans kept with reason. Aphorism hero rewritten as one factual sentence |
| S3 tours, 60-80 | yes | 6/6 | The Walking Ledger: each day's band edged by its measured walking profile; adviser phone rail | 7/7 broken. Changed warm paper + serif/sans to white/cool grey and Source Sans 3 |
| S4 tax advisers | yes | 6/6 | Two-jurisdiction ledger: Germany and Turkey spreads, the request form as the same sheet | 6 broken, serif+sans kept with reason. Cream palette changed to cool white |
| S5 ceramics | yes | 6/6 | Test-Tile Ledger: glaze close-ups grouped by glaze family; plain filters | 7/7 broken. Warm cream palette changed to neutral grey for glaze colour accuracy |
| S6 sound-art festival | yes | 7/7 | Schacht / Shaft: vertical section of the silo with a fixed hatch to plain NL/EN practical info | 7/7 broken. House fonts and near-cream ground replaced |

**Differentiation:** passes. All 15 pairs differ on 8 of 8 axes, with reading-path overlap 0.0 and distinct ideas, feelings, audiences and heroes.

**Effect of the house-style gate (observed, PLAN stage):** all six runs found their own first draft repeating the portfolio house style and changed palette, type or headline mode in response. This was recorded in the runs' repair entries and reports. This is a declared plan-level change. Whether the built pages differ visually is NOT_RUN: nothing was built, and `house_style.py check` needs HTML.

## Defects reported and status
| Defect | Status |
|---|---|
| Skill changed during the run | Process note: freeze the skill commit for future rounds |
| Challenge `to` could not name a direction ID | Fixed (direction IDs accepted) |
| No contrast tool for custom colours (several runs wrote their own) | Fixed: `scripts/contrast.py` |
| Unclear whether evaluation records first pass or after repair | Documented: after repair; first pass lives in `repairs[]` |
| `structured_signature` vocabulary too small (only "split" hero) | Documented as legacy/optional; house-style scan supersedes it |
| `design_memory` at PLAN stage is self-declared | Documented; `house_style.py check` verifies after build |
| `prior_attempts` conflicts with blind evaluation | Open: evaluation design limitation |
| `font_catalog.py --latin-ext` returns nothing; specimens hard-coded DE/TR | Open (font seed has unknown coverage) |
| `premium` → `luxury` tag hint is an awkward fit | Open: tag hints remain hints to confirm |
| `BOLD_SELECTION_GATE` boldness level has no schema field and is numeric | Open: legacy Cloud reference |
