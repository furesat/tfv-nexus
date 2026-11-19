# Contextual evaluation rubric and repair protocol

No numeric scores. A number such as "92/100 emotional impact" invents precision, so the validator rejects numeric `score`, `rating`, `percent`, `points` or `grade` fields in evaluation and critique. Use qualitative judgements with an honest basis.

## Evidence basis ladder (weakest to strongest)
| basis_type | Means | Needs |
|---|---|---|
| NOT_RUN | Not assessed | `judgment: NOT_ASSESSED` |
| HEURISTIC_JUDGMENT | Expert-style review of plan, source or screenshots by the model or a person | Concrete notes |
| AUTOMATED_CHECK | Script result (contrast, site_qa, anti-generic, ethics scan, validators) | A `tool` field or a script name in the notes. The tool must actually cover what is judged: an ethics plan scan does not check copy samples |
| BROWSER_OBSERVED | Real rendered pages in a real browser | Artifact IDs (screenshots, DOM captures); not possible at PLAN stage |
| USER_TESTED | Real participants did tasks or tests | Artifact IDs (test logs) |
| MEASURED_CONVERSION | Controlled experiment result | Experiment with metric, variants, sample size, duration, method, result |

Automated checks are not taste. Heuristic judgement is not user testing. A screenshot is not a visitor's feeling.

## Criteria
Each gets STRONG, ADEQUATE, WEAK or NOT_ASSESSED, judged against *this* brief's objectives.

| criterion | STRONG looks like | WEAK looks like |
|---|---|---|
| business-alignment | Primary action reachable, value proposition clear, objective served by sequence | Action buried, generic CTA, objective not visible in structure |
| emotional-coherence | Feeling hypothesis carried by media, rhythm and copy, and continued through the task path | Feeling only in the hero; booking path contradicts it |
| distinctiveness | Architecture idea specific to brand facts; differs from portfolio and category formula | Formula sequence, swapped fonts and colours only |
| visual-quality | Composition, hierarchy, crop, rhythm and detail are deliberate and resolved | Inconsistent spacing, weak crops, decoration without purpose |
| hierarchy-usability | Predictable labels, scannable headings, forgiving forms, clear states | Vague labels, hidden terms, recall needed |
| accessibility-mobile-performance | WCAG 2.2 AA, reflow, targets, reduced motion, budgets met or defined | Contrast failures, motion-only meaning, unbudgeted media |
| interaction-feasibility | Buildable with semantic HTML, progressive enhancement, editable | Fragile custom widgets, unmaintainable effects |
| evidence-honesty | Every claim sourced, proof gaps visible, labels truthful | Invented proof, inflated certainty, PASS without evidence |

## Which pass the evaluation records
`evaluation[]` records the state **after** the repairs in this plan. The first-pass weakness lives in `repairs[]`, with its criterion, the original weakness and the change. A criterion that was WEAK and was repaired heuristically is usually ADEQUATE, with the repair REVIEWED. For colour tokens use `scripts/contrast.py` (an AUTOMATED_CHECK at token level).

## Repair protocol
1. For each WEAK criterion and each verified defect, record a repair: `criterion`, `severity` (P0 harmful/misleading, P1 task or access blocker, P2 craft/UX gap, P3 optional), `weakness`, `proposal`.
2. Apply the smallest useful change that preserves the identity.
3. Re-check with the strongest available basis. `REVIEWED` means re-reviewed heuristically. `VERIFIED` requires an automated, browser, user or measured result.
4. Keep the change if it improved the criterion without harming another; otherwise revert and record REJECTED with the reason.
5. Stop when objectives are met and required checks pass, or when a missing capability blocks progress. Deliver with exact NOT_RUN items rather than looping.

A release candidate cannot carry open P0/P1 repairs. The 2.1 manifest gates (REVIEW_ONLY, BLOCKED, READY_FOR_OWNER_APPROVAL) still govern release.
