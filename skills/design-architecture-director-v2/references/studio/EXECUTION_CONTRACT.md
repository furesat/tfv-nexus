# V2.1 execution contract

Apply this contract on every invocation, for every business and platform. A beautiful first draft is useful; it is not a verified release. The contract coordinates existing design expertise rather than replacing it with a generic template.

## 1. Establish the job before visual choices
Record task kind (`new-site`, `redesign`, `repair`, `audit`, `typography`, `color`, `interaction`), platform, actual languages, business facts, user job, desired feeling, truthful proof, critical action and capabilities available. Label facts as user-given, observed, inferred, concept-only or unknown. Never turn a fictional scene into property proof.

Run `scripts/run_studio.py route --task 'brief' --kind new-site --target static`. Read only its three `read_first` files initially; open role references as decisions require them. Full new sites and broad audits activate all eleven manifest handoff roles (the route's `team` list), which own implementation evidence. The fourteen specialist perspectives of the 2.2 design plan (the route's `specialists` list) map onto them (references/intelligence/SPECIALIST_ORCHESTRATION.md): plan with the fourteen, record build handoffs with the eleven. Narrow repairs preserve identity and activate only relevant roles; explicit requested roles are additive. Gasthaus, Weingut and Weinstube are hospitality context, not just the word hotel.

Create a per-project manifest using `scripts/studio.py init`; use unique real run ID and author, actual source files, actual languages and target URL. Start with existing source or a clearly named concept artifact. Never overwrite another project's manifest. The global Skill is not the project manifest.

## 2. Establish feeling, proof and three structures for new sites
At PLAN stage (design-plan.json) the purpose brief, directions, critique, selection and traced decisions are required. Scenes, grayscale storyboards, the twelve-font and three-colour handoffs and `considered_27` may be drafted in the plan's optional `scenes`, `typography` and `color` keys, and become required in the manifest at build handoff.

Before colors/fonts, specify the emotional transformation as a hypothesis and at least five scenes: visitor question, desired feeling, tangible proof, leading medium, useful action and headline mode. Compare three genuinely different full-page reading paths and grayscale storyboards. Include one single-family option and one non-text-led hero. Record two concrete reasons for rejecting alternatives. Do not invent three alternatives after implementation and call them earlier work.

Use Image Art Direction, typography diversity, palette intelligence and narrative references progressively. Preserve all 77 source notes, 104-font seed, 9,216 palette candidates and Cloud methods, but query rather than read every catalog. Consult at most six relevant source notes per question; expand only to answer a specific unresolved decision. `considered_27` is an applicability ledger for new-site/redesign, not a requirement to read all 27 articles. It is not required for a small repair or audit.

## 3. Build decisions, not role names
Each active specialist records recommendation, reason, tradeoff, actual evidence IDs and implementation anchors. Master resolves tensions; Quality Challenger records the strongest plausible failure. `DONE` requires real outputs. A one-line claim such as “Type Director: Fraunces” is insufficient.

Map meaningful decisions to actual HTML/CSS/JS anchors or native block paths: typography composition, image crop, CTA position, scene sequence, contrast tokens, focus behavior. Preserve reusable tokens and components without reusing the same composition for every brand.

Full-site handoffs must include:
- Typography: twelve candidate families across four construction classes, three different role systems, chosen weights, licensing and glyph specimens in the project's actual locales (for example DE/TR, DE/IT or NL/EN), or honest NOT_RUN.
- Color: three different color architectures, chosen evidence anchor and semantic tokens; actual foreground/background tests, not a color-emotion guarantee.
- Images: per-scene role, subject/light/framing, desktop/mobile focal point, rights state and actual loading check.
- Originality: compare reading path, geometry, scale, headline roles, media rhythm and card use against current portfolio evidence; use Design Memory protocol.
- UX: working critical action and truthful loading/empty/error/success/close/recovery states. Demo is acceptable when explicitly requested; never substitute it for a promised real transaction.

## 4. Verify the implementation, then judge the experience
Seal all owned target source files with `studio.py seal-source` after the build. Include local linked CSS/JS and platform exports, not only the HTML entrypoint. Record real artifacts with `studio.py evidence`; do not synthesize browser logs from source inspection.

The verifier follows literal CSS imports/URLs and JavaScript module imports recursively. For bundlers, bare packages, generated routes or dynamic import expressions, explicitly include owned source/build files and dependency locks; static discovery is not a complete framework dependency graph. For multiple pages/locales, declare the actual project.routes inventory and collect the required cases for each route.

Run `scripts/site_qa.py` for source checks and the existing composition/icon scanners. Use the host's authorized browser for actual renders and interaction. Collect the cases in BROWSER_PROTOCOL.md. Tool availability does not prove a test ran; an unsupported test is NOT_RUN.

Then review the actual full-page screens: can the visitor recognize the place/product, understand the offer, feel the intended atmosphere and complete the task? Record concrete observations and objections, not only adjectives or a checklist. With one model label the mode `self-critique`; do not claim independent review. Separate real independent/human review only when performed.

## 5. Repair, invalidate and recheck
For each finding record severity, evidence, affected decision/scene and smallest useful change. Preserve good identity. Repair verified P0/P1 problems; fix P2 or explicitly accept with a reason and scope. Major redesign and publishing follow the user's authorization, not a blanket invented approval flow.

Any source change invalidates prior successful checks. Reseal sources, preserve prior evidence as history, rerun affected tests and required release cases. Stop when the user's outcome is achieved and required checks pass. If capabilities/assets prevent completion, deliver the best concrete prototype plus exact pending items; do not loop indefinitely or claim success.

## 6. Deliver an honest state
Run `python3 scripts/validate_studio_manifest.py --input design-manifest.json --workspace PROJECT_ROOT` and inspect `release_status`, not only the exit code. Add `--require-ready` for a release gate. `valid_manifest=true` can coexist with REVIEW_ONLY when tests are NOT_RUN.

Deliver the site/artifact, compact decision summary, tested/pending items and project manifest. READY_FOR_OWNER_APPROVAL requires all applicable checks, DONE handoffs and no unresolved blockers; it is never permission to deploy. Technical integrity is not proof of beauty, emotion, legal rights, independent execution or increased sales. Existing research/reference instructions guide craft; this V2.1 execution contract controls workflow when older examples conflict.
