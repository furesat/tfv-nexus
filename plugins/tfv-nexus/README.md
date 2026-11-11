# TFV Nexus (plugin)

Version 0.5.0 · **development only**: not installed on any live site, not released.

TFV Nexus joins the two things TFV already runs into one platform:

- **Easy MCP AI** – the MCP connection ChatGPT and Claude already use. It stays as it is; no second server.
- **TFV Dynamic Studio** – the design engine whose output the customer edits in the block editor.

Nexus adds what was missing between them. Every module can be switched off under **Tools → TFV Nexus**.

| Module | What it does | Needs |
|---|---|---|
| `mcp-bridge` | Opens the TFV abilities in Easy MCP AI by profile: `off`, `read`, `build`, `full`. Removes only what it added; abilities ticked by hand and those of other plugins stay. Guarded Files is never managed. | Easy MCP AI |
| `skills-bridge` | Puts the TFV skills (and a router skill, `tfv-nexus`) into the MCP server instructions and `wp_get_skill`, next to the skills Easy MCP AI ships. Skills the owner switched off in Studio are left out. | Easy MCP AI |
| `editability-guard` | A general MCP write that carries Custom HTML, classic content, `<style>`/`<script>`, `!important`, per-block CSS or hand-written site CSS is paused for a person (approvals on) or refused (approvals off). After every successful write to a page, post, template or template part the Studio audit runs and the score is recorded. | – (audit needs Studio) |
| `block-tree` | `edit-block-tree`: update-attrs, update-html, replace-block, remove-block, wrap-in-group, unwrap-group, insert-child, duplicate, move – one revision per call, also for a batch (`ops`, up to 50, all or nothing), `dry_run`, `if_match`, bound-attribute protection. Custom HTML and Classic blocks are refused. `customize-template` gives theme-file headers, footers and templates a post ID so they can be edited the same way. `insert-pattern` inserts a core, theme or plugin pattern, or a synced pattern, and refuses patterns with Custom HTML or Classic blocks. `name-sections` names the top-level sections in the List View from their own heading. | – |

## Abilities

Exposed by Easy MCP AI as `wp_ability_tfv_nexus_<name>`.

| Ability | Type | Capability |
|---|---|---|
| `tfv-nexus/get-status` | read | edit_posts |
| `tfv-nexus/lint-content` | read | edit_posts |
| `tfv-nexus/get-guard-report` | read | edit_posts |
| `tfv-nexus/edit-block-tree` | change | edit_post for the target |
| `tfv-nexus/customize-template` | change | edit_theme_options |
| `tfv-nexus/insert-pattern` | change | edit_post for the target |
| `tfv-nexus/name-sections` | change | edit_post for the target |

Block paths are the ones `tfv-studio/get-page-outline` returns (`"2.1"` or `[2,1]`).

## Setup on a development site

1. Activate Easy MCP AI (2.4.0+), TFV Dynamic Studio and TFV Nexus. WordPress 6.9+ (Abilities API).
2. **Tools → TFV Nexus**: choose the ability profile (`build` for site work) and save.
3. Connect the AI client to Easy MCP AI as before. The server instructions now name the `tfv-nexus` skill; an agent starts there.

Nothing is changed on activation: no ability is opened and no option of another plugin is written until a profile is saved.

## Tests

```bash
WP_ROOT=/path/to/wordpress php tests/run.php
```

```bash
WP_ROOT=/path/to/wordpress php tests/editor-markup.php > /tmp/nexus-markup.json
```

```bash
NEXUS_JSON=/tmp/nexus-markup.json WP_USER=admin WP_PASS=… node tests/editor.mjs
```

```bash
MCP_URL=http://localhost:8881/wp-json/easy-mcp-ai/v1/mcp MCP_TOKEN=… MCP_PAGE=<draft page id> node tests/mcp.mjs
```

Results are recorded in `docs/testing/` at the repository root.

## Limits

- A hard-coded color alone does not pause a write (the Studio audit reports it afterwards).
- `update-html` replaces a block's markup and leaves its attributes alone; for blocks that keep the same value in both places use `replace-block`.
- Stable block refs are not in yet; paths are positional, so read the outline again after a change by someone else (`if_match` catches it).
- `customize-template` makes WordPress serve the saved copy instead of the theme file from then on, exactly like a first save in the Site Editor; later theme updates to that file no longer show until the copy is reset.
- `name-sections` only names top-level blocks, and only those with a heading (or a `heading`/`title` attribute) inside; the rest is listed as skipped.
- `insert-pattern` inserts at the top level of the content only.
- Without Easy MCP AI approvals switched on, a flagged write cannot be approved by a person; it is refused.
- The guard reads tool arguments. It cannot see what a tool fetches by itself (a URL import, a pattern ID); the audit after the write covers that.

Third-party code: see `THIRD-PARTY-NOTICES.md`.
