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

## Still not tested

- OAuth connection from ChatGPT or Claude: the run used an API token. The owner can try it on this site.
- PHP 7.4, WordPress 6.9–7.0, Multisite on MySQL.
- The texts and images are the kit's placeholders; no customer-specific design was made in this run, and the agent skills' handoff steps were not submitted.
- Editing by hand in the editor (changing text, replacing an image, saving) was not exercised by a person in this run.
