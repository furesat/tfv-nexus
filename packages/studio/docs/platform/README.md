# TFV Platform Control Plane

Status: **foundation proposal / not deployed** (2026-11-10)

This directory is the portable project management foundation for a future **private** repository named `furesat/tfv-platform`. It is temporarily staged in the existing private plugin repository because the current GitHub connection cannot create repositories. No production WordPress content or configuration is changed by these documents.

## Documents
- [MASTER-PLAN.md](MASTER-PLAN.md): mission, architecture and ownership.
- [ROADMAP.md](ROADMAP.md): phased implementation with acceptance criteria.
- [TASKS.md](TASKS.md): actionable backlog.
- [DECISIONS.md](DECISIONS.md): architectural decision records.
- [AGENTS.md](AGENTS.md): AI collaborator rules.
- [WORDPRESS-INVENTORY.md](WORDPRESS-INVENTORY.md): read-only observed state and gaps.
- [SYNC-CONTRACT.md](SYNC-CONTRACT.md): source-of-truth and safe content sync protocol.

## Existing systems
- Source plugin: [furesat/tfv-dynamic-studio](https://github.com/furesat/tfv-dynamic-studio).
- Live WordPress: https://tfvtech.art (Croatia Classic Tours multisite).
- Existing plugin deployment documentation: [DEPLOYMENT.md](../DEPLOYMENT.md).
- Existing migration/runbook: [CCT-LANGUAGE-CUTOVER-RUNBOOK.md](../CCT-LANGUAGE-CUTOVER-RUNBOOK.md).

## Principle
**Humans decide; AI proposes; GitHub reviews and versions; WordPress serves.** Do not confuse GitHub code history with database or media backups.
