# TFV Dynamic Studio

AI-native, premium design engine for the WordPress block editor – built for hotels, tour operators and tourism businesses.

![Croatia Classic Tours demo](docs/screenshots/demo-hero.jpg)

| | |
|---|---|
| **Blocks** | Dynamic Hero · Smart Content Cards · Interactive Gallery · Dynamic Timeline · Premium Testimonials · Inquiry Form · Collection Item Details · Scroll Progress |
| **Animation Studio** | Entrance, hover and scroll effects for *every* block (TFV, core, Kadence …), reduced-motion aware |
| **Dynamic content** | Collections (rooms, offers, experiences, tours, destinations, vehicles, …) as native post types with registered meta; connected listings update automatically; block bindings source |
| **Design library** | 30 native block patterns in 14 categories, incl. 3 full-page templates |
| **Design system** | 10 design languages (incl. a dark one) integrated with Global Styles, 11 self-hosted fonts, preview on the live page, history and rollback; save your own presets, export/import designs; per-section fine-tuning (accent, radius, heading size) |
| **AI / MCP** | 17 WordPress Abilities (validated, capability-checked, audited) – exposed as MCP tools by Easy MCP AI |
| **Multisite** | Settings, design and content are separate per site; network activation supported |

Everything a visitor sees can be edited visually in the block editor – text inline, everything else in the sidebar.

## Install

1. Download **`tfv-dynamic-studio.zip`** (GitHub → Actions → latest “Build plugin ZIP” run → Artifacts, or build it yourself, see below).
2. WordPress → Plugins → Add Plugin → Upload Plugin → choose the ZIP → Activate.
3. Open **TFV Studio** in the dashboard. Optional: **TFV Studio → Demo → Install demo**.

The ZIP contains all compiled assets. Nothing needs to be built on the server.
Requirements: WordPress 6.6+ (7.0+ recommended, Abilities API needs 6.9+), PHP 7.4+.

## Documentation

- [User guide](docs/USER-GUIDE.md) – installation, editing, collections, design, demo
- [Platform modules](docs/PLATFORM.md) – MCP bridge, skills bridge, editability guard, block tree tools (since 0.11.0)
- [AI & MCP](docs/AI-MCP.md) – Easy MCP AI setup, abilities, examples
- [Architecture](docs/ARCHITECTURE.md) – structure and technical decisions
- [Testing](docs/TESTING.md) – how to run the tests and the measured results
- [Known limitations & roadmap](docs/LIMITATIONS.md)

## Development

```bash
npm install          # build tooling (@wordpress/scripts)
npm run build        # compile blocks, editor extensions and script modules into build/
npm run package      # build + create dist/tfv-dynamic-studio.zip
npm run start        # watch mode

composer install     # optional: WordPress Coding Standards
vendor/bin/phpcs     # PHP coding standards + PHP 7.4 compatibility
npx wp-scripts lint-js src
```

Tests need a disposable WordPress development site with the plugin active – see [docs/TESTING.md](docs/TESTING.md).

## License

GPL-2.0-or-later. Bundled fonts are SIL OFL 1.1, demo illustrations are original works (see [LICENSE](LICENSE)).

## Multisite Network Manager (0.4.1-rc1)

The optional **TFV Network Manager** module is part of this plugin and runs only on Multisite. Version 0.4.1-rc1 adds read-only target-site draft discovery and one-by-one, explicitly confirmed publication with audit, safety checks and conflict-aware rollback. Super Admins can inspect sites, locales and URL collisions under Network Admin → TFV Network Manager. `tfv-network/*` WordPress Abilities integrate with existing Easy MCP AI 2.4.0; AI writes default OFF and require expiring preview plus exact confirmation. No automatic live migration. See [Network Manager](docs/NETWORK-MANAGER.md), [Migration inventory](docs/MULTISITE-MIGRATION.md), [MCP tools](docs/MCP-NETWORK-TOOLS.md), [Security](docs/NETWORK-SECURITY.md), [Release notes](docs/NETWORK-RELEASE-NOTES.md).


### Network Site Editor asset transfer (PR #6, not deployed)

The Network Manager supports individual previewed copies of **header/footer template parts**, **Gutenberg navigation menus** and **user Global Styles** between same-theme Multisite blogs. In **Network Admin → TFV Network Manager → Design Synchronization**, discover the source site's resource IDs/slugs, select the destination, preview, confirm and inspect the audit/rollback entry. Easy MCP AI discovers `tfv-network/get-layout-inventory` and `tfv-network/sync-layout` Abilities automatically after a future staging-tested installation. The source blog, existing destination customizations and all public URL routes are preserved unless a specific, confirmed target overwrite is requested. No bulk site deletion, theme file editing or live URL migration.

### Site Editor synchronization

The Network Manager can preview and synchronize individual block-theme header/footer template parts, Gutenberg navigation menus and active-theme Global Styles user overrides between two sites using the same stylesheet. Run `tfv-network/get-layout-inventory` for source IDs/slugs, then `get-sync-preview` with `action=sync-layout`, and finally `sync-layout` using the returned actor-bound token and an exact confirmation. Target overrides are preserved unless explicitly overwritten. WordPress's `wp_theme` taxonomy is retained for Site Editor discovery. Saved internal links must map to the target site; unresolved links and embedded source upload URLs are rejected. This does not migrate live URLs or copy arbitrary custom font files.


## Native MCP candidate (0.24.0-rc1)

One bundled, pinned engine under `includes/native/`, with Network Admin AI Control Center. The default remains disabled during legacy validation. See `../../docs/native-mcp/REPORT.md` and `../../docs/native-mcp/INSTALL-MIGRATE.md` for tested coverage and explicit release gates. This candidate does not claim full third-party compatibility or production approval.
