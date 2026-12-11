# Commercial release: edition boundary (first review)

Base: canonical main at 0.24.0-rc18 after PR #130; the commercial branch derives from its rc18 source parent.
Live read-only Studio status: rc18, Native MCP 2.4.1-tfv.1, Easy MCP 2.6.0 active in parallel, Multisite true, 116 TFV abilities registered and enabled. This is not the full native tool inventory or proof of execution.

## Product invariants

* Internal remains the canonical full Studio source and existing ZIP, without licensing, commercial service dependency, quotas or site-count restrictions. Existing authentication, capability, approval and site isolation safeguards stay intact.
* Free is an independent distribution with an explicit file allowlist. No locked premium code, remote license checks, automatic third-party updates or arbitrary execution. WordPress directory rules: https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/ and https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/.
* Pro is a separately distributed full customer product, with customer-safe configuration, no owner-only access assumptions and entitlement to paid update/support services. Preserve rendering and manual editing even after expiration. No license service outage may break a customer website.
* Do not repurpose the existing Studio slug or change its blocks, database or update path until the upgrade and coexistence strategy is tested. Current Free alpha uses tfv-nexus-free and core-only patterns.
* GPL rights apply to recipients; commercial value is official distributions, updates, support and separately documented services. Never market GPL code as nonredistributable.

## Findings and blockers

Native Engine::enabled() returns false on single-site. A single-site Native MCP adapter and verified authorization model are required before Free or Pro is advertised as MCP-ready. Legacy Easy MCP is still active on the existing network; dependency-free clean installation remains unverified. Review the bundled runtime's tool discovery and invocation gates separately; simply hiding tools from discovery is not authorization.

Free alpha exposes two authenticated REST GET routes and one core-block pattern. Alpha.2 adds a disabled-by-default experimental MCP 2025-11-25 JSON endpoint with two fixed read-only tools. The endpoint requires HTTPS, rejects browser Origins, and requires WordPress Application Password authentication plus current-site object capabilities. Application Passwords are NOT scoped to Nexus; use a dedicated test user. No OAuth server, settings UI or migration yet. Structural diagnostics are not an editability score. PHP/WP headers are provisional minimums.

## Reproduce

From repository root:
- php -l packages/nexus-free/tfv-nexus-free.php
- php -l tests/commercial/free-smoke.php
- php tests/commercial/free-smoke.php
- python3 scripts/build-nexus-free.py

First three commands passed on PHP 8.4.24 using byte-identical copies (git blob SHA 0302f44d91c3a045a97a49ee7e0599159f9285a4 and 673ac3d1884d5659fb7f73e3b63a96db39aa5741). The test stubs WordPress and does not prove real REST authentication or isolation.

## Release gate

Draft review only. No merge, production install, tag, public product release, purchase, or directory submission. No claim of full regression coverage. Full Studio checkout unavailable in this execution environment (GitHub DNS blocked for local git); connector reads/writes work. Real WordPress single-site and Multisite tests, MCP protocol/client tests, Plugin Check, editor tests, PHPCS, reproducible full builds, licensing/payment integration and pilot are required. PR #129 now targets canonical main. Do not merge this draft until the required checks pass and owner authorizes it.

## Alpha.2 validation

Added tests/commercial/free-mcp-smoke.php and .github/workflows/commercial-free.yml for PHP 7.4/8.3/8.4, deterministic ZIP comparison and archive integrity. These tests are isolated stubs; actual WordPress authentication, OAuth and real MCP client integration remain unverified. No new test pass is claimed until CI or local execution produces evidence.

Protocol reference: https://modelcontextprotocol.io/specification/2025-11-25/basic/transports and https://modelcontextprotocol.io/specification/2025-11-25/basic/lifecycle. This is a limited compatibility prototype, not a claim of support for later MCP revisions.
