# Easy MCP AI upstream source (vendored for TFV research)

This folder is an **independent copy** of the Easy MCP AI WordPress plugin, not a replacement for TFV Dynamic Studio and not active on the live WordPress site.

- **Source:** https://wordpress.org/plugins/easy-mcp-ai/
- **Release pinned for import:** 2.4.1 (matches the WordPress installation checked on 2026-11-11)
- **Release ZIP:** https://downloads.wordpress.org/plugin/easy-mcp-ai.2.4.1.zip
- **License:** GPL-2.0-or-later; original copyright, bundled dependency licenses, headers and attribution are kept with source.
- **Code location after import:** research/easy-mcp-ai/upstream/
- **Import metadata:** research/easy-mcp-ai/UPSTREAM-PROVENANCE.json (SHA-256, file count, timestamp)
- **Importer:** research/easy-mcp-ai/import_upstream.py

## Why separate?

The aim is a future independent **TFV MCP Server** fork with stronger file/theme access, WP-CLI and guarded deployment. Keep TFV Dynamic Studio's root plugin code and its packaging untouched. This subtree is **not** loaded by WordPress and should not be bundled in TFV Dynamic Studio releases.

The versioned upstream is preserved verbatim. Put TFV-specific changes in a separate fork/derivative, not directly in this baseline. Confirm the dependency license and security posture of the release before distributing a derivative.

## One-time import procedure

A branch-scoped GitHub Actions workflow is used **once** to download the original official WordPress.org ZIP and commit its extracted source. The action is restricted to the \`import/easy-mcp-ai-2.4.1\` branch and only triggers when its own workflow file is first added, so normal commits and PRs do not repeat the import. The main repo's existing build/deploy workflows are not changed.

This import alone does not install, update, or activate any plugin and does **not** deploy to WordPress.
