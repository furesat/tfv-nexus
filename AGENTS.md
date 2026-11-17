# TFV Nexus agent rules

**FuresArt design workshop:** Before editing or extending the FuresArt native Gutenberg component library, read **all of** `packages/studio/docs/FURESART-WORKSHOP.md` and `packages/studio/design-elements/furesart-map.json`. Follow its one-site/one-capability workflow and update the SAME Markdown ledger with actual evidence and next action on every step. This is mandatory for future agents; never restart or confuse the task with a site importer.

- The combined system lives in this repository on reviewable branches. `furesat/tfv-dynamic-studio` keeps the older stand-alone Studio; do not change it from here.
- `packages/studio/` is TFV Dynamic Studio, active source. Its own rules are in `packages/studio/AGENTS.md` and apply to everything under that folder. It is the one plugin of the platform: the MCP bridge, skills bridge, editability guard and block tree tools are modules inside it (`packages/studio/docs/PLATFORM.md`). `scripts/build-zip.sh` builds the installable ZIP.
- `sources/tfv-dynamic-studio/research/` is read-only reference material, never loaded by WordPress.
- Reuse Easy MCP AI 2.4.1 abilities and preserve original licensing/provenance.
- AI agents may implement broadly in code and isolated staging. Never allow production code edits or deployments without explicit approval.
- Before a staging file mutation: canonical-path allowlist, per-actor/site approvals, SHA-256 match, PHP/JSON validation, atomic write, durable rollback and audit log.
- Test WP Multisite capability isolation, symlinks/path traversal, concurrent writes, stale previews and recovery before release.
- Do not merge or run final CI until the user asks. v0.2 has not passed its full final suite.
- The quality bar of TFV Dynamic Studio applies here too: excellent design and editability 100 (`tfv-studio/audit-editability`); neither excuses the other.
- Native MCP architecture authorised by the owner on 2026-11-15: the pinned Easy MCP AI 2.4.1 derivative is bundled inside Studio under TFV_Native_MCP. Keep the standalone legacy plugin running until explicit, validated cutover. Never introduce another WordPress plugin or automatic upstream code updates.
- Every platform module must be switchable (`TFV\Studio\Modules`) and must stay off, with a reason, when its dependency is missing.
- Third-party code: download, audit (licence compatible with GPL-2.0-or-later, security, dependencies, maintenance), adapt, test, then record it in `docs/INTEGRATIONS.md` and `packages/studio/THIRD-PARTY-NOTICES.md`. Do not integrate code that fails the licence or security check.
- Before you report work on the plugin: run Studio's PHP tests (`tests/php/run.php`, single site and Multisite), `tests/mcp/platform.mjs`, the editor validation (`tests/e2e/tree-markup.php` + `tests/e2e/tree-editor.mjs`) and PHPCS, and report the real results.

- Porsche Nordzypern (Multisite site ID 8): for user-provided reference photos, read `docs/projects/porsche-nordzypern/README.md` and private `IMAGE_MANIFEST.json` before uploading or changing images; never publish the catalogue or treat publicly accessible press photos as commercially licensed.
