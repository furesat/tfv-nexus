# Nexus Native PHP Clone Engine (rc17)

The five existing clone MCP tools default to the PHP backend if neither legacy worker constant is defined. The optional Python backend remains available with both constants explicitly configured; incomplete configuration fails closed. No SSH, daemon, separate service, cloud API, credentials, shell, or public endpoint is required for the native backend. It requires PHP DOM, cURL, DNS, zlib and image metadata support.

## Native scope

Authorized public static HTML crawl, exact source/alias/asset hostname allowlists, freshly resolved DNS with conservative public-address validation, pinned IPv4 cURL connections, TLS certificate/hostname verification, no ambient proxy/cookies/credentials, manual bounded redirects, bounded bytes and wall time. No scripts/forms/iframes/active SVG. Structural HTML is reconstructed from a strict element/attribute allowlist and contains only captured local links and verified raster images. Inline and linked CSS are inert .css.txt files; no recursive CSS imports, font downloads or original layout reconstruction yet. Source code is not executed. Snapshot ZIP is stored in the selected site's non-autoloaded private database options, not web uploads. One capture at a time per network, three slots per site, 24-hour logical retention. No public archive URL. Captures over 2 MiB ZIP budget are refused; missing assets and partial pages are reported. This shared PHP process is not an OS-level isolated browser sandbox.

## Existing tools

- clone_capture_site: explicitly authorized public URL; report includes backend, pages, asset inventory, limits, issues and archive hash.
- clone_get_report: same site and actor only.
- clone_inspect_page: bounded semantic item window.
- clone_verify_archive: stored byte length and SHA-256, not visual fidelity.
- clone_preview_gutenberg: raw_content with editable heading/paragraph/list/mapped image blocks; no publication. Existing local image IDs only.

The owner/scope/site checks and disabled-tool policy remain. A saved Owner Autopilot grant governs the separate native approval policy. The Python backend is still optional and requires private configuration. Switching backends may make previous jobs unavailable until switched back. Native storage retains no more than three jobs per selected site; expired slots can be reused. No claim of one-click deployment, pixel parity, automatic media import, interactive behavior, or a full clone.

## Acceptance

Offline tests cover public/private address policy, URL validation, ZIP member validation. Disposable real WordPress tests capture two mocked public pages, CSS and raster asset, independently open and verify the ZIP, reject active markup, check site/actor/scope boundaries and corruption, inspect and preview via MCP. Real authorized external-source transport and hosting behavior must be verified after tested release deployment; the mock transport is not proof of actual internet capture.
