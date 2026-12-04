# TFV Nexus Clone Engine v0.1

Authorized source migration, with a faithful static snapshot separated from an editable WordPress content preview. This is a local development candidate, not an installed production service. No promise of pixel-perfect replication, SPA functionality, or complete site import is made.

## What the first version does

- Capture the entry URL and a bounded same-host crawl (12 pages by default, up to 40). Explicit additional alias and asset hostnames are supported.
- Copy and rewrite supported static CSS (including imports), raster images, fonts, standard `srcset` references, and discovered internal page links. Record omitted resources and failures.
- Produce `snapshot.zip`, `manifest.json`, content hashes, private job metadata, and a bounded semantic heading/paragraph/list/image inventory.
- Block credentials, local/private DNS results, nonstandard ports, off-allowlist redirects, HTTPS downgrade, scripts, iframe/object/embed, active SVG, and form submissions. The downloader pins the validated public IP for each connection, uses CA and hostname verification for HTTPS, sends no cookies, and never uses an ambient proxy.
- Create safe core Gutenberg preview markup from the extracted content and existing target-site image attachment IDs. No upload, post write, theme override, or publication is performed.

## Development

```sh
python3 -m pip install -r requirements.txt
python3 -m unittest discover -s tests -v
# Only run this for a source and assets you own or have permission to reproduce.
python3 clone_site.py https://your-authorized-source.example/ snapshot.zip --authorized --pages 12
# Add explicit --asset-host cdn.your-authorized-source.example if required.
```

The snapshot is inert by design. Serve it from an isolated static preview origin, without credentials or access to privileged applications. Use a disposable worker account/container, network egress rules that block all nonpublic IPv4/IPv6 ranges, a hard external process timeout and storage quotas. The Python request budget and DNS pinning are defense in depth, not a substitute for OS-level isolation. Do not mount WordPress data or secrets in the capture environment. Source HTML and assets remain untrusted. Do not execute copied JavaScript or upload raw captured HTML as an administrator page.

## Optional private worker API

Run in the isolated worker environment, not by exposing an unauthenticated public port:

```sh
# Supply a random secret via the environment, not source control.
python3 server.py --storage /private/tfv-clone-jobs --port 8793
```

The service binds to loopback and uses a bearer secret (`TFV_CLONE_TOKEN`, at least 32 characters). A trusted operator can configure an HTTPS reverse proxy with authentication, body/rate limits and a hard capture timeout. Configure WordPress using `TFV_NEXUS_CLONE_WORKER_URL` and `TFV_NEXUS_CLONE_WORKER_TOKEN` in private configuration; never put tokens in GitHub or MCP arguments. The worker trusts the configured Nexus server to authenticate the actor and site; do not share the bearer with clients. Job metadata and ZIPs are private, mode 0600; up to 20 retained jobs before operator cleanup. The report endpoint never discloses a host filesystem path. The current version has no automatic remote package download/installation endpoint.

## Five Native MCP contracts

All calls use a positive `site_id` through the existing gateway; all require Network Owner and `manage_options`. The capture writes a private worker archive and uses `mcp:settings:write`, an approval policy, and explicit source authorization. The remaining operations use `mcp:settings:read`. All default off (the network owner must configure the worker and explicitly enable the tools; owner autopilot policy still applies).

| Tool | Purpose |
|---|---|
| `clone_capture_site` | Source URL, `authorized:true`, optional max pages and host allowlists. Returns job report. |
| `clone_get_report` | Report for the current site and actor's job ID. |
| `clone_inspect_page` | Semantic content window for a captured page index. |
| `clone_verify_archive` | Recheck archive bytes and SHA-256, without deployment. |
| `clone_preview_gutenberg` | Return editable core blocks from a page window; map captured asset paths to existing local image attachment IDs. |

## Offline visual fixture

Optional: install `requirements-visual.txt`, install Playwright Chromium or specify `CHROMIUM_PATH`, then run `python3 tests/visual_fixture.py`. It compares the authored inert fixture and its captured HTML/CSS at desktop, tablet and mobile viewport sizes in memory. All network requests are blocked and JavaScript is disabled. This is not a real website capture or a production browser sandbox.

## Remaining acceptance gates

- Real WordPress MySQL/PHP matrix and real private worker transport test.
- Approved test-source capture and visual comparison at desktop/tablet/mobile in an isolated browser. JS-rendered sites require a separately sandboxed renderer, not raw script copying.
- Local media upload and mapping, theme/layout reconstruction, responsive and interaction validation, translation and navigation migration.
- Preview/staging import, backup, explicit approval, project-level deployment, idempotency, rollback, and final human acceptance. The clone worker's static snapshot is not the final WordPress project.

Source and third-party assets must be licensed or authorized. Backend logic, authentication, payment services, server routes, private data and original build repositories cannot be recovered from a public URL alone. Reimplement any authorized missing interactions using the Nexus component and deployment system.
