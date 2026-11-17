# Design Intelligence Radar: Source selection and safe promotion

**Always start here for research-led design decisions.** Radar augments the existing 56-card offline library. It does not replace original design architecture, 27-source applicability ledger, SVG icon rules, typography anti-pattern rules, visual-DNA/anti-clone, scene architecture, or Visual QA.

## Evidence levels
- `DIRECT_PAGE_OBSERVED`: primary publisher page was opened in a live search session on 2026-11-17; a title/overview was inspected, not the entire website or its paid research.
- `INDEX_ONLY`: index/category or collection was inspected; don't attribute a detailed article's empirical claims to an index.
- `LEGACY_NOT_RECHECKED`: pre-existing offline note preserved intact; its stored verification label is historical, not a new check.
- `CHECK_FAILED`: site cannot currently be verified; retain record but do not make fresh assertions.

## Intake sequence
1. Confirm the task, brand soul, visitor job, market, and desired outcome. Do not ask irrelevant questions.
2. Open the original 56-card library (`references/research-library.json`) and choose 4-8 relevant notes using `scripts/find_research.py`.
3. Add 2-5 supplementary Radar cards relevant to the actual decision: visual identity, typography, layout, photography, accommodation booking, accessibility, or mobile optimization.
4. Read the linked local original note and record its source ID with each design decision. If current facts matter, check upstream URL and capture the latest publication/update date when explicitly visible.
5. Propose a scene arc with visual proof and a clear conversion action. Vary the principal expressive medium across scenes; the same full-width headline or template in every section fails.
6. Run typographic anti-pattern, anti-clone, SVG icon, scene-arc and Visual QA tests where possible. Mark absent real browser evidence `NOT_RUN`.
7. Never copy publisher articles, proprietary fonts, complete layouts or third-party photography into the package.

## Reading priority by project
| Project | Why | Radar cards |
|---|---|---|
| Boutique/hotel | Guest evidence, booking choice, emotional photography | RD-02, RD-09, RD-10, RD-14, RD-18, RD-20 |
| Restaurant or shop | First action, menu/catalog, authentic photos | RD-01, RD-03, RD-14, RD-15, RD-18 |
| Strong brand identity | Typography anatomy, deliberate repetition | RD-01, RD-04, RD-11, RD-12, RD-14, RD-16 |
| Responsive/mobile | Intrinsic grid, type zoom, image delivery | RD-06, RD-13, RD-17, RD-18, RD-19 |
| Pre-release check | Accessibility, forms, truth, image loading | RD-05, RD-06, RD-09, RD-18, RD-19, RD-21 |

## Change control (do not auto-merge research)
All new sources enter `CANDIDATE`, get a source URL and first-party confirmation, move to `REVIEWED` only with an independently written takeaway and a concrete design exercise, and become `PROMOTED` for use after dedupe, relevance and license checks. A weekly scan is a **proposal**, not permission to alter deployed code or the Skill without review. One failed fetch does not mean a source was removed or changed. Preserve old revisions for comparison.
