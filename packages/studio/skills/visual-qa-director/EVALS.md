# Visual QA Director Evals | Progressive and strict

## FIRST_PASS positive
- One-prompt creative demo with P2 improvement items returns PROMISING_FIRST_PASS and REVIEW_ONLY; not failed.
- Source-observed sticky bar gap does not pretend a browser overlap was measured.
- Text-labelled button with decorative SVG suggests aria-hidden; icon-only controls require a name and focus, not hiding.
- Screenshot overlay from Netlify/iOS is not mistaken for source HTML.

## FIRST_PASS negative
- Claiming READY_FOR_OWNER_APPROVAL without actual release checks is rejected.
- Claiming a check PASS with NOT_RUN basis is rejected.
- Duplicated/missing QA check categories are rejected.
- Missing evidence for BROWSER_TESTED is rejected.
- Claiming the page was deployed from a review handoff is rejected.

## RELEASE_GATE tests
- No missing/not-run check, and no open P0 or P1.
- Requires browser run ID and actual screenshot references for mobile <=375 and desktop >=1024.
- WordPress release requires separate customer-role save/reopen and registered-block editability; source HTML is insufficient.
- Does not grant publish/merge/deploy; only READY_FOR_OWNER_APPROVAL for subsequent scoped owner decision.

## Before release
Run PHP single-site and multisite suites, WordPress MCP discovery/get/submit flow, browser keyboard/safe-area/form scenarios, optional accessibility engine, and customer-role editing smoke test. No test result is claimed by this file.
