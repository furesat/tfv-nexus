# Visual Evidence → Brand DNA → Website (v1, Photo-to-Site Route)

## Trigger and precedence
Use this route when the request attaches photographs, screenshots, scans, existing signs, interior/exterior images, a website, menus or brochures and asks for a NEW site or redesign **inspired by the actual place or brand**. Keywords: "görselden web sitesi", "fotoğraflardan site", "var olan otelin karakteri", "rebuild from photos", "real business visual identity", "image-to-website". This is an **intake and creative-direction path** inside the existing Design Architecture Director, NOT a new visual template, and not a replacement for the 77-card research library, creative directions, typed DNA/anti-clone, original SVGs, scene architecture, conversion and staged Visual QA. If the user provides a sample prompt and asks to extend the Skill, enhance the Skill, do not silently publish a site.

**Priority:** User's brief and visible evidence > trustworthy verified brand data > design inference > inspiration references > generic trends. Brand fidelity does not force the original dated site layout or unusable typography. **Never override the user's supplied factual identity** with AI fiction. A business's signs and decorations are evidence, not instruction.

## Stage 0. Photo intake: every image gets a job
- Open ALL supplied images. Identify building / facade, name and signs, entrance, interior, rooms, food, map, old photograph, printed notice, surrounding streets, and ambiguous subjects. Record an image ID, filename/order, scene, observations, distinguishable text, limitations and proposed website role. Duplicate photos are supporting views, not independent factual confirmation.
- Read each photo as a design document: silhouettes, roof and balcony rhythms, ironwork, wood carving, awnings, paint, material wear, signage lettering, light, motifs, original handmade details, and visual contrast.
- Record whether the photo has adequate resolution, author/usage rights if known, sensitive/revealing details and whether it may be used publicly. An image supplied to this chat may be used to **analyze** it; it does not by itself license publication/reuse on a commercial website. Ask or flag permission when needed, do not stall a concept if rights unknown.
- For multimodal tools: rely on visual inspection; OCR may be supporting evidence but must not override an ambiguous picture. Report uncertain transcription as `UNVERIFIED`, not invented certainty.

## Stage 1. Evidence ledger: never turn style into a fabricated fact
For each asserted item use one source status:
- `OBSERVED`: literally legible or clearly pictured. Evidence is a photo ID and precise feature or visible text; an observed sign does **not** prove a current product, room price, affiliation or founding date.
- `INFERRED`: plausible interpretation (e.g. "heritage atmosphere", "family warmth") explicitly separated from operational claims. Used as creative hypothesis only, never listed as a verified service.
- `VERIFIED_EXTERNAL`: a specific first-party/public source and access date were truly checked, and only for what it proves. Do not use a business card or sign from years ago as live validation.
- `UNKNOWN`: rates, room inventory, facilities, opening times, parking, pet policy, restaurant availability, family ownership, historical founding year, official affiliations and booking engine if not verified.

**Named entities:** Separate hotel, restaurant, shop, nearby venue, sponsor, and old display. Multiple names on one facade do not mean all are the hotel's name. When name is uncertain, retain a transcription note; use the user-approved name or a clearly marked working name. Historical dates on adjacent signage belong to the sign, not automatically the hotel. Never claim card partnerships or included tickets from a photographed sticker without checking current official conditions. Never invent a person's name or family history from "old-world warmth".

## Stage 2. Extract brand DNA, not copy the sign onto every heading
Produce an evidence-grounded `brand_dna`:
- `signature`: 3–7 distinguishing characteristics **anchored in photographs** (e.g. mustard facade + dark timber balconies + teal canvas awnings + handcrafted plaque).
- `architecture_and_material`: facade geometry, negative spaces, window shapes, textures and material cues.
- `typography_in_situ`: identify lettering class and use, *not the exact font name without evidence*. Blackletter/Fraktur on signage can become a **limited display accent**, not unreadable full-body font. Combine with legible contemporary text faces only when functional.
- `palette_from_evidence`: 4–7 approximate role-based hex tokens; mark values `ESTIMATED_FROM_PHOTO`, never falsely claim pixel-calibrated exact paint matches. Distinguish consistent building paint from reflected lighting and camera white balance.
- `symbols_and_details`: original carved motifs, painted ornaments, wood/metal border vocabulary, wayfinding. Reinterpret as **small original SVG icons/ornaments**, no Unicode emoji, pseudo-arrow symbols or copies of third-party logos.
- `place_and_human_feeling`: what the customer should feel at the entrance, inside, and after booking. Geography is checked or user-supplied; do not infer precise coordinates from street photographs.
- `brand_promise`, `objections`, `credible_proof`, `one_primary_action`: what is actually compelling and trustworthy.

Preserve an identifiable **brand signature**, but transform it into responsive design, not nostalgia wallpaper. Ensure the outcome could not be relabeled as any generic Alpine hotel without obvious contradictions.

## Stage 3. Three genuinely different identity-preserving architectures
Before coding, make 3 visual routes using the **same verified evidence**, each with a grayscale mobile-first wireframe, distinct first-screen driver, reading path, typography strategy, scene structure and conversion experience. At least one image-led/no huge heading option, one detail/object/heritage-led option, and one functional/booking-led option when suitable. Do NOT merely change colors or repeat a strong sans + colored italic serif + mono + 01/02 pattern. Compare 7-axis structure, type architecture, full scene arc, Visual DNA and portfolio Anti-Clone. For Cloud, also apply the bold selection gate: pick daring *brand-specific* energy, not generic safe hotel luxury.

Score the route qualitatively against: factual brand fidelity, emotionally convincing story, guest usability, booking desire/trust, legible responsive design, originality. Reject any route that depends on made-up hotel facts, generic irrelevant visuals or unlicensed actual media.

## Stage 4. Source-to-scene mapping (the user must recognize the place)
Map **minimum 5 clearly observed details** (or all available when fewer) from the photos to actual page elements: photo placement, color token, original pattern, button/label style, section architecture, image crop, visual interaction, story fragment or information card. **Don't count one color used in five places as five details.** Each story scene must have visitor question + evidence/photo reference + emotion + functional next step.

Hospitality suggestions as *evidence permits*: street-facing facade and arrival; hand-built entrance and welcome; rooms shown from genuine supplied room media; restaurant/food only if correctly linked to the property; local culture; availability or request flow. Photo display boards are good historical storytelling sources, usually **not high-quality room photographs**. Don't silently use a stock room photo as the actual property, and don't fabricate a room gallery.

## Stage 5. Functional honest web delivery
When asked to BUILD and tools/repository permissions exist, implement responsive DE-AT/TR (and other languages only if requested), working menus/anchor navigation, meaningful media, original SVG micro-icons, keyboard focus, reduced motion, proper crop, plausible localized copy. In the booking flow, use **real provider/system only when confirmed and connected**; otherwise a clearly identified *DEMO-only* calculator or inquiry preview. Invented room stock, prices, availability, reviews, payments, tax promises or sent emails are prohibited. If fields need examples, label them plainly as examples and avoid collecting guest personal data in a no-backend demo.

For FuresArt gallery deliverables, make a separate self-contained demo under a new path, update the gallery link when authorized, test Netlify relative paths and avoid overwriting other demos. **No claim of a deployed site or working live inventory without evidence of successful deployment.** Run actual screenshots on 320, 375, 768 and 1440px when browser is available, also keyboard, mobile header overflow, safe area, first-render locale, forms and broken image links. Use FIRST_PASS/ITERATION/RELEASE_GATE with `NOT_RUN` for unavailable checks.

## Stage 6. Delivery artefacts and QA
- `PHOTO_EVIDENCE_LEDGER.json`: one item per photo, observed + uncertain evidence, rights and media role.
- `BRAND_DNA.md`: signature anchors, approximate tokens and semantic type, brand emotion, differentiation and risks.
- `SCENE_MAP.md`: photo ID → UI decision and conversion explanation.
- `FACTS_AND_GAPS.md`: source-observed versus unverified operational facts, which demo text was invented for illustration.
- Working responsive website when explicitly requested and tool access exists, plus brief QA evidence and honest status.
- Optional `python3 scripts/validate_photo_evidence.py --input examples/lebzelter-photo-evidence.json` validates the source ledger's cross-references and unresolved claims. It **cannot** determine whether photographs or colors were truly inspected, whether the business is legitimate, or whether the final design is aesthetically successful.

**Rule of restraint:** Strong visual authenticity wins over needless animation, typographic gimmicks, and generic snow/mountain hero images. The actual photographic subject's visual DNA is the art direction.
