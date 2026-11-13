# TFV Nexus

Independent AI/WordPress operations platform. **Development only: no merge, production activation or deployment.**

## Repository layout

| Path | What it is |
|---|---|
| `packages/studio/` | **The plugin**: TFV Dynamic Studio 0.11.1, the design engine with the platform modules built in (MCP bridge, skills bridge, editability guard, block tree tools). Its own rules: `packages/studio/AGENTS.md` |
| `plugins/tfv-guarded-files/` | Guarded Files prototype (staging only), a separate plugin |
| `scripts/build-zip.sh` | Builds the one installable ZIP, `tfv-dynamic-studio.zip` |
| `sources/tfv-dynamic-studio/research/` | Reference material only (Easy MCP AI 2.4.1 upstream copy, agent skills) |
| `docs/` | Plan, integration log, test reports |

One plugin, one MCP connection: Studio connects to the Easy MCP AI plugin already on the site through its public hooks; there is no second MCP server and no second TFV plugin. Until 0.6.0 the platform modules were a separate plugin, "TFV Nexus" (`plugins/tfv-nexus`); they were merged into Studio in 0.11.0. "Nexus" remains the name of this repository and of the project.

The separate repository `furesat/tfv-dynamic-studio` keeps the older, stand-alone Studio and is not changed from here.

- Plan: [docs/NEXUS-PLAN.md](docs/NEXUS-PLAN.md) · integration log: [docs/INTEGRATIONS.md](docs/INTEGRATIONS.md)
- Platform modules: [packages/studio/docs/PLATFORM.md](packages/studio/docs/PLATFORM.md)
- Installable ZIP: `bash scripts/build-zip.sh` writes `dist/tfv-dynamic-studio.zip`. On a site that already runs Studio this is a normal plugin update. Staging first.
- Test results: [Studio 0.11.0](docs/testing/2026-11-12-studio-0.11.0/REPORT.md) · [hosted trial site](docs/testing/2026-11-11-nexus-0.6.0-trial-site/REPORT.md) · earlier Nexus reports under `docs/testing/`

## Studio 0.11.1

Independent sites can be created by slug/path with an existing site administrator, separately from language mappings. Network Admin → TFV Network Manager → AI & MCP Permissions controls the TFV profile, module switches and network AI writes for all existing and future sites. Local settings are preserved. See [validation and limitations](docs/testing/2026-11-13-studio-0.11.1/REPORT.md). Source changes and regression tests live under `packages/studio/`; the installable package is built with `scripts/build-zip.sh`. No production deployment is implied.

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
