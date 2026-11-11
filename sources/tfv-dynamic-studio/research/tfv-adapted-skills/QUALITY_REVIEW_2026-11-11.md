# TFV Adapted AI Skills: Quality Improvement Review

**Date:** 2026-11-11  
**Working branch/PR:** `chore/tfv-block-theme-architect-agent-skill-v1-20261111` / **PR #35**  
**Scope:** **improve the existing seven agent skills**, no eighth skill, no TFV plugin runtime change, no live WordPress writes or PR merge.

## Executive assessment

The initial seven skills were extensive but lacked a common evidence standard and a fully machine-readable contract for the premium Gutenberg pattern agent. Their early Alpine guesthouse integration test covered only 14 positive and 10 injected-negative structural checks; crucially it did not explicitly bind every planned interaction to a component ID.

**Changes made:**
1. New [QUALITY_STANDARD.md](../../skills/QUALITY_STANDARD.md) defines evidence levels E0-E4, a human-reviewed **8-dimension weighted design rubric**, hard release vetoes, and separate client editability/WordPress runtime gates.
2. **Every one of the seven** agent `SKILL.md` guides now has an explicit discipline-specific quality upgrade and links to the shared standard.
3. Premium Gutenberg Pattern Designer now has its own `HANDOFF.schema.json` and `EXAMPLE.json`, making **all seven agent handoff examples machine-checkable**. Historical prose `EXAMPLE.md` is retained for clarity.
4. Added [validate-contracts.py](integration-tests/validate-contracts.py), a **separate offline validator** using `jsonschema>=4.18` Draft 2020-12, cross-document semantic integrity checks, and two negative authorization/staging probes per skill.
5. Improved the Alpine guesthouse fixture with explicit `component_id` on every interaction; added uniqueness, reference existence and interaction/block ownership checks to `verify.mjs`.
6. Four new negative checks detect duplicate route, duplicate component, orphan interaction and an interaction attached to the wrong block.

## Actual checks executed within this conversation

| Check | Result | Meaning |
| --- | --- | --- |
| Seven JSON examples vs their schema contracts | **7/7 passed** | Structural/conditional schema *subset* validator executed over actual GitHub-fetched JSON |
| False `STAGING_VALIDATED` or equivalent claims | **7/7 rejected** | A negative mutation was applied to each example |
| False permission/approval grants | **7/7 rejected** | A second negative mutation was applied to each example |
| Expanded seven-role synthetic site checks | **18/18 passed** | Real registered block names/attributes from dated read-only snapshot plus route, component, role and design checks |
| Injected site contract faults | **14/14 detected** | Invalid block, edit owner, route, contrast, markup, invented tests/approval/media, nested block, motion, duplicate keys and orphan/mismatched interactions |
| New Python Draft 2020-12 strict runner | **ADDED, NOT_EXECUTED** | Script committed as a future reproducible test; formal engine was not invoked on the actual GitHub files in this session |
| Actual independent installed AI agents | **NOT_RUN** | These are still source-only instructions |
| Customer role Gutenberg editing / save / reopen | **NOT_RUN** | No staging site with test-user role was used |
| Human-rated visual screenshots | **NOT_RUN** | No generated site screenshot, so no invented 90+ quality score |
| Plugin/source build provenance | **UNRESOLVED** | Dated live snapshot registered 34 TFV blocks versus 11 source definitions on GitHub main |

**Important accuracy:** The 18/18 and 14/14 checks were executed by the conversation's JS checker against GitHub-fetched fixture/snapshot. The committed Node `verify.mjs` has equivalent new checks but has **not** been separately run from a checked-out repository on a terminal. The committed Python strict schema runner likewise has **not** been executed on a checkout. These files are reproducibility tooling, not current test-result logs.

## Design quality definition

The new shared [quality standard](../../skills/QUALITY_STANDARD.md) reviews distinct brand specificity, type hierarchy, layout composition, real/licensed art direction, visitor journey, responsive finish, accessibility and content/localization. It sets a proposed target **90/100 for human-reviewed staged design with no dimension below 3/4**.

That score is intentionally **not generated** for the synthetic site or these written skills. It must be supported by real assets, measurements, multi-viewport screenshots and reviewer evidence. It is separate from the TFV `audit-editability` 0-100 target and from real user-role Gutenberg editing tests.

## Per-skill upgrade inventory

| Agent skill | Quality reinforcement |
| --- | --- |
| Creative Art Director | Two materially different concepts, specific client identity, truthful image sourcing and mobile art direction |
| Block Theme Architect | Actual TFV token/font validity, locale glyphs, measured contrast, theme/global override priority and client role |
| Premium Gutenberg Pattern Designer | **New schema + JSON example**, exact block trees, property-to-UI edit-owner and publish-blocking missing controls |
| Native Interactive Block Architect | 0/1/N states, keyboard/touch/focus, reduced-motion, no-JS, SSR and live registry vs stale source distinction |
| Premium Experience Architect | Unique route/component IDs, interaction ownership, CTA integrity, real backend semantics and valid site language |
| Customer Editability Auditor | Real customer role proof, editor save/reopen, media/ALT, navigation roles and independent audit score |
| Full-Capability Operator | Actual identity/permission verification, scoped owner authority, backups/audit and no false completion reports |

## Remaining risks and concrete next gates

**P1:** The source/runtime mismatch must be resolved without downgrading live code. A shared 0.8.1 label is not proof of matching build bytes; trace live plugin artifact commit and align source/deployment manifest.

**P1:** The skills are not installed or routed in an AI agent runner. Until authorized integration, this work improves *specification quality*, not realized automated website quality.

**P1:** No customer role has performed a real Gutenberg change/save/reopen cycle, so "100% editable" is **not verified** despite detailed UI mappings and high static audit targets.

**P2:** Design originality and mobile visual polish cannot be established from a JSON example. Execute an actual isolated staging build and human/screenshot-reviewed rubric after an owner-approved integration.

**Reproduction when a repo checkout is available** (no live API writes):
```bash
node research/tfv-adapted-skills/integration-tests/verify.mjs
python3 -m pip install 'jsonschema>=4.18,<5'
python3 research/tfv-adapted-skills/integration-tests/validate-contracts.py
```

No new GitHub Actions were requested and all documentation/test commits include `[skip ci]`. **Leave PR #35 unmerged.**
