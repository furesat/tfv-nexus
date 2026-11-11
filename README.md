# TFV Nexus

Independent AI/WordPress operations platform. **Development only: no merge, activation, or production deployment.**

## Migration status (2026-11-11)

The frozen Studio PR #37 source snapshot has been **fully imported and locally verified on macOS** and pushed to this migration branch.

- Source repository: `furesat/tfv-dynamic-studio`, pinned commit `dacc3ece16de344fe91baf8bae7867174e3c5a36`.
- Destination: `sources/tfv-dynamic-studio/`, **1,985 Git-tracked files**.
- Exact source Git tree SHA: `6aadf3fbadbd2d054485483acc1305f12cd90900`.
- Mac import output: `Verified 1985 Git-tracked files, exact tree SHA 6aadf3fbadbd2d054485483acc1305f12cd90900.`
- Import commit pushed to migration branch: `ba16754`.
- No source-repository mutation, merge or WordPress deployment was performed.

To independently verify the pushed branch, run:

```bash
git fetch origin migration/complete-source-snapshot
git rev-parse origin/migration/complete-source-snapshot:sources/tfv-dynamic-studio
git ls-tree -r --name-only origin/migration/complete-source-snapshot:sources/tfv-dynamic-studio | wc -l
```

Expected: tree SHA `6aadf3fbadbd2d054485483acc1305f12cd90900`, file count `1985`.

## Guarded Files prototype

TFV Guarded Files **v0.2** lives in `plugins/tfv-guarded-files/`. Existing isolated tests are present; they do **not** establish a successful real WordPress/Multisite staging test. See the plugin README for fail-closed design and limitations.

The frozen `sources/tfv-dynamic-studio/` snapshot is a reference only, not active Nexus code. Active code belongs under `plugins/` and future `packages/`.

## Remaining release gates

1. Verify remote snapshot SHA/count independently, and validate upstream Easy MCP AI provenance/license.
2. Run PHP 7.4/8.3 syntax and isolated tests; record actual results.
3. Run WordPress/Multisite staging permission, human-approval UI, concurrency, stale SHA, invalid inputs and rollback/recovery tests.
4. Independently review PR #2 before any merge.
5. Production changes require a separate explicit approval; production direct writes are disabled in this prototype.

See `docs/MIGRATION.md` and `research/easy-mcp-ai/TFV-NEXUS-ARCHITECTURE.md`.
