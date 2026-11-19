# Evidence library 2.2

Multidisciplinary research that drives decisions, not decoration. Two files:
- `SOURCE_REGISTER.json`: 74 records across behavioural/cognitive science, marketing and conversion, UX/HCI and accessibility, visual art and design, brand and culture, design engineering, and ethics/regulation. Each record gives source, authors, year, venue, URL/DOI, claim, evidence, **strength**, **limitations**, where it applies (industries, user groups, situations), implications and **when not to apply it**.
- `RULES.json`: 41 operational rules. Each rule names its contexts, contraindications and evidence, and whether it is hard (ethics/accessibility; cannot be overridden).

The 2.0/2.1 collections remain valid evidence IDs: the 27 design sources (AGDI-SRC), 77-card research library, narrative (NARR), design radar (RD), emotion (EMO), colour (PS) and extended-research notes.

## Use
```sh
python3 scripts/evidence.py rules --tags hospitality,luxury,booking   # rules to decide in the plan's rule_ledger
python3 scripts/evidence.py query --tags older-adults                 # records behind those rules, with limits
python3 scripts/evidence.py query --discipline ethics-regulation
python3 scripts/evidence.py validate                                  # schema, IDs, rule-evidence links
python3 scripts/evidence.py check-urls                                # optional; NOT_RUN where the network is blocked
```
Without Python: open `INDEX.md` for the record list, then the JSON for details.

## Strength and honesty
STRONG, MODERATE, MIXED, WEAK, PRACTITIONER, NORMATIVE and THEORY are defined in the register. Choice overload, social-norm messages, rounded prices and decoys are deliberately recorded as MIXED. Popular claims should not outrank replications. Colour psychology is MIXED: colour never guarantees an emotion.

`verification` says what was checked: `WEB_CHECKED_2026-11-19` means bibliographic data and headline finding were checked via web search on that date (17 records). `BIBLIOGRAPHIC_FROM_MODEL_KNOWLEDGE` means the citation comes from the author's knowledge: verify the original before quoting numbers to a client. DOI resolution could not be run in the build environment (network policy); run `check-urls` where network access exists.

## Adding records
Add only sources you have read or checked, with limitations and non-application conditions. Write original summaries; do not paste copyrighted text, tables or figures. Link every new record to a rule, then run `evidence.py validate` and `evidence.py index`.
