# Third-party code in TFV Dynamic Studio

TFV Dynamic Studio is licensed GPL-2.0-or-later. It contains code from the project below; the original copyright and licence stay in force for that code.

## Block MCP by GravityKit

- Project: https://github.com/GravityKit/block-mcp
- Part used: the WordPress plugin `wordpress-plugin/gk-block-mcp` at commit `174acf0789c6a18c2588b12adf42efbd8dfb5a49` (2026-11-08).
- Copyright (c) GravityKit (Katz Web Services, Inc.).
- Licence of that plugin: GPL-2.0-or-later (plugin header and `readme.txt`). The separate TypeScript MCP server of the same project is MIT-licensed; none of it is used here.

| File in TFV Dynamic Studio | Origin | Changes |
|---|---|---|
| `includes/tree/class-block-mutator.php` | `includes/class-block-mutator.php` | Namespace `TFV\Studio\Tree`, text domain `tfv-dynamic-studio`, collaborators typed as `Block_Store` and `Block_Policy`, ref attribute renamed `tfvRef`, outline hint in two error messages, content read and parsed through `Block_Store` (`load_post()`, `parse_blocks()`), `wrap-in-group` writes `wp-block-group` for core blocks instead of `wp-block-core-group` (the block editor rejected the latter) |
| `includes/tree/class-block-safety.php` | `includes/class-block-safety.php` | Namespace and text domain |
| `includes/tree/class-block-store.php` (methods marked "Ported") | `includes/class-block-crud.php`, `includes/class-block-writer.php` | Reduced to plain WordPress APIs; no GravityKit Foundation, no HTML auto-transform, no MySQL locks |
| `includes/tree/class-page-tools.php`, `insert_pattern()` | `Block_Writer::insert_pattern()` in `includes/class-block-writer.php` | Pattern lookup (registry or synced-pattern ID) and the `core/block` reference follow the original; position handling, saving, block policy and editability check are TFV code |

## Used, not bundled

- **Easy MCP AI** (GPL-2.0-or-later, https://wordpress.org/plugins/easy-mcp-ai/): the platform modules connect to it through its public hooks. No Easy MCP AI code is part of this plugin. At runtime the skills bridge copies the skill texts that the installed Easy MCP AI ships into a mirror folder in `wp-content/uploads/tfv-studio/` so they keep being served.

## Ideas, no code

- **WordPress AI plugin** (GPL-2.0-or-later, https://github.com/WordPress/ai): its "Block Container Label Generation" experiment is the reason `name-sections` exists. No code was taken; TFV Dynamic Studio derives the label from the section's own heading instead of an AI provider.


## Native MCP Engine (2026-11-15)

Easy MCP AI 2.4.1 by EasyMCPAI and contributors, GPL-2.0-or-later, from
https://github.com/Codeinwp/easy-mcp-ai at 5ec3612afde0b6226348002faa99ce53996585e9.
941 upstream runtime files were frozen, with original SHA-256 values recorded in
`includes/native/vendor/UPSTREAM-PROVENANCE.json`. Copyright notices and the
bundled WP-CLI MIT license are retained. A complete GPL text ships alongside.
IBM Plex font files remain unchanged: Copyright 2017 IBM Corp., Reserved Font
Name Plex, SIL OFL 1.1, reproduced in assets/build/fonts/OFL.txt.

TFV modifications: independent namespace/constants/hooks/routes/storage, native
network policy and site context gateway, central issuer tables and media sessions,
scoped tool discovery, central approvals/audit, and independently guarded deployment.
The standalone entrypoint, Composer vendor/Themeisle SDK and uninstall code are not
bundled or booted. Vendor telemetry is disabled. Remote skill synchronisation is
disabled. Upstream updates require manual review, adaptation and testing.
**TFV MCP router ordering:** The bundled native Skill_Instructions builder places `tfv-studio` first inside the 2,000-character initialize instruction budget so the canonical entrypoint is not truncated. Other skill permissions and availability are unchanged; this is a local, reviewable adaptation of the pinned GPL derivative.\n\nAll original integration implementations remain pinned in the derivative. External
providers remain optional and require their own credentials; their live correctness
is not claimed without integration-specific tests.


## Barlow Condensed self-hosted webfonts (2026-11-18)

- Typeface: Barlow Condensed by The Barlow Project Authors (Jeremy Tribby).
- Source: https://github.com/fontsource/font-files/tree/main/fonts/google/barlow-condensed
- Licence: SIL Open Font License 1.1. The full redistributed notice is at `assets/fonts/OFL-Barlow-Condensed.txt`.
- Included: original WOFF2 Latin and Latin-ext normal style, weights 400/500/600/700/800. No binary modifications.
- Delivery: local plugin assets via WordPress theme.json font-family declarations, no external font CDN or tracking calls.
- Reference: https://fontsource.org/fonts/barlow-condensed/about
