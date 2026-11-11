# AI & MCP compatibility

TFV Dynamic Studio does **not** run its own MCP server. It registers its operations with the
**WordPress Abilities API** (WordPress 6.9+). Easy MCP AI (2.4.0+) adapts selected abilities into MCP tools
(`Easy MCP AI → Tools → Abilities`), so ChatGPT, Claude and other clients can use them through the
connection you already have.

## Setup with Easy MCP AI

1. Activate TFV Dynamic Studio and Easy MCP AI on the site.
2. **Easy MCP AI → Tools → Abilities:** select the `tfv-studio/…` abilities you want to allow and save.
   (Start with the read-only ones plus `create-page`, `update-block`, `insert-section`.)
3. In the AI client the tools appear as `wp_ability_tfv_studio_<name>`.
4. Tell the assistant to call **`get-site-context`** first. It returns blocks, patterns, collections, the active design and the content rules.

**TFV Studio → AI & MCP** lists all abilities, shows which ones are enabled in Easy MCP AI and contains the activity log.

## Why this is safe for AI editing

- **No fragile HTML.** All TFV blocks are server-rendered and stored as a block comment with JSON attributes
  (`<!-- wp:tfv/hero {"heading":"…"} /-->`). An assistant cannot produce an “invalid block”.
- **Validation.** Attributes are checked against the block schema; unknown attributes, wrong types, invalid enum values,
  unknown collections and non-image media IDs are rejected with a message that lists the valid options.
- **Sanitization.** Text is filtered like editor input (`wp_kses_post`), URLs with `esc_url_raw`; output is escaped again on render.
- **Permissions.** Every ability runs as the connected WordPress user: reading and page edits need `edit_posts` plus
  `edit_post` for the page, new pages `edit_pages`, design changes `edit_theme_options`.
- **Safe defaults.** New pages and collection entries are drafts unless publishing is requested *and* allowed.
  Every page change creates a revision. Design changes can be rolled back. Nothing is ever deleted except single blocks via `remove-block`.
- **Audit.** Every change is recorded (time, user, ability, summary) under TFV Studio → AI & MCP.

## Abilities

| Ability (`tfv-studio/…`) | Type | Capability |
|---|---|---|
| `get-site-context` | read | edit_posts |
| `list-blocks`, `list-patterns`, `list-design-presets`, `list-collection-items`, `get-page-outline` | read | edit_posts |
| `create-page` | change | edit_pages |
| `insert-section`, `update-block`, `add-cards`, `connect-collection`, `create-gallery` | change | edit_posts + edit_post |
| `remove-block` | remove | edit_posts + edit_post |
| `save-collection-item` | change | edit_posts |
| `apply-design-preset`, `update-design-tokens`, `rollback-design` | change | edit_theme_options |

Blocks are addressed by a **path** from `get-page-outline` (`"0"`, `"2.1"`) or by name (`"tfv/hero"` = first hero).

## Target commands → abilities (all verified, see TESTING.md)

| Prompt | Call |
|---|---|
| Create a premium hotel homepage. | `create-page {title, template:"hotel-home", hero:{heading,text}}` |
| Change the hero background image. | `update-block {post_id, block:"tfv/hero", attributes:{imageId}}` |
| Add three tour cards. | `add-cards {post_id, cards:[{title,text,…}×3]}` |
| Apply the Alpine Luxury design preset. | `apply-design-preset {preset:"alpine-luxury"}` |
| Update the global brand color. | `update-design-tokens {tokens:{primary:"#0a3d62"}}` |
| Create a responsive image gallery. | `create-gallery {post_id, image_ids, layout}` |
| Add an animated testimonials section. | `insert-section {post_id, block:"tfv/testimonials", attributes:{tfvAnimation:{entrance:"slide-up",stagger:120}}, inner_blocks:[…]}` |
| Connect this listing to the Tours collection. | `connect-collection {post_id, block, collection:"tfv_tour"}` |
| Generate a destination landing page. | `create-page {title, template:"destination-landing"}` |

## Without the Abilities API

On WordPress 6.6–6.8 the same operations are available over REST for logged-in users:
`POST /wp-json/tfv-studio/v1/run/<name>` with a JSON body. Collections are also regular REST post types
(`/wp/v2/tfv-tour`, …) with their fields in `meta`, so generic WordPress content tools work with them.

## What was and was not verified

Verified locally against **Easy MCP AI 2.4.0 on WordPress 7.1.4** over real MCP (JSON-RPC, Streamable HTTP, API token):
tool discovery, schemas, annotations and all nine workflows above (`tests/mcp/run.mjs`).

**Not verified:** the OAuth connection from ChatGPT/Claude to a public site, and anything on tfvtech.art –
nothing was installed or changed there. After manual installation, enable the abilities and run a first
read-only call (`get-site-context`) to confirm.


## Network Manager abilities

For secure Super Admin access across Multisite, enable TFV Dynamic Studio's `tfv-network/*` abilities in Easy MCP AI. No separate MCP server or modification to Easy MCP AI is required. Network writes require both the AI permissions switch and a confirmed preview. See [Network MCP tools](MCP-NETWORK-TOOLS.md) and [Network Security](NETWORK-SECURITY.md).
