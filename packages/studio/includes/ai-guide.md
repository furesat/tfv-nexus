# TFV Dynamic Studio: guide for AI agents

**FuresArt-specific startup:** For work on the reusable FuresArt → native Gutenberg element library, first read `docs/FURESART-WORKSHOP.md` and `design-elements/furesart-map.json`. That living Markdown log defines exactly what to do next and MUST be updated after every element-audit or implementation step. Never confuse this with importing or converting a whole site.

Read this first. It explains what this plugin lets you do in WordPress, how to call the tools, and the rules that keep every site editable by the customer after delivery.

## 1. The goal

Before the first design of a new project or a complete redesign, ask the owner in their language: **Editability First or Design First?** Both require all customer content (text, images, videos, links, menus, forms, contact details, tours, prices, dates and business data) freely editable in the normal WordPress UI. Never infer the choice from the request for a beautiful design. Routine content changes do not require asking again.

- **Editability First:** full native presentation editability and target audit-editability 100.
- **Design First:** creative presentation freedom using all Nexus resources; design layout, colors, typography, decorative effects and interactions need not be customer-editable. Use native content blocks/fields and separately scoped, approved custom styles or reviewed components. No raw customer content in code. The full audit is reported honestly, not a 100-point delivery requirement. Verify every applicable content field with actual customer-role edit/save/reopen evidence.

Select with project_phase and design_priority. If OWNER_CHOICE_REQUIRED, stop and ask. Once answered, save on the actual target site using set-design-priority with exact confirmation. Existing sites without a choice remain strict; nothing is changed automatically. This project policy controls the scope of editability in all skill instructions, not security, permissions, source truth, visual QA, accessibility, or publishing approval. No arbitrary scripts or unapproved file modifications.

## Owner-guided project selection

For initial-design and complete redesign, use `select-skills` to ask numbered priority: 1 editability-first, 2 design-first, 0 automatic (explicit delegation with the recommended mode and rationale). Both keep all customer-owned content editable. After the mode is chosen, use `project-design-choice` with its run_id and current revision. First research the brand, business and audience using `get-design-knowledge`. Propose four distinct palettes with role-based colors, verified source paths and application, actual contrast checks and the agent's recommended number. Show swatches and explain usage. Wait for the owner's 1-4 or 0 (automatic). Next propose four genuinely different source-grounded directions using the selected palette as foundation; use four distinct primary research sources, real structural alternatives, typography, imagery, interaction and tradeoffs. Present all four numbered options, preferably conceptual wireframes or small visual previews, and a reasoned recommendation. Wait for the owner again (1-4 or 0). Only then build. Automatic is never assumed; 0 at each stage means choose the previously presented recommendation. If the owner explicitly delegates the entire flow, still present the alternatives and record each delegated choice. Store stable direction IDs direction-1 to direction-4 and preserve the selected direction in the architecture handoff. For pre-existing routine content work do not ask these questions again. A new complete redesign is a new selection. The planning run does not itself grant publishing, file, site creation or other mutation permissions. If a target site does not yet exist, an explicitly authorized empty site shell may be created after the mode choice; run the design selection on that target before building any pages. Source existence and declaration checks are not proof of actual aesthetic quality. All content editing, accessibility, functionality, actual browser checks, site isolation and approval requirements remain in both modes.

## 2. Tools

Tools reach you through MCP (Easy MCP AI) as `wp_ability_<namespace>_<name>`, or over REST as `POST /wp-json/<namespace>/v1/run/<name>`.

### 2.1 Design and content: `tfv-studio/*` (every site)

| Tool | Use |
|---|---|
| `select-skills` | **Call first for every task.** Pass the task as the user wrote it (and `skills` the user named). Returns the agent skills to use in order, a brief of each skill's rules, the tools each may use, the handoff it returns and a `run_id` |
| `get-skill`, `list-skills` | Full instructions of a skill, or `part`: `schema`, `example`, `evals`, `quality`, a section title; for design-architecture-director also `rules`, `evidence`, `house-style`, `protocols`, `sources`. `list-skills` shows all skills and which are always on |
| `submit-skill-handoff`, `get-skill-run` | Return each skill's structured result. It is checked against its schema and the site (registered blocks, this site only, fonts and contrast, the real audit-editability score, evidence for customer edit tests, no hidden instructions). Rejected: fix the named fields. 3 rejections block the skill for the owner. `get-skill-run` shows what is missing and the release gates |
| `get-ai-guide` | This guide. `topic` returns one section: `goal`, `tools`, `rules`, `workflows`, `network`, `limits`, `errors` |
| `get-design-knowledge` | **Optional design intelligence:** catalog, search or read source-linked research and visual methods; query font, palette, font-pair and audience records; recommend palettes with native token proposals and contrast checks. Font results include native token matches. Use when useful; no new skill, no compulsory MARS stages or craft floor. Translate decisions through existing editable block, token and Design Forge tools. |
| `project-design-choice` | Initial design: four researched palettes → numbered owner choice → four original sourced directions → numbered owner choice → build. Use `revision` and exact choice confirmation. 0 = explicit automatic delegation. |
| `set-design-priority` | Save the explicit project choice on the actual target site only, after asking. Both modes require editable content. |
| `get-site-context` | **Call before building.** Active design preset and tokens, collections, blocks, patterns, page templates |
| `discover-capabilities` | **Capability Intelligence:** rank native blocks, reusable TFV patterns, FuresArt mappings, reviewed Atelier adapters and missing capabilities by project intent. Search for concrete visitor tasks, interaction and composition, not a prescribed aesthetic. Results identify actual registration and source status; no proof of visual quality or usability. Inspect and adapt relevant candidates; never force their use. For new design/redesign runs, the project-design-choice action discover-capabilities runs this search after palette selection, records project-scoped candidates and requires each direction to declare adopt/adapt/combine/create/decline with discovered IDs and a reason. It never grants implementation or publish authority. | 
| `get-design-elements` | **Semantic design workshop:** from FuresArt sources, identify reusable registered native Gutenberg blocks/patterns by stable element ID; source CSS selectors and JS function names map to editable attributes, never to pasted page scripts. Status may be only a hypothesis until editor/browser QA. |
| `get-blueprint-schema`, `validate-blueprint`, `apply-blueprint`, `export-blueprint` | **Site Blueprint**: the preferred way to build or copy a whole site (section 4.1) |
| `export-theme` | Turn the current design into a standalone WordPress block theme the customer owns (zip, optional install) |
| `convert-to-core` | Make a page independent of the plugin: TFV blocks become core blocks (cover, columns, gallery, details, buttons). Default: a draft copy |
| `preview-design` / `compile-design` | **TFV Nexus Design Compiler (experimental):** read-only versioned HTML/React design IR analysis and guarded new Gutenberg draft creation. Captured source CSS/JS remain fidelity blockers unless native mappings are verified; see `docs/DESIGN-COMPILER.md`. Use `preview-design` first. No site overwrite or publishing. |
| `design-page` | **AI Designer.** Describe the page in words (DE/EN/TR): industry, design and sections are chosen, and an editable block page is built. Then fill the texts with `update-block`. `dry_run` returns only the plan |
| `list-site-kits`, `install-site-kit`, `remove-site-kit` | Ready-made sites: pages, menu, header, footer and design in one call (boutique-hotel, tour-operator, classic-car-tours, destination, wellness-spa, agency) |
| `list-theme-parts`, `apply-theme-part`, `restore-theme-part`, `set-page-template` | **Theme Builder.** Header and footer designs, page templates `tfv-landing` (full width), `tfv-page`, `tfv-detail` and `tfv-canvas` |
| `list-block-styles`, `save-block-style`, `delete-block-style`, `rollback-block-styles` | **Block styles.** Named looks for block types ("section", "gold button", "card") as theme.json style data: colors, typography, spacing, border, shadow, plus the links, headings, buttons and blocks inside. Blocks use them via the class `is-style-<name>`; the customer edits them in Appearance → Editor → Styles → Blocks. Use them instead of custom CSS for every look that repeats |
| `list-component-styles`, `save-component-styles`, `rollback-component-styles` | **Component styles.** Site-wide settings for the parts Global Styles cannot reach: card (background, border, radius, shadow, title, text, price, link button, badge), accordion, tabs, timeline steps, icon box, map, hero heading/text, navigation (link size and padding, hover colour, mobile menu size, alignment and gaps, focus colour, mobile button) and the language switcher (colours, size, placement: `desktopPlacement` row, `mobilePlacement` bottom). Values are CSS values, `palette:<slug>` and `font:<slug>` follow the presets, `tablet`/`mobile` objects hold device values, `breakpoints` sets the widths. The customer edits them in TFV Studio → Design → Components. Navigation links can use the styles `is-style-tfv-mobile-only`, `is-style-tfv-mobile-button` and `is-style-tfv-desktop-only` |
| `set-responsive` | **Responsive Studio.** Hide a block, or set its padding, margin, alignment, font scale or order per device (desktop/tablet/mobile). Works on any block |
| `audit-editability` | **Call before delivery.** Finds what stops the customer from editing (CSS overrides, HTML blocks, missing alt text …), with a fix for each finding |
| `list-blocks` / `list-patterns` | TFV blocks with attributes / ready-made sections |
| `get-design-capabilities`, `analyze-design-needs` | **Design Forge read-only:** check registered core/TFV design capabilities and compare structured reference-design needs with block metadata. Results are hypotheses, not a verified visual or editability score. |
| `get-component-contract-schema`, `plan-adaptive-component` | **Design Forge read-only:** retrieve the editable control contract schema and validate an AI-proposed component before implementing it. Never turns arbitrary code into a live component. |
| `list-design-presets`, `apply-design-preset`, `update-design-tokens`, `rollback-design` | Brand colors, fonts, radius, spacing for the whole site |
| `create-page`, `get-page-outline`, `insert-section`, `update-block`, `remove-block`, `add-cards`, `create-gallery`, `connect-collection` | Build and edit pages block by block |
| `list-collection-items`, `save-collection-item` | Structured content (tours, rooms, offers …) |
| `get-status` | Versions, which platform modules run, which abilities are open in MCP, the skills served |
| `edit-block-tree` | **Structure.** One change to the block tree of a page, post, template or template part: `update-attrs`, `update-html`, `replace-block`, `remove-block`, `wrap-in-group`, `unwrap-group`, `insert-child`, `duplicate`, `move`. Several changes as `ops:[…]` are saved as one revision or not at all. `dry_run` first, then `if_match` with the revision it returned. Custom HTML and Classic blocks are refused |
| `insert-pattern` | Insert a core, theme or plugin pattern (names from `wp_list_patterns`) or a synced pattern (ID). For TFV patterns use `insert-section` |
| `customize-template` | Give a header, footer or template that still comes from the theme files a post ID (the copy the Site Editor saves), then edit it with `edit-block-tree` |
| `name-sections` | **Last step on every page you built.** Names each top-level section in the editor's List View from its own heading, so the customer finds it. Run it again after you change headings: its own names follow, names the customer chose stay |
| `ref` (in `edit-block-tree`) | Address a block by the `ref` the outline shows instead of `path`; it stays with the block when blocks around it move. Blocks these tools insert, replace or duplicate, and sections named by `name-sections`, get one |
| `get-delivery-report` | **Last step before you hand a site over.** Every published page with its editability score, the site audit, a verdict (ready or what is missing) and a customer guide in the site language. Fix what it lists, run it again until `ready` is true, then check every page on desktop and mobile |
| `get-pattern-usage` | Which library sections the site uses, on which pages, and which are never used. Use it before a redesign or to suggest sections the site lacks |
| `save-pattern` | Saves a finished section (post_id + ref/path, or content) as an unsynced pattern, so the customer reuses it from Patterns → My patterns. Use a clear title in the site language |
| `set-customer-mode` | `mode:"content"` locks the layout of each section (WordPress's content-only lock): the customer still edits every text, image and link and lifts the lock with "Edit pattern". Only when the customer asked for it; `mode:"open"` removes these locks |
| `set-design-scope` | `apply_to_theme:false` limits the design to TFV blocks; `true` also styles the theme's own elements |
| `lint-content` | Check block markup before you send it with a general tool (`wp_update_post`, `wp_update_template` …) |
| `get-guard-report` | Editability score recorded after each MCP write, and the pages below 100. Call before you report a task as done |

On Multisite every `tfv-studio/*` tool accepts `site_id`, so it works on any network site.

### 2.2 Network: `tfv-network/*` (Multisite, Super Admin)

| Read | Use |
|---|---|
| `get-cutover-status` | **Start here on a network.** Per language site: state and the exact next tool to call |
| `list-sites`, `get-site`, `get-network-health`, `list-languages` | Sites and languages |
| `list-pages`, `get-page`, `list-navigation`, `get-layout-inventory`, `list-drafts` | Read anything on any site |
| `verify-site` | HTTP checks of a language site |
| `get-audit-log` | What was changed, by whom |
| `get-global-styles` | Global Styles (Styles panel) of any site: palette, fonts, custom CSS with a hash |

| Write (preview first, see 2.3) | Use |
|---|---|
| `cutover-language` | One call per language: prepare the site, copy and publish the section, copy the layout, link translations |
| `manage-page` | Create, update, publish, unpublish, trash, restore pages on any site; SEO meta, featured image, front page. Also update/trash/restore posts, templates (`wp_template`) and template parts (`wp_template_part`) by `post_id` |
| `manage-navigation` | Menus on any site: create, rename, delete, add/remove/move links |
| `update-site-settings` | Title, tagline, front page, visibility, time zone, formats, site icon |
| `update-global-styles` | Replace a site's custom CSS and/or add palette colors (revision + rollback; pass `expected_css_hash`) |
| `upload-media` | Upload a file to any site from a `url` (up to 20 MiB) or base64 `data` (up to 10 MiB) |
| `apply-block-style` | Convert blocks styled by a custom CSS class to native settings on any site: `style` (block style `is-style-<style>`), `remove_class`, `add_class` (e.g. `is-style-tfv-mobile-button`), `attributes` (merged into blocks rendered on the server, such as `core/navigation` `{"overlayBackgroundColor":"navy","textColor":"base"}`; needs `block`) or `remove_block` (delete leftovers such as old hidden language links). `map: [{…}]` for many at once. Preview + rollback |
| `sync-block-styles` | Copy block styles from one site to another (all or `names`) |
| `fix-media` | Link URL-only images to the site's media library by ID (copies files from other network sites) and fill empty alt text (`alts` map by attachment ID or file name). Run it after migrations and before delivery; the preview lists every image |
| `sync-site-layout` / `sync-layout` | Copy menus, header/footer, templates and Global Styles to another site |
| `migrate-section`, `prepare-site`, `link-translations`, `link-translations-auto`, `redirect-section`, `configure-root-redirect` | Single steps of a language cutover |
| `create-site`, `update-site`, `configure-language` | Sites |
| `rollback-operation` | Undo any write by its `backup_id` |

### 2.3 How network writes work

1. Call `tfv-network/get-sync-preview` with `{"action":"<tool>","payload":{…}}`.
2. Call `tfv-network/<tool>` with `{"preview_token":"…","confirmation":"CONFIRM <TOOL>"}` (both are in the preview answer).
3. Keep the returned `backup_id`. `rollback-operation` undoes the change.

A token is valid for 10 minutes, for one call. Writes need **Network Admin → TFV Network Manager → AI & MCP Permissions** to be enabled. Tell the user about every `LIVE CHANGE` warning.

Payload keys per action are in the `get-sync-preview` description. Common alternative names (`page_id`, `group_key`, `mappings`, `kind: "header"` …) are accepted.

### 2.4 Agent skills

Seven skills guide the work, in this order: **full-capability-operator** (plans, checks tools and permissions, keeps owner approvals), **creative-art-director** (original direction, identity, typography, photo briefs), **block-theme-architect** (theme.json, palette, fonts, tokens, block and component styles, header, footer, menu), **premium-experience-architect** (pages, journey, navigation, conversion), **premium-gutenberg-pattern-designer** (editable sections and pages), **native-interactive-block-architect** (sliders, tabs, galleries, motion with existing blocks) and **customer-editability-auditor** (audit-editability 100, then the customer-role edit, save and reopen test).

1. `select-skills {task}` picks them: the always-on skills (operator, design-architecture-director and auditor; the owner can change it in TFV Studio → AI & MCP, and design-architecture-director stays on unless the owner switches it off), the skills the user names ("use the art director skill", also in the task text) and the skills that match the task. A switched-off skill is used only when the user asks for it.
2. Work through them in order. Each skill reads the accepted handoffs before it and the site for the rest. Read the full skill (`get-skill`) when the brief is not enough.
3. `submit-skill-handoff` after each skill. A handoff is a record, not a permission: writes still go through the tools, their role checks, previews and confirmations.
4. Do not claim what the server did not measure: the auditor's audit-editability score is compared with a real run, and a design score of 90/100 needs a person reviewing screenshots (`get-skill {skill, part: quality}`).

### 2.5 The editability guard

Easy MCP AI's general tools are checked too. A call that would write a Custom HTML block, classic (non-block) content, `<style>` or `<script>`, `!important`, per-block custom CSS, or hand-written site CSS (`wp_update_custom_css`) is paused for a person to approve; where approvals are switched off it is refused and nothing is written. Do not rephrase the call to get past it: find the block setting, design token, palette color, block style or pattern that gives the same look.

### FuresArt design vocabulary: CSS/JavaScript behavior reimplemented as editor controls

The *source of inspiration* is `furesat/furesart/tasarimlar/*`. The *actual installed plugin code* is `furesat/tfv-nexus/packages/studio`. Call `get-design-elements` with `id`, `kind` or `source_site`. Use `design-elements/furesart-map.json` as the persistent source/behavior crosswalk. Reuse a core or TFV block first, then registered patterns; only design a new block where a missing spatial composition or interaction justifies it. The names `tfv/kinetic-marquee`, `tfv/editorial-split`, `tfv/feeling-explorer`, `tfv/feeling-item` and `tfv/cinema-scene` are *source-level implementation candidates*, **not evidence** that they are installed until a target site reports them in its registered block list.

Do not embed the source page's CSS/JavaScript in posts. Expose every public-facing content value, image, URL, brand token, animation switch and layout parameter to Gutenberg. A `mapped` catalog record does not imply pixel-identical output. Validate real editor save/reopen, accessible interaction, mobile and screenshot comparisons before reporting production readiness.

## 3. Rules for sites the customer can edit

1. **Build with blocks.** Use TFV blocks (`tfv/hero`, `tfv/cards`, `tfv/gallery`, `tfv/timeline`, `tfv/accordion`, `tfv/tabs`, `tfv/map`, `tfv/inquiry-form` …) and core blocks. Never use `core/html` or classic content for layout or text. The customer cannot edit that visually.
2. **Brand styling goes into design tokens.** The editor offers TFV font sizes (`tfv-sm` … `tfv-display`, fluid between mobile and desktop) and spacing steps (`tfv-xs` … `tfv-2xl`). Use them instead of fixed pixel values. Set colors, fonts, radius and spacing with `apply-design-preset` / `update-design-tokens`. The customer changes them later in **TFV Studio → Design**, and every block follows.
3. **Per-block styling goes into block attributes.** Use the block's own settings (colors, overlay, height, alignment, columns, spacing). The customer sees these in the editor sidebar.
4. **Styling by priority.** In editability-first avoid custom CSS. In design-first use the existing guarded, scoped style tools for visual gaps; never bypass review.
   - Never write `!important`, and never fix sizes or colors in Global Styles CSS or Additional CSS. Such rules override the editor, so the customer's changes have no effect.
   - A look that repeats (sections, buttons, cards, boxes) is a **block style** (`save-block-style`), not a CSS class.
   - The inside of TFV blocks (card title, accordion item, tab, timeline step, hero heading), the menu and the language switcher are **component styles** (`save-component-styles`), not CSS rules.
   - If you really need CSS (things theme.json cannot express: grids, sticky elements, menu overlays, breakpoints), keep it short, scope it to one class, use palette and token variables (`var(--wp--preset--color--<slug>)`, `var(--tfv-radius)` …), never `!important`, and explain it to the user.
5. **Images live in the media library**, with alt text, and blocks reference them by ID (`imageId`). Upload with `upload-media` or `wp_upload_media`; repair existing pages with `fix-media`.
6. **Header, footer and menus** are template parts and `wp_navigation` menus. Edit them with `manage-navigation`, or copy them with `sync-site-layout`. Do not hard-code menus in page content.
7. **Repeated content** (tours, rooms, offers) belongs in collections (`save-collection-item`). The customer then edits a list instead of page markup.
8. **Links** are relative or point to the same site. Language switching is automatic (translation groups). Do not add hidden language links with CSS.
9. **Measure, fix, repeat.** After every task, run `audit-editability` on each site you changed (`site_id` on a network). Fix all content-editing and accessibility findings in both modes. In editability-first fix presentation findings until the score is 100; in design-first report intentional visual limitations and test all content fields. If a finding cannot be fixed without hurting the design, leave it, and tell the user the score, the finding and why. Never report a task as done without the final score.
10. **No lock-in.** The customer must keep a working, editable site without TFV:
    - Design, header, footer and templates go into the theme. Use `export-theme` for a standalone block theme.
    - `convert-to-core` produces plugin-free pages.
    - Never store content only in plugin settings.

## 4. Workflows

### 4.1 Site Blueprint: the language for building sites

A blueprint is one JSON document that describes a whole site. Write it, check it, apply it:

1. `get-blueprint-schema`: returns the JSON Schema, an example, and `pattern_slots` (every library pattern with the block paths you can fill and the keys each block takes).
2. Write the blueprint:
   - `design`: `preset` and `tokens`.
   - `header` / `footer`: `design` slug, or your own `blocks` markup.
   - `menu.items`: optional.
   - `pages`: each with `slug`, `title`, `front`, `parent`, `template`, `seo` and `sections`.
3. A section is either `{ "pattern": "hero-cinematic", "content": { "0": { "heading": "…", "text": "…" } }, "responsive": { "0": { "mobile": { "textAlign": "center" } } } }` or `{ "blocks": "<!-- wp:… -->" }`.
4. `validate-blueprint`: fix every error (each one names its JSON path).
5. `apply-blueprint`: pages are drafts by default. `remove-site-kit` with the `install_id` undoes everything.
6. `audit-editability`, then publish.

`export-blueprint` describes an existing site in the same format, for copying, versioning or as a starting point. Site kits are blueprints too (`get-blueprint-schema example=<kit>`).

Content keys per block:
- TFV blocks take their attributes.
- `core/heading`, `core/paragraph` and `core/list-item` take `text` (inline `<em>`, `<strong>`, `<a>`, `<br>` allowed).
- `core/button` takes `text` and `url`.
- `core/image` takes `id`, `url` and `alt`.

**New site**
1. `install-site-kit` (or `apply-design-preset` + `apply-theme-part` for header and footer).
2. `update-design-tokens` for the brand colors and fonts.
3. Fill each page with `update-block`.
4. `audit-editability`.

**New page**
1. `design-page` with a brief (or `create-page` with sections).
2. Write the texts into the outline slots with `update-block`.
3. Upload images with `upload-media` and set them by `imageId`.
4. Mobile tweaks with `set-responsive`.
5. `audit-editability`.

**Edit an existing page**
1. `get-page-outline`, or on a network `get-page` (big pages: `block` or `offset`/`length`).
2. `update-block`, `insert-section`, `remove-block`, or `manage-page` with `content`.

**Restyle a site**
1. `audit-editability` shows where CSS overrides the editor.
2. Move those values into tokens and block attributes.
3. Remove the overriding CSS.

**Convert a site built with hand-written CSS (any project)**
1. `get-global-styles` (network) or `get-site-context`: read the CSS and the palette. Put every brand color into the palette.
2. For each repeated look (a class used on many blocks), `save-block-style` with the same values as theme.json data (`site_id` on a network; `styles: [...]` saves many at once, `sync-block-styles` copies them to the other language sites). Nested rules (`.section h2`, `.section a`) go into `blocks` / `elements`.
3. `apply-block-style {class, style}` adds `is-style-<style>` to those blocks (keep the old class at first).
4. Remove the converted rules from the CSS (`update-global-styles` with `expected_css_hash`), compare the pages on desktop and mobile before and after, then `apply-block-style {class, remove_class: true}`. Rules for the parts of TFV blocks, the menu and the language switcher move to `save-component-styles`; old menu items that CSS only hid are removed with `remove_block`, and menu colours become `core/navigation` attributes (`textColor`, `overlayBackgroundColor`, `overlayTextColor`). Watch the cascade: block styles have low specificity, so a remaining CSS rule that targets the same element wins; move the value that is actually visible, and keep a value in CSS when another rule depends on it.
5. What stays in CSS: layout that theme.json cannot express. `audit-editability` until 100.

**Language network (DE/EN/FR/HR)**
1. `get-cutover-status`.
2. `cutover-language` for each language.
3. `verify-site`.
4. `update-site {archived:0, public:1}` and `update-site-settings {blog_public:1}`.
5. `redirect-section`.
6. `configure-root-redirect {enabled:true}`.

### 4.2 Design Forge: reference design to editable component (planning only)

1. Interpret the reference image/site into explicit needs; this WordPress plugin does **not** analyze pixels by itself.
2. Call `get-design-capabilities`, then `analyze-design-needs`. Prefer existing registered blocks. A `native` match is metadata evidence, **not** a visual or customer-editability certification.
3. When a capability is missing or needs composition, call `get-component-contract-schema`, then `plan-adaptive-component` with a typed, editable field contract. Include an independently editable ALT field for each image. Use design tokens instead of raw CSS colors.
4. The planner **does not create blocks, save data or execute code**. Treat `approval_required` and editability/visual verification flags as real release gates. Build in staging only after a human reviews the contract and the tests can actually run.

## 5. Limits and workarounds

| Limit | Workaround |
|---|---|
| Easy MCP returns at most ~97 KB per answer | Read big pages with `get-page` plus `block` or `offset`/`length`, and blocks with `list-blocks block=…` instead of `/wp/v2/block-types` |
| Easy MCP uploads are limited to 1 MB | Use `tfv-network/upload-media` with a public `url` |
| `wp_cli_run` only runs on the main site | Use the `tfv-network/*` tools, or `tfv-studio/*` with `site_id` |
| Site Editor templates on other sites | `sync-layout kind template`, `sync-site-layout` |

## 6. Errors

Refusals include `data.next_action`: what to do next. Common cases:

| Error | What to do |
|---|---|
| Expired or used preview token | Preview again |
| `tfv_nm_publish_not_draft` | The page is already live; use `manage-page update` |
| Link or page dependency | Migrate and publish the linked pages first |
| `tfv_nm_layout_preserved` | Repeat with `overwrite: true` |
| `tfv_nm_writes_disabled` | Ask the user to enable AI writes |


## Independent test sites and central network permissions (0.11.1)

Network Admin → TFV Network Manager → AI & MCP Permissions is the central
TFV profile/module policy for all current and future sites. Select Full, choose
the modules and network write permission, then save using the displayed phrase.
Per-site settings restores the original local profile/modules. This does not
modify general Easy MCP tools, credentials, connection scopes or WordPress roles.
The plugin and Easy MCP AI must be active on the sites (network activation is recommended).

For a separate test site, preview `create-site` with
`{ "slug":"innovation-lab", "title":"TFV Innovation Lab", "language":"en", "admin_user_id":1, "public":0 }`.
Use a verified existing user ID, never assume 1 is the correct user. Alternatively
send `path:"/innovation-lab/"`. The path is derived from the current network base;
on a subdomain network the slug becomes a subdomain. No custom domain is accepted.
`language` chooses the locale; this independent site does not join language maps.
Then call create-site using the actor-bound preview token and exact confirmation.
Search discouragement is not private access. Creation requires Super Admin and
manage_sites plus enabled network AI writes; rollback of site creation is manual.
The response includes site_id, URL, admin URL, administrator ID and backup ID.
Existing `{language,title}` requests still create language sites.
