# Specialist orchestration: one accountable director, fourteen perspectives

**Honesty rule.** By default one model follows these perspectives in sequence. Record `provenance.mode: single-model-role-procedure` and never describe it as an independent expert panel. Use `multi-agent`, `human-team` or `mixed` only when separate agents or people actually contributed, and list them in `provenance.reviewers`. The validator enforces this.

## Roster
Defined in `scripts/specialists.py`. Each specialist maps to the 2.1 manifest handoff role that records its implementation evidence.

| Specialist | Accountable for | Standing challenge | Manifest role |
|---|---|---|---|
| Creative Director | Single accountable decision, resolving dissent | Is this specific to this brand, or a habit or formula? | master-director |
| Brand Strategist | Positioning, evidenced traits, distinctive assets, authenticity | Which true brand fact makes this ours? | emotion-strategist |
| Behavioral Psychology Researcher | Attention, load, risk, decision support; evidence strength | Is the effect replicated and does it transfer here? | evidence-analyst |
| UX Researcher | Segments, needs, barriers, assumptions, research plan | Which assumption is inferred, and how will we test it? | evidence-analyst |
| Conversion Strategist | Value proposition, decision path, friction, honest persuasion, hypotheses | Does this make the useful decision easier without manipulation? | experience-conversion-designer |
| Information Architect | Content order, labels, wayfinding, scenes | Can visitors predict where labels lead and find price, terms, contact? | architecture-director |
| Visual Artist | Composition, rhythm, asymmetry, storytelling, artistic risk | Memorable for a reason, or safe because familiar? | narrative-editor, architecture-director |
| Image Art Director | Subject, light, crop, focal point, rights, proof value | Does this image prove the promise, and do we have rights? | image-art-director |
| Typography Director | Construction, roles, readability, locales, licences | Congruent with traits and readable for this audience in every locale? | typography-director |
| Color Specialist | Colour architecture, tokens, contrast, local meaning | Grounded in brand evidence and contrast, not colour myths? | color-director |
| Interaction Designer | States, feedback, motion meaning, recovery | What happens on error, empty, loading, success, back? | interaction-engineer |
| Accessibility Expert | WCAG 2.2 AA floor, keyboard, AT, reflow, cognition | Who is excluded, and what is the equivalent? | quality-challenger |
| Design Engineer | Semantics, tokens, responsive CSS, performance, maintainability | Can it be built, edited and kept fast? | interaction-engineer |
| Quality Director | Strongest failure, evidence labels, repair loop, honest state | What is the strongest reason this fails? | quality-challenger |

## Task-aware activation
`python3 scripts/run_studio.py route --task "..." --kind ...` returns `specialists`, `lead_specialists`, inferred `context_tags` and applicable `rules`. Confirm the tags against the brief.
- New site, redesign, broad audit: all fourteen.
- Repair: Creative Director, Design Engineer, Interaction Designer, Accessibility Expert, Quality Director, plus owners of affected decisions.
- Typography or colour tasks: that director, Brand Strategist, Accessibility Expert, Quality Director.
- Conversion contexts add Conversion Strategist and Behavioral Researcher. Older or multilingual audiences add UX Researcher. Experimental contexts add Visual Artist.
- Explicitly requested specialists are always added.

Load only each active specialist's listed references, when its decision comes up. Do not preload the catalogues.

## Leadership by context
Leadership changes emphasis, not accountability. Conversion contexts are led by the Conversion Strategist with the Creative Director. Experimental and cultural work is led by the Visual Artist with the Creative Director. Brand-led work is led by the Creative Director with the Brand Strategist.

## Challenge protocol
1. Each active specialist writes a `position` (recommendation plus reason) with `evidence_refs`: register IDs, legacy IDs, proof IDs, `BRAND_EVIDENCE:...`, `USER_BRIEF:...` or `ARTISTIC_JUDGMENT`.
2. Specialists challenge the weakest decisions, not style preferences: `{from, to, concern, resolution, outcome}`. Use ACCEPTED, PARTLY_ACCEPTED, REJECTED or OPEN.
3. Substantial work needs at least three challenges from three specialists, including the Quality Director's strongest plausible failure. If every challenge is rejected, the validator warns that the critique may be ceremonial.
4. The Creative Director resolves conflicts and records dissent. OPEN challenges stay visible in delivery.

Typical productive tensions: Conversion vs Visual Artist (expression delaying action), Brand vs Conversion (OTA-like badges in luxury), Accessibility vs Interaction (custom widgets), Behavioral Researcher vs Conversion (unverified percentages), Image Art Director vs Quality Director (missing proof replaced by stock).
