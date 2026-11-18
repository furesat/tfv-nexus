TFV Nexus

AI-native WordPress design, development and operations

TFV Nexus is the unified development platform behind TFV Dynamic Studio, a WordPress plugin for building expressive, responsive and genuinely editable websites with Gutenberg, AI-assisted design tools and a site-aware MCP integration.

> **Our principle:** Design freedom should not come at the cost of customer control. The finished website must feel custom-built and remain editable in the normal WordPress editor.

Repository: furesat/tfv-nexus
Plugin: TFV Dynamic Studio (tfv-dynamic-studio)
Focus: WordPress, Gutenberg, Multisite, native MCP, design systems and reusable components
License: GPL-2.0-or-later (see LICENSE and third-party notices)

────────

1. What we are building

TFV Nexus brings several connected capabilities together in one WordPress plugin, rather than a collection of overlapping TFV plugins:

• Design Studio: reusable Gutenberg blocks, patterns, responsive controls, design tokens, typography, animation and theme-building workflows.
• Design Compiler: a structured Design IR workflow for translating supported design decisions into registered, editable WordPress blocks. It is not a promise of automatic pixel-perfect conversion.
• Native MCP Engine: a bundled, independently controlled MCP integration with OAuth, WordPress capability checks, network/site delegation and an auditable tool catalogue.
• Legacy MCP compatibility: a bridge to an existing Easy MCP AI installation during a carefully managed migration. Native and legacy routes must not be confused.
• Network Manager: site-aware tools for WordPress Multisite, language-specific sites, reusable layouts and controlled synchronization.
• AI design skills: a coordinated design workflow covering architecture, art direction, UX, component construction, editability and visual quality assurance.
• Guarded operations: scoped permissions, previews, version/revision checks, logging and reversible change paths for sensitive actions.

The objective is not to inject an external HTML page into WordPress. It is to make the design capabilities themselves reusable and editable.

2. Architecture

ChatGPT / Claude / other authorized MCP clients
                       |
                OAuth + site scopes
                       |
           TFV Nexus Native MCP Engine
                       |
                WordPress Abilities
                       |
       +---------------+----------------+
       |                                |
   TFV Dynamic Studio              Network Manager
   Gutenberg blocks               Site isolation
   Patterns and tokens            Language sites
   Design Compiler                Permissions / audit
   AI design skills               Controlled operations
       |                                |
       +---------------+----------------+
                       |
                WordPress / Multisite
                       |
            Editable Gutenberg content

A separately installed Easy MCP AI plugin may remain active during migration. Switching a production site from legacy to native MCP requires its own verification and owner approval.

3. Non-negotiable quality standards

Design excellence and editability are equal requirements.

1. Native first: prefer WordPress core blocks, existing TFV blocks, styles and patterns. Create a new block only when the capability is genuinely missing.
2. Customer control: text, images, links, hierarchy, spacing, typography, colors and relevant interactions should be editable through supported WordPress controls.
3. Editability target: 100/100: verify with tfv-studio/audit-editability on the actual target page. The target is not an automatic claim about every generated result.
4. Visual evidence: compare desktop, tablet and mobile rendering against the source design. A valid block tree alone does not prove visual fidelity.
5. Accessibility: preserve keyboard use, semantic content, focus handling, reduced motion, legible contrast and responsive layouts.
6. Security: respect OAuth scopes, user capabilities, explicit site_id, revisions and approvals. Never infer authority from an AI prompt.
7. Asset provenance: use properly licensed images and fonts; store website images in the WordPress Media Library with appropriate alternative text.
8. Safe release process: do not deploy, publish, merge or alter production without the owner’s explicit authorization.

Do not use Custom HTML, injected site scripts or uneditable screenshot-based layouts as shortcuts to satisfy a design review.

4. Main capabilities

|Area                    |Purpose                                                                                          |
|------------------------|-------------------------------------------------------------------------------------------------|
|Gutenberg design library|Composable blocks, page sections, card layouts, editorial compositions and reusable patterns     |
|Design system           |Presets, global styles, responsive controls and reusable typography/color decisions              |
|Design Compiler         |Supported Design IR to registered Gutenberg blocks, with validation and draft-based workflows    |
|Native MCP              |AI-client access to authorized WordPress abilities, with explicit site context and access control|
|Network Manager         |Independent sites, language-site workflows, structured synchronization and Multisite policies    |
|Skills                  |Design direction, visual QA, component planning and customer-editability auditing                |
|Safety and audit        |Editability guard, preview/approval paths, recorded changes and controlled rollback              |
|Testing                 |PHP regressions, Multisite permissions, frontend JavaScript and real Gutenberg browser tests     |

Capabilities are version-dependent. Discover the actual installed modules and tools rather than assuming every feature is enabled.

5. Repository layout

.
├── AGENTS.md                               # Repository-wide agent rules
├── README.md                               # This document
├── packages/
│   └── studio/                             # Canonical WordPress plugin source
│       ├── tfv-dynamic-studio.php          # Plugin header and version source of truth
│       ├── src/                            # Block/editor/frontend source
│       ├── includes/                       # PHP modules, Abilities and native MCP
│       ├── patterns/                       # Gutenberg patterns
│       ├── design-elements/                # Reusable design capability catalogue
│       ├── skills/                         # Studio agent skills
│       ├── docs/                           # Studio and workshop documentation
│       └── tests/                          # PHP, JS, MCP and browser validation
├── scripts/
│   └── build-zip.sh                        # Installable plugin ZIP build
├── docs/                                   # Architecture, integration and test history
└── sources/                                # Research/reference sources, not runtime code

The historical standalone Studio repository is not the canonical source for Nexus development. Use furesat/tfv-nexus, especially packages/studio/, for new integrated changes.

6. Requirements

• WordPress 6.6+ and PHP 7.4+ for the plugin baseline.
• WordPress 6.9+ for workflows relying on the core Abilities API.
• WordPress Multisite for network-wide features and the bundled native MCP network runtime.
• Node.js and npm for compiling assets; PHP/Composer for development and code-standard checks.
• An authorized WordPress administrator or network administrator for configuration and installation.

The version displayed in packages/studio/tfv-dynamic-studio.php is authoritative. Release candidates should be tested on staging before updating an existing network.

7. Build an installable ZIP

From the repository root:

bash scripts/build-zip.sh

Output:

dist/tfv-dynamic-studio.zip

Alternatively, build inside the plugin package:

cd packages/studio
npm ci
npm run package

The plugin ZIP must contain the top-level directory tfv-dynamic-studio/, including tfv-dynamic-studio.php and the compiled build/ assets. The ZIP should install as an update to the existing Studio plugin, not as a second plugin with a different folder name.

For an update, verify the new plugin header version is strictly higher than the version currently installed. Check the archive before installing:

unzip -t dist/tfv-dynamic-studio.zip
unzip -p dist/tfv-dynamic-studio.zip \
  tfv-dynamic-studio/tfv-dynamic-studio.php | grep -E 'Version:|TFV_STUDIO_VERSION'
sha256sum dist/tfv-dynamic-studio.zip

The server does not need Node.js or Composer to install the completed ZIP.

8. Installation and configuration

1. Back up the WordPress database, uploads and installed plugin folder, preferably on staging first.
2. In WordPress, open Plugins → Add New → Upload Plugin and upload tfv-dynamic-studio.zip.
3. Update the existing TFV Dynamic Studio plugin. On Multisite, review network activation and the existing site settings.
4. Open TFV Studio and Network Admin → TFV Network Manager as appropriate.
5. Configure MCP modules, actor/site delegation and connection scopes. Verify the correct site ID before any write.
6. Check existing pages, Gutenberg editing, network permissions and a rollback path before production rollout.

Important: Installing or enabling a native MCP server is not the same as authorizing an AI client to edit every site. Access is constrained by the connection, WordPress capabilities and network policy.

9. Development and tests

From packages/studio/:

npm ci
npm run build
npm run test:configurator
npm run lint:js
npm run lint:css
composer install
vendor/bin/phpcs

With an isolated WordPress test installation:

WP_ROOT=/absolute/path/to/wordpress php tests/php/run.php
WP_ROOT=/absolute/path/to/wordpress php tests/e2e/tree-markup.php > /tmp/tfv-tree.json
TREE_JSON=/tmp/tfv-tree.json node tests/e2e/tree-editor.mjs

Browser tests also require their documented Playwright and local WordPress credentials/environment variables. The repository’s GitHub Actions workflows provide the comprehensive build, PHP-version matrix, Multisite and editor-browser validation.

Do not equate a passing CI run with successful deployment, customer-role editability or visual parity. Record each result separately.

10. FuresArt design workshop

FuresArt is the practical research environment for translating custom visual and interactive design patterns into portable Gutenberg capabilities.

The working process is:

Inspect original design → identify reusable behavior →
reuse/create native Gutenberg components → build editable pattern →
test save/reopen and interaction → compare actual screenshots →
audit customer editability → review and release

The current source and progress are recorded in:

• packages/studio/docs/FURESART-WORKSHOP.md
• packages/studio/design-elements/furesart-map.json

Agents continuing this work must read these files first, preserve the established source and evidence trail, and update the same ledger and catalogue. Do not restart the workshop as an unrelated website importer.

11. AI collaborator rules

Before making changes, read:

• AGENTS.md
• packages/studio/AGENTS.md
• packages/studio/docs/platform/AGENTS.md

A normal change follows:

1. Inspect the current code, installed target version, affected sites and recent CI status.
2. Choose the relevant Studio skill workflow and confirm the authorized site_id.
3. Work on a focused feature branch; change existing capabilities before adding duplicates.
4. Add appropriate unit, WordPress/editor and responsive tests.
5. Record constraints, known gaps, evidence and a rollback plan.
6. Submit a reviewable pull request. Merge, publish and deploy only when separately authorized.

Never place passwords, tokens, private customer content or unlicensed assets in commits or AI prompts.

12. Current limitations

• A native block or pattern may be technically editable while still differing from its original visual reference.
• Generated media, commercial photography and font licenses require independent verification.
• Design Compiler coverage depends on supported IR nodes and registered target blocks. Unsupported interactions must be identified, not silently discarded.
• Live deployment, legacy-to-native MCP cutover and customer-role acceptance are separate release gates.
• A 100/100 editability result is meaningful only when measured on the actual deliverable with the intended user role and content.

13. Documentation

• Platform modules and Abilities
• Nexus development plan
• Integration and third-party review log
• FuresArt workshop and continuation ledger
• Repository development rules

────────

TFV Nexus
Build beyond templates. Keep WordPress editable.