# Release report: Design Architecture Director 2.2.0

Branch `claude/design-architecture-director-v2-penaot`, 2026-11-19. Not merged; owner review required.

## What the Skill can now do (each item has an executable check)
| Capability | Implementation | Verified by |
|---|---|---|
| Purpose before visuals (WHO, WHY, FEELING as hypothesis, PROOF with status, ACTION, EXPRESSION) | `design-plan/2.2`, `design_plan.py` | unit tests; 12 model-run plans |
| Graded multidisciplinary evidence with limits and non-application | 74 records, 41 rules, `evidence.py` | `evidence.py validate`, tests |
| Rules forced into decisions per context, hard rules not overridable, contraindications per context | rule ledger | tests; model runs adapted R-02/R-08/R-10 for experimental work |
| 14 specialist perspectives, task-aware routing, challenges, honest provenance | `specialists.py`, `run_studio.py` | tests; model runs logged 5-8 challenges each |
| Three or more distinct directions, critique on 8 dimensions, traced decisions | validator | tests; differentiation in both rounds |
| Generic web-formula and cliché detection | `anti_generic.py` | tests |
| **Portfolio house-style detection and gate** | `house_style.py`, `design_memory`, bundled baseline | tests; reproduces the owner's finding on the real portfolio (23/26 designs repeat the house style); in round 2 all six runs changed palette or type in response |
| Owner-directed style kept separate from repetition | `owner_directed` (USER_GIVEN only) | tests |
| Dark-pattern and claims gate (plan and HTML, EN/DE/TR) | `ethics_scan.py` | tests |
| Honest evaluation labels, no numeric scores, repair loop | rubric, validator | tests |
| Token-level contrast | `contrast.py` | tests |
| ChatGPT and Claude packages from one source | `package_studio.py`, `check_package.py` | tests, CI |

Test suite: 175 tests pass (92 legacy and 2.1, plus 83 new). `check_package.py` passes. CI grades round 2 strictly.

## Evaluation evidence
- Round 1 (6 Claude runs): 6/6 valid at run time, 38/38 expectations, differentiation passed. 15 defects reported; 11 fixed, the rest documented.
- Owner test: designs made with 2.1.0 all looked alike. Confirmed by measurement and addressed with the house-style gate.
- Round 2 (6 Claude runs): 6/6 valid under the final validator, 38/38 expectations, differentiation passed (8/8 axes, overlap 0.0). 40 of 42 house traits broken; 2 kept with reasons. Caveat: the gate landed while the runs were paused.

## NOT_RUN
- ChatGPT/OpenAI model evaluation (no authorized environment or key).
- Installing either ZIP in the claude.ai or ChatGPT UI.
- Building any page with 2.2.0 and running `house_style.py check` on it. The visual effect of the gate on real builds is unverified.
- Browser rendering, user testing and conversion measurement (out of scope: no websites).
- DOI/URL resolution of the evidence register (network policy blocked it); 57 of 74 records come from author knowledge and are flagged.
- Human expert review.

## Known gaps
- House-style traits are source-level signals; they cannot see layout or image content, so visual sameness still needs screenshots.
- `font_catalog.py --latin-ext` is unusable (unknown coverage in the seed); specimens are fixed to DE/TR.
- Tag inference is keyword-based and must be confirmed.
- The legacy `structured_signature` vocabulary is too small; it is superseded by the house-style scan.
- Plan honesty (for example, invented repair history) cannot be machine-verified.
- The same brief repeated several times is not yet an automated eval; `prior_attempts` is the manual control.

## Recommended next step
Rebuild one existing brief (for example the gelato brief) with 2.2.0. Then run `house_style.py check` on the build and compare screenshots with xxii, xxiio, xxioo and xoxi.
