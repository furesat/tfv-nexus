# TFV Nexus agent rules

- The combined system lives in this repository on reviewable branches. `furesat/tfv-dynamic-studio` keeps the older stand-alone Studio; do not change it from here.
- `packages/studio/` is TFV Dynamic Studio, active source. Its own rules are in `packages/studio/AGENTS.md` and apply to everything under that folder. The suite ZIP bundles it unchanged (`scripts/build-nexus-zip.sh`); a change Studio needs goes into `packages/studio/`, never into a built copy.
- `sources/tfv-dynamic-studio/research/` is read-only reference material, never loaded by WordPress.
- Reuse Easy MCP AI 2.4.1 abilities and preserve original licensing/provenance.
- AI agents may implement broadly in code and isolated staging. Never allow production code edits or deployments without explicit approval.
- Before a staging file mutation: canonical-path allowlist, per-actor/site approvals, SHA-256 match, PHP/JSON validation, atomic write, durable rollback and audit log.
- Test WP Multisite capability isolation, symlinks/path traversal, concurrent writes, stale previews and recovery before release.
- Do not merge or run final CI until the user asks. v0.2 has not passed its full final suite.
- The quality bar of TFV Dynamic Studio applies here too: excellent design and editability 100 (`tfv-studio/audit-editability`); neither excuses the other.
- One MCP connection: Easy MCP AI. Connect to it through its public hooks; do not patch or fork its files and do not add a second MCP server.
- Every Nexus module must be switchable (`TFV\Nexus\Modules`) and must stay off, with a reason, when its dependency is missing.
- Third-party code: download, audit (licence compatible with GPL-2.0-or-later, security, dependencies, maintenance), adapt, test, then record it in `docs/INTEGRATIONS.md` and `plugins/tfv-nexus/THIRD-PARTY-NOTICES.md`. Do not integrate code that fails the licence or security check.
- Before you report work on `plugins/tfv-nexus`: run `tests/run.php` (single site and Multisite), `tests/mcp.mjs`, the editor validation (`tests/editor-markup.php` + `tests/editor.mjs`), the Studio PHP tests with Nexus active and PHPCS, and report the real results.
- After a change to bundling: build the suite ZIP, install only that ZIP on a single site and on Multisite, and run the Nexus tests and Studio's own PHP tests against the bundled copy.
