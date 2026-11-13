# TFV Nexus 0.6.0 on a hosted trial site – 2026-11-11

First run outside the local SQLite environment. The site is a throw-away TasteWP instance created by the owner (`challengetub.s3-tastewp.com`); it expires on its own and holds nothing of value. tfvtech.art was not touched.

Environment: WordPress 7.1.4 (single site, German), PHP 8.5.12, MySQL 8.0.46, nginx behind Cloudflare, theme Twenty Twenty-Three, four plugins preinstalled by the host (backup, duplicate posts, pop-up, redirection).

## Setup, done over HTTPS with the admin login the owner shared

| Step | Result |
|---|---|
| Easy MCP AI installed from wordpress.org and activated | 2.4.1 |
| Suite ZIP uploaded through Plugins → Add → Upload (282 files, 1.8 MB) | installed |
| TFV Nexus activated | 0.6.0, no PHP notices on its screen, frontend 200 |
| Studio | 0.10.1, source `bundled` (no separate Studio plugin on the site) |
| Profile `build` saved on Tools → TFV Nexus | 52 of 53 TFV abilities open in Easy MCP AI |
| API token created in Easy MCP AI, MCP `initialize` | answered; server instructions list the eight TFV skills |

## Results

| Check | Result |
|---|---|
| Live MCP suite (`plugins/tfv-nexus/tests/mcp.mjs`) on MySQL and PHP 8.5 | **30 passed, 0 failed** |
| Site built over MCP the way an agent does it: `get-status` → `select-skills` → `list-site-kits` → `validate-blueprint` → `apply-blueprint` (boutique hotel: 8 pages, design, header, footer, menu, front page) | applied, no warnings |
| `name-sections` on the six content pages | 24 sections named from their headings, none skipped |
| `audit-editability`, whole site (12 pages, templates and parts) | **100 / 100**, no findings |
| Guard report after 19 audited writes | no page below 100 |
| Home page in Chromium, 1280 px and 390 px | 7 TFV blocks, no failed requests, no JS errors, no horizontal overflow; screenshots `home-desktop.png`, `home-mobile.png` |
| Home, rooms and contact pages opened in the real block editor | 56, 25 and 12 blocks, **none invalid**; the List View shows the section names (`editor-list-view.png`) |

## What this run adds to the local test reports

- MySQL (8.0) and a real web server instead of SQLite and the PHP CLI server.
- PHP 8.5.
- Installation through the WordPress upload screen instead of unzipping.
- A second theme (Twenty Twenty-Three) and other plugins on the same site.

## Second round, 2026-11-12: the two conditions of the product

### 1. A customer edits by hand (Chromium, real typing and clicking, no editor API)

Home page, as built from the kit: 17 checks, **17 passed**.

- Typed a new hero heading, hero button text, a core heading and a card title directly in the canvas.
- Filled the hero image's alternative text in the sidebar.
- Moved a section up with the toolbar button and removed another one.
- Saved with the Save button, reopened the page: no invalid block, every change stored, section order and section names intact.
- The frontend showed the new heading, button, card title and alt text, and no longer showed the removed section.

Not exercised by hand: replacing an image through the Media Library, colour pickers, animation controls.

### 2. A site made for one customer, not the kit (over MCP)

Brief (invented for the test): *Villa Lavanda*, a family-run hotel with nine rooms on Hvar; German-speaking guests; lavender, limestone, sea; calm and personal.

| Step | Tool | Result |
|---|---|---|
| Design language | `apply-design-preset` (riviera-editorial) + `update-design-tokens` (own palette, radius) | applied |
| Seven original illustrations, alt text in German | `wp_upload_media` | uploaded (placeholders for the customer's photography) |
| Three rooms in the collection, no prices (none in the brief) | `save-collection-item` | published, the home page listing filled itself |
| Hero: copy, two buttons, image, composition | `update-block` | applied |
| Twelve texts in core blocks | `wp_replace_in_post` | applied |
| About image | `edit-block-tree` replace-block | applied |
| Experience cards and gallery | `update-block` | applied |
| Section names after the new headings | `name-sections` with `overwrite` | six sections renamed |
| `audit-editability`, whole site | | **100 / 100** |
| Guard report | | no page below 100 |
| Block editor, home page | | 47 blocks, none invalid |
| Desktop 1280 px and mobile 390 px | | no failed request, no JS error, no overflow; `brief-*.png` |

Design review of the screenshots led to three corrections, all made with the same tools: heading size and vertical position of the hero, a recomposed hero illustration so the text sits on clear sky and sea, and the product fix below.

### Product defect found and fixed: TFV links took the theme's link colour

On this site (Twenty Twenty-Three with a style variation) the hero's second button and the card links were green, the theme's link colour, and the button was unreadable on the image. WordPress writes the link colour as `:root :where(a…)`, as strong as one class, and later in the page than Studio's single-class rules. Studio 0.10.2 writes the button variants and card links two classes strong. Checked on this site after uploading the new ZIP over the old one (WordPress's "replace current with uploaded" path): card links in the brand's ink colour, the ghost button white. Not visible on Twenty Twenty-Five, which is why the local suites did not catch it; a regression check on the built CSS is now in Studio's tests (1290 passed).

### Observations for the backlog

- `name-sections` copies the heading into the block's name. A later text search for that heading matches twice, and the name goes stale when the heading changes; `overwrite` refreshes it but also replaces names the customer chose.
- Site title and tagline had to be set outside MCP: Easy MCP AI's settings tool is off by default.
- Toggling "also style the theme's own elements" has no ability; it exists only on the Studio design screen.
- The kit's own images carry no alt text in the hero until someone fills it in; the audit does not report that.

## Still not tested

- OAuth connection from ChatGPT or Claude: the run used an API token. The owner can try it on this site.
- PHP 7.4, WordPress 6.9–7.0, Multisite on MySQL.
- Only the home page was rebuilt for the brief; the other seven pages, the footer and the legal pages still carry the kit's placeholder texts.
- The agent skills' handoff steps (`submit-skill-handoff`) were not submitted.
- The images are illustrations made for the test, not photography.
- Hand editing was done by a script driving a real browser, not by a person.
