# TFV Nexus

Independent AI/WordPress operations platform. **Development only: no merge, production activation or deployment.**

## Repository layout

| Path | What it is |
|---|---|
| `plugins/tfv-nexus/` | The platform plugin: MCP bridge, skills bridge, editability guard, block tools, bundled-Studio loader |
| `packages/studio/` | TFV Dynamic Studio (0.10.1), the design engine. Active source; bundled unchanged into the suite ZIP. Its own rules: `packages/studio/AGENTS.md` |
| `plugins/tfv-guarded-files/` | Guarded Files prototype (staging only) |
| `scripts/build-nexus-zip.sh` | Builds the one installable ZIP |
| `sources/tfv-dynamic-studio/research/` | Reference material only (Easy MCP AI 2.4.1 upstream copy, agent skills) |
| `docs/` | Plan, integration log, test reports |

The separate repository `furesat/tfv-dynamic-studio` keeps the older, stand-alone Studio and is not changed from here. The combined system lives in this repository.

## TFV Nexus plugin (0.6.0, development)

`plugins/tfv-nexus/` is the platform plugin. It connects TFV Dynamic Studio to the existing Easy MCP AI connection (no second MCP server) and adds an editability guard for every MCP write, a skills bridge and block tree editing ported from Block MCP. Each module can be switched off.

- Plan: [docs/NEXUS-PLAN.md](docs/NEXUS-PLAN.md) · integration log: [docs/INTEGRATIONS.md](docs/INTEGRATIONS.md)
- Plugin documentation: [plugins/tfv-nexus/README.md](plugins/tfv-nexus/README.md)
- Installable ZIP, one plugin for the whole platform: `(cd packages/studio && npm ci && npm run build)` once, then `bash scripts/build-nexus-zip.sh` writes `dist/tfv-nexus.zip` (Nexus with Studio bundled). `NO_STUDIO=1` builds Nexus alone. Staging only; Easy MCP AI must be on the site.
- Test results: [0.6.0](docs/testing/2026-11-11-nexus-0.6.0/REPORT.md) · [0.5.0](docs/testing/2026-11-11-nexus-0.5.0/REPORT.md) · [0.4.0](docs/testing/2026-11-11-nexus-0.4.0/REPORT.md) · [0.3.0](docs/testing/2026-11-11-nexus-0.3.0/REPORT.md)

## Guarded Files prototype

TFV Guarded Files **v0.2** lives in `plugins/tfv-guarded-files/`. Targeted isolated and disposable WordPress Multisite tests have now been executed; see [recorded results](docs/testing/2026-11-11/REPORT.md). These do not establish production readiness. See the plugin README for fail-closed design and limitations.

Active code lives under `plugins/` and `packages/`.

Verified development results: PHP 7.4/8.3/8.5 isolated 61/61 each and syntax 6/6 each; WordPress 6.9.8 Multisite on PHP 7.4/8.3 59/59 each; Chrome approval workflow 9/9. Remote frozen subtree SHA/count independently matched. A lint-time file race was reproduced and fixed. [Evidence and limitations](docs/testing/2026-11-11/REPORT.md).

## Remaining release gates

1. Validate upstream Easy MCP AI import/provenance/license (the copy is under `sources/tfv-dynamic-studio/research/easy-mcp-ai/upstream/`).
2. Repeat Multisite tests against deployment-equivalent MySQL/MariaDB, FPM/server and recovery infrastructure.
3. Test Easy MCP transport and connection grants end to end.
4. Independently review PR #2 before any merge.
5. Production changes require a separate explicit approval; production direct writes are disabled in this prototype.

See `docs/MIGRATION.md` and `research/easy-mcp-ai/TFV-NEXUS-ARCHITECTURE.md`.
