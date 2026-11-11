# TFV Agent Skills: Second Quality Audit

**Date:** 2026-11-11  
**Scope:** Seven existing agent skills in **PR #35**. No eighth skill, runtime plugin changes, live WordPress writes, new PR or merge.

## Outcome

**Structural/conditional contract check: PASS on 7/7 source examples.**  
**Negative contract probes: 14/14 executed and rejected using valid schema values** (seven authorized-state probes without evidence, seven forged-success/evidence-bypass probes).  
**Offline regression runner: strengthened to specify 21 negative probes** (the initial seven fake-staging probes plus the 14 above). The committed Python `jsonschema` runner was **not executed from a checkout**; its 21 checks are configured, not a Python test-result claim.

The executed checks used actual schemas and examples fetched from this PR in a V8 JSON Schema *keyword subset* verifier (types, required, enum, const, items, contains, allOf, if/then). They are not a replacement for a full independent JSON Schema Draft 2020-12 validation, independent agent invocation, screenshots or real editor testing.

## Concrete defects found and fixed

| Finding | Severity | Correction |
| --- | --- | --- |
| Five design skills could claim staging validation with all check flags marked PASS but no target site/role/session or visual/editor evidence | **P1** | Require typed `verification` envelope: actual target `site_id` and `customer_role`, `test_run_id`, editor save/reopen evidence, at least one visual reference and two evidence refs for `STAGING_VALIDATED` (plus `LIVE_VALIDATED` where supported). Proposal examples keep those fields explicitly null/empty |
| Editability Auditor could claim staging success with empty/unknown actual target IDs or a passing individual edit test without evidence | **P1** | `STAGING_VERIFIED` requires nonempty targets with real site ID/object IDs/revision and verified role/capabilities. Every `PASS` edit test requires its own nonempty evidence |
| Full-Capability Operator could mark an action `DONE` while no approval was granted, or `VERIFIED_COMPLETED` without any completed action | **P1** | Add inverse consistency: DONE → scoped approval, real staging/production scope, VERIFIED_COMPLETED and evidence; VERIFIED_COMPLETED → at least one DONE. NOT_GRANTED prohibits AUTHORIZED/DONE. Enforce mode/environment agreement |
| Test runner previously injected the wrong approval enum for the theme skill, allowing a meaningless automatic rejection | **P1 test-quality defect** | Determine the **valid** approval enum from each skill's own schema, not a hardcoded shared string. Also discovered the native-interactive skill uses `GRANTED`; fixed both by schema introspection |
| Proposal evidence and verified target identity could diverge silently | **P2** | Add same-site and same-role semantic consistency to the offline validator, and enforce null/empty evidence for unexecuted proposal samples |

## Files changed

- Five design skill `HANDOFF.schema.json` files and five respective `EXAMPLE.json` files.
- `editability-auditor/REPORT.schema.json`, `full-capability-operator/HANDOFF.schema.json`.
- `SKILL.md` instructions across all seven existing skills clarified about evidence integrity.
- `integration-tests/validate-contracts.py`: three negative probes per skill, correct grant enums, target identity and proposal evidence checks.
- `QUALITY_STANDARD.md`: consistent verification requirements and true meaning of test success.

## Results and limitations

- **7/7** JSON examples validated with the executed structural/conditional subset.
- **7/7** probes using the **actual valid grant state** were rejected specifically because approval evidence was missing.
- **7/7** forged success probes were rejected by evidence/status checks, not an unrelated invalid approval enum.
- **21** independent negative probe types are now present in the *offline Python runner*, but only **14** of the refined negative cases were executed in this follow-up check. Do not report **21/21 Python tests passed**.
- All seven JSON examples remain in `PROPOSAL_ONLY`/unapproved state; no staged real-site run or actual customer-role Gutenberg save/reopen has been performed.
- The prior live/source mismatch (**34** registered TFV types vs **11** GitHub-main `block.json` files) remains a separate **unresolved source provenance issue**, not remediated by this skill audit.

## Remaining acceptance work

1. Run `python3 research/tfv-adapted-skills/integration-tests/validate-contracts.py` with `jsonschema>=4.18,<5` in a repository checkout to obtain official Draft 2020-12 verdicts; do not run GitHub Actions merely for documentation.
2. Verify evidence references against actual target site/blog ID, WordPress role and browser screenshots. Schema existence alone cannot authenticate any evidence.
3. After separate staging authorization and live build reconciliation, test seven agent handoffs through an actual secure agent runner, use a disposable WordPress site, and perform real customer-role save/reopen, mobile, keyboard and accessibility checks.

**Governance:** Keep PR #35 open, unmerged. All commits use `[skip ci]`. Do not use these research instructions to grant WordPress permissions or deploy changes.
