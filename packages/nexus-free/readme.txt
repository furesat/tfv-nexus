=== TFV Nexus Free ===
Contributors: furesat
Tags: gutenberg, accessibility, site management
Requires at least: 6.6
Requires PHP: 7.4
Stable tag: 0.1.0-alpha.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Independent preview build of the Nexus Free edition. Not yet submitted to WordPress.org.

== Description ==

Provides authenticated, site-local page inventory and structural block diagnostics, plus a native editable Gutenberg starter pattern. No paid code, external services, tracking, license validation or automatic external updates. The experimental MCP JSON transport is disabled by default. OAuth and supported client onboarding remain release blockers.

== Installation ==

Install the ZIP via Plugins > Add New > Upload Plugin on a test site. Activate and locate Nexus starter introduction in the block editor pattern inserter.

For REST testing, use WordPress cookie authentication with a REST nonce, or an Application Password over HTTPS. Never share credentials with an AI prompt.

* GET /wp-json/tfv-nexus-free/v1/pages?page=1
* GET /wp-json/tfv-nexus-free/v1/pages/{id}/editability

Inventory requires edit_pages and filters by edit_post per object. Reports require edit_post on the specified page. Each request stays on the current site. Pagination is 25 underlying records; a filtered page can be empty, so this alpha does not claim a complete inventory in one request. Reports inspect stored block structure only, do not expand references and do not certify customer or visual editability.

== Experimental MCP (development only) ==

Set TFV_NEXUS_FREE_EXPERIMENTAL_MCP to true in wp-config.php on an isolated HTTPS test site. Use a dedicated least-privilege WordPress account and a revocable Application Password, never a main password. Application Passwords inherit the user's WordPress capabilities and are NOT scoped to Nexus or to read-only access. Revoke the password in the WordPress user profile after testing.

Endpoint: POST /wp-json/tfv-nexus-free/v1/mcp. Supports a deliberately limited 2025-11-25 JSON response implementation: initialize, ping, tools/list, tools/call, and notifications without execution. Send Accept: application/json, text/event-stream; Content-Type: application/json; after initialize send MCP-Protocol-Version: 2025-11-25. Browser Origin requests and non-HTTPS are rejected. No session, SSE, OAuth, or automatic credential provisioning. The only tools are nexus_list_pages and nexus_audit_editability. Not validated with ChatGPT or Claude; not the final Native MCP product.

== Frequently Asked Questions ==

= Does this replace TFV Dynamic Studio? =
No. The alpha has an independent slug and no migration or uninstall logic. Existing TFV blocks and site content must remain served by the existing Studio plugin until a tested migration strategy is available.

= Is this ready for production? =
No. WordPress/PHP minimum versions are provisional until matrix testing. MCP interoperability, OAuth, authorization integration tests, Plugin Check, upgrade and rollback validation are outstanding.

== Changelog ==

= 0.1.0-alpha.2 =
* Opt-in authenticated MCP JSON transport prototype, with fixed read-only tool catalogue.

= 0.1.0-alpha.1 =
* Independent read-only REST foundation and starter pattern.
