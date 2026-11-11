# TFV Platform: Master Plan

Date: 2026-11-10. Phase: planning / read-only discovery.

## Mission
Make GitHub the durable, reviewable control plane for plans, architectural decisions, tests, plugin code, site content snapshots, reusable designs and approved publishing actions. WordPress remains the runtime/CMS and retains its database and Media Library. Humans retain editorial and production authority.

## Architecture
1. **People:** define vision, priorities, approve publishing and rollback.
2. **AI collaborators:** inspect, draft, develop and propose changes through reviewable PRs.
3. **GitHub platform repository (planned):** documentation, roadmap, site manifests, source-controlled content exports, deployment rules, QA evidence and issue tracking.
4. **GitHub plugin repository (existing):** TFV Dynamic Studio code, CI, packaged releases and controlled deploy workflow.
5. **MCP / WordPress Abilities:** scoped read/write access, preview, audit, confirmation and conflict checks.
6. **WordPress Multisite (live):** publishes per-site pages, templates, menus, content, languages and media.
7. **Backups / staging:** independent full database + uploads backups and restoration rehearsals.

## Diagram
```text
  PEOPLE (strategy, editorial approval)
                |
         AI collaborators
                |
     GitHub platform control plane
      /            |            \
 plans/PRs     manifests     QA and policies
      \            |            /
       TFV plugin repo + CI/CD
                |
      MCP / preview / approval
                |
     WordPress Multisite (runtime)
                |
           Public websites

 Independent backup + staging surrounds every publish step.
```

## Ownership contract
- GitHub owns **intent and reviewable versions**: specs, docs, code, exported content snapshots, mapping files and tests.
- WordPress owns **current operational state**: post IDs, published revisions, localized URLs, menus, media attachment IDs, users and live database records.
- Never delete live posts or replace the database because a GitHub file is missing.
- Each exported artifact must include the source site ID, WordPress object ID, status, modified timestamp, content checksum, export timestamp and schema version. Avoid personal/sensitive data.
- Bidirectional sync is **not** automatic last-writer-wins. Always detect drift, review diffs and resolve conflicts.
- AI may prepare PRs. A person authorizes merges and production deployment independently.

## Initial scope
- Croatia Classic Tours at https://tfvtech.art.
- WordPress multisite language targets DE, EN, FR, HR; TR is archived per the pre-existing migration runbook, but live target-site state still needs authoritative verification.
- Block editor templates, template parts, menus, Global Styles, per-site pages and assets.
- TFV Dynamic Studio plugin is maintained separately and linked, not copied into a second repository.
- Commercial or third-party plugins are excluded from source replication.

## Non-goals
- No new sites, redirects, migrations or production edits during discovery.
- No automatic production deployment triggered by a PR or merge.
- No repository storage of passwords, tokens, WP user details, database dumps or unrestricted media backups.
- No assumption that all network sites are exposed through the currently connected single-site MCP tools.

## Success definition
An authorized editor can find the source spec, PR, versioned content export, review outcome, backup reference and rollback procedure for every controlled change. Staging verification must precede deployment, and failures must be reversible without improvisation.
