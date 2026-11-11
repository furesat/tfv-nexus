# TFV Nexus

Independent AI/WordPress operations platform. **Development only: no merge, activation, or production deployment.**

## Current migration status

TFV Guarded Files **v0.2** has been moved to `plugins/tfv-guarded-files/`, with tests and architecture notes. The prior 43 green tests cover **v0.1 only**, not v0.2.

The source repo PR #37 contains the exact Easy MCP AI 2.4.1 release and the existing TFV Dynamic Studio plugin and all supporting files. The full **1,985-file** source snapshot is not yet fully copied to this repository. Run `scripts/import-full-source.sh` using an authenticated GitHub CLI to complete the exact binary-safe import into `sources/tfv-dynamic-studio/` and verify its Git tree SHA.

This directory is a frozen reference; active Nexus code belongs in `plugins/` and future `packages/`.

See `docs/MIGRATION.md` and `research/easy-mcp-ai/TFV-NEXUS-ARCHITECTURE.md`.

**Production edits are disabled; staging and Multisite/concurrency/rollback testing required.**
