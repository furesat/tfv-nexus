## 1.0.3 | The gates must actually run; dark pages are not cream pages

- **SKILL.md section 0, "Run the gates; never publish on NOT_RUN".**
  - Readable skill files must be copied into the working directory and run.
  - The release checks are listed by name, and choosing only the passing ones does not count as a run.
  - Any NOT_RUN or BLOCKED check means BLOCKED: no publish, no gallery entry.
  - `owner_directed` only when the owner literally asked.
  - Found in the ARCANA run: the site was published after its report said the validators "cannot be executed", yet the same runtime runs Python 3.13. A later run executed only `contrast.py`, `site_qa.py` and the typography check, and never ran the five originality and ethics checks it was asked for.
- **`scripts/mars_check.py`: one command, every gate, no blank rows.** It runs the plan, originality, world-default, house-style, promise, icon, dark-pattern, landing-formula, missing-file and image checks, a desktop/mobile browser probe and the VIRE release gate. Every row ends PASS, FAIL or BLOCKED with a reason, and a crashed check counts as BLOCKED. It writes `mars-report.md/.json`. Only `RELEASE_OK` may be published. It runs by absolute path from a read-only skill folder, and without Playwright it accepts `browser_probe.js` JSON from the host browser (`--probe`).
  - Found in the THALORA run (MARS 1.0.2, 2026-11-24). The agent's report left four of six result cells empty, VIRE was NOT_RUN and the other validators "did not finish". It held the site back correctly, but no gate gave it a result it could act on.
- **Craft floor: MARS no longer rewards underdesign** (`scripts/craft_floor.py`, SKILL.md section 0.1). Every earlier gate checked what must not be on a page, so a bare page passed them all. Rendered measurements of the 38-design FuresArt portfolio showed the MARS-era sites below the lower quartile of the earlier work: half as deep, flatter type, almost nothing layered or drawn, thin copy. Nachklang measured 4.8 screens, type ratio 6.4, 1 layered section, 0 drawn pieces and 280 words.
  - The floor measures 7 axes in the browser: depth ≥ 6 screens, ≥ 7 sections, ≥ 14 text sizes, type ratio ≥ 10, ≥ 3 layered sections, ≥ 4 drawn SVG/canvas/video pieces and ≥ 350 words.
  - 3 or more axes below the floor: FAIL `UNDERDESIGNED`. 2 axes: REVIEW. Each axis names its fix.
  - On the portfolio, 23 designs pass and 7 are flagged REVIEW. All 4 MARS-era sites fail: Nachklang, Fırın Yıldız, XXI Studio 223 and Falte Wien.
  - `plan.signature_moment` (idea + selector) is required and must exist on the page.
  - Song studies, posters and manifestos may use `craft.mode: art_piece`, but only with the owner's words. Type range, layering and drawing still count.
  - SKILL.md 0.1 pairs every banned default with what to build instead, asks for specifics over mood lines, and asks for effort on the page rather than the paperwork.
  - `browser_probe.js` now returns `craft`. `mars_check.py` adds the "Craft floor" row (13 checks).
- **Images that cannot be saved** (SKILL.md section 0). When a generator's output cannot be downloaded (THALORA: Cloudflare images, DNS), mark the placeholders `data-mars-placeholder`, set `images.status: "pending"` with the reason, and ask the owner to attach the files. The check then reports `BLOCKED: IMAGES_PENDING`, so drawings can no longer ship as the finished site. `design_plan.py init` now writes `images: pending`.
- **Fix, `global_style.py`:** when the page background cannot be resolved, only colours used as a background count towards `cream-paper-background` (background declarations, `--bg/--paper/--canvas/--surface/--cream` variables). ARCANA, a dark page with cream text, was wrongly flagged as cream paper and, through it, forest green. ARCANA still fails, now on 6 correct traits.

## 1.0.2 | Global originality: the world's AI default, the portfolio and the plan's own promises

Found by a real 1.0.1 run (Fırın Yıldız, 2026-11-20). It passed every check that was run and was published. But STAR's own house-style scan fails it, and it stacks nine "tasteful default" AI traits: cream paper, Fraunces + DM Sans, clay accent, italic headline word, eyebrows, ticker, 01/02 markers and "A · B · C" strings. Its plan promised to remove three house traits that the site still shows. A scan of the 37-design FuresArt portfolio finds the same second-wave defaults in 35 designs.

- **New global rule** ([references/studio/GLOBAL_ORIGINALITY.md](references/studio/GLOBAL_ORIGINALITY.md)). Originality is now checked against the world's AI default, the portfolio and the plan's own promises.
- **`references/studio/GLOBAL_AI_STYLE_BASELINE_2026_11_20.json`**: 25 traits in two waves, each tied to sources. The sources are two peer-reviewed homogenisation studies (Doshi & Hauser 2024; Anderson et al. 2024), The New Yorker's "Claude aesthetic" reporting, practitioner catalogues, a community-comment analysis and a 2,190-site font count.
- **`scripts/global_style.py list|check`** detects those traits in built HTML/CSS/JS. 6 or more distinct defaults, or 4 or more from one wave, FAIL; 3 to 5 are a review trigger. Traits kept with a brand reason in `originality.kept_common_traits` are not counted.
- **`house_style.py check`** now also fails a font used in 30% or more of the portfolio (`portfolio-overused-font`). An owner-directed `font:<name>` is exempt.
- **`plan.originality.source_motifs`** (`scripts/originality.py`): at least one visual idea traced to a specific, cited source outside design trends, and at least one for typography, colour or composition. Galleries, trend lists and AI-slop articles are rejected as sources. `design_plan.py init` writes the register. Validation errors when the register exists and warns when it is missing.
- **Release gate** now blocks on four new codes:
  - `GLOBAL_AI_STYLE`
  - `HOUSE_STYLE` (`--portfolio PATH`, or `design_memory.portfolio_root`, else the bundled baseline)
  - `BROKEN_PROMISE` (a `design_memory.breaks` trait still present)
  - `SOURCE_MOTIF_MISSING`
- **Fixtures and tests.** `examples/adversarial/firin-yildiz/` is the real failing site. `examples/design-plan-luxury-hotel.json` gains a sourced Plätte composition motif. New tests are in `scripts/test_originality_102.py`.

Limits: these are source checks against a dated, researched snapshot. They cannot see images, judge beauty, prove a source was read or know every tool's current default. Refresh the baseline at least every six months.

## 1.0.1 | Gates that fake evidence can no longer open

Found in a hostile end-to-end test on 2026-11-20: a flat-colour "artboard", a blind review copied from the intention, lorem-ipsum rationale and a "screenshot" that was the artboard itself reached `release: PASS`, and the release gate never looked at the site that shipped.

- **Release is bound to the reviewed site.** `review` records the site source hash; `gate --phase release` fails with `SITE_CHANGED_AFTER_REVIEW` when the source differs, and now runs the dark-pattern scan (`DARK_PATTERN`) and the HTML formula scan (`GENERIC_TEMPLATE`) on every HTML file. A plan justification for the chosen direction (`anti_generic.justifications`) still downgrades the formula finding.
- **Blank images refused.** `attach` and `compare` reject single-colour, gradient-only or detail-free images (`ARTBOARD_BLANK_OR_FLAT`, `SCREENSHOT_BLANK_OR_FLAT`). A one-word minimal page is still accepted.
- **The artboard is not a screenshot.** `compare` refuses a capture that is the reference file or within 0.3% mean pixel difference of it (`SCREENSHOT_IS_THE_ARTBOARD`).
- **Filler is not evidence.** New `scripts/text_quality.py`: lorem ipsum, TODO/TBD/placeholder text and one answer pasted into several fields are rejected in the art-direction register, blind review, VIRE decision and visual review.
- **Blind review must observe, not restate.** `vire.py observe` refuses a review whose distinct words come mostly (55%+) from `first-intuition.json` or that repeats six words of it verbatim (`BLIND_REVIEW_ECHOES_INTUITION`). `learning.json` is never written from filler or echoed observations and now states `evidence_basis: SELF_DECLARED_OBSERVATIONS_NOT_INDEPENDENTLY_VERIFIED`.
- **Built HTML is checked for the AI landing-page formula.** `anti_generic.py --html` reads section class names and repeated section shapes (logo strip, three cards, stats, testimonials, three price tiers, FAQ, CTA band) and compares the order with the formula. Six or more formula sections in order FAIL; three to five are a REVIEW trigger. `--justify` records a brand reason.
- **Plan evaluation entries are all checked.** Criteria outside the eight rubric criteria and a second entry for one criterion are errors, so a fake `USER_TESTED` or `MEASURED_CONVERSION` entry can no longer ride along unchecked.
- **Dark-pattern scan:** a pre-ticked box is judged by its label text (enclosing `<label>`, `<label for>`, or text right after it), not only its attributes; German and Turkish confirmshaming ("Nein danke, ich bezahle lieber mehr", "Hayır, daha fazla ödemeyi tercih ederim") added.
- **Clone defence in German and Turkish.** Task-flow, wireframe, proof and thesis phrases in DE and TR map to the same behaviour codes as English, so a room-first clone written in another language fails like an English one. Other languages stay NOT_VERIFIED.
- 32 regression tests (`scripts/test_gates_101.py`); 28 fail on 1.0.0. Existing tests now use detailed synthetic images (`scripts/fixture_images.py`) and distinct field text.

Limits that remain: every check is a bounded heuristic. A detailed but unrelated image, plausible but invented review text, or a dark pattern phrased outside the listed patterns can still pass. None of this proves beauty, real image generation, a real browser capture or visitor behaviour.

## 1.0.0 | STAR launch (rename of VIRE 2.3.4)

- Public plugin identity: STAR, displayed as STAR 1.0. The internal semantic version is 1.0.0.
- Retains FuresArt Design Director VIRE 2.3.4 Open Possibility, visual intuition, blind review, KEEP/REFINE/REIMAGINE, artboard-to-site visual gates, research, accessibility and all prior checks.
- Installable Agent Skill folder renamed to `star`; historical source directory remains `design-architecture-director-v2` for backwards-compatible source maintenance.
- No new visual constraints, feature removal, WordPress changes or automatic image/browser execution claimed.

## 2.3.4 | Open Possibility without creative option quotas

- Add an open-ended associative design philosophy before the mandatory legacy direction comparison. Three directions remain a validator MINIMUM, never a creative maximum.
- VIRE first-intuition accepts one free-form `vision`, backward-compatible optional typed fields, and optional any-length `possibilities` trails; no fake concept counts or mandatory idea forms.
- Only the selected intuition enters an artboard prompt. Avoid rendering competing potential worlds as a collage.
- Remove arbitrary two-attempt REIMAGINE cap; each deliberate retry still requires concrete visual failure and fresh real image. No automatic creative loop or invented originality/beauty scoring.
- Keep research, all specialist and behavior validators, accessibility, original icons, COPY FREEDOM 2.3.3, visual reference / screenshot repair and truthfulness unchanged.

## 2.3.3 | Creative freedom, public copy hygiene

- No new visual formula, mandatory labels, or forced page structure. Artistic silence is valid.
- Keep internal rationales, QA disclosures, novelty claims, and render provenance in private plan/README/audit rather than visual site metadata.
- Conservatively detect creator/QA phrases leaked into actual HTML and localized page text, without banning genuine poetic triptychs or useful labels.
- Keep all VIRE 2.3.2 KEEP/REFINE/REIMAGINE decisions, blind review, optional-off behavior, source integrity, icon originality and prior validators.
- Specific FuresArt example: AFTER THE DOOR and AFTERIMAGE should drop self-explanatory wave captions, not abandon their visual worlds.

## 2.3.2 | VIRE: Visual Intuition & Reflection Engine

- Preserve full 2.3.2 execution and all 2.2.4 behavior/anti-clone checks.
- Default-on, explicitly toggleable VIRE free first intuition before image, without premature ten-layer aesthetic paperwork.
- Blind review request contains only the actual image; separate reviewer optional and provenance truthful.
- Decisions limited to KEEP / REFINE / REIMAGINE, with evidence and protected concept; reimagine history and bounded loop.
- Full art-direction and real code/visual screenshot QA remain mandatory AFTER accepted visual choice; learning record is not a style preset.
- Full A/B visual evaluation remains NOT_RUN unless both real sites and screenshots exist.

## 2.3.2 | Emotion-First Art Direction + Iterative Visual QA

- Pre-render emotional/aesthetic justification for all ten UI design layers, including typography, microcopy, palette, boxes and interactions.
- Research-review ledger for ten relevant Studio disciplines, with limits and explicit exclusion rationale.
- Ban emoji/stock icon packs in final UI; original SVG/iconography only when genuinely useful.
- Force two distinct browser capture comparison rounds, explicit code-repair notes and immutable plan/reference hashes.
- Retain legacy 2.2.4 semantic-clone and anti-generic validators; no TFV Nexus runtime code changed.

## 2.3.0 (Visual-First Architecture)

- Retain full Studio 2.3.2 behavior-contract, clone and keyword-camouflage checks.
- Add mandatory real reference artboard gate between validated PLAN and BUILD.
- Add SHA-bound image provenance, real browser screenshot diff, visual review and honest NOT_RUN controls.
- Do not modify TFV Nexus WordPress Studio or its runtime.

# Changelog

## 2.3.2 (2026-11-19)
- **Security/quality:** close Keyword Camouflage blocking-gate false negative found in archived Studio 2.2.3 A/B/C test. Earliest mandatory task event beats later optional concern/evidence keywords in action-flow parsing.
- Infer first actionable wireframe control and primary proof by textual position, not hard-coded regex category ordering. Skip explicitly optional/secondary cue markers and inspect first chronological clauses.
- Cross-check stated room-first/concern-first/dates-first thesis against the declared first decision and intended task/wireframe artifacts. Conflicting claims are blocking errors; unknown cues remain NOT_VERIFIED review.
- Preserve 2.2.3 A/B regression and guard false positives (shared booking endpoint, concern-first routes with photographs, optional notes, multilingual action connectors). Add the original immutable C plan fixture plus ten regressions.
- Bump canonical portable Skill and all package manifests to **2.3.2**; release ChatGPT plugin under new ID `furesart-design-director-studio-224` (never recycle -221/-222/-223).
- Validation limitation unchanged: author-authored PLAN text is not actual user behavior, rendered browser, verified proof provenance, or WordPress/PHP validator parity.

## 2.2.3 (2026-11-19)
- Hard block when a direction's coded first decision/proof/grouping/critical action path conflicts with its authored grayscale wireframe and task flow.
- Independently compare authored preterminal task graphs across directions; clone despite different `behavior_contract` codes is a FAIL.
- Enforce role, region and action/proof consistency when `scene_components` are supplied. Missing sources or unparsed text are explicitly NOT_VERIFIED.
- Preserve false-positive guards for common booking destination or shared photography; minor inherited action-order omissions are REVIEW, not clone verdicts.
- Regression suite incorporates the unchanged A/B inputs archived in `furesat/furesart`, 2026-11-19 Contract-Wireframe Consistency.
- Align portable Skill metadata, README, manifests and ChatGPT package version; plugin ID `furesart-design-director-studio-223` is assigned by the release workflow.
- Scope: PLAN text checks, not observed browser, authenticated reviews, real conversions, or WordPress/PHP runtime parity.


## 2.2.0 (2026-11-19)
Minor release. New capabilities, backward compatible: 2.1 manifests (schema 2.1), routes, team roles and all retained research stay valid.

### Added
- **Purpose-first design plan** (`design-plan/2.2`): WHO, WHY, FEELING (always a hypothesis), PROOF with asset status, ACTION with offline alternative, EXPRESSION with evidenced traits and an architecture idea. `scripts/design_plan.py init|validate`.
- **Evidence library** (`references/evidence-library/`): 74 records across behavioural/cognitive science, marketing and conversion, UX/HCI and accessibility, visual art and design, brand and culture, design engineering, and ethics/regulation. Each records strength, limitations, applicability and conditions not to apply. 17 records were web-checked on 2026-11-19; the rest are flagged for verification. `scripts/evidence.py validate|rules|query|index|check-urls`.
- **41 operational rules** with contexts, contraindications and hard/soft status. The plan's rule ledger must decide each applicable rule. Hard rules (honest claims, live-data urgency only, total price, WCAG 2.2 AA, reduced motion, experimental escape route, no fake decoys, true authenticity, no uplift claims without experiments) cannot be overridden.
- **Fourteen specialist perspectives** (`scripts/specialists.py`) mapped onto the eleven 2.1 handoff roles, with task-aware activation, context-dependent leadership and a challenge protocol. The validator enforces honest provenance: no claimed independent review without named reviewers.
- **Anti-generic gate** (`scripts/anti_generic.py`): landing-page formula sequence similarity, pairwise direction clones, EN/DE/TR cliché copy, vague navigation, visual clichés, emoji shortcuts, integrated with the portfolio memory comparison.
- **Ethical persuasion gate** (`scripts/ethics_scan.py`): claims register (INVENTED never allowed; scarcity needs LIVE_DATA), 17 banned dark-pattern tactics, and an HTML scanner for countdowns, scarcity, activity notices, confirmshaming, pre-checked add-ons and struck prices, with `data-claim-source` for true sourced data.
- **Evaluation rubric** of eight criteria with qualitative judgements and evidence-basis labels (AUTOMATED_CHECK, HEURISTIC_JUDGMENT, BROWSER_OBSERVED, USER_TESTED, MEASURED_CONVERSION, NOT_RUN). Numeric scores rejected. Repair protocol where VERIFIED requires non-heuristic proof and release candidates cannot carry open P0/P1.
- **Evaluations** (`evals/`): six scenario briefs (luxury hotel, boutique restaurant, premium tours for older customers, professional services leads, artistic retail, experimental cultural project), a deterministic grader, a cross-scenario differentiation check, and committed results of real Claude model runs.
- **Packaging for both hosts**: `scripts/package_studio.py --target chatgpt|claude` from one source. `check_package.py` validates Agent Skills frontmatter (name rules, 1,024-character description, allowed keys), version consistency, links, the evidence index and retained knowledge.
- New regression tests (`scripts/test_intelligence.py`); CI builds and uploads both ZIPs and grades committed eval results.
- **House-style gate** (`scripts/house_style.py`), added after owner feedback that new designs "all came out very similar". It extracts observable traits from real HTML/CSS, finds what the portfolio repeats and checks new builds against it. On the 26-design FuresArt portfolio (2026-11-19) it found seven house traits, and 23 of 26 designs fail the check against the rest. Owner-directed style (look, colours or topic the owner specified) is recorded separately and not counted as repetition. Plans for new sites and redesigns must now record `design_memory`: how each house trait is broken or why it is kept (at most half), and how this attempt differs from earlier attempts at the same brief. Ships a dated baseline (`references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json`) and a trait-breaking menu in ANTI_GENERIC.
- Fixes from six Claude evaluation runs: contraindicated universal rules need their own ledger entry; AUTOMATED_CHECK evaluations and VERIFIED repairs must name their tool; rule IDs accepted as evidence; experiment status; tag inference; event vocabulary in the formula detector; documentation of 14 plan specialists vs 11 manifest roles and of PLAN-stage vs build handoff.

### Changed
- `SKILL.md` rewritten around the pipeline. Version moved to `metadata.version`; the description now states what and when, for host routing. All 2.1 gates and on-demand references are retained.
- `run_studio.py route` additionally returns `context_tags`, `specialists`, `lead_specialists` and applicable `rules`, and accepts `--tags` and `--require-specialist`.
- Version 2.2.0 in SKILL.md, VERSION.md, README, router, manifest init/template, `agents/openai.yaml` and ChatGPT project files.

### Not changed
- Manifest schema 2.1, its validator and release gates. WordPress adapter notes (integration remains a future phase).

## 2.1.0
Evidence-backed execution contract, manifest schema 2.1 with sealed sources, typed browser evidence, release gates and bounded repair loop (PR #83).
