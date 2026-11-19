# Ethical persuasion: support informed decisions and long-term trust

Persuasion is allowed when it is true, relevant and leaves the visitor free to decide. Manipulation borrows short-term numbers from the visitor's interests (EV-ETH-03) and is increasingly regulated (EV-ETH-04 to EV-ETH-07). Not legal advice: flag legal questions for the owner.

## Allowed, with honest basis
| Tactic | Honest basis required |
|---|---|
| risk-reduction | Real cancellation, return, consultation-scope or guarantee terms |
| genuine-reviews | Real reviews with provenance and a statement of how they are verified (EV-ETH-06) |
| credentials | Verifiable qualifications, memberships, awards with source |
| live-availability | Data from the actual booking or stock system, labelled with time |
| clear-total-price | Full price with mandatory fees before the last step (R-01) |
| guided-choice | Defaults and recommendations that serve the visitor's stated need (R-09) |
| real-deadline | A real event date, season end or course start |
| reassurance-contact | Visible phone, email or callback alternative |

Record each in `persuasion[]` with `tactic`, `purpose`, `honest_basis`.

## Banned (validator and scanner fail)
fake-countdown, fake-scarcity, fake-social-proof, fake-reviews, confirmshaming, sneak-into-basket, preselected-addons, hidden-costs, drip-pricing, forced-registration, hard-cancellation, forced-continuity, disguised-ads, trick-questions, nagging, bait-and-switch, fake-discount.

## Claims register
Every persuasive claim goes into `claims[]`: `{id, text, type, source, evidence_ref, visible_label}`.
- `source`: USER_GIVEN, VERIFIED_EXTERNAL, OBSERVED, LIVE_DATA, PLACEHOLDER or INVENTED. INVENTED always fails.
- Scarcity, urgency and availability must be LIVE_DATA (R-05).
- Social proof, testimonials, ratings, awards, statistics, discounts, credentials and heritage need an `evidence_ref`.
- PLACEHOLDER content must be visibly labelled as a placeholder and cannot ship in a release candidate.

## Implementation scan
`python3 scripts/ethics_scan.py --html index.html` flags countdowns, "only N left", "N people viewing", confirmshaming, pre-checked add-ons or consent, struck-through prices and "fees may apply" copy (EN/DE/TR). Put `data-claim-source="..."` on elements driven by real data; the scanner downgrades them to INFO for human verification. A pattern match is a trigger, not proof of deception; an absence of matches is not proof of honesty.
