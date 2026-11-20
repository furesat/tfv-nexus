# Global originality rule (1.0.2)

Originality is judged against three references, not one:

1. **The world's AI default.** `scripts/global_style.py` compares the built site with [GLOBAL_AI_STYLE_BASELINE_2026_11_20.json](GLOBAL_AI_STYLE_BASELINE_2026_11_20.json): recurring defaults of AI-generated websites (v0, Lovable, Bolt, Framer AI, Claude Design, Claude Code, ChatGPT/Codex).
2. **Your own portfolio.** `scripts/house_style.py check` compares it with the portfolio's repeated traits, nearest neighbour and overused fonts.
3. **Your own promise.** Every house trait the plan says it breaks (`design_memory.breaks`) must be absent from the built site.

## Why

- **Mechanism, peer-reviewed.** AI assistance raises individual creativity ratings but makes different people's work more similar (Doshi & Hauser 2024, *Science Advances*; GS-01). Different ChatGPT users produced less distinct ideas than users of a non-AI tool (Anderson, Shah & Kreminski 2024, ACM C&C; GS-02).
- **What it looks like on the web.** There are two waves (GS-03 to GS-08):
  - **Wave 1:** Inter or another default sans, purple-to-blue gradients, gradient headline text, a centred hero with a pill badge, three rounded cards, glass panels, fade-up on every section, count-up stats and the hero-to-CTA landing formula.
  - **Wave 2, the "tasteful default".** It appears when wave 1 is banned: cream paper background, a Fraunces/Instrument Serif/Playfair/Cormorant display face paired with DM Sans/Inter, a clay or rusty-orange accent (or forest green), an italic emphasis word in the headline, tracked uppercase eyebrows, ticker bars, 01/02/03 markers, "A · B · C" meta strings and an arrow on every link. The New Yorker described exactly this as the "Claude aesthetic" (GS-03).
- **Bans only move the average.** Banning Inter makes the model overuse its next favourites (GS-09). So the rule does not stop at a ban list: each project must also trace at least one visual idea to a **specific, cited source outside design trends**.

The 2026-11-20 FuresArt portfolio scan is the local proof: 35 of 37 designs fail the global check, all on wave-2 traits.

## The rule

**At PLAN stage:**
- Run `python3 scripts/global_style.py list` before choosing type and colour.
- Fill `plan.originality`:
  - `source_motifs`: at least one, and at least one of them for typography, colour or composition. Each motif names its source with a url or a full citation, what the source belongs to (brand, place, craft, history) and how the motif is used.
  - **Sources must not be idea sources in disguise.** Design galleries, trend lists, "best fonts" posts and AI-slop articles show what to avoid; they do not count as sources.
  - Good sources are specific to the brief: a place's archive photo, a craft's tool or material, a historical sign, a local record, a scientific finding about this audience.
- For a common default you keep on purpose, write `originality.kept_common_traits.<trait>`: a brand-specific reason of 40 or more characters. A kept trait is not counted.
- Owner-directed house traits and fonts go in `design_memory.owner_directed` (traits, or `font:<name>`) with `source: "USER_GIVEN: ..."`.

**At release (`visual_first.py gate --phase release`):**
- **`GLOBAL_AI_STYLE`**: 6 or more distinct AI defaults, or 4 or more from one wave, blocks release. 3 to 5 is a review trigger.
- **`HOUSE_STYLE`**: half or more of the portfolio house traits, a neighbour with 0.7+ trait similarity, or a font used in 30%+ of the portfolio blocks release. Pass the portfolio with `--portfolio PATH`, or set `design_memory.portfolio_root`. Without either, the gate uses the bundled baseline.
- **`BROKEN_PROMISE`**: a trait the plan says is broken is still present.
- **`SOURCE_MOTIF_MISSING`**: the originality register is missing or invalid.

## Limits

These are source checks against a dated, researched snapshot. They cannot:
- see rendered images,
- judge beauty,
- prove that a cited source was read,
- know every AI tool's current default.

A site can pass and still be dull, or fail on a trait that is right for its brand. That is what `kept_common_traits` and `owner_directed` are for. Refresh the baseline at least every six months: the second wave appeared within weeks of one tool's launch.
