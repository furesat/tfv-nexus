# TFV Adapted Skills Lab

**Stage (0.10.0): integrated.** The seven skills and the shared quality standard moved to [`skills/`](../../skills/) and ship in the plugin. `TFV\Studio\Skills` selects them per task (`tfv-studio/select-skills`), `TFV\Studio\Skill_Runs` validates every handoff against its schema and against the site (`submit-skill-handoff`), and `tests/php/test-skills.php` covers selection, schemas, handoffs, injection, permissions, multisite isolation and recovery. This folder keeps the review history, the quality reviews and the offline contract tests (`integration-tests/`), which now read the schemas from `skills/`. A skill never grants permissions; merging, publishing and deployment still need the owner.

## Quality improvement phase (2026-11-11)

**No new skill added. All seven existing skills were strengthened.**

- [Shared 8-dimensional premium design quality standard, evidence and launch blockers](../../skills/QUALITY_STANDARD.md).
- [Quality improvement review and honest test results](QUALITY_REVIEW_2026-11-11.md).
- [Second quality audit](QUALITY_REVIEW_ROUND2_2026-11-11.md): five evidence envelopes, stronger customer-role target validation, operator DONE/authorization consistency, and a correction to the test runner's approval probe.

- [Reproducible seven-role planning checks](integration-tests/verify.mjs): expanded to **18** deterministic positive and **14** deliberate negative contract cases; executed against the GitHub-fetched synthetic fixture in this conversation.
- [Strict offline Draft 2020-12 validator](integration-tests/validate-contracts.py): covers **7** handoff schemas and now defines **21** negative probes (staging, approval, fabricated evidence). This Python runner is committed **but not executed from a checkout**; seven examples and 14 refined negative probes were tested using a structural/conditional verifier against fetched GitHub content. The Python runner was committed but **not executed in a local checkout** in this session; a structural subset of all 7 GitHub-fetched contracts was exercised and passed.

A design **90/100** is a proposed future *human-rated screenshot-based design* threshold, **not** a measured score today; TFV `audit-editability` 100 is an independent static target, **not** real customer-role editing proof.

## First conversion: Premium Gutenberg Pattern Designer v0.1.0

- **Instructions:** [SKILL.md](../../skills/premium-gutenberg-pattern-designer/SKILL.md)
- **Adversarial acceptance scenarios:** [EVALS.md](../../skills/premium-gutenberg-pattern-designer/EVALS.md)
- **Concrete, non-publishable example:** [EXAMPLE.md](../../skills/premium-gutenberg-pattern-designer/EXAMPLE.md)
- **Status:** `ADAPTED_REFERENCE_ONLY`. No code or WordPress changes; runtime tests not run.
- **Purpose:** combine distinctive premium design direction with strict native-block planning, token/attribute editing, editable media, mobile settings, proper Multisite ownership and separate portability checks.

### Source provenance

This is an **independently written TFV adaptation** of concepts from:
- WordPress `wp-patterns`: [pinned research source](../wordpress-agent-skills/skills/wp-patterns/SKILL.md), source commit `7374e6f1c913b3b02b25465d266d9c0e0a04fc96` (GPL-2.0-or-later).
- Anthropic `frontend-design`: [pinned research source](../anthropic-skills/skills/frontend-design/SKILL.md), source commit `2c5958ecac7cee2b583967a2c4981d0f4a75c579` (see its own license and third-party notices).

No upstream scripts or verbatim instructions were imported as an executable module. **Do not copy upstream implementations** without separately checking license compatibility, provenance and security.

### TFV guardrails

`AGENTS.md` + `docs/platform/AGENTS.md` + `includes/ai-guide.md` override proposals in these draft files. User-visible Gutenberg editability, high quality, correct media IDs/alt, separate language sites, read-only default, non-invented verification and human publishing approval are mandatory. The skill's claimed alignment is a **design specification**, not proof of a WordPress live-score 100 or independent plugin-free operation.

## Agent-specific conversions in this one working PR

These seven adaptations are **agent workflows**, not customer-facing plugin tools. AI agents author plans and QA records. Customers edit WordPress Gutenberg and Site Editor where their actual role permits.

| Converted agent skill | Agent purpose | Files |
| --- | --- | --- |
| [Premium Gutenberg Pattern Designer](../../skills/premium-gutenberg-pattern-designer/SKILL.md) | Premium page/section planning with editor-editable block mapping | [Guidance](../../skills/premium-gutenberg-pattern-designer/SKILL.md), [tests](../../skills/premium-gutenberg-pattern-designer/EVALS.md), [agent handoff schema](../../skills/premium-gutenberg-pattern-designer/HANDOFF.schema.json), [JSON example](../../skills/premium-gutenberg-pattern-designer/EXAMPLE.json), [narrative example](../../skills/premium-gutenberg-pattern-designer/EXAMPLE.md) |
| [Block Theme Architect](../../skills/block-theme-architect/SKILL.md) | Premium theme.json, token and Global Styles design without overriding customer changes | [Guidance](../../skills/block-theme-architect/SKILL.md), [tests](../../skills/block-theme-architect/EVALS.md), [agent handoff schema](../../skills/block-theme-architect/HANDOFF.schema.json), [example](../../skills/block-theme-architect/EXAMPLE.json) |
| [Customer Editability Auditor](../../skills/customer-editability-auditor/SKILL.md) | Agent QA: static risk check plus separate authorized customer-role edit/save/reopen proof | [Guidance](../../skills/customer-editability-auditor/SKILL.md), [tests](../../skills/customer-editability-auditor/EVALS.md), [agent report schema](../../skills/customer-editability-auditor/REPORT.schema.json), [example](../../skills/customer-editability-auditor/EXAMPLE.json) |
| [Native Interactive Block Architect](../../skills/native-interactive-block-architect/SKILL.md) | Agent plans accessible, mobile-safe and genuinely editable native interactions. Confirms installed blocks instead of inventing them | [Guidance](../../skills/native-interactive-block-architect/SKILL.md), [tests](../../skills/native-interactive-block-architect/EVALS.md), [agent handoff schema](../../skills/native-interactive-block-architect/HANDOFF.schema.json), [example](../../skills/native-interactive-block-architect/EXAMPLE.json) |
| [Full-Capability Operator](../../skills/full-capability-operator/SKILL.md) | AI agent can plan and, when separately connected/approved, operate all TFV, WordPress, Multisite, GitHub and deployment domains with real verified capabilities | [Guidance](../../skills/full-capability-operator/SKILL.md), [22 evaluations](../../skills/full-capability-operator/EVALS.md), [agent authorization schema](../../skills/full-capability-operator/HANDOFF.schema.json), [example](../../skills/full-capability-operator/EXAMPLE.json) |
| [Creative Art Director](../../skills/creative-art-director/SKILL.md) | Original client-specific visual philosophy, brand identity, image briefs and editorial page sequencing, routed into editable Gutenberg and TFV tokens | [Guidance](../../skills/creative-art-director/SKILL.md), [24 evaluations](../../skills/creative-art-director/EVALS.md), [agent design handoff](../../skills/creative-art-director/HANDOFF.schema.json), [example](../../skills/creative-art-director/EXAMPLE.json) |
| [Premium Experience Architect](../../skills/premium-experience-architect/SKILL.md) | AI plans complex premium multi-page journeys and native Gutenberg/TFV component architecture, adapting Claude web-artifacts-builder without opaque React/HTML embedding | [Guidance](../../skills/premium-experience-architect/SKILL.md), [24 evaluations](../../skills/premium-experience-architect/EVALS.md), [agent experience handoff](../../skills/premium-experience-architect/HANDOFF.schema.json), [example](../../skills/premium-experience-architect/EXAMPLE.json) |

## Seven-agent integration test: executed dry run (2026-11-11)

- [Test results and known limitations](integration-tests/TEST_REPORT_2026-11-11.md): **14/14** positive planning checks, **10/10** injected failures detected, **6/6** structured JSON examples parsed/checked.
- [Re-run the offline Node checks](integration-tests/verify.mjs) against the [fictional hotel handoff](integration-tests/ALPINE_GUESTHOUSE_DRY_RUN.json) and [read-only actual WordPress registry snapshot](integration-tests/LIVE_REGISTRY_SNAPSHOT.json).
- **High-priority finding:** checked live WordPress registered **34** TFV blocks versus only **11** block.json files in current GitHub main, despite matching version label 0.8.1. Do not infer runtime support from only the older source tree or downgrade live code to "fix" the discrepancy.
- **Not tested:** independent installed AI agent execution, actual staging WordPress build, editor save/reopen with a customer role, production changes and visual/browser E2E. These remain `NOT_RUN`.

**AI authority design:** Full operational *capability coverage* is the goal; actual WordPress/GitHub/production authority requires connected authenticated identities and scoped owner approval. An adapted Markdown skill never itself grants privileges. Customer visual editing roles are separate from the AI operator identity.

**Work policy:** Maintain **PR #35** as the only open agent-skills conversion PR. PR #34 was closed after its files were copied into #35 with matching blob SHA. Do **not** auto-merge, activate skills, install new agents, or deploy WordPress. Docs-only updates use `[skip ci]` while adaptation is intentionally non-integrated.

**Seventh conversion complete as an agent specification:** Premium Experience Architect adapts the *composition, state and validation workflow* from Claude `web-artifacts-builder`, not its bundled React/Vite/Tailwind or standalone HTML artifact. Source-level native Gutenberg/TFV mappings, a typed architecture handoff and 24 new adversarial cases are included. **Seven agent skills and 144 written test scenarios** are now in PR #35. Real agent benchmarks and WordPress browser tests remain NOT_RUN. Future skill conversions continue in this one PR until the owner requests otherwise.

No roadmap entry authorizes merging, runtime integration or a production deployment.
