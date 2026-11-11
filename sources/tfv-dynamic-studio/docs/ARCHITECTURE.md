# Architecture

TFV Dynamic Studio is a modular extension of the block editor. It adds blocks, patterns, post types and
abilities through public WordPress APIs and replaces nothing.

## Key decisions

| Decision | Why |
|---|---|
| **All TFV blocks are dynamic** (`render.php`, `save` returns `null` or only inner blocks) | No block-validation errors ever; markup can evolve without deprecations; AI writes JSON attributes instead of HTML; output is escaped centrally. Trade-off: blocks need the plugin to render. |
| **Inline editing in the canvas + sidebar controls** | The editor preview uses the same CSS classes as the frontend, so what the customer edits is what visitors see. |
| **Container/child blocks** (cards, timeline, testimonials) | Add, delete, reorder and drag with the editor's own tools. |
| **Collections = custom post types + registered post meta** | Native admin screens, revisions, REST, per-site isolation on Multisite, no custom tables. |
| **Design presets injected into the *theme* layer of theme.json** (`wp_theme_json_data_theme`) | Presets never write to the user's Global Styles or to content. Customer edits in Site Editor → Styles sit above and always win. Switching is one option; history enables rollback. |
| **CSS custom properties (`--tfv-*`) pointing at Global Styles presets** | One token set drives all blocks; sections can re-map tokens (dark sections). |
| **Animations as one `tfvAnimation` attribute applied in `render_block`** | Works for any block, including static core/Kadence blocks, without touching their saved HTML. |
| **Interactivity API script modules, enqueued on demand** | Slider, lightbox and form load only where used. Sliders are CSS scroll-snap first, so they work without JavaScript. |
| **Abilities API instead of an own MCP server** | One integration point for Easy MCP AI and other adapters; REST mirror for older WordPress. |
| **Self-hosted variable fonts** | GDPR-friendly (no Google Fonts requests), ~730 kB for 11 families incl. latin-ext; only the two fonts of the active design are loaded. |
| **Own presets and design export as validated token sets** | A design is just ~20 tokens, so it can be saved, moved between sites and applied by AI without touching content. |

## Structure

```
tfv-dynamic-studio.php        bootstrap, autoloader, activation hooks
uninstall.php                 removes options on every site (never content)
includes/
  class-plugin.php            module wiring, lazy per-site upgrade
  class-settings.php          per-site settings (validated)
  class-blocks.php            block registration, editor data, block schema
  class-render.php            escaped rendering helpers (image, card, slider, timeline, …)
  class-animations.php        tfvAnimation attribute + render filter
  class-design-system.php     presets, tokens, fonts, theme.json filter, preview, history
  presets.php                 preset definitions
  class-collections.php       post types, meta, price formatting, queries
  class-bindings.php          block bindings source tfv/field
  class-patterns.php          pattern categories, patterns, block styles
  class-markup.php            builder for serialized block markup
  class-page-builder.php      validated block manipulation for the AI layer
  class-abilities.php         17 abilities + REST mirror
  class-audit-log.php         activity log
  class-inquiry.php           form endpoint, spam protection, script modules
  class-demo.php              Croatia Classic Tours demo (install/remove)
  admin/class-admin.php       admin menu and pages
patterns/library.php          design library
src/
  base/                       shared stylesheet (tokens, buttons, slider, motion, section styles)
  blocks/<name>/              block.json, edit.js, render.php, style.scss
  editor/                     animation panel, collection fields panel, bindings
  modules/                    Interactivity API stores (slider, gallery, inquiry)
  shared/                     shared editor components
assets/                       fonts, demo illustrations, animation runtime, admin CSS
tests/                        php (integration), e2e (Playwright), mcp (live MCP)
bin/                          ZIP builder, demo art generator
```

## Adding a block

1. Create `src/blocks/<name>/` with `block.json` (category `tfv-studio`, `style: ["tfv-studio-base", "file:./style-index.css"]`), `index.js`, `render.php`.
2. Use `TFV\Studio\Render` helpers and `get_block_wrapper_attributes()` in `render.php`.
3. `npm run build`. Registration is automatic (every folder in `build/blocks`), the Animation panel and the AI
   layer (`list-blocks`, `update-block`, `insert-section`) pick the block up from its registered attributes.

Planned blocks from the brief (before/after, tabs, counters, hotspots, sticky sections, logo carousel, pricing table, FAQ) fit this pattern.

## Security

- Capability checks on every admin action, ability and REST route; nonces on all admin forms.
- All input is validated against schemas and whitelists (enums, CSS lengths, ratios, gradients, hex colors).
- All output is escaped in `Render` (`esc_*`, `wp_kses` with an inline-tag whitelist); tests feed XSS payloads into every block.
- The public inquiry endpoint has a honeypot, a minimum fill time, a per-IP rate limit (hashed), header-injection
  protection and a recipient that only comes from settings.
- No secrets, no external requests, no custom SQL.

## Performance

- Styles and scripts load per block; the shared base stylesheet is ~11 kB, the animation runtime ~2 kB.
- Images use Media Library `srcset`/`sizes`, lazy loading, and `fetchpriority="high"` for the hero.
- No jQuery, no slider/lightbox libraries.
- Server-rendered HTML without per-user state: compatible with page caching.
