# TFV Nexus

Independent AI/WordPress operations platform. **Development only: no merge, production activation or deployment.**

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

## TFV Nexus plugin (0.6.0, development)

`plugins/tfv-nexus/` is the platform plugin. It connects TFV Dynamic Studio to the existing Easy MCP AI connection (no second MCP server) and adds an editability guard for every MCP write, a skills bridge and block tree editing ported from Block MCP. Each module can be switched off.

- Plan: [docs/NEXUS-PLAN.md](docs/NEXUS-PLAN.md) · integration log: [docs/INTEGRATIONS.md](docs/INTEGRATIONS.md)
- Plugin documentation: [plugins/tfv-nexus/README.md](plugins/tfv-nexus/README.md)
- Installable ZIP, one plugin for the whole platform: `STUDIO_DIR=/path/to/tfv-dynamic-studio bash scripts/build-nexus-zip.sh` writes `dist/tfv-nexus.zip` with TFV Dynamic Studio (0.10.1+) bundled; without `STUDIO_DIR` it builds Nexus alone. Staging only; Easy MCP AI must be on the site.
- Test results: [0.6.0](docs/testing/2026-11-11-nexus-0.6.0/REPORT.md) · [0.5.0](docs/testing/2026-11-11-nexus-0.5.0/REPORT.md) · [0.4.0](docs/testing/2026-11-11-nexus-0.4.0/REPORT.md) · [0.3.0](docs/testing/2026-11-11-nexus-0.3.0/REPORT.md)

## Guarded Files prototype

TFV Guarded Files **v0.2** lives in `plugins/tfv-guarded-files/`. Targeted isolated and disposable WordPress Multisite tests have now been executed; see [recorded results](docs/testing/2026-11-11/REPORT.md). These do not establish production readiness. See the plugin README for fail-closed design and limitations.

The frozen `sources/tfv-dynamic-studio/` snapshot (Studio 0.10.0) is a reference only, not active Nexus code; the suite ZIP is built from a Studio checkout (0.10.1+). Active code belongs under `plugins/` and future `packages/`.

Verified development results: PHP 7.4/8.3/8.5 isolated 61/61 each and syntax 6/6 each; WordPress 6.9.8 Multisite on PHP 7.4/8.3 59/59 each; Chrome approval workflow 9/9. Remote frozen subtree SHA/count independently matched. A lint-time file race was reproduced and fixed. [Evidence and limitations](docs/testing/2026-11-11/REPORT.md).

## Remaining release gates

1. Validate upstream Easy MCP AI import/provenance/license; its top-level upstream directory is absent.
2. Repeat Multisite tests against deployment-equivalent MySQL/MariaDB, FPM/server and recovery infrastructure.
3. Test Easy MCP transport and connection grants end to end.
4. Independently review PR #2 before any merge.
5. Production changes require a separate explicit approval; production direct writes are disabled in this prototype.

See `docs/MIGRATION.md` and `research/easy-mcp-ai/TFV-NEXUS-ARCHITECTURE.md`.
