# Testing

All tests ran in a local development environment (never against tfvtech.art):
WordPress **7.1.4**, PHP **8.3**, SQLite, Twenty Twenty-Five, with **Kadence Blocks 3.9.0** and **Easy MCP AI 2.4.0** active.

## Results (2026-11-10)

| Suite | Result |
|---|---|
| PHP integration tests – single site | **394 assertions, 0 failed** |
| PHP integration tests – Multisite, plugin **network-activated**, running from the **packaged ZIP** | **401 assertions, 0 failed** |
| Playwright end-to-end (real editor + frontend) | **32 checks, 0 failed** |
| Live MCP through Easy MCP AI | **17 checks, 0 failed** |
| PHPCS (WordPress standard + PHPCompatibility 7.4+) | clean |
| ESLint (`@wordpress/eslint-plugin`) | clean |

### Visual editability acceptance tests (brief §15)

| # | Check | Result |
|---|---|---|
| 1 | Replace the hero image (Media Library upload + select) | ✅ |
| 2 | Edit the hero heading (inline) | ✅ |
| 3 | Change button text | ✅ |
| 4 | Change button destinations | ✅ |
| 5 | Change background colors | ✅ |
| 6 | Enable and disable animations | ✅ |
| 7 | Modify animation timing | ✅ |
| 8 | Add content cards | ✅ |
| 9 | Remove content cards | ✅ |
| 10 | Reorder cards | ✅ |
| 11 | Upload new gallery images | ✅ |
| 12 | Modify responsive settings | ✅ |
| 13 | Insert a reusable design section (pattern inserter) | ✅ |
| 14 | Create new dynamic content (tour with price and facts) | ✅ |
| 15 | Dynamic content updates automatically | ✅ |
| 16 | Save the page | ✅ |
| 17 | Reopen the editor | ✅ |
| 18 | All changes persist | ✅ |
| 19 | No block validation errors | ✅ |
| 20 | Frontend matches the intended design (desktop + mobile) | ✅ |

Additional automated checks: all 30 patterns valid in the editor; all 10 design languages checked for WCAG AA contrast; own presets and design export/import; lightbox by keyboard incl. focus return;
exclusive timeline accordion; per-section design fine-tuning with live preview; scroll animations reveal everything; inquiry form submission; reduced-motion;
no-JavaScript fallback; carousel controls; Kadence Blocks coexistence (Kadence heading animated by TFV); no JavaScript errors.

### AI workflows through MCP

Create hotel homepage · change hero background · add three tour cards · apply Alpine Luxury · update brand color ·
create gallery · add animated testimonials · connect listing to Tours · generate destination landing page –
all executed through `easy-mcp-ai/v1/mcp`, plus rejection of invalid input and design rollback.
The page built this way opened in the editor with 62 blocks and 0 invalid.

### Lighthouse (demo page, local PHP built-in server, both companion plugins active)

| | Performance | Accessibility | Best Practices | SEO |
|---|---|---|---|---|
| Desktop | **100** | **96** | **96** | **92** |
| Mobile | **90** | **100** | **96** | **92** |

LCP 0.8 s desktop / 3.4 s mobile (simulated slow 4G), CLS 0, TBT 0 ms.
Remaining findings are outside the plugin: the theme's navigation list markup (accessibility), a missing favicon on
the dev site (best practices) and a missing meta description (SEO – normally provided by an SEO plugin).
These are local measurements; production values depend on hosting, caching and real photography.

## Running the tests

Use a **disposable development site** with the plugin active.

```bash
# PHP integration tests (run inside WordPress, no PHPUnit needed)
WP_ROOT=/path/to/wordpress php tests/php/run.php            # add WP_HOST=… if not localhost:8881
WP_ROOT=/path/to/multisite WP_HOST=localhost php tests/php/run.php

# End-to-end (demo installed, outgoing mail short-circuited on the dev site)
WP_BASE_URL=http://localhost:8881 WP_USER=admin WP_PASS=… node tests/e2e/run.mjs

# Live MCP (Easy MCP AI active, tfv-studio abilities enabled, API token of an admin)
MCP_URL=http://localhost:8881/wp-json/easy-mcp-ai/v1/mcp MCP_TOKEN=… node tests/mcp/run.mjs
```

Set `PW_CHROMIUM=/path/to/chromium` if Playwright's bundled browser is not installed.

## Manual checks performed

Visual review of the demo on desktop (1440 px) and phone (390 px), all ten design languages through the live preview (incl. the dark City Night),
admin pages, editor with hero and cards selected. Screenshots: `docs/screenshots/`.

## Not tested

See [LIMITATIONS.md](LIMITATIONS.md#not-verified).
