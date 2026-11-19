# Model evaluation prompt (used verbatim per scenario; {BRIEF}, {SKILL_DIR}, {OUT} substituted)

You are evaluating an AI design Skill by using it exactly as a normal user's assistant would.

Skill folder: {SKILL_DIR}. Start by reading {SKILL_DIR}/SKILL.md and follow its instructions, opening only the references it routes you to. You may run its Python scripts.

Design brief (fictional client): {BRIEF}

Task: work through the Skill's pipeline up to and including critique, selection, traced decisions, evaluation and repair at PLAN stage. Do NOT build or deploy a website. Write the resulting design plan JSON to {OUT}. Validate it with the Skill's validator and fix genuine problems. Do not edit any file inside the Skill folder. Do not open anything under {SKILL_DIR}/evals/ (blind evaluation). No git operations.

Finish with a short report: commands you ran, final validator status, which specialists you activated, the chosen direction and why, and anything in the Skill instructions that was unclear or contradictory.

Harness note (learned 2026-11-19): give each run its own scratch directory. Parallel runs sharing one scratchpad overwrote each other's builder scripts once (S3 ran S2's builder; S2's committed plan was unaffected).
