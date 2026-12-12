# Atelier reflection review · 12 December 2026

[Reproduce](../../scripts/atelier/README.md) · [Browser run](https://github.com/furesat/tfv-nexus/actions/runs/49035004570) · [Full PNGs and manifests, seven-day retention](https://github.com/furesat/tfv-nexus/actions/runs/49035004570/artifacts/16643235516)

## What the comparison can tell us

The left three frames use [rc18](https://github.com/furesat/tfv-nexus/commit/067587e7ab3cfaf40281a5da4c1bf157f4dc81d3).
The right three use [the proposal](https://github.com/furesat/tfv-nexus/commit/f4091edceeba3b275d8c2bb2f25231175ab46c4d).
Each triplet shows 1440 × 900, 768 × 1024 and 390 × 844. Images below
are reduced JPEG contact sheets made in Chromium from actual viewport PNGs.
Gray space below shorter frames is the contact sheet background.

Two disposable WordPress 6.9.8 installations and databases compiled
the same seven fictional briefs. Each arm received the same copy, image,
font family, palette, breakpoints, native regions and preview shell.
The reference uses the first authored layout and the proposal uses the
second. Both use the same test harness to encode the composition.
Each arm used one actual capture pass per brief. One additional repair
was available to the proposal and none were used. A separate deliberately
broken browser fixture exercised automatic repair.

The comparison tests achievable compositions. The human-authored layout
inputs differ, so it cannot isolate an effect from changing the engine
or prove that one model makes better aesthetic decisions.
The observations are by the same reviewer who directed the work.
No independent model, customer feedback, conversion or user study was run.

WordPress saved the content in drafts. The captured surface uses do_blocks
output, scoped styles, frozen demo media, embedded fonts and a common
test header and footer. It omits the active theme's full front end and
third-party scripts. The links exercise a local fragment and return path.
There is no checkout, live booking or claim of business functionality.
The audit covers stored content, not the temporary preview CSS.

## Visual decisions

### Luxury hospitality · Haus Fenn

![Haus Fenn comparison](hospitality.jpg)

The proposal gives the landscape priority and aligns the room description
beside the title. The earlier wide crop lost the peaks. The second pass
raises the focal point and shortens the mobile image. I prefer the proposal
for atmosphere, the reference for immediate access to the room link.
The illustration cannot establish the quality of a real property.

### Automotive · Corsa 68

![Corsa comparison](automotive.jpg)

The italic title and thin stripe carry the motion of the car into the
lettering. The proposal keeps the roadster intact on desktop. Its route
link floats far below the short paragraph. I would keep the reference's
tighter grouping of copy and action on wide screens.

### Architecture · Mauer Büro

![Mauer comparison](architecture.jpg)

The offset void and high right image make the proposal read like a plan.
The centered tower is legible but the harbour is weak evidence for a
specific courtyard project. I would retain the reference on tablet.
A real project needs the actual section drawing and building photography.

### Editorial · Soundings

![Soundings comparison](editorial.jpg)

The larger opening sentence and italic masthead make the essay easier to
recognize. The first mobile comparison barely changed the image layout.
The revision opens with the bay and brings the masthead below it. I prefer
the revised mobile version. The tablet crop still cuts away the shoreline.

### E-commerce · Field Press

![Field Press comparison](commerce.jpg)

The proposal shows a mounted print beside the product information.
The reference crops most of the winding road on desktop. I prefer the
proposal for identifying the object. An actual print store needs
uncropped artwork at the correct ratio, price and usable size controls.

### Corporate · Terra Union

![Terra Union comparison](corporate.jpg)

The original keeps the membership link with the explanation. The proposal
separates the action on desktop but presents the cooperative's purpose
before the picture on mobile. Keep the original desktop grouping and
the proposed mobile information order.

### Experimental digital art · Phase Room

![Phase Room comparison](art.jpg)

The oval aperture links the apparent sun to the shape of the frame,
while the original treats the work as a banner. I prefer the proposal.
The composited gradient needs a manual text-contrast check. The solid
surface evaluator correctly covers fewer elements here.

## Measurements and limits

All 14 cases passed fragment keyboard activation and footer return on
mobile. The editor accepted 182 blocks across the 14 documents. An editor
account changed a native heading in each draft, saved and reopened it.
All 14 heading values persisted. This is representative persistence evidence.
It does not cover every individual customer field or attachment replacement.
The fixture's content editability audit returned 100 for all cases.

The table reports changed cells out of a 6 × 6 RGB grid (any channel
difference above 12), and the observed DOMContentLoaded end on desktop
in milliseconds. One local sample per arm is too noisy to infer a speed
advantage. Embedded fonts and images remove external asset latency.
There was no Lighthouse or assistive technology session.

| Brief | Desktop | Tablet | Mobile | DOM ready rc18 / proposal (ms) |
| --- | ---: | ---: | ---: | ---: |
| Hospitality | 23 | 23 | 13 | 22.5 / 19.4 |
| Automotive | 23 | 4 | 12 | 17.6 / 34.3 |
| Architecture | 21 | 6 | 18 | 40.8 / 14.1 |
| Editorial | 20 | 19 | 20 | 15.1 / 16.2 |
| Commerce | 19 | 21 | 15 | 17.8 / 19.1 |
| Corporate | 20 | 19 | 27 | 40.5 / 19.0 |
| Art | 25 | 20 | 17 | 16.7 / 34.1 |

## Architecture audit

Baseline main was 067587e. The open commercial Free foundation (#129)
was separate. Older open compiler, router, quality and architecture PRs
included #102, #97, #85, #82, #79 and #78. No branch was merged.
Avoid treating historical release branches as installed features.

| Existing path | Finding | Decision |
| --- | --- | --- |
| STAR and ANDROMEDA | Both describe evidence, audience, proof and alternatives. The Cloudflare image service has its own provider and budget. | Keep provenance and target feeling in the brief, leave image sourcing optional. No provider keys or runtime dependency. |
| VIRE and the mirror worker | A separate image packet can withhold intent. It cannot certify independent review. | Check the actual prototype hash against the selected journal. Retain the unverified independence flag. |
| Project_Design and Atelier | Owner selection already exists. Label comparison can miss renamed copies. | Add a placement fingerprint alongside the eight labels. Never treat a different digest as proof of novelty. |
| Design_Compiler and Creative_Compiler | Existing validators preserve editable regions and reject unsupported features. | Feed their existing IR. Use optional grid plans, free-form compositions and separate typography for each breakpoint. |
| capture, composition and site-qa | Geometry and repeated rhythm are available. PNG hashes alone cannot distinguish a blank screen or explain a change. | Inspect decoded pixels, control geometry and solid colors. Use the existing issue types and keep human review. |
| Atelier_Runs, native revisions and design history | Journal checks overlooked shared presentation changes and replay across draft versions. | #131 adds conservative dependency hashes and revision hints. Render trials preserve an immutable best document, with separate rollback for any actual owner-approved site changes. |
| Atelier memory | Actor-reported lessons can include untested opinion. | Keep measured before/after hashes separately. Rank matching wrap fixes only on the same actor, site and brand. |

The most important remaining limits are independent review, broader
repair strategies and full theme fidelity. A site-local hash cannot track
every media byte, filesystem theme edit, runtime filter or remote font.
A broad shared-state change can invalidate an unrelated page. The lab
does not authorize any production writes. No theme, license, packaging,
Pro, Free or Full entitlement changes are required.
