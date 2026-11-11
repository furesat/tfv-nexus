# Example: premium hotel landing page, delivered as an editable TFV proposal

**Fictional example only:** all media, company details, CTA destinations, room data and WordPress IDs must be supplied or verified. This file contains **no WordPress page markup** and must not be published or presented as a real customer website.

## 1. Status and context

- **Status:** `PROPOSAL_ONLY`
- Site/blog ID: `UNKNOWN`
- Language: German requested, exact registered locale `UNKNOWN`
- WordPress theme: `UNKNOWN`
- Installed TFV and block catalog: `UNVERIFIED`
- Customer editing role: `UNVERIFIED`
- Post/page ID or revision: `NOT_CREATED`
- Image attachment IDs / commercial rates: `UNKNOWN`
- Production approval: `NOT_GRANTED`

## 2. Distinctive design direction

A refined alpine retreat. Use editorial imagery, spacious section rhythm, warm typography and one clear room enquiry CTA rather than generic gradient cards. Start with a full-bleed visual hero and a succinct headline. Define named **proposal tokens** `primary`, `accent`, `surface`, `ink`, `heading_font`, `body_font`; map them to actual registered TFV/WordPress token slugs **only after site-context discovery**. Color choices may be suggested as named token inputs, never embedded as CSS overrides in the page.

## 3. Editable block tree (concept, not serialized WP markup)

```text
Page (German, draft)
├── HERO — core/cover + core/heading + core/paragraph + core/buttons
│   ├── Background Media Library ID = UNKNOWN
│   ├── H1, introduction and CTA label = editable content
│   └── Button destination = UNKNOWN (must be reviewed)
├── ABOUT — core/group
│   ├── core/columns → core/column (copy) + core/column (image)
│   └── Heading, paragraph, image/alt = editable
├── ACCOMMODATION — conditional
│   ├── Verify registered TFV room collection/listing block
│   └── If not registered, use native static cards with editable inner blocks
├── EXPERIENCE — core/group + core/columns
│   └── 3 core/column items, using native headings/text/images
└── CTA — core/group + core/heading + core/buttons
    └── Real link and contact destination = UNKNOWN
Global header/footer/nav: separate Site Editor template parts, NOT page copy
```

If an actual registered TFV hero with video or premium effects is later chosen, customer-editable controls and **plugin dependency** must be disclosed and demonstrated. A fictional `tfv/*` block name is never presumed installed.

## 4. Customer edit map

| Property | Planned storage | Customer action | Proof needed |
| --- | --- | --- | --- |
| H1 + supporting text | `core/heading`, `core/paragraph` | Click text and type | Change, save, reload |
| Hero image + alt | `core/cover` Media ID | Replace via media picker | Image change visible, alt localised |
| CTA text + URL | `core/button` | Edit label, replace link | Link and label persist |
| Spacing, palette, typography | Theme Global Styles / block supports | Use Site Editor Styles / block sidebar | User change persists without CSS override |
| Column position/mobile layout | Registered Group/Columns settings | Adjust responsive layout | Narrow viewport still valid |
| Room title, rate, photo | Verified room collection if available; otherwise nested core blocks | Edit item or block | No duplicated stale rates |
| Menu, logo, footer | Template parts + `wp_navigation` | Use Site Editor | Correct site and locale, no hardcoded nav |

## 5. Media and content checklist

- Informational image: require attachment ID, source license, and descriptive German alt. Decorative imagery can use intentionally empty alt where semantically appropriate.
- Do not publish invented room rates, availability, guest testimonials, legal details or real address.
- Match each CTA to an approved destination; never invent booking endpoints.
- Keep any unverified facts and missing media as explicitly incomplete draft items.

## 6. Gates

| Gate | Result | Reason |
| --- | --- | --- |
| Conceptual native block structure | PROPOSED | Only known core block families used; runtime availability not yet verified |
| Design quality | NOT_RUN | No desktop/mobile screenshot |
| TFV audit-editability 100 | NOT_RUN | No WordPress site, media or post created |
| Actual customer editor changes | NOT_RUN | No representative role/site available |
| Gutenberg serialize/reopen | NOT_RUN | No block markup produced or tested |
| Responsive/accessibility | NOT_RUN | No render of this concept |
| TFV plugin independence | NOT_RUN | Depends on whether future room listing uses TFV |
| Approval/publishing | NOT_GRANTED | Reference-only |

**Decision:** This is suitable as a **design proposal**, not a production-ready TFV page. Before delivery, obtain site context, build with verified native blocks, test a customer's edits and run the real validation gates from `EVALS.md`.
