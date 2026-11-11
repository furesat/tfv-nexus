# TFV Nexus | AI-Native WordPress Control Plane

**Working product name:** TFV Nexus
**Current state:** Architectural foundation and offline research prototype. Version 0.2.0 of the independent Guarded Files companion. No production connection changes.

## Product model

TFV Nexus is the agent operations layer for building, maintaining and evolving WordPress sites without sacrificing customer editability.

```text
AI clients (ChatGPT / Claude / Codex / other MCP agents)
           |
  Easy MCP AI 2.4.1 upstream adapter (unchanged source)
           |
    WordPress Abilities API  <->  Human review / WordPress capability checks
           |
      TFV Nexus modules
       |- Guarded Files: inspect / preview / approve / apply / rollback
       |- CodeOps: GitHub PR sync, verified builds, staged releases (planned)
       |- NetworkOps: existing TFV Network Manager abilities
       |- DesignOps: existing TFV Dynamic Studio abilities
       |- AuditOps: unified change manifest + event trace (planned)
           |
      WordPress Multisite + independently editable Gutenberg content
```

## Product boundaries

- **TFV Dynamic Studio:** design engine, blocks, patterns, typography, themes, responsive controls, customer editing and design audit.
- **Easy MCP AI (upstream):** existing sign-in/OAuth, tools, approval/audit history, restricted file reading and WP-CLI router. GPL source preserved verbatim for provenance and maintenance.
- **TFV Nexus:** TFV-specific capability policies, human authorization, CodeOps, safe file changes, repo/host synchronization, monitoring and future agent orchestration.

Do not fuse all 1,020 upstream files into TFV Dynamic Studio's build. Keep core vendor code and TFV modules separate so each can be upgraded, attributed and rolled back independently.

## Development sequence

### Stage A | Source intake (completed)
- Pinned official 2.4.1 release from WordPress.org, full source, checksum, original license.
- No modifications to upstream vendor tree.

### Stage B | Guarded Files (v0.2 code prepared, tests deferred)
- Read-only SHA and actor-scoped change history.
- Exact-match text replacement and full-file preview.
- Browser-only same-user manual approval and transient lifetime.
- Per-target advisory lock, recheck and private backup/rollback.
- Default-deny capabilities, explicit folder allowlist, PHP lint and JSON validation.
- Source-only prototypes under `research/easy-mcp-ai/tfv-guarded-files/`.

### Stage C | Release orchestration (planned)
- GitHub source-of-truth, signed or checksum-pinned artifact manifests.
- PR review gate, CI compatibility matrix and staged canary deployment.
- WordPress site inventory: site IDs, plugin versions, enabled abilities, expected commit.
- Automatic rollback from a verified deployment artifact, never from guessed files.
- Detect drift between live plugin files and approved GitHub release.

### Stage D | Operator UX (planned)
- WordPress admin review queue, before/after diff, clear approvals/rejections.
- Tool discovery filtered by the authenticated actor and site.
- Operator timeline: action, actor, site, commit, preview, approval, backup, deployment status.
- AI task state and customer editability audits.

### Stage E | Final validation and production gate (deferred by owner)
- PHP lint, security/lifecycle tests, WordPress Multisite, concurrent requests, E2E/browser checks.
- Recovery rehearsal from fatal PHP or disconnected MCP.
- End-to-end Github-to-staging plugin release with checksums.
- Manual signoff and separate explicit production deployment instruction.

## Release doctrine

1. Never surprise-deploy; PR changes are not installed code.
2. AI agents can propose and implement changes, but cannot silently self-approve production edits.
3. Source files in GitHub are the primary release record, not ad-hoc edits to live PHP.
4. Customer content remains editable in standard WordPress tooling. TFV Studio editability target is 100/100.
5. Every code mutation produces a traceable diff, a source revision, and a recovery route.
6. Never change another Multisite blog while claiming to work on one blog.
7. Source imports retain upstream licenses and provenance.
