# Porsche Nordzypern · site UX/design next pass

**Site:** https://tfvtech.art/porsche-kuzey-kibris/ · WordPress Multisite site **8**  
**Project status:** Independent, unofficial Porsche design concept; do not imply Porsche dealer or brand authorization.  
**Date:** 15 Nov 2026 · **Source of truth:** private WordPress site-8 QA, `README.md`, `IMAGE_MANIFEST.json`, `CONFIGURATOR_IMAGE_RULES.md`, and draft PR #66.  
**Important:** This is an **implementation blueprint based on existing source/page audit**, NOT a visual audit or an account of live changes. The current chat's TFV connector resolves **site 1**, so site-8 page writes and browser visual checks are NOT available here. Do not edit site 1 or confuse its page IDs with those in site 8.

## Visual direction

- **Photography first:** large real model-correct exterior/interior photos, strong readable German typography, spacious rhythm, quiet buttons and controlled dark/light contrasts. Use existing Gutenberg block styling/tokens, not opaque Custom HTML or a per-page CSS override.
- **Model accuracy above image quantity:** press photos may be for S/T, Carrera T, Taycan Sport Turismo or Macan GTS only. Never present one special series photo as the exact selected base Carrera or another paint without an explicit illustration notice.
- **Navigation:** one existing native site header (template part 238); do not recreate duplicate headers inside the pages. Every visible CTA needs a working real route, not a placeholder configurator.
- **Mobile:** readable above-the-fold hero copy, no horizontal page overflow, thumb ribbon stays reachable, model controls visible in short landscape view. Minimum 44px targets where practical, clear focus rings, reduced-motion and pinch zoom support.
- **Transparency:** display an independent-concept disclaimer plus accurate sources; do not assert blanket Creative Commons or commercial image rights.

## Known page inventory and next implementation, in priority order

| Priority | Live page (site-8 ID) | Grounded target |
|---|---|---|
| P0 | 911 configurator **193** | Test exact Carrera T + `weiss` photo (ID 212), more-specific black interior (214) and all fallback states. After 0.23.1 install, choose **Contain / Show the entire car** in the new Gutenberg `imageFit` setting only if inspected screenshots confirm cropped vehicle bodywork. Check arrow overlay, counter, swipe, focus and ALT labels |
| P0 | Taycan configurator **194** | Recheck exact `limousine` + `oakgreen` (97), `frozenblue` (98), `shadegreen` (99). Body-style change must never show an unrelated Taycan 4 press photo; use explicit neutral reference otherwise |
| P0 | Macan configurator **195** | Confirm Macan GTS red gallery IDs 200,201,203,205; matching black/red interior 202 and special rule precedence. Avoid showing GTS on basic Macan paint options |
| P1 | Homepage **4** | Keep exactly six main model tiles: 911/Taycan/Panamera/Macan/Cayenne Electric/718. Preserve corrected working links; review header/hero/CTA hierarchy, line wraps, mobile contrast. Porsche 911 Turbo 50 Years photo must be labelled as such |
| P1 | Model overview **5** | Keep verified Panamera gallery `#panamera-turbo-s`, Cayenne Electric `#cayenne-electric`, and Cayman Manthey `#cayman-manthey`; maintain exact names and card-to-gallery anchors |
| P1 | 911 editorial page **6** | Maintain separately labelled `#turbo-50-years` photo gallery (283–288); link 'Individualisierung' to the *actual* 911 configurator, not a dead CTA |
| P1 | Vehicles **9** | Audit model labels and photo ALT text after latest replacements (IDs 157,97,164). Link showroom model teasers to real model pages. Do not invent vehicle availability, offers or pricing |
| P2 | All **16** published pages | Recheck 11 corrected legacy slugs (e.g. `fahrzeuge`, `probefahrt`, `kontakt`, `ueber-uns`, `service`), no duplicate headers, accurate legal credits, genuine Gutenberg editing/audit score **100/100** |

## Photo inventory, conservative plan

From `IMAGE_MANIFEST.json` at the time of this pass: **243** photo records across **41** catalog groups; **121** have a WordPress site-8 media ID and **122** are **source-only**. These counts reflect source record status, **not** guaranteed image licensing or unique color/trim verification. Existing verified mapping rules are listed in `CONFIGURATOR_IMAGE_RULES.md`.

1. **Do not bulk-publish 122 source-only links.** Verify source accessibility, specific model generation, exterior color, body type, interior, descriptive German ALT and commercial rights.
2. Prioritize verified photo-ready galleries among 911 Carrera T, Macan GTS, Taycan 4 paints and existing editorial galleries; expand only where sources, WordPress attachment ID and matching option codes are all confirmed.
3. For an unphotographed model/color, keep the neutral reference photo with an explicit illustration notice, or no photo with accurate text. Never use photo roulette just to animate the configurator.
4. Separate editorial collections (e.g. Turbo 50 Years, Manthey, Cayenne Electric) from configuration options unless the *exact* edition has a corresponding selectable model.

## Studio 0.23.1 editor/UI improvements included in draft PR #66

- New native **previous/next photo buttons** and a visible localized image counter for galleries with more than one photo, including skipped broken media, keyboard focus and reduced-motion behavior.
- Gutenberg `tfv/configurator` **imageFit** (cover / contain), **imageRatio** (desktop 16:9 / 3:2 / 4:3) and **mobileImageRatio** (2:1 / 16:9 / 4:3). Defaults preserve the existing appearance; editorial staff may opt into full-car containment without custom CSS.
- Mobile 900px-and-under **short-screen** fallback disables the sticky visual if viewport height <=620px, so configuration controls remain reachable.
- Other PR work: thumb ribbon, swipe, exact photo rules, no-stale-gallery guard, source validation, image error recovery, correct absent/illustrative image notices, screenreader text, touch identity and zoom gesture protection.
- **Not yet deployed.** No live page appearance has changed because of this draft.

## Release and acceptance

Follow `QA_0231.md`: verified rollback ZIP of installed **0.23.0**, exact PR Node + PHP (single + Multisite) + PHPCS, WordPress native-block editor roundtrip, real desktop/390px portrait/landscape and mobile Safari visual checks, site-8 Gutenberg editability **100/100** and unrelated-site smoke. Confirm German `html[lang]` on site 8. Only then merge/install 0.23.1 and apply any site-8 Gutenberg layout settings with a revision/rollback record.

**Do not present the plan above as deployed or visually inspected.**

## Site-8 first on-install configuration (after 0.23.1 release gates)

On the Porsche configurator pages **193/194/195**, choose an appropriate image-fit option in each parent Configurator's **native Gutenberg sidebar**. Start with the existing default *Fill frame*, inspect at 1440px and 390px, then try *Show the entire car* only if photographs are cropped. Use native desktop/mobile ratio controls; verify on landscape phones. The new previous/next buttons and counter appear automatically only for galleries with multiple images, with no hand-coded page fragments. German copy overrides may be entered if the site's language mismatch remains: `prevImageText = Vorheriges Fahrzeugfoto`, `nextImageText = Nächstes Fahrzeugfoto`, `photoCountText = Bild %1$d von %2$d`. Save a revision on **site 8 only**, not the network root. Revalidate 100/100 editability and the published pages' existing photo source rules.

## Photo failure recovery and retry (new 0.23.1 candidate)

Broken media links now show a disabled thumbnail rather than an endlessly clickable dead view. Once every link in the selected verified gallery has failed, the visitor sees a **native Retry photo** button in the image stage. Its text and the failure message remain user-editable in the Configurator block as `retryImageText` and `imageLoadFailedText`. Clicking Retry only retries the same verified photo rule; it never substitutes an unrelated trim photo. The blank-image stage also uses an explicit `[hidden]{display:none}` CSS override. Test actual missing HTTP image responses on a staging site before enabling on production.

## Macan exact paint evidence warning

The previously saved Macan red GTS gallery is an existing **WordPress mapping**, not evidence that every listed photograph is the precise chosen paint. The canonical private manifest marks only **ID 203** as a specifically verified Carmine Red photo. Other IDs **200/201/205** require paint verification; **202** requires exact upholstery verification. Before any live relabel or swap, compare actual pixels and option names in site-8 WordPress editor, preserve revisions and document source evidence. See `MEDIA_EVIDENCE_GAPS.md`; do not imply commercial licence.

## Porsche native frontend interaction polish (site 8 only)

**Requested UX:** remove generic WordPress-looking link underlines and rectangular mouse-selection outlines. Keep the Porsche demo's understated visual language and native Gutenberg editing.

- Built a **site-8-specific** stylesheet: [`UI_POLISH.css`](./UI_POLISH.css). The active site-8 theme was read via the TFV network manager: **Twenty Twenty-Five**, independent Porsche network site ID **8**; it is not the network root.
- Apply **only to Porsche site 8**: WordPress Site Editor → Styles → Additional CSS. Paste the stylesheet contents, preview on homepage, model overview, 911/Taycan/Macan configurators and legal pages, then save. This is native, site-owned WordPress style, not theme/vendor/plugin monkeypatching. The current connection can read site-8 metadata but **cannot write that site's Additional CSS**, so **this is not live**.
- Styles target the public `.wp-site-blocks` markup: eliminate browser/theme text underline on links, nav and CTA buttons; remove rectangle-style active boxes from selected car options and image thumbnails; retain selected states through soft surfaces and tiny round dots. Mouse focus box is suppressed **only for `:focus:not(:focus-visible)`**. Keyboard focus remains visible with a rounded, 2px focus indicator; actual radio/checkbox states and semantic links are preserved.
- **Do not remove Gutenberg editor blue block outlines**, because those are authoring controls, not customer-facing design. Do not apply any global `*:focus{outline:none}` rule. Do not paste CSS into root site 1.
- Rollback: remove the `UI_POLISH.css` section from site-8 Additional CSS or revert the last style revision. No page content or template is modified.
- Includes 8 additional source CSS tests (`packages/studio/tests/js/porsche-ui-polish.test.mjs`) in the same `npm run test:configurator` suite. Test pass is static/V8, not live browser visual QA.

## Native Gutenberg polish and live header cleanup

**Updated after the earlier CSS blueprint:** The WordPress editability guard **refused to paste handwritten `UI_POLISH.css`** into site-8 Global Styles. No custom CSS was installed. Instead, the **existing native Navigation block** in Porsche site's header template **238** was updated on **site 8 only** with `style.typography.textDecoration = none`, backed by network rollback `op20261115130736vqt3uo`; all 24 Navigation links and eight group blocks remained intact.

A native, Gutenberg-editable `selectionStyle` dropdown was added in draft Studio 0.23.1 to each parent `tfv/configurator` block: `classic` (default, preserves live look) or `soft` (rounded surface, tiny selection dots, no heavy square borders). It is **not yet live**. Once 0.23.1 is tested and installed, set **Soft** individually on Porsche pages 193, 194 and 195. For remaining underlines in text content, prefer native Site Editor link typography settings. See [`NATIVE_STYLE_POLISH.md`](./NATIVE_STYLE_POLISH.md) for precise actions, verification and rollback. The earlier `UI_POLISH.css` remains a design reference, **not the deployment path**.

## Updated 0.23.1 post-install status

The intended `selectionStyle:'soft'` Gutenberg attribute is now **LIVE** on Porsche site8 pages 193, 194, 195, with native German gallery/empty-photo/retry/error copy saved as role=content fields. Network Studio plugin version is 0.23.1, while existing draft PR #66 remains not merged and real PHP/CI/browser testing remains outstanding. Per-page backup IDs, exact field values and independently unresolved site8 `tr_TR` locale are documented in [`LIVE_0231_ACTIVATION_2026-11-15.md`](./LIVE_0231_ACTIVATION_2026-11-15.md). Do not reapply any of those updates unless re-reading the page first. Other sites were not touched.

## Big UX improvement, November 15

The previously outdated published Configurator overview page (ID 8) now accurately describes the already-working shareable configuration URL, and includes three new **responsive native Gutenberg cards** showing the steps. It retains the no-order/no-price/illustrative-photo warnings. **Live, full content readback verified, backup `op20261115163125nwnq4o`**. Current software still 0.23.1. Next candidate improves Network Manager's site language diagnostics and false-success prevention but is **only in GitHub**, not live. Porsche's `tr_TR` locale and actual desktop/mobile browser QA remain open. See `BIG_IMPROVEMENTS_2026-11-15.md`.
