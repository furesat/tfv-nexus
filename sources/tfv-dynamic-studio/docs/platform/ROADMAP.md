# TFV Platform Roadmap

## Phase 0: Inventory and safety (in progress)
- Inspect GitHub plugin repo, workflows, versions and pending PRs.
- Read WordPress site info, page/template/menu/media inventory via MCP.
- Verify every multisite blog ID and locale using authoritative network tools (pending).
- Independently back up database, all uploads, theme/plugin files and redirects; test restore (pending).
**Gate:** site manifest reflects verified facts; no production modifications.

## Phase 1: New private control-plane repository (blocked by repository creation capability)
- Create `furesat/tfv-platform` as a **private** repository.
- Copy reviewed foundation documents from `docs/platform/`.
- Set up `plans/`, `sites/`, `design/`, `automation/`, `tests/`, `docs/`, `AGENTS.md`.
- Define owners/reviewers, PR policy, protected main and issue templates where supported.
**Gate:** private repo exists, docs reviewed, secrets scan passes.

## Phase 2: Export-only WordPress connector
- Map site/blog IDs and canonical paths; export selected Gutenberg pages, menus, template parts, global styles, referenced media manifest.
- Normalize to deterministic JSON/HTML or Gutenberg block markup, preserve stable IDs and parent links.
- Compare repeated exports for reproducibility; exclude private data and secrets.
- Open export diff PR; do not publish.
**Gate:** staging round-trip renders and no lost block attributes.

## Phase 3: Staging sync and safety
- Generate change plans from Git diffs; preview WordPress changes through MCP.
- Compare source object timestamp, checksum and target mapping; stop on drift.
- Verify internal URLs, language links, alt text, mobile layout, SEO, image mapping and published status.
- Roll back a test publish from backup in staging.
**Gate:** independent reviewer signs off on staging result.

## Phase 4: Controlled production
- Explicit human approval for each deploy, publish or migration.
- Publish only verified object mappings in dependency order; log PR SHA, actor, timestamp and rollback ID.
- Monitor response status, broken links, language navigation and forms after publishing.
**Gate:** no unintended site changes, no unresolved errors, restore procedure proven.

## Phase 5: Reusable platform
- Multi-client/site manifests, templates, brand systems and portable workflows.
- AI-assisted drafts/translation with human review.
- Dashboards for drift, build/QA status and release traceability.

**Milestone policy:** Do not describe any phase as complete without evidence recorded in its acceptance gate.
