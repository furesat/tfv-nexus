# TFV Nexus agent rules

- Nexus development happens only in this repository on reviewable branches. Studio remains its own plugin repository.
- Studio snapshot under `sources/` is read-only reference material, never installed as a plugin directly.
- Reuse Easy MCP AI 2.4.1 abilities and preserve original licensing/provenance.
- AI agents may implement broadly in code and isolated staging. Never allow production code edits or deployments without explicit approval.
- Before a staging file mutation: canonical-path allowlist, per-actor/site approvals, SHA-256 match, PHP/JSON validation, atomic write, durable rollback and audit log.
- Test WP Multisite capability isolation, symlinks/path traversal, concurrent writes, stale previews and recovery before release.
- Do not merge or run final CI until the user asks. v0.2 has not passed its full final suite.
