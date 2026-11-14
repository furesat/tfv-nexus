# Platform modules (MCP bridge, skills bridge, editability guard, block tree tools)

Part of TFV Dynamic Studio since 0.11.0. Before that they were a separate plugin, "TFV Nexus"; they were merged so that one plugin, one rule set and one update path remain.

They connect Studio to **Easy MCP AI**, the MCP connection ChatGPT and Claude already use. Easy MCP AI stays a separate plugin and is not changed; without it the two bridge modules stay off and everything else in Studio works as before.

On Multisite, **Network Admin → TFV Network Manager → AI & MCP Permissions** can set one TFV profile and module policy for all existing and future sites. It also controls the network AI write switch. Choose **Per-site settings** to release the override and recover the saved local settings. A network policy takes precedence over local controls; no local options are overwritten. General Easy MCP tools, connection grants, role checks and confirmations are unchanged.

Without a central policy, every module can be switched off under **TFV Studio → MCP & Guard**.

| Module | What it does | Needs |
|---|---|---|
| `mcp-bridge` | Opens the TFV abilities in Easy MCP AI by profile: `off`, `read`, `build`, `full`. Removes only what it added; abilities ticked by hand and those of other plugins stay. Guarded Files is never managed. | Easy MCP AI |
| `skills-bridge` | Puts the seven agent skills and a start skill (`tfv-studio`) into the MCP server instructions and `wp_get_skill`, next to the skills Easy MCP AI ships. Skills the owner switched off are left out. | Easy MCP AI |
| `editability-guard` | A general MCP write that carries Custom HTML, classic content, `<style>`/`<script>`, `!important`, per-block CSS or hand-written site CSS is paused for a person (approvals on) or refused (approvals off). After every successful write to a page, post, template or template part the audit runs and the score is recorded. | – |
| `block-tree` | `edit-block-tree`: update-attrs, update-html, replace-block, remove-block, wrap-in-group, unwrap-group, insert-child, duplicate, move – one revision per call, also for a batch (`ops`, up to 50, all or nothing), `dry_run`, `if_match`, bound-attribute protection. Custom HTML and Classic blocks are refused. `customize-template`, `insert-pattern`, `name-sections`, `set-customer-mode`, `save-pattern`. | – |
| `guarded-files` | **Off by default.** Loads TFV Guarded Files: previewed, human-approved (Tools → TFV Nexus) and reversible changes to allow-listed theme/plugin files. Even when on it writes nothing unless wp-config.php enables it on a non-production site with a private backup folder. The stand-alone plugin wins if it is active; the code is kept identical to `plugins/tfv-guarded-files`. | – |

## Abilities

Ordinary Studio abilities: same validation, permission check, Multisite `site_id`, audit log and REST fallback as the others. Easy MCP AI exposes them as `wp_ability_tfv_studio_<name>`.

| Ability | Type | Capability |
|---|---|---|
| `tfv-studio/get-status` | read | edit_posts |
| `tfv-studio/lint-content` | read | edit_posts |
| `tfv-studio/get-guard-report` | read | edit_posts |
| `tfv-studio/edit-block-tree` | change | edit_post for the target |
| `tfv-studio/customize-template` | change | edit_theme_options |
| `tfv-studio/insert-pattern` | change | edit_post for the target |
| `tfv-studio/name-sections` | change | edit_post for the target |
| `tfv-studio/set-customer-mode` | change | edit_post for the target |
| `tfv-studio/save-pattern` | change | create and publish patterns (`wp_block`); edit_post for a source page |

Block paths are the ones `tfv-studio/get-page-outline` returns (`"2.1"` or `[2,1]`).

## Setup

1. Easy MCP AI (2.4.0+) and TFV Dynamic Studio active. WordPress 6.9+ (Abilities API).
2. **TFV Studio → MCP & Guard**: choose the ability profile (`build` for site work) and save.
3. Connect the AI client to Easy MCP AI as before. The server instructions now name the `tfv-studio` skill; an agent starts there.

Updating Studio opens no ability by itself: nothing is written to Easy MCP AI's settings until a profile is saved. The guard and the skills bridge are on from the update; switch them off on the same screen if a workflow on the site needs hand-written CSS or its own skills folder.

## Tests

```bash
WP_ROOT=/path/to/wordpress php tests/php/run.php platform
```

```bash
WP_ROOT=/path/to/wordpress php tests/e2e/tree-markup.php > /tmp/tree-markup.json
```

```bash
TREE_JSON=/tmp/tree-markup.json WP_PASS=… PW_CHROMIUM=/opt/pw-browsers/chromium node tests/e2e/tree-editor.mjs
```

```bash
MCP_URL=http://localhost:8881/wp-json/easy-mcp-ai/v1/mcp MCP_TOKEN=… MCP_PAGE=<draft page id> node tests/mcp/platform.mjs
```

## Limits

- The guard stops a write only for content the customer could not edit at all (Custom HTML, classic content, `<style>`, `<script>`, `!important`, per-block CSS). Everything else the audit knows (images by URL, missing alt text, shortcodes, hard-coded colours) is reported, not blocked.
- `update-html` replaces a block's markup and leaves its attributes alone; for blocks that keep the same value in both places use `replace-block`.
- Stable block refs are not in yet; paths are positional, so read the outline again after a change by someone else (`if_match` catches it).
- `customize-template` makes WordPress serve the saved copy instead of the theme file from then on, exactly like a first save in the Site Editor; later theme updates to that file no longer show until the copy is reset.
- `name-sections` remembers the name it gave (`metadata.tfvAutoName`): while the name is unchanged it follows the heading; once the customer renames the section it is theirs. `overwrite:true` replaces every name, the customer's too.
- `set-customer-mode` locks only top-level blocks that support WordPress's `templateLock` (group, columns, cover …) and have inner blocks; a lock someone else set is left alone. Its marker is `metadata.tfvCustomerMode`.
- `name-sections` only names top-level blocks, and only those with a heading (or a `heading`/`title` attribute) inside; the rest is listed as skipped.
- `insert-pattern` inserts at the top level of the content only.
- Without Easy MCP AI approvals switched on, a flagged write cannot be approved by a person; it is refused.
- The guard reads tool arguments. It cannot see what a tool fetches by itself (a URL import, a pattern ID); the audit after the write covers that.

Third-party code: see `THIRD-PARTY-NOTICES.md` in the plugin root.
