# Commercial release: edition boundary (first review)

Base: feature/resumable-clone-rc18 (plugin header 0.24.0-rc18). Main still reports rc11.
Live read-only Studio status: rc18, Native MCP 2.4.1-tfv.1, Easy MCP 2.6.0 active in parallel, Multisite true, 116 TFV abilities registered and enabled. This is not the full native tool inventory or proof of execution.

## Product invariants

* Internal remains the canonical full Studio source and existing ZIP, without licensing, commercial service dependency, quotas or site-count restrictions. Existing authentication, capability, approval and site isolation safeguards stay intact.
* Free is an independent distribution with an explicit file allowlist. No locked premium code, remote license checks, automatic third-party updates or arbitrary execution. WordPress directory rules: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ and https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/.
* Pro is a separately distributed full customer product, with customer-safe configuration, no owner-only access assumptions and entitlement to paid update/support services. Preserve rendering and manual editing even after expiration. No license service outage may break a customer website.
* Do not repurpose the existing Studio slug or change its blocks, database or update path until the upgrade and coexistence strategy is tested. Current Free alpha uses tfv-nexus-free and core-only patterns.
* GPL rights apply to recipients; commercial value is official distributions, updates, support and separately documented services. Never market GPL code as nonredistributable.

## Findings and blockers

Native Engine::enabled() returns false on single-site. A single-site Native MCP adapter and verified authorization model are required before Free or Pro is advertised as MCP-ready. Legacy Easy MCP is still active on the existing network; dependency-free clean installation remains unverified. Review the bundled runtime's tool discovery and invocation gates separately; simply hiding tools from discovery is not authorization.

Free alpha exposes two authenticated REST GET routes and one core-block pattern. There is no MCP transport, OAuth server, settings UI or migration yet. Structural diagnostics are not an editability score. PHP/WP headers are provisional minimums.

## Reproduce

From repository root:
- php -l packages/nexus-free/tfv-nexus-free.php
- php -l tests/commercial/free-smoke.php
- php tests/commercial/free-smoke.php
- python3 scripts/build-nexus-free.py

First three commands passed on PHP 8.4.24 using byte-identical copies (git blob SHA 0302f44d91c3a045a97a49ee7e0599159f9285a4 and 673ac3d1884d5659fb7f73e3b63a96db39aa5741). The test stubs WordPress and does not prove real REST authentication or isolation.

## Release gate

Draft review only. No merge, production install, tag, public product release, purchase, or directory submission. No claim of full regression coverage. Full Studio checkout unavailable in this execution environment (GitHub DNS blocked for local git); connector reads/writes work. Real WordPress single-site and Multisite tests, MCP protocol/client tests, Plugin Check, editor tests, PHPCS, reproducible full builds, licensing/payment integration and pilot are required. Verify GitHub base branch and merge strategy with the owner before merging.
