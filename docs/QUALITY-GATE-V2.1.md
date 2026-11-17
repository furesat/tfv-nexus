# TFV Studio Quality Gate | Evidence-bound release readiness

## What changed

Skill runs now report `ready=true` only if every selected handoff was accepted, measured editability is 100, real customer-role edit/save/reopen is `PASS`, and the Visual QA Director's accepted result is an evidence-reviewed `RELEASE_GATE` with `READY_FOR_OWNER_APPROVAL` and no unresolved P0/P1 issue.

This readiness result is **not** permission to publish, merge, install or deploy. Publishing still uses owner-scoped approval, previews, backups and rollback procedures.

## WordPress screenshot evidence

For the final Visual QA gate, every `verification.screenshots[*].ref` must identify a real image attached to **the current WordPress site**:

```json
{"viewport": 375, "ref": "wp-media:123"}
```

The server verifies the attachment is an image, has an existing readable backing file and decoded width equals the claimed viewport. Store both a mobile screenshot (<=375 px) and desktop screenshot (>=1024 px). Arbitrary paths, HTTP URLs and fabricated labels cannot pass. Until real browser captures are saved in the proper site Media Library, keep the release verdict `BLOCKED` or `ITERATE`, and report `NOT_RUN` where appropriate.

**Limitation:** File existence and dimensions do not cryptographically prove that a screenshot came from an independent browser run. The existing `browser_test_run_id` remains a claim unless bound to a trusted test runner. Human/authorized browser review and the separate customer-role WordPress test are still mandatory. Independent attested capture receipts are a future enhancement, not a current feature.

## Test cases

The WordPress skill regression now injects invented screenshot paths and verifies the server rejects them. It also asserts that a measured editability score alone cannot make a run release-ready.

For the separate portable ChatGPT skill ZIP, V2.1 adds local file SHA-256, site/run identity, image decoding, structural and Visual DNA portfolio checks and 22 fault-injection tests. That portable Python validator is **not automatically installed into Nexus** by this PR.

## Safety and compatibility

No website content or active WordPress installation is modified by this PR. Existing first-pass reviews stay valid; only an unverified final release readiness claim becomes stricter. The WordPress local tests and target staging QA should be completed before deploying this plugin update.
