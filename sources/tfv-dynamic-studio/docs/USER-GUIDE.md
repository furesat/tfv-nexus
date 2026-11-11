# User guide

## 1. Installation

1. **Plugins → Add Plugin → Upload Plugin**, choose `tfv-dynamic-studio.zip`, install and activate.
   On Multisite you can activate it for one site or network-wide; every site keeps its own settings, design and content.
2. A new menu **TFV Studio** appears: Overview, Design, your collections, Categories, AI & MCP, Demo, Settings.
3. Optional: **TFV Studio → Demo → Install demo** creates the German “Croatia Classic Tours” page with sample tours. It never touches existing content and can be removed with one click.

Updating: upload a newer ZIP the same way and confirm “Replace current with uploaded”. Content and settings are kept.
Uninstalling removes only the plugin's settings; pages, collection entries and images stay.

## 2. Building pages

**Start from a template:** create a page – WordPress offers the TFV full-page patterns (hotel homepage, tour operator homepage, destination landing page).

**Add sections:** click **+** → **Patterns** → one of the **TFV ·** categories (Hero, About, Services, Tour cards, Room listings, Galleries, Testimonials, Statistics, Pricing, FAQ, Contact, Call to action, Footer).

**Add single blocks:** **+** → **Blocks** → *TFV Studio*.

Inserted sections are independent copies. To keep a section identical on several pages (e.g. a call to action), select it → ⋮ → **Create pattern** → *Synced*.

## 3. Editing – everything is visual

| I want to … | How |
|---|---|
| change a text | click it and type |
| replace an image | select the block → sidebar → click the image (or **Replace**) → Media Library |
| change a button | click its text to edit it; link and style under **Buttons** (hero) or **Link** (card) in the sidebar |
| change colors | block sidebar → **Styles** tab → Color; hero: **Overlay** panel; whole site: **TFV Studio → Design** |
| fine-tune one section | block sidebar → **Styles** tab → **Design fine-tuning**: accent color, corner radius, heading size – for this section only, with **Reset to site design** |
| change layout | sidebar → **Layout** (height, alignment, columns per device, gap, grid/carousel …) |
| add / remove / reorder cards, steps, testimonials | **+** inside the block; toolbar arrows or drag to reorder; ⋮ → Delete |
| add gallery images | drop them onto the block, **Edit gallery** in the toolbar, or **Upload more images** in the sidebar |
| animate a block | sidebar → **Animation**: 14 entrance effects, 10 hover effects, trigger, duration, delay, easing, stagger, distance, blur, hover speed/strength, parallax and mobile toggle; **Play preview** and **Preview hover** |
| phone-specific settings | hero → **Mobile** (own image, height, alignment); columns for tablet/mobile on cards, gallery, testimonials |

The **Animation** panel exists on every block, including core and Kadence blocks.
Visitors who prefer reduced motion never see animations; without JavaScript all content stays visible.

### Animation Studio 2.0

Select any supported block, open **Animation** in the right sidebar, and choose independently:

- **Entrance (14):** fade, slide up/down/left/right, scale, reveal, soft blur, wipe left/right, zoom out, 3D flip, rotate, soft bounce. Trigger on page load or entering the viewport. Configure duration (100–3000 ms), delay, easing, entrance distance (0–120 px), optional blur radius (0–24 px), child stagger and replay.
- **Hover (10):** lift, scale, image zoom, accent glow, soft float, gentle tilt, brighten, color on hover, accent outline, image pan. Set hover duration (100–1500 ms) and strength (0–100%). Preview without publishing.
- **Parallax:** subtle scroll drift (desktop only), independent of the entrance and hover choices.
- **Framer-inspired scroll transforms (5):** scroll zoom, vertical drift, gentle rotation, opacity fade and cinematic depth. Choose an effect in the same Animation panel, then adjust intensity (0–100%) and scroll start/end (0–100%) to tie continuous motion to a block's position in the viewport. A start/end separation of at least 10% is enforced. Effects compose with existing hover animation and parallax, and respect reduced-motion/mobile opt-outs.

All animation settings remain saved as native Gutenberg block attributes, including on core and supported third-party blocks. The server validates effect names and clamps numeric values; no custom HTML or JavaScript is needed. Effects are opt-in. Hover treatments apply only on devices with a fine pointer; reduced-motion visitors receive the static layout. **Enable on mobile** can be turned off per block. Some effects intentionally modify transforms, filters or overflow, so preview on interactive or heavily styled blocks before publishing.


## 4. Collections (dynamic content)

Enable the collections you need under **TFV Studio → Settings** (rooms, services, restaurants, offers, experiences, tours, destinations, vehicles, activities, testimonials).

1. **TFV Studio → Tours → Add** (or any other collection).
2. Title, description, excerpt and featured image work as usual. Price, facts, features, button and (for tours) the itinerary are in the **“… – Details”** panel of the page sidebar.
3. Publish.

Show a collection on a page: insert **Smart Content Cards** → *Content source* → **Collection** → choose it. New entries appear automatically; a changed price is updated everywhere at once.
A **Dynamic Timeline** can show the itinerary of a tour (*Content source → Tour itinerary*).
Detail pages show price, facts and features automatically (can be turned off in Settings, or placed manually with the **Collection Item Details** block).

Invalid prices are ignored instead of displayed; entries without an image get a neutral placeholder; drafts and deleted entries never appear; an empty collection shows nothing (or your own text).

## 5. Design

**TFV Studio → Design**

- **Presets (design languages):** Alpine Luxury, Mediterranean Travel, Classic Heritage, Modern Minimal, Boutique Hotel, Nordic Calm, Desert Oasis, City Night (dark), Wellness Spa, Riviera Deco. **Preview on site** shows a preset on the real page for you only; **Apply** switches. Content is never changed.
- **Fine-tune:** brand colors, heading and body font (11 bundled families), heading weight and site-wide heading size, corner radius, button shape, shadows, widths and section spacing.
- **Your presets:** **Save as preset** keeps the current design including your adjustments under its own name (e.g. a client's brand design). It appears in the preset list and can be applied, previewed and deleted like the bundled ones.
- **Export / import:** copy the design as text and paste it on another site. Only validated design values are imported.
- **Scope:** decide whether the design also styles the theme's own elements (background, headings, links, buttons).
- **History and rollback:** every change is recorded; **Restore previous design** undoes the last one.

Sections can use four color schemes via the block style of a group: *TFV Section*, *tinted*, *dark* and *accent*. Blocks inside adapt automatically.

The TFV colors and fonts also appear in **Appearance → Editor → Styles**. Anything changed there has priority over the preset.

## 6. Inquiry form

Insert **Inquiry Form** (or the *Contact* pattern). Click labels, consent text and button to edit them; choose fields in the sidebar.
Messages are e-mailed to the address under **TFV Studio → Settings → Inquiry form** (default: site administrator) and are not stored in the database.
Link your privacy policy in the consent text. Make sure your hosting can send mail (an SMTP plugin is recommended).

## 7. Good to know

- TFV blocks are rendered by the plugin. If it is deactivated they are hidden on the website and reappear when it is active again.
- All fonts are served from your own site – no Google Fonts requests.
- **Settings → Content-only editing** lets agencies lock layout and design of inserted sections so that editors only change texts, images and links (WordPress 7.0+).
