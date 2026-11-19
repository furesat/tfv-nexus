# design-plan.json field reference (schema design-plan/2.2)

Create with `scripts/design_plan.py init`, check with `scripts/design_plan.py validate`. Complete example: [examples/design-plan-luxury-hotel.json](../../examples/design-plan-luxury-hotel.json). Do not copy its content; it is a fictional fixture.

| Key | Contents |
|---|---|
| `schema`, `stage`, `mode` | `design-plan/2.2`; PLAN, PROTOTYPE, IMPLEMENTED or RELEASE_CANDIDATE; `standard` or `experimental` |
| `provenance` | `produced_by`, `mode` (single-model-role-procedure, multi-agent, human-team, mixed), `independent_review`, `reviewers[{id,type}]`, `date` |
| `task` | `kind`, `substantial` (false for narrow work), `brief` |
| `purpose.context_tags` | From the RULES.json vocabulary; confirm against the brief |
| `purpose.who.segments[]` | `id`, `description`, `basis`, `needs[{id,need}]`, `barriers[]`, `cultural_context` |
| `purpose.research_questions[]` | Required when every segment is INFERRED |
| `purpose.why.objectives[]` | `id`, `objective`, `metric`, `priority` |
| `purpose.feeling` | `target`, `why_appropriate`, `avoid`, `status: HYPOTHESIS` |
| `purpose.proof[]` | `id`, `asset`, `status` (AVAILABLE, TO_PRODUCE, MISSING, PLACEHOLDER), `supports` |
| `purpose.action` | `primary{action,type}`, `secondary[]`, `offline_alternative` (required for older-adults) |
| `purpose.expression` | `brand_traits[{id,trait,evidence}]` (at least 2), `architecture_idea`, `must_avoid[]` |
| `specialists.active[]` | `id` (see SPECIALIST_ORCHESTRATION), `position`, `evidence_refs[]` |
| `specialists.challenges[]` | `from`, `to` (a specialist, a direction ID such as `D1`, `direction` or `team`), `concern`, `resolution` (ACCEPTED, PARTLY_ACCEPTED, REJECTED, OPEN), `outcome` |
| `evidence.universal_rules_acknowledged` | `{status: APPLIED, note}` for all `*` rules |
| `evidence.rule_ledger[]` | `rule_id`, `status` (APPLIED, ADAPTED, NOT_APPLICABLE, OVERRIDDEN), `note`, and `override_reason` when a contraindicated rule is APPLIED or any rule is OVERRIDDEN. A rule contraindicated in this context, universal ones included, always needs its own entry; ADAPTED is usually right and needs a note of at least 20 characters. A rule pulled in by a broad tag but irrelevant here (R-06 outside luxury) is NOT_APPLICABLE with a note |
Direction wording and string-level axis differences are structural checks, not a semantic originality certificate. If two routes both lead with room/product photography, run a manual pairwise review of the **first visitor decision, proof mechanism, booking-entry timing, information grouping, and emotional mechanism**. `scripts/anti_generic.py --plan` raises `shared-photo-led-mechanism` as a non-blocking REVIEW. Include grayscale wireframes before asserting actual uniqueness.

| `directions[]` | `id`, `name`, `thesis`, `reading_path[]` (at least 4 scene tokens), `hero{medium,geometry}`, `axes{8 keys}`, `nav_labels[]`, `copy_samples[]`, `strengths[]`, `risks[]`, optional `structured_signature` with keys hero_geometry, product_layout, section_flow, spatial_family, font_display, font_body, palette_logic. These are compared by exact value against PORTFOLIO_MEMORY.json, so use that file's vocabulary or the comparison is meaningless |
| `critique{direction_id: {...}}` | composition, visual_rhythm, information_order, imagery, typography, color, interaction, emotional_narrative |
| `selection` | `chosen`, `reasons[]`, `rejected[{id,reason}]`, optional `borrowed[]` |
| `decisions[]` | `id`, `area`, `decision`, `basis[{type,ref}]`: OBJECTIVE→objective id, USER_NEED→need id, BRAND_TRAIT→trait id, EVIDENCE→EV-, R-, legacy or proof id, ARTISTIC_JUDGMENT→`rationale`. Check that the cited record's `do_not_apply_when` does not exclude this case |
| `claims[]` | `id`, `text`, `type`, `source`, `evidence_ref`, `visible_label` |
| `persuasion[]` | `tactic`, `purpose`, `honest_basis` |
| `artifacts[]`, `experiments[]` | Real screenshots, DOM captures, test logs. Experiments carry `status` (PROPOSED, RUNNING, COMPLETED), metric, variants, sample_size, duration_days, method and, only when COMPLETED, result |
| `evaluation[]` | One per criterion: `criterion`, `judgment`, `basis_type`, `evidence_refs[]` (decision IDs, artifact IDs or tool names), `notes`. AUTOMATED_CHECK also names its `tool` (EVALUATION_RUBRIC) |
| `repairs[]` | `id`, `criterion`, `severity`, `weakness`, `proposal`, `status`, `verification{basis_type,tool,evidence_refs,result}`. A repair VERIFIED by AUTOMATED_CHECK names a tool that actually covers the weakness |
| optional `task.fact_labels`, `not_run[]`, `scenes[]`, `typography`, `color` | Fact provenance, open checks and build-handoff drafts (not validated at PLAN stage) |
| `design_memory` | Required for substantial new sites and redesigns. At PLAN stage it is a declared intent checked against the scan; after the build `house_style.py check` verifies it on real HTML. Fields: `status` (SCANNED, BASELINE_ONLY, NOT_RUN), `basis`, `house_traits[]`, `breaks{trait: how}`, `kept{trait: brand reason}` (at most half), `prior_attempts[{design, how_this_differs}]`, optional `owner_directed{traits, source: "USER_GIVEN: ..."}` for style the owner explicitly specified (reported, not counted) |
| `anti_generic.justifications` | `{direction_id: brand-specific reason}` when a formula element is deliberate |

Decision `area` values: composition, information-architecture, typography, color, imagery, conversion, interaction, accessibility, copy, motion, performance. Substantial work traces the first seven.
