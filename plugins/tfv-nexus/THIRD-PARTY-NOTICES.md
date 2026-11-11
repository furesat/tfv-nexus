# Third-party code in TFV Nexus

TFV Nexus is licensed GPL-2.0-or-later. It contains code from the project below; the original copyright and licence stay in force for that code.

## Block MCP by GravityKit

- Project: https://github.com/GravityKit/block-mcp
- Part used: the WordPress plugin `wordpress-plugin/gk-block-mcp` at commit `174acf0789c6a18c2588b12adf42efbd8dfb5a49` (2026-11-08).
- Copyright (c) GravityKit (Katz Web Services, Inc.).
- Licence of that plugin: GPL-2.0-or-later (plugin header and `readme.txt`). The separate TypeScript MCP server of the same project is MIT-licensed; none of it is used here.

| File in TFV Nexus | Origin | Changes |
|---|---|---|
| `includes/blocks/class-block-mutator.php` | `includes/class-block-mutator.php` | Namespace `TFV\Nexus\Blocks`, text domain `tfv-nexus`, collaborators typed as `Block_Store` and `Block_Policy`, ref attribute renamed `tfvRef`, outline hint in two error messages, content read and parsed through `Block_Store` (`load_post()`, `parse_blocks()`), `wrap-in-group` writes `wp-block-group` for core blocks instead of `wp-block-core-group` (the block editor rejected the latter) |
| `includes/blocks/class-block-safety.php` | `includes/class-block-safety.php` | Namespace and text domain |
| `includes/blocks/class-block-store.php` (methods marked "Ported") | `includes/class-block-crud.php`, `includes/class-block-writer.php` | Reduced to plain WordPress APIs; no GravityKit Foundation, no HTML auto-transform, no MySQL locks |
| `includes/blocks/class-page-tools.php`, `insert_pattern()` | `Block_Writer::insert_pattern()` in `includes/class-block-writer.php` | Pattern lookup (registry or synced-pattern ID) and the `core/block` reference follow the original; position handling, saving, block policy and editability check are TFV Nexus code |

## Used, not bundled

- **Easy MCP AI** (GPL-2.0-or-later, https://wordpress.org/plugins/easy-mcp-ai/): TFV Nexus connects to it through its public hooks. No Easy MCP AI code is part of this plugin. At runtime the skills bridge copies the skill texts that the installed Easy MCP AI ships into a mirror folder in `wp-content/uploads/tfv-nexus/` so they keep being served.
- **TFV Dynamic Studio** (GPL-2.0-or-later): called through its classes and abilities.

## Ideas, no code

- **WordPress AI plugin** (GPL-2.0-or-later, https://github.com/WordPress/ai): its "Block Container Label Generation" experiment is the reason `name-sections` exists. No code was taken; TFV Nexus derives the label from the section's own heading instead of an AI provider.
