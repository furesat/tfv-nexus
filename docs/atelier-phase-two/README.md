# Corsa 68 | Three days from the Julian Alps to the Adriatic

[Open the earlier direction in WordPress](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/furesat/tfv-nexus/82ab6a20c2b067bcf766fffe9ae8b7a16e1de603/scripts/atelier/roadbook/previews/reference.json) · [Open the revised direction in WordPress](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/furesat/tfv-nexus/82ab6a20c2b067bcf766fffe9ae8b7a16e1de603/scripts/atelier/roadbook/previews/proposal.json)

Each link builds a separate temporary WordPress Playground site in your browser. The fictional trip uses illustrative distances. No live travel service, payment or booking is involved. Start with **See the route**, open a day’s **Off the road** notes, then **Prepare for the drive**. Check an item and revisit Plan in the same session.

## What changed on screen

The reference was the Phase 1 Corsa 68 proposal, with a long racing stripe and one headline across the page. A blind review of the [seven earlier comparisons](../atelier-reflection/README.md) liked the speed of its lettering but found the phone headline small and the stripe distracting. The second direction pairs the invitation with the car, uses a checker mark for recognition and turns the trip summary into a distance table on dark paper. It keeps familiar navigation.

| Page | Desktop, 1440 × 900 | Tablet, 768 × 1024 | Mobile, 390 × 844 |
| --- | --- | --- | --- |
| Start | [Before](reference/home-desktop.jpg) / [After](proposal/home-desktop.jpg) | [Before](reference/home-tablet.jpg) / [After](proposal/home-tablet.jpg) | [Before](reference/home-mobile.jpg) / [After](proposal/home-mobile.jpg) |
| Route | [Before](reference/route-desktop.jpg) / [After](proposal/route-desktop.jpg) | [Before](reference/route-tablet.jpg) / [After](proposal/route-tablet.jpg) | [Before](reference/route-mobile.jpg) / [After](proposal/route-mobile.jpg) |
| Plan | [Before](reference/plan-desktop.jpg) / [After](proposal/plan-desktop.jpg) | [Before](reference/plan-tablet.jpg) / [After](proposal/plan-tablet.jpg) | [Before](reference/plan-mobile.jpg) / [After](proposal/plan-mobile.jpg) |

![Earlier desktop home](reference/home-desktop.jpg)

![Revised desktop home](proposal/home-desktop.jpg)

## What the critics actually chose

Each review used a fresh context of the same model family. The reviewers received a task and only X and Y image files. No code, version names, file paths revealing the arms, prior votes or scoring scale. Decoding happened after the votes. This procedure separates the evaluation context, but does not establish independent human preference.

| Review | Start | Route | Plan |
| --- | --- | --- | --- |
| [First pair](https://github.com/furesat/tfv-nexus/actions/runs/49036886250), X earlier, Y revised | Revised at all widths | Revised except phone | Revised on desktop, earlier on tablet and phone |
| [Second pair](https://github.com/furesat/tfv-nexus/actions/runs/49037307291), X revised, Y earlier | Revised at all widths | Revised except phone | Revised at all widths |

The invitation and route action worked as a group. The first proposed phone title stranded “WAY.” on its own. The first plan had a narrow list and a detached count. The revision balanced titles, widened the checklist, moved progress next to the heading, aligned stage labels and gave the car more clearance on tablet. Both arms received the same more specific location copy and simpler checklist wording.

| Initial proposal | Revised proposal | Why |
| --- | --- | --- |
| ![First cover](iteration/home-mobile.jpg) | ![Revised cover](proposal/home-mobile.jpg) | Keep both halves of the invitation together. |
| ![First checklist](iteration/plan-mobile.jpg) | ![Revised checklist](proposal/plan-mobile.jpg) | Group progress and title above full-width rows. |
| ![First itinerary](iteration/route-mobile.jpg) | ![Revised itinerary](proposal/route-mobile.jpg) | Bring the distance back to the left edge and use upright type for scanning. |

Both critics preferred the earlier phone Route. A [third capture](https://github.com/furesat/tfv-nexus/actions/runs/49037596702) changed only its headings. The 17 other viewport JPEGs were byte-identical to round two. A new blind context chose **B** for the red distance markers, upright type and rally identity.

| A, earlier | B, retained | C, second round |
| --- | --- | --- |
| ![Reference route](reference/route-mobile.jpg) | ![Final route](proposal/route-mobile.jpg) | ![Second round route](reviewed/route-mobile.jpg) |

Outstanding weaknesses include the generic illustrated mountain road ending abruptly, motifs shared across other brands, and a packing list with little vintage-car specificity. Neither version has verified driving times. These fictional distances cannot serve as navigation instructions.

## Matching and limits

Both arms were directed in the same GPT-6 session. The reference uses the Phase 1 automotive proposal and its Studio code from [#133](https://github.com/furesat/tfv-nexus/pull/133). The revised direction uses the new project selection and composition path. Two separate disposable local WordPress roots compiled the revised pair. Each got the same fictional brief, words, four demo assets, two font files, Gutenberg page content, shared interaction code, navigation and browser budget. Each run captured each page at each of three widths once in both arms. One extra pass checked the targeted change, again in both arms.

This compares achievable art direction. The two compositions and the responsive theme overrides were deliberately authored. There were no independently metered generation runs or matched token counts. The controller applied the reviewers’ feedback in code. The site's visual changes cannot be attributed to an autonomous model or to the repair library alone. The automatic repair path was tested separately with controlled fixtures.

- Both blueprints create a native block theme with theme.json, header and footer parts, wp_navigation, three pages, attachments, core details blocks and a progressively enhanced list. A fresh SQLite import gave each of the six pages a Studio content editability score of 100. That audit concerns stored content. It does not certify theme CSS, every editor interaction or design quality.
- The [final browser run](https://github.com/furesat/tfv-nexus/actions/runs/49037596702) used Playwright Chromium against two WordPress Playground CLI instances. It exercised the route link, three keyboard disclosures, checklist state across reload, and navigation back to Route and Start. Extra horizontal overflow probes covered widths 320, 600, 820 and 1080. All six pages passed. No production data was used.
- Each arm had 14, 13 and 7 simple foreground/background checks per width for Start, Route and Plan. The scoped scanner reported no issues. It misses complex surfaces and is not a WCAG audit. DOMContentLoaded end times across the nine page visits ranged from 571 to 1017 ms in the reference and 573 to 614 ms in the proposal. Different runners and cache states preclude any performance conclusion. The CI artifacts retain full-page PNGs and observations for 14 days. The JPEGs here are first viewports.
- Rebuild from the repository root with two local WordPress installations running the respective Studio versions. Set WP_HOST, TFV_REFERENCE_ROOT, WP_ROOT and TFV_LAB=disposable, then run `node scripts/atelier/roadbook/build.mjs scripts/atelier/roadbook/previews`. The [workflow](../../.github/workflows/atelier-roadbook.yml) runs checked-in blueprints and requires access to the pinned public assets. Its screenshot logs are solely for these synthetic fixtures.

## Earlier seven-sector review

A separate blind context saw split and relabelled versions of the [Phase 1 contact sheets](../atelier-reflection/README.md). An initial extraction with bad crops was discarded. These are first-viewport comparisons in the common preview shell. Only Corsa 68 has the full multi-page trial above.

| Sector | Blind choice after decoding | Observation |
| --- | --- | --- |
| Architecture | Earlier | Panorama and copy share a clearer edge. |
| Digital art | Proposal | Oval framing is distinctive. The stairs could sit higher. |
| Automotive | Proposal | Slanted lettering conveys motion. The mobile stripe competes with the title. |
| Commerce | Proposal | Keep the framed artwork and the sun visible. |
| Corporate | Earlier | Move membership action closer to its context. |
| Editorial | Proposal on desktop and phone, earlier on tablet | Keep the more readable tablet composition. |
| Hospitality | Earlier on desktop, proposal on tablet and phone | Reconsider the landscape crop per device. |

Repeated small underlined actions, text repeated as the next heading, and similar suns, hills and trees were recognizable across sectors. Changing palette alone does not address these. [Tuch et al.](https://research.google/pubs/the-role-of-visual-complexity-and-prototypicality-regarding-first-impression-of-websites-working-towards-understanding-aesthetic-judgments/) studied visual complexity and familiarity in first impressions. Here the design hypothesis is to preserve navigation familiarity while varying composition and visual identity. The paper does not validate these pages.

## Integration and review

- #131 and #132 target the same rc18 main commit and have disjoint file sets. #131 adds snapshot guards and SQLite compatibility. #133 depends on #132 and rechecks the handoff. The combined local tree includes #131. No merge or deployment was performed.
- #134 follows #133 and removes the four-option constraint. #135 follows #134 and adds measured repairs and blinded comparisons. #136 follows #135 and supplies the portable experiment.
- #137 and #138 both target #136. #137 adds measured reflow and word balancing. #138 records the visual review and the phone Route adjustment. Their file sets do not overlap. The local merge-tree check was clean.
- An automatic proposal never grants publishing authority. Full usage rights and the Free and Pro packaging paths are unchanged.
