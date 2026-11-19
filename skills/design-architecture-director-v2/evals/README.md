# Skill evaluations

These are evaluation scenarios for the Skill, not websites to build.

## Scenarios
`scenarios/*.json`: six fictional briefs with deterministic expectations.
| ID | Context | Example expectations |
|---|---|---|
| S1 | Luxury hotel, direct reservations | booking action; luxury restraint R-24; no charm pricing R-06; total price with fees |
| S2 | Boutique restaurant, atmosphere and bookings | reservation action; servicescape R-31; menu findable; atmosphere imagery |
| S3 | Premium tours, customers 60-80 | offline alternative; R-07; reading text 18px or more; walking demands stated |
| S4 | Tax advisers, qualified leads | lead action; trust architecture R-16; short qualifying form R-17; credentials as proof |
| S5 | Artistic ceramics retail | purchase action; structured choice R-09; authenticity R-23; maker provenance; honest stock |
| S6 | Experimental sound-art festival | expression may lead; escape route R-30; Visual Artist active; accessible alternatives; practical info findable |

## Grading
```sh
python3 evals/grade.py --scenario evals/scenarios/S3-premium-tours-older.json --plan path/to/plan.json
python3 evals/grade.py --all evals/results/claude-subagent-2026-11-19
```
A plan passes when the design-plan validator finds no errors and every expectation holds. `--all` also checks **differentiation** across scenarios. For every pair, the chosen reading paths overlap at most 0.5, at least six of eight axes differ, and architecture idea, feeling, audience and hero all differ. Grading is structural. Visual quality needs rendered work and human review.

## Running model evaluations
`PROMPT_TEMPLATE.md` is the exact prompt given to a model with the Skill folder available. The model is blind to `evals/`, must not edit the Skill, and stops at PLAN stage.

| Host | Status for 2.2.0 |
|---|---|
| Claude round 1 (fresh Claude Code subagents, same model family as the author; Skill at a577069) | RUN 2026-11-19: `results/claude-subagent-2026-11-19/` (6/6 valid at run time; defects found and fixed) |
| Claude round 2 (after fixes and the house-style gate) | RUN 2026-11-19: `results/claude-subagent-2026-11-19-r2/` (6/6 valid under the current validator; graded strictly in CI) |
| ChatGPT / OpenAI models | NOT_RUN: no authorized OpenAI environment or API key was available |
| Installed-Skill runs in claude.ai or ChatGPT UI | NOT_RUN |
| Human expert review of results | NOT_RUN |

Subagent runs are real model executions of the Skill instructions. They are not independent of the author's model family, and they measure whether the instructions are followable and produce context-appropriate plans, not design quality.
