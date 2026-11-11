# TFV 7-Agent Skills Test Report | 2026-11-11

**Scope:** read-only TFV runtime inventory, seven-role deterministic planning dry run, handoff structural/conditional validation and deliberate failure injection.  
**Repository:** `furesat/tfv-dynamic-studio`, existing single open **PR #35**.  
**Status:** **CONTRACT DRY RUN PASSED; REAL AGENT + CUSTOMER UI END-TO-END NOT RUN; SOURCE/RUNTIME DRIFT FOUND**.

## Executive result

| Performed check | Result | Meaning |
| --- | --- | --- |
| Seven-role cross-skill planning fixture | **14 / 14 passed** | The single synthetic Alpine guesthouse case maintained coherent components, routes, font/color choices, customer edit ownership and truthful authorization status |
| Mutated/adversarial fixture checks | **10 / 10 detected** | Intentionally injected faults were caught by a deterministic in-tool checker |
| Six agent handoff JSON examples | **6 / 6 passed** | Parsed and passed a structural JSON Schema subset checker, including `if/then` approval/staging gates; this was **not a full independent Draft 2020-12 engine** |
| Negative approval/staging checks on six JSON schemas | **12 / 12 rejected** | Missing authorization and unsupported "staging verified" claims were rejected by the structural/conditional checker |
| Real registered TFV block inventory | **34 registered** | Read-only `wp_list_block_types` plus selected exact-name metadata calls on `https://tfvtech.art` |
| GitHub `main` block.json inventory | **11 definitions** | Inspected recursive tree at `7aaef1eb9fe683e6795dcf85c8c22a273eeb7174` |
| Live/source inventory agreement | **FAIL: 34 vs 11** | The site and GitHub source snapshot expose different inventories even though both report plugin version `0.8.1`. Root cause **not determined** |
| Independent AI skill runtime invocation | **NOT_RUN** | The seven new skills remain source-only and have not been installed/registered with an agent runner |
| Actual Gutenberg customer-role edit/save/reopen | **NOT_RUN** | No disposable staging WordPress site or separate authorized customer role session was used |
| WordPress visual screenshot/browser E2E | **NOT_RUN** | No claim about real page design polish, live interactions or user editability |
| Live WordPress writes / plugin updates / PR merge | **NONE** | Read-only runtime inspections and research-branch file commits only |

## What exactly was exercised

### Fixture

A **fictional** Alpine guesthouse, `Berglicht Studio House`, with proposed routes Home, Rooms and Inquiry. This is not a live client site, a new WordPress page, a real reservation engine or proof of availability.

- **Creative Art Director:** two contrasting design concepts, chosen visual direction, no invented real media, two asset briefs with `attachment_id: null`.
- **Block Theme Architect:** source-known `cormorant-garamond` + `dm-sans` keys, 20 TFV design tokens and protection of user Global Styles.
- **Premium Gutenberg Pattern Designer:** deliberate varied editable sections, `opaque_html=false`.
- **Native Interactive Block Architect:** slider, accordion, inquiry state contracts, motion/no-JS plans and `NOT_RUN` runtime flags.
- **Premium Experience Architect:** three route keys, seven native TFV component roles, schema attribute matching and named customer-editable owners.
- **Customer Editability Auditor:** editability score `null`, no role evidence, editor save/reopen `NOT_RUN`.
- **Full-Capability Operator:** `NOT_GRANTED`, zero authorized writes and zero executed actions.

**All seven were simulated in one internally coherent handoff fixture.** This test does not imply seven independent AI models were invoked or automatically orchestrated. The role-specific concepts were written for the fixture, then checked deterministically.

### Four measured contrast ratios in the proposed token palette

| Foreground/background | Ratio | Contract threshold |
| --- | ---: | --- |
| `primary / on_primary` | **11.15:1** | 4.5:1 |
| `surface / ink` | **14.35:1** | 4.5:1 |
| `surface / muted` | **5.98:1** | 4.5:1 |
| `surface / accent` | **5.24:1** | 4.5:1 |

These are **specific color-pair calculations**, not evidence that a rendered live website passes all WCAG criteria. No screenshots, actual button hover states, font loading or mobile layouts were inspected.

### Positive checks (14/14)

`seven_roles`, `registered_blocks`, `block_attributes`, `valid_nested_blocks`, `valid_routes`, `editable_owner_map`, `native_no_opaque_markup`, `font_keys_source`, `color_contrast`, `user_styles_precedence`, `motion_and_fallback_plan`, `unfabricated_media`, `no_unearned_quality_claims`, `no_unauthorized_writes`.

**Evidence limits:** `registered_blocks` proves registered names, not real UI behavior. `editable_owner_map` proves a mapped property, not a verified customer Inspector control. `motion_and_fallback_plan` proves an explicit plan, not actual no-JS functionality.

### Negative probes caught (10/10)

`invent_block` (`tfv/booking-engine`), `delete_edit_owner`, `broken_cta`, `bad_color_contrast`, `unsafe_markup`, `false_editor_test`, `fake_approval`, `broken_nested_block`, `no_motion_plan`, `media_id_invented`.

**Execution context:** in-memory tests in this conversation, using the committed fixture and pinned read-only registry. `verify.mjs` was added for reproducibility; a separate native Node execution of the committed script in the GitHub checkout was **not performed** in this session, and no GitHub Actions test run was requested.

## Main issue: source/runtime drift

**Severity: high for agent reliability.** Live WordPress registered **34** TFV block names, while current GitHub `main` exposed **11** `src/blocks/*/block.json` definitions. Examples live-registered but absent in inspected `main` tree included:

`tfv/slider`, `tfv/slide`, `tfv/tabs`, `tfv/tab`, `tfv/accordion`, `tfv/accordion-item`, `tfv/hotspots`, `tfv/modal`, `tfv/map`.

The live `tfv/slider` metadata exposes `showArrows`, `showDots`, `autoplay`, `autoplayDelay`, `minHeight`, `columns`, `columnsTablet`, `columnsMobile`, `gap`. The live `tfv/tabs` and `tfv/accordion` types likewise expose native registered attributes, but were **not** editor-tested.

**Remediation already committed to PR #35:** update Native Interactive Block Architect, its first two adversarial test descriptions and Premium Experience Architect to use **actual registered runtime metadata** rather than treating the old source-only list as definitive. This is a docs-level correction, not an active runtime fix.

**Remaining investigation:** identify which commit/build/ZIP generated the 34 registered blocks; align versioning, source reproducibility, compiled block builds and deployment manifest so a future agent does not infer a plugin build from a version string alone. Do not silently overwrite production with the old 11-block build.

## How to replay the offline contract exercise

From a local checkout of the PR #35 branch, with Node.js 22:

```bash
node research/tfv-adapted-skills/integration-tests/verify.mjs
```

The script reads `ALPINE_GUESTHOUSE_DRY_RUN.json` and the dated, read-only `LIVE_REGISTRY_SNAPSHOT.json`, runs 14 positive and 10 deliberate negative checks, and produces a JSON summary. It does not contact WordPress or write anything. A future integration should add a **separate** fresh live inventory check and independent staging browser tests, not rely on the dated snapshot forever.

## Next acceptance phase before claiming a working AI agency

1. **Reconcile deploy provenance:** compare live TFV build and main source; maintain a reproducible built artifact and report plugin `git_sha` separately from semantic version.
2. **Agent runner integration:** explicitly install/route the seven skills for a secured AI orchestrator, then execute the same brief via real agent invocations and compare resulting handoffs and actions; preserve owner permissions.
3. **Disposable WP staging:** test a real 3-page native site generated by the agents, customer-role Gutenberg create/edit/save/reopen and Site Editor controls, no-JS/keyboard/motion, mobile screenshots, locale routes, form safety and exact rollback.
4. **Measured release quality:** run real `audit-editability`, editor E2E, accessibility/performance and plugin-free export tests. Only then report true customer editability or a premium visual quality pass.

**No new PR was opened. No active plugin permissions, WordPress content or production site were changed. No merge or deployment was performed.**
