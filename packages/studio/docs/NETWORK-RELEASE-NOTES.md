# 0.10.0: agent skills in the plugin

- **Seven agent skills ship with the plugin** in `skills/`: full-capability-operator, creative-art-director, block-theme-architect, premium-experience-architect, premium-gutenberg-pattern-designer, native-interactive-block-architect and customer-editability-auditor. Each has instructions, a handoff JSON Schema, an example and evaluations. `skills/registry.json` sets their order, keywords (EN/TR/DE), aliases, the handoffs each reads and the real abilities each may use.
- **`select-skills {task, skills?, mode?}`** picks the skills for a task: the always-on skills, the skills the user names (as a parameter or in the task text, e.g. "use the art director skill") and the skills that match the task. It returns them in order with a short brief, the abilities, the handoff fields and a `run_id`. The task text is data: it cannot add skills, abilities or permissions.
- **`submit-skill-handoff`** checks each handoff against its schema (built-in JSON Schema 2020-12 validator) and against the site: registered blocks, the run's site only, routes, components and interactions, fonts and 4.5:1 contrast, evidence for customer edit tests, no instruction-like text. The auditor's audit-editability score is compared with a real server run. Rejections name the failing fields; after three the skill is blocked for the owner. `get-skill-run` shows the release gates.
- **`get-skill`, `list-skills`**; `get-ai-guide` now starts with select-skills and lists the skills, and write abilities remind the agent of the next skill of its open run.
- **TFV Studio → AI & MCP → Agent skills:** the owner chooses always-on and switched-off skills (network-wide on Multisite).
- Runs are stored per site and per user. Another user or another network site cannot read them.

# 0.9.0: component styles

- **Component styles** (`list-component-styles`, `save-component-styles`, `rollback-component-styles`, also with `site_id`):
  - Site-wide design settings for the inside of TFV blocks, which Global Styles cannot reach: card, accordion, tabs, timeline steps, icon box, map and hero.
  - They also cover the navigation (link size, weight and padding, hover colour, gaps, mobile menu size, alignment and spacing, focus colour, mobile button) and the language switcher (colours, size, shape, `desktopPlacement: row`, `mobilePlacement: bottom`).
  - Every setting is a CSS custom property that the block stylesheets read, with the old look as fallback. A site without settings looks exactly as before.
  - Settings can differ on tablet and mobile, with breakpoints per site. Values are validated: no braces, semicolons, `url()` or `!important`. `palette:<slug>` and `font:<slug>` follow the presets. Every change is kept for rollback.
  - The customer edits them in **TFV Studio → Design → Components**. Site Blueprints carry them (`component_styles`), and `export-blueprint` includes them.
- **Navigation link styles:** "Only in mobile menu", "Button in mobile menu only" and "Only in desktop menu" (`is-style-tfv-mobile-only`, `is-style-tfv-mobile-button`, `is-style-tfv-desktop-only`).
- **`apply-block-style`** now also does `add_class`, `attributes` (merged into blocks rendered on the server, such as `core/navigation` colours) and `remove_block` (delete leftovers such as hidden old language links). All with preview and rollback. Attributes of blocks with saved markup are refused, so blocks stay valid in the editor.
- **`tests/e2e/css-compare.mjs`:** `REPLACE_STYLES`, `APPEND_CSS`, `PREP_JS` and `MUTATE_JS` simulate a new plugin build and markup changes on live pages before anything is written.

# 0.8.1: bulk block styles

- Applied live: 19 block styles on DE, EN, FR and HR, defined once on EN and copied with `sync-block-styles`.
  - The styles are section, header bar, footer, benefit bar, story, dark band, newsletter, tab bar, info box, box, route box, copyright line, small print, lead text, route stops, route heading, subheading and the gold buttons.
  - 364 blocks carry them. The customer edits them in Appearance → Editor → Styles → Blocks.
  - The custom CSS went from 36.4 KB to 32.5 KB.
  - Checked with `tests/e2e/css-compare.mjs` on 44 pages × 3 views and with screenshots. The only accepted difference: WordPress makes the 15 px lead text fluid on mobile (14 px at 390 px).
- New developer helpers: `bin/block-style-css.php` and `tests/e2e/css-compare.mjs`.

- `save-block-style {styles: [...]}` saves many styles at once. All of them are validated first; nothing is saved if one is invalid.
- `apply-block-style {map: [{class, style, block?, remove_class?}]}` converts up to 100 classes in one run, with one backup.
- `sync-block-styles {source_site_id, target_site_id, names?}` copies block styles to another site. It has preview and rollback.

# 0.8.0: block styles instead of custom CSS

- **Block styles** (`list-block-styles`, `save-block-style`, `delete-block-style`, `rollback-block-styles`, also with `site_id`):
  - A site defines named looks for block types as theme.json style data: color, typography, spacing, border, shadow, dimensions, background and outline.
  - A look can also style what is inside the block: `elements` (link, heading, h1-h6, button, caption, cite, with `:hover` / `:focus-visible`) and nested `blocks`.
  - They are registered with `register_block_style`, so WordPress builds the CSS and the editor lists them in the Styles panel. The customer edits them in Appearance → Editor → Styles → Blocks.
  - Values are validated: no raw CSS and no injection. Every change is kept for rollback.
- **Site Blueprints** accept `block_styles` and `export-blueprint` includes them, so a design system moves between projects.
- **`apply-block-style`** (network, preview + rollback) adds `is-style-<style>` to every block with a given CSS class and can remove the old class. The markup stays the way the editor saves it (checked in the block editor).
- **AI guide:** a step-by-step workflow for converting any site built with hand-written CSS into palette colors, block styles and a small rest of layout CSS.

# 0.7.3: patterns produce editability 100

- Images bundled with the plugin (patterns, site kits, demo) are copied into the site's media library when a page, post, template or part is saved, once per file and with their alt text, and the blocks reference them by ID (`core/image` `id`, TFV `imageId`, gallery `images[].id`). This covers AI tools, kits, blueprints and patterns inserted by hand in the editor. Turn it off with the `tfv_studio_localize_media` filter.
- Every library pattern now scores 100 for content: hero, gallery and image patterns carry alt text. `test-quality-bar.php` no longer skips URL-only images.

# 0.7.2: quality bar

- Rule for every agent and every generator: the design is excellent **and** editability is 100. The AI guide asks agents to run `audit-editability` after each task until the score is 100 (or to report why not). The audit returns `target: 100` and `next_step`. `AGENTS.md` / `CLAUDE.md` carry the rule for coding agents; `tests/php/test-quality-bar.php` audits every library pattern.
- Applied live with `fix-media`: logos on all four language sites now come from each site's own media library, and all empty alt texts are filled in the page language (DE from the library, EN/FR/HR translated). The leftover "Hello world" posts and the unused "Croatia Visual" templates are in the trash. Editability score on DE, EN, FR and HR: **96**. The only remaining finding is the size of the design CSS (37 KB).

# 0.7.0: images and layout records

- `fix-media` (write, preview + rollback): images referenced only by URL are linked to the site's media library by ID (`core/image` `id` + `wp-image-N`, TFV `imageId`). Files that live on another network site are copied first, for example the main-site logo used in language-site headers. Empty alt text is filled from an `alts` map (attachment ID or file name) or the attachment's alt. Unknown external images are left alone. The changed markup is what the editor saves (checked in the block editor).
- `manage-page` and `get-page` accept posts, templates and template parts by `post_id`: update (title, content), trash and restore, each with a backup.
- Applied live: the four language sites serve the design CSS without any `!important`. Rules that must beat theme defaults are raised with `:not(#_)`, so editor settings (inline styles, preset classes) still win. Colours come from the palette, and tints use `color-mix()` of palette colours (new palette colour `cct-gold-deep`). Only 4 decorative colours stay hard-coded. Computed styles of 14 pages × 3 views match, and screenshots are identical.

# 0.6.2

- Fix: `update-global-styles` `palette_add` handles palettes stored as a plain list (sites copied by the network), not only origin-keyed ones.
- Applied live: the four language sites now serve the cleaned CSS (75 of 225 `!important` kept, all verified as needed). Computed styles and screenshots match the previous version. Brand colors use palette variables with hex fallbacks.

# 0.6.1: Global Styles on every site

- `get-global-styles` (read) and `update-global-styles` (write): the Styles panel custom CSS and palette of any network site.
- WordPress keeps a revision of every write, a network backup allows rollback, and `expected_css_hash` refuses the write when the CSS changed meanwhile.
- Used to make the language sites editable: `!important` rules that override the editor are removed and the brand colors move into the palette.

# 0.6.0: Site Blueprint and no lock-in

- **Site Blueprint** (`includes/blueprint.schema.json`; tools `get-blueprint-schema`, `validate-blueprint`, `apply-blueprint`, `export-blueprint`): one JSON document for a whole site.
  - Covers design preset and tokens, header and footer (design slug or block markup), menu, and pages with parent, template, SEO and sections.
  - A section is a library pattern with content and responsive overrides by block path, or free block markup.
  - `pattern_slots` lists every editable path and its keys.
  - Errors are reported with JSON paths.
  - Enums are live, so presets and header/footer designs added by kits are valid.
  - The site kits are now blueprints; the premium `safe_draft` rule is kept.
- **Theme export** (`export-theme`, plus a button in TFV Studio → Library & Theme): a standalone block theme with `theme.json` (palette, fonts with bundled files, fluid sizes, spacing, element styles), header, footer and page templates. The header and footer are converted to core blocks, and any block left over is reported.
- **Core converter** (`convert-to-core`): hero → cover, cards → columns, gallery → gallery, accordion → details, button → buttons. Draft copy by default; `replace` keeps a revision. Blocks without a faithful equivalent are kept and listed.
- **Fix**: the 0.5.0 Library & Theme admin page referenced classes outside its namespace.
- **Tests**:
  - `test-blueprint.php` (49 assertions).
  - `tests/e2e/native-blocks.*` validates in the real editor the converted versions of all library patterns, the exported theme files and blueprint sections (58 items).
  - The builder test now accepts kit-added header and footer designs.

# 0.5.4: Riviera Editorial · premium coastal site kit

- An independent, original Mediterranean editorial kit with Cormorant Garamond / Manrope typography, sea-ink and parchment tokens, clean split-screen layouts and restrained clay accents.
- Seven fully editable Gutenberg patterns: split hero, introduction, stays, experiences, journal, manifesto and inquiry. Six assembled pages and dedicated mobile-friendly native header/footer.
- Site kit slug: `riviera-editorial`. Draft install (`status=draft`) is non-destructive: neither active homepage nor theme parts nor design preset change until a deliberate publish/apply.
- Demo photos reuse locally bundled licensed TFV media and are clearly replaceable. No copied Framer templates, paid assets, fabricated rates, reviews or real-time availability.
- Responsive, scoped stylesheet with reduced-motion accessibility and no impact on the existing Croatia Classic Tours installation.
- Editor block-validation test expanded and isolated PHP integration tests added. No production deployment.

# 0.5.2: Alpine Atelier · original premium hospitality kit

- A new optional `alpine-atelier` site kit, preset and 6 editor-native patterns (cinematic hero, asymmetric introduction, accommodations, experiences, manifesto, inquiry).
- A header and footer specifically composed for this kit, registered through extensible Theme Builder filter hooks.
- 5 main content pages plus legal placeholders added by the existing Site Kits framework. No prices, fabricated guest testimonials or availability claims.
- Responsive styles are tightly scoped to Alpine classes and respect reduced-motion preferences; no third-party photography, logos or code is bundled.
- **Safe preview:** installing Alpine Atelier as a draft creates drafts and a standalone navigation only. It does **not** override the active homepage, site header/footer or design preset. Publishing and applying the design is a separate intentional action.
- Adds PHP integration assertions for catalog, block parse, and non-destructive draft preview; expands editor validation to Alpine patterns. Full WordPress/Playwright validation remains required in CI before merging.
- The existing Croatia Classic Tours production site is untouched.

# 0.5.0: Theme Builder, site kits, AI Designer

- **Theme Builder**:
  - Header designs: classic, dark sticky, centered, contact top bar, minimal.
  - Footer designs: three columns on dark, CTA band, centered, minimal.
  - All are built from core blocks with palette colors and appear in the Site Editor "Replace" panel.
  - Page templates `tfv-landing`, `tfv-page`, `tfv-detail` and `tfv-canvas`.
  - Tools: `list-theme-parts`, `apply-theme-part` (optional `menu_id`), `restore-theme-part`, `set-page-template`.
- **Site kits** (`list-site-kits`, `install-site-kit`, `remove-site-kit`, plus TFV Studio → Library & Theme): boutique-hotel, tour-operator, classic-car-tours, destination, wellness-spa, agency. A kit creates pages from library sections (existing slugs are kept), a main menu wired into the header and footer, the design preset and the front page. Removing a kit restores the previous state.
- **AI Designer** (`design-page`): turns a brief into an editable page. It recognises industry, tone and wanted sections (German, English, Turkish), returns the outline as text slots, and has a `dry_run` mode.
- **Design system**: fluid font sizes `tfv-sm` … `tfv-display` and spacing steps `tfv-xs` … `tfv-2xl` in `theme.json`, scaled by the `heading_scale` and `section_spacing` tokens.
- **Responsive Studio** (`set-responsive`): per-device settings on any block, stored in the block comment only, so the block's HTML stays valid.
- Verified: new integration test (56 assertions), editor validation of all header/footer designs and templates (`tests/e2e/theme-builder.mjs`), screenshots of an installed kit on desktop and mobile.

# 0.4.3: built for AI agents and customer editing

Based on the failed calls ChatGPT made on the live network (MCP audit log).

- New `tfv-studio/get-ai-guide`: the plugin explains itself to any AI agent: tools, network write flow, rules for customer-editable sites, workflows, MCP limits and errors (`includes/ai-guide.md`).
- New `tfv-studio/audit-editability`: score and findings with fixes for what keeps a customer from editing by hand: `!important` CSS overriding block settings, hard-coded colors, Custom HTML and classic content, blocks of inactive plugins, images without media ID or alt text.
- Payload tolerance: `page_id`, `source_page_id`, `group_key`/`key`/`translation_key`, `mappings`/`translations`, `kind: header|footer|menu|styles|template`, a REST `{"input": …}` wrapper, flat previews without `payload`, `token`/`confirm`.
- `publish-page` no longer fails with `invalid_page_template`: missing templates are dropped with a warning; `migrate-section` copies custom Site Editor templates first.
- `sync-layout` / `sync-site-layout` copy Site Editor templates (`kind: template`) and copy referenced media (also in Global Styles) instead of refusing.
- `get-page` returns the outline only for pages over 60 KB; read one block with `block` or page through with `offset`/`length` (Easy MCP's 97 KB answer limit).
- Clearer errors with `next_action`, e.g. "already live → use manage-page update".

# Network Manager 0.4.2: full AI cutover

- `migrate-section` `mode=publish` works: the tree is copied as drafts, then published together when no media or old-section link is unresolved (otherwise it stays draft and `publish_blocked` explains why). Re-runs update the same live pages.
- New `sync-site-layout`: copies all published menus, customized header/footer template parts and Global Styles from one site to another in one confirmed step. Menu and markup links to the old section are remapped to the published target pages; links to other language sites stay untouched. One rollback undoes the whole step.
- New `manage-page`: create, edit, publish, unpublish, trash, restore any page on any network site, or set it as front page, with a backup per change.
- Fix: layout sync treated every subdirectory site URL (and main-site uploads under `/sites/N/`) as a main-site URL.
- Verified on a local Multisite: new end-to-end AI test (30 assertions) drives the cutover only through the abilities.
- New read tools: `get-cutover-status` (per-language progress and the exact next step), `get-page` (content, outline, SEO meta, translations on any site), `list-navigation`.
- New `cutover-language`: prepare, migrate and publish, layout copy and translation links for one language in a single confirmed call, with one rollback.
- New `link-translations-auto`, `manage-navigation`, `update-site-settings`, `upload-media`; `manage-page` sets SEO meta and featured images.
- All `tfv-studio/*` design tools accept `site_id` on Multisite.
- Section and page copies now include PDFs and other non-image media.
- Refusals carry a machine-readable `next_action`.

## Unreleased: Croatia Classic Tours language-network cutover (draft, 2026-11-10)

- Added root-only opt-in Accept-Language 302 negotiation with q-values, cookie override, private/no-store and Vary responses; a no-header HTML language chooser; and strict non-root exclusions.
- Language switcher now uses published translation-group post links, removes TR, and sets a language cookie via a clean-URL handoff. Published translation pages emit short hreflang codes and x-default EN.
- Added confirmed, preview-token-bound `migrate-section` staging with hierarchy, old→new URL map, image remapping, source metadata, reversible page/option snapshots and audit logging.
- Added `prepare-site`, read-only `verify-site`, `redirect-section` with exact HTTP-200 target check, and `configure-root-redirect`; all write actions reuse Network Manager permissions and confirmations.
- Added PHP integration fixture, local-only Playwright smoke checks, and a staged production runbook.
- Bulk publish and full layout copying were added in 0.4.2.

# Network Manager 0.4.1-rc2: review fixes

- Fix: PHPCS error in `class-publication.php` (Yoda condition) that made the CI lint step fail.
- `tfv-network/update-site` can archive / un-archive a site and change search-engine visibility (`archived`, `public`), with preview, audit and rollback; the main site is protected.
- New read-only `tfv-network/list-pages`: page inventory of any network site with status, parent, front-page flag and link (previously only drafts were visible to AI agents).
- `get-sync-preview` now documents the payload keys of every action, so MCP clients no longer have to guess them.
- Verified on a local WordPress 7.1.4 single site and Multisite: PHP integration 398 / 443 assertions, Playwright acceptance 32/32, all 23 recovered library blocks inserted, saved and reopened in the real block editor without validation errors.

# Network Manager 0.4.1-rc1: reviewed draft publishing

- Read-only paginated `tfv-network/list-drafts` ability to discover destination-site draft page IDs.
- `tfv-network/publish-page` publishes one reviewed draft with Super Admin and target site capabilities, expiring preview, literal confirmation, fingerprint and URL validation, audit and rollback.
- Content Migration UI gains **Find draft page IDs** and **Publish reviewed draft**.
- PHPUnit and integration coverage for permissions, stale previews, replay rejection and publish/rollback; read-only admin browser assertions.
- No bulk publish, auto translation, menu edits, new site creation or homepage changes.
- Gate: GitHub lint/build/package and disposable WordPress Multisite staging with Easy MCP AI and publishing/rollback verification before live deployment.

# Network Manager release candidate 0.4.0-rc1

- Adds `Network Admin → TFV Network Manager` with seven operational sections.
- Adds 16 `tfv-network/*` Abilities with the existing WordPress Abilities API / Easy MCP AI adapter.
- Adds read-only site/language/collision inventory, verified translation mapping, SEO alternate link markup and compact mobile-navigation language controls.
- Adds guarded site creation/title/locale updates, TFV design sync, draft-only page sync and attachment ID remapping.
- Adds actor-bound expiring previews, required literal confirmation, network audit and supported snapshot rollback.
- Adds read-only E2E smoke test, PHP integration assertions and security/migration documentation.

**Release gate:** GitHub lint/build artifact must pass; then manually test against disposable Multisite, test network-admin/REST/MCP impersonation boundary, test all 7 panels, test media metadata and page rendering, test rollback/restore, and perform URL conflict audits. No deployment or merge in this PR.


### Site Editor synchronization increment

Added `get-layout-inventory` (read only) and `sync-layout` (previewed write) abilities through the existing Easy MCP AI bridge. Administrators can selectively copy block-theme headers/footers, Gutenberg navigation posts and user Global Styles on the same active theme, with source/target fingerprints, per-target ID mapping, target-overwrite protection and recoverable post snapshots. No live migration or automatic URL changes. This is a development PR feature, not a deployed release.

### WordPress Site Editor compatibility fixes

- Store template part overrides under their **slug**, and use WordPress's `wp_theme` taxonomy for theme ownership.
- Lookup the effective published Global Styles override by `wp_theme` taxonomy, matching WordPress core.
- Rewrite known Gutenberg navigation anchor markup in both `innerHTML` and `innerContent`; reject unresolved source-site links instead of leaving navigation pointing to the wrong language blog.
- Keep custom font uploads, external assets and live language-path migrations out of the automated scope until separately validated.
