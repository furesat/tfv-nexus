=== TFV Dynamic Studio ===
Contributors: tfv
Tags: blocks, gutenberg, hotel, travel, patterns
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.24.0-rc19
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-native premium design engine for the block editor: cinematic sections, dynamic content collections, design presets and an Abilities API layer for MCP.

== Description ==

TFV Dynamic Studio extends the WordPress block editor for hotels, tour operators and tourism businesses.

* **Blocks:** Dynamic Hero, Smart Content Cards, Interactive Gallery (grid, masonry, slider, carousel, lightbox), Dynamic Timeline, Premium Testimonials, Inquiry Form, Collection Item Details, Scroll Progress Bar.
* **Animation Studio:** entrance, hover and scroll effects for every block (TFV, core and third-party), respecting reduced-motion preferences.
* **Dynamic content:** collections for rooms, offers, experiences, tours, destinations, vehicles and more. Connected listings update automatically.
* **Design library:** 30 patterns in 14 categories, including three full-page templates.
* **Design system:** ten presets (Alpine Luxury, Mediterranean Travel, Classic Heritage, Modern Minimal, Boutique Hotel, Nordic Calm, Desert Oasis, City Night, Wellness Spa, Riviera Deco) plus your own saved presets, integrated with Global Styles, with preview and rollback. Fonts are self-hosted.
* **AI / MCP:** 17 WordPress Abilities that MCP plugins such as Easy MCP AI expose as tools, with validation, capability checks and an activity log.
* **Multisite:** settings, design and content are separate for every site.

Everything a customer sees is edited visually. No shortcodes, no custom code.

== Installation ==

1. In WordPress go to Plugins → Add Plugin → Upload Plugin and choose `tfv-dynamic-studio.zip`.
2. Activate the plugin (per site, or network-wide on Multisite).
3. Open **TFV Studio** in the dashboard menu.

No build tools are needed on the server.

== Frequently Asked Questions ==

= Does it replace Kadence Blocks or my theme? =

No. It adds blocks and patterns next to them and works with any block theme. It is developed against Twenty Twenty-Five.

= What happens to my pages when I deactivate the plugin? =

TFV blocks are rendered by the plugin. While it is inactive they are hidden on the website; the content stays in the page and reappears when the plugin is activated again. Collection entries stay in the database.

= Does it load Google Fonts? =

No. All fonts ship with the plugin and are served from your own site.

== Changelog ==

= 0.24.0-rc19 =
* Atelier checks the reviewed site state before accepting repairs and allows a brief-specific number of design options.
* Connected clients can preview the selected creative layout. Browser analysis and blind review run separately in the repository tools.

= 0.24.0-rc1 =
* Bundled independent Native MCP Engine, central Network AI Control Center and actor/site/tool delegation.
* Exact critical-action approvals, isolated site context and audit/history, private ZIP staging and verified self-update rollback.
* Easy MCP AI remains active until owner-validated cutover. Candidate release; async tasks and subsite-only integrations remain held/unverified.


= 0.23.4 =
* Built-in Multisite plugin installer: preview a SHA-256 pinned Studio ZIP, then install with explicit confirmation and force:true through the TFV Nexus MCP ability or REST endpoint.
* Only Super Admins with network plugin install/update capabilities may replace the network-active tfv-dynamic-studio plugin. Non-Studio ZIPs, downgrades, repeated tokens and unsafe URLs are blocked.
* The current Studio plugin is archived before replacement, its installed version and network-active state are verified, and rollback is attempted if checks fail.
* Replaces the former external Deployer bridge. No additional WordPress plugin is required.


= 0.23.3 =
* New: guarded MCP preview-plugin-install/install-plugin aliases; they delegate to the separately installed, Super Admin-only TFV Nexus Deployer bridge.
* Deployment bridge enforces ZIP SHA-256, strictly increasing version, explicit preview confirmation, backup and post-install network-active checks.
* Staged in PR #67. Do not release until full PHP, Multisite and security integration tests pass.

= 0.23.2 =
* New (Network Manager): read-only per-site locale diagnostics; language writes now fail with an error instead of reporting success when the effective locale does not change.
* New (Network Manager): create and list native, editable site-scoped synced patterns (wp_block) from one group of a page, with preview/confirmation and a rollback that refuses to remove a pattern still in use.

= 0.23.1 =
* Configurator photo mapping editor: choose real option codes from existing Gutenberg steps, including locale-independent code normalization, warnings for duplicates, unknown codes and mutually exclusive selections.
* Configurator accessibility: photo preview changes are announced to screen readers, thumbnail names include meaningful alt text, and keyboard focus is visible.
* On mobile and tablets, variant-photo thumbnails stay available as a horizontally scrollable strip instead of disappearing below 900px.
* Added independent editor and frontend JavaScript regression coverage; no changes to already-saved configuration blocks.



= 0.23.0 =
* New: Configurator image match block (tfv/config-photo). Editable rules show exact photos for a model + colour + interior combination; uncovered combinations show the standard image with a notice, never another variant's photo. Works with Undo, Reset and share links (#64).
* Fix: option and photo-rule codes no longer depend on the site language ("Weiß" is always "weiss").

= 0.22.1 =
* Fix: vehicle configurator no longer keeps invalid selections after a required option is unchecked, or after Undo, Reset and restoring a shared URL (#61, #62).

= 0.22.0 =
* Slider: new settings "Height as % of the screen" (full-screen heroes) and "Controls on the image, with line indicators" (pause, thin progress lines and arrows over the bottom of the picture).

= 0.21.1 =
* Fix: a header whose top group is set to sticky now really stays at the top (the template part wrapper becomes sticky, below the admin bar).

= 0.21.0 =
* New header design "Brand in the centre": notice line, menu button on the left, logo and wordmark in the centre, one action on the right, a second centred menu row, sticky. Core blocks only, edited in Appearance → Editor.

= 0.20.2 =
* Configurator: when the visitor chooses an option without a picture, the standard view with the notice is shown instead of a picture of another choice. New setting for the distance from the top while scrolling (fixed headers). Calmer option text size.

= 0.20.1 =
* Configurator: every visible text (buttons, messages, notice, summary) can be changed in the block sidebar, so it works in any page language. The large image follows the step the visitor changed last (e.g. the interior picture after choosing an interior).

= 0.20.0 =
* New blocks: Configurator, Configurator step and Configurator option. Large image with thumbnails that follow the chosen option (with a clear notice when no matching picture exists), colour swatches, tiles and lists, single and multiple choice, rules ("cannot be combined with", "also selects"), live summary, optional labelled price simulation, undo, start again and a shareable link. Real radio buttons and checkboxes, so it also works without JavaScript; every option, image and rule is edited in the block editor.

= 0.19.1 =
* Fix: footer reveal no longer shows over other sections further up the page. The block now moves with the scroll and only slides under the section directly above it.

= 0.19.0 =
* New: Animation → Countdown to (date and time in the site time zone) on any block. The headings inside show days, hours, minutes and seconds; the paragraphs under them stay editable labels. Without headings the block shows a compact countdown.

= 0.18.1 =
* Collapse on tap: the arrow points down when the group is closed and up when it is open.

= 0.18.0 =
* New: Group → Animation → Collapse on tap (starts open or closed). A tap on the first block inside shrinks the group to it; another tap opens it. Keyboard and screen readers supported; without JS and in the editor everything stays visible.

= 0.17.1 =
* Fix: footer reveal now gives the section above it the page background when it has none of its own, so the revealed block stays hidden until the content scrolls away.

= 0.17.0 =
* New effect: Group → Animation → Reveal from behind (footer). The last block or the footer stays fixed while the content above slides up and uncovers it; only when it fits on the screen.

= 0.16.2 =
* Guarded Files module (off by default): new read-only tool read-source for allow-listed theme/plugin files (12,000 bytes at a time, super admins only). File writes on a production-labelled site stay closed unless wp-config.php sets both TFV_GUARDED_FILES_WRITE_ENABLED and TFV_GUARDED_FILES_ALLOW_PRODUCTION; every write still needs browser approval, a private backup and the SHA check.

= 0.16.1 =
* Fix: uploading or copying a video to a network site (upload-media, fix-media, sync) failed with "Call to undefined function wp_read_video_metadata()".

= 0.16.0 =
Framer effects, round three:
* Horizontal scroll: on a Group, the blocks inside move sideways while the page scrolls down (block width setting). Without motion a swipeable row.
* Image trail: on a Group, its images appear along the mouse path and fade out. On touch screens they show as normal images.
* Draggable: any block can be dragged with the mouse and springs back.
* Text effect "Scramble": letters decode from random glyphs into the text.

= 0.15.2 =
* audit-editability for another network site (site_id) no longer reports blocks of plugins that are active only on that site as unknown: they are not loaded in the request, so the check could not be right.

= 0.15.1 =
* edit-block-tree no longer warns about stale markup when only animation settings or the layout of a block change.

= 0.15.0 =
Framer effects, round two (from Framer Academy's animation lessons):
* Stacked cards: on a Group, the blocks inside stick to the top one after another while earlier ones shrink slightly (distance from top, offset).
* Video with scroll: a core Video plays forward and back with the scroll.
* Cursor label: a short text (e.g. "Ansehen") follows the pointer over a block.
* Spring easing: bouncy and soft spring curves for entrances.
* Text effect "Words light up while scrolling".
All set in the block sidebar → Animation; off with reduced motion where they move.

= 0.14.2 =
* Fix: a TFV Button set to full width on mobile was 32 px wider than the screen (padding came on top of 100 %), so the page scrolled sideways on phones.

= 0.14.1 =
* Site factory: the existing skill chain for a new website now ends with the delivery report. The editability auditor calls get-delivery-report, fixes what it lists until ready is true and hands the customer guide over; the operator may also prepare a language site and apply a blueprint.

= 0.14.0 =
* get-delivery-report: the handover report for a finished site. Every published page with its editability score and findings, the site-wide audit, a verdict and a short customer guide in the site language (German, Turkish or English). First step of the site factory.

= 0.13.1 =
* Fix: with a network MCP policy, saving tools in Easy MCP AI › Tools failed with "These changes did not apply: easy_mcp_ai_enabled_abilities". The policy now keeps the stored order of the list, so Easy MCP AI's save check passes.

= 0.13.0 =
* New module Guarded Files (TFV Studio → MCP & Guard), off by default: previewed, human-approved and reversible changes to allow-listed theme and plugin files. It writes nothing unless wp-config.php enables it on a staging site; production is always refused. Same code as the stand-alone TFV Guarded Files plugin, which takes precedence when active.

= 0.12.11 =
* get-pattern-usage: which library sections a site uses, on which pages, and which are never used. Sections now carry their pattern name (metadata.tfvPattern) when they are inserted, by AI or from the inserter; it is invisible and does not change the markup.

= 0.12.10 =
* New patterns for WordPress 7: "Hero – Page header with breadcrumbs" (core Breadcrumbs follow the page automatically) and "Services – Advantages with icons" (four core Icons the customer swaps in the toolbar). Registered only where these core blocks exist.

= 0.12.9 =
* Flip card: the back no longer shifts down by the block gap.

= 0.12.8 =
* Animation panel on Groups: Flip card. The first inner block is the front, the second the back; the card turns over on hover or on click/tap (keyboard: Enter or Space). With reduced motion the sides cross-fade. In the editor both sides stay visible.

= 0.12.7 =
* Every demo image in the library patterns and site kits has German alt text.
* Code style: the whole plugin passes PHPCS again.
* Tests updated for the new behaviour (custom scroll values, core Accordion conversion, block refs).

= 0.12.6 =
* Pop-up: headings inside take the pop-up's text colour too.

= 0.12.5 =
* Pop-up: text colour follows the theme's contrast colour, so the content is readable on the pop-up background in dark themes.
* Ticker: soft fade at both edges.

= 0.12.4 =
* Text effect "Line by line": the lines of a heading or text appear one after another.
* Pop-ups keep working when animations are switched off in Settings (only motion effects are switched off).

= 0.12.3 =
* Animation panel on Groups: Open as pop-up (centre or side panel). The group stays hidden on the website until a button or link to its anchor (#name) is clicked; close button, Esc and backdrop close it, focus moves in and back, and it works without JavaScript through the anchor. In the editor the group stays visible and editable.

= 0.12.2 =
* Animation panel: Press effect (shrink a little, push in) while a block is clicked or tapped.
* Scroll effect "Custom values": opacity, scale, vertical move and rotation at the start and the end of the scroll range, set freely.

= 0.12.1 =
* Animation panel: Magnetic. A block, e.g. a button, leans toward the mouse pointer (strength 0-100).
* Settings → Page transitions → Cursor: a dot or ring follows the pointer and grows over links and buttons; mouse and trackpad only, the normal pointer stays.

= 0.12.0 =
* Page transitions: TFV Studio → Settings → Page transitions (fade, slide up, zoom, duration). Uses the browser's view transitions between pages of the site; browsers without support load pages as usual; off for visitors who prefer reduced motion.

= 0.11.11 =
* Animation panel: Count up numbers. Every number in a heading or text counts up from 0 when it comes into view, in the format the customer typed (1.250+, 4,8, 98 %), without the line jumping.

= 0.11.10 =
* Animation panel: Text effect. Headings and text appear word by word, letter by letter or like a typewriter when they come into view, with adjustable timing. Links and bold text keep working; with reduced motion or without JavaScript the text is shown as it is.

= 0.11.9 =
* Animation panel: Ticker. The blocks inside a Row or Group scroll endlessly (logo or text band) to the left or right, with speed and pause on hover. Copies for the seamless loop are hidden from screen readers and keyboard; with reduced motion or without JavaScript the blocks stay a normal row.

= 0.11.8 =
* Animation panel: loop effects (float, pulse, spin, wiggle, bounce) with duration and strength, on any block. They combine with hover effects and stop for visitors who prefer reduced motion. First step of the Framer effects plan (docs/FRAMER-PARITY.md in the Nexus repository).

= 0.11.7 =
* New pattern "Tour – Details in tabs" (WordPress 7): programme, inclusions and prices in the core Tabs block, markup as the editor writes it. Registered only where core/tabs exists.

= 0.11.6 =
* convert-to-core: on WordPress 7 the TFV accordion becomes the core Accordion block (questions edited in place, items added with the inserter); older WordPress keeps the Details fallback.

= 0.11.5 =
* save-pattern: saves a section as a pattern of the site (unsynced by default, optional category), so the customer reuses it from the inserter. Content the customer cannot edit is refused; refs are removed from the copy.
* audit-editability: TFV block and gallery images are reported without alt text only when the Media Library has none either (images without an imageAlt attribute were missed, images whose library alt WordPress uses were reported).

= 0.11.4 =
* Stable block refs: edit-block-tree takes ref instead of path; get-page-outline lists refs. Blocks the tree tools insert, replace or duplicate, and sections named by name-sections, get one (metadata.tfvRef, invisible to the customer).

= 0.11.3 =
* audit-editability reports locks the customer cannot lift: templateLock "all"/"insert" (medium) and blocks locked against moving or removing (low). The content-only lock of set-customer-mode is not reported.
* Content findings in audit-editability now carry their code.

= 0.11.2 =
* set-customer-mode: locks the layout of a page's sections with WordPress's content-only lock; texts, images and links stay editable in place, and the customer lifts the lock with "Edit pattern". Off unless an agent calls it; "open" removes only these locks.
* name-sections: a name the tool gave follows its heading when the heading changes; a name the customer chose in the List View is never replaced.
* set-design-scope: switch whether the design also styles the theme's own elements (was only on the Design screen).

= 0.11.1 =
* Network Admin now controls the TFV MCP profile and module switches for all existing and future sites from one screen, alongside network AI write permission.
* Local settings are preserved; choosing per-site settings restores them. WordPress roles, connection scopes and confirmations remain enforced.
* Network create-site now supports independent sites by slug/path and an existing administrator user ID.
* Preserves preview, confirmation, network capability checks and audit logging; prevents reserved paths, URL collisions and stale targets.
* Independent sites stay outside language mappings and discourage search engines by default.
* Existing language-site creation remains supported.


= 0.11.0 =
* Platform modules, each switchable under TFV Studio → MCP & Guard:
* MCP bridge: opens the TFV abilities in Easy MCP AI by profile (off, read, build, full) instead of ticking them one by one; removes only what it added.
* Skills bridge: the TFV skills and a start skill appear in the MCP server instructions and in wp_get_skill.
* Editability guard: a general MCP write that carries Custom HTML, classic content, <style>/<script>, !important, per-block CSS or hand-written site CSS is paused for a person or refused; the audit score is recorded after every write. New abilities lint-content and get-guard-report.
* The editability audit and the guard share one rule set; the audit now also reports <style>, <script> and !important in content, per-block custom CSS and hard-coded colours in block styles.
* Block tree tools: edit-block-tree (nine structural operations, batch in one revision, dry run, if_match), insert-pattern, name-sections, customize-template, get-status. Block tree engine ported from Block MCP by GravityKit (GPL-2.0-or-later), see THIRD-PARTY-NOTICES.md.

= 0.10.2 =
* TFV buttons and card links keep their own colours on themes (or customer Global Styles) that colour links, e.g. Twenty Twenty-Three style variations. Found on a hosted trial site: the ghost button and the card links were painted in the theme's link colour.

= 0.10.1 =
* Can run as a bundled module of TFV Nexus: where the plugin has to name itself to WordPress (network status, activation on a new language site, plugin action link) it uses the host plugin when one carries it. No change when installed on its own.
* Deleting the plugin while TFV Nexus runs its bundled copy keeps the design, settings and presets.
* get-site-context no longer logs a PHP warning for a collection that is not registered in the current request.

= 0.10.0 =
* Agent skills: seven skills (operator, art director, theme architect, experience architect, pattern designer, interactive block architect, editability auditor) ship with the plugin. select-skills picks them per task (always-on, named by the user, or matching the task), submit-skill-handoff validates each result against its schema and the site (blocks, site isolation, contrast, real audit score, evidence, injection), get-skill and get-skill-run. Owner settings in TFV Studio → AI & MCP.

= 0.9.0 =
* Component styles: site-wide design settings for the parts of TFV blocks (cards, accordion, tabs, timeline, icon box, map, hero), the navigation and the language switcher, per device, editable in TFV Studio → Design → Components. They replace hand-written CSS. AI tools: list-component-styles, save-component-styles, rollback-component-styles. Blueprints carry them.
* Navigation link styles: only in mobile menu, button in mobile menu only, only in desktop menu.
* apply-block-style can add classes, set settings of server-rendered blocks (e.g. navigation colours) and remove leftover blocks, with preview and rollback.

= 0.8.1 =
* save-block-style accepts styles: [...] to save many styles at once; apply-block-style accepts map: [{class, style, block}] to convert many classes in one run; new network tool sync-block-styles copies block styles between sites. All with preview and rollback.

= 0.8.0 =
* Block styles: every site can define named looks for block types (e.g. a section, a gold button, a card) as theme.json style data, including the headings, links, buttons and blocks inside. WordPress generates the CSS; the editor offers them in the block sidebar, and the customer edits them in Appearance → Editor → Styles → Blocks. AI tools: list-block-styles, save-block-style, delete-block-style, rollback-block-styles. Site Blueprints carry them (block_styles), export-blueprint includes them.
* Network tool apply-block-style: converts blocks styled by a custom CSS class to a block style on any site (optionally removing the class), with preview and rollback. The AI guide describes the full workflow for converting any site built with hand-written CSS.

= 0.7.3 =
* Bundled pattern, kit and demo images move into the site's media library when content is saved (once per file, with alt text) and are linked by ID, so the customer can replace every image. Works for AI tools, site kits, blueprints and patterns inserted in the editor. Filter: tfv_studio_localize_media.
* All library patterns now score 100 for content in audit-editability (alt text added to hero, gallery and image patterns); the quality-bar test enforces it.

= 0.7.2 =
* Quality bar for agents: excellent design and editability 100. The AI guide asks agents to run audit-editability after every task until the score is 100; the audit returns target and next_step. AGENTS.md / CLAUDE.md carry the rule for coding agents, and a test audits every library pattern.
* Pattern images in "About – Editorial" and "Rooms – Featured room" have alt text.

= 0.7.1 =
* Admin bar: My Sites entries are labelled by language. Public browsable previews of the site kits in the theme library.

= 0.7.0 =
* New network tool fix-media: links images that are only referenced by URL to the site media library (copies files that live on another network site, such as a logo on the main site) and fills empty alt text from an alts map or the attachment alt. Preview, confirmation and rollback.
* manage-page and get-page also work with posts, templates (wp_template) and template parts (wp_template_part) on any network site: edit, trash and restore with backups.

= 0.6.2 =
* Fix: update-global-styles palette_add now keeps palettes that WordPress stores as a plain list (language sites created by the network).

= 0.6.1 =
* Network tools get-global-styles and update-global-styles: read and update the Styles panel CSS and palette of any network site, with revision, stale-check and rollback.

= 0.6.0 =
* Site Blueprint: one JSON format (with JSON Schema) for a whole site – design, header, footer, menu, pages and section texts. AI agents and people write it; apply-blueprint builds normal WordPress content, export-blueprint describes an existing site. Site kits now run on blueprints (premium safe_draft previews unchanged).
* Own your design: export the current design as a standalone WordPress block theme (theme.json, templates, header, footer, fonts) from TFV Studio → Library & Theme or by AI. It works without the plugin.
* Convert to core blocks: hero, cards, gallery, accordion and buttons become core WordPress blocks, so pages stay editable without TFV.
* Fix: the Library & Theme admin page failed to load.

= 0.5.4 =
* Riviera Editorial: original premium coastal site kit with six editable pages, seven Gutenberg sections, a dedicated design preset and custom header/footer.
* Accessible coastal palette, elegant bundled fonts and distinctive responsive split-screen layouts.
* Safe draft preview leaves the live front page, headers, footer and global design untouched.
* Uses locally bundled replaceable photographs, without invented prices or reservations.



= 0.5.3 =
* Scroll Transform Studio: five optional scroll-scrubbed effects (zoom, drift, rotation, fade, cinematic depth).
* Per-block editor settings: intensity, scroll start/end, preview button and reduced-motion-aware behavior.
* Animation settings remain editable and validated for Gutenberg and supported third-party blocks.


= 0.5.2 =
* Alpine Atelier: a new original, premium mountain-hospitality kit with a dedicated design preset, six editable editorial patterns, and custom header/footer designs.
* Draft installs of the Alpine Atelier kit leave the site's current public homepage, palette and theme parts unchanged.
* Scoped responsive CSS keeps the customer in control of the standard Gutenberg typography, colors, images and content.
* Added block validation coverage and safe-draft integration tests. No live deployment is included.


= 0.5.0 =
* Theme Builder: 5 header and 4 footer designs in the Site Editor, 4 page templates (TFV Landing, Content page, Detail page, Blank canvas), tools to apply and restore header/footer.
* Premium Library: 6 ready-made site kits (boutique hotel, tour operator, classic car tours, destination, wellness & spa, agency) with pages, menu, header, footer and design, installable from TFV Studio → Library & Theme or by AI, and removable again.
* AI Designer: design-page builds an editable block page from a written brief (German, English, Turkish).
* Global Design System: fluid TFV font sizes and a spacing scale in every block's typography and spacing controls, derived from the design tokens.
* Responsive Studio: set-responsive sets per-device visibility, spacing, alignment, font scale and order on any block.

= 0.4.3 =
* AI guide built in (tfv-studio/get-ai-guide) and editability audit (tfv-studio/audit-editability) so delivered sites stay editable by the customer.
* Network tools accept common alternative payload keys, REST "input" wrappers and flat previews; errors explain the next step.
* Pages with a page template missing on the target site can be published; custom Site Editor templates and their media are copied with pages and layouts.
* get-page reads big pages block by block or in chunks.

= 0.4.2 =
* migrate-section can publish a whole language section; new sync-site-layout copies menus, header/footer and Global Styles in one step; new manage-page edits any page on any network site. All available to AI agents.
* AI tools: get-cutover-status, get-page, list-navigation, cutover-language (one call per language), link-translations-auto, manage-navigation, update-site-settings, upload-media; design tools work on every network site; non-image media copied; next_action hints on errors.

= 0.4.1-rc2 =
* Fix CI lint error, add archive/visibility to update-site, add list-pages, document network payload keys.

= 0.4.1-rc1 =
* Network Manager lists target-site drafts and publishes one reviewed draft per explicit preview and confirmation.
* Publication requires Super Admin plus site publishing permissions and creates a network audit/rollback snapshot.
* Fingerprint and slug checks prevent stale previews and accidental URL conflicts; no bulk publish or homepage reassignment.

= 0.4.0-rc1 =
* Network Manager: Multisite Network Admin and Easy MCP AI Abilities integration.
* Previewed, confirmed one-way drafts and design sync with per-target media ID remapping.
* AI writes disabled by default; no automatic live migration or destructive site/user tools.


= 0.2.0 =
* Five new design languages: Nordic Calm, Desert Oasis, City Night (dark), Wellness Spa, Riviera Deco.
* Three more self-hosted fonts: Outfit, Space Grotesk, Newsreader.
* Save your own presets, export and import designs, site-wide heading size.
* Accent section style and four new patterns.

= 0.1.0 =
* First MVP release.
