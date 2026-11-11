# GitHub ↔ WordPress: Safe Synchronization Contract

**Status:** design specification, NOT implemented. No automatic bidirectional sync currently exists.

## Scope
- EXPORT: read selected WordPress posts/pages, native Gutenberg blocks, navigation blocks, templates and template parts, Global Styles, site options (allowlist only) and media references.
- REVIEW: normalize and commit snapshots on a feature branch. Compare to last approved export; open PR.
- IMPORT: compute proposed changes from reviewed Git files to staging only. Preview every affected WP object before authorization.
- PUBLISH: requires separate explicit production approval, protected deployment, verified backup and rollback.

## Object manifest example
```json
{
  "schema_version": 1,
  "environment": "staging",
  "site_id": 1,
  "site_url": "https://example.invalid/",
  "locale": "en-US",
  "objects": [
    {
      "type": "page",
      "wp_id": 54,
      "slug": "home",
      "status": "publish",
      "wp_modified_gmt": "VERIFY_ON_EXPORT",
      "sha256": "CALCULATE_ON_EXPORT",
      "content_path": "sites/1/pages/54.json",
      "exported_at": "ADD_ON_EXPORT"
    }
  ]
}
```
This is a **schema illustration only**. No exported content or checksums were created in this phase.

## Export safety
- Allowlist fields. Remove credentials, tokens, cookies, user profiles, private notes, customer records and submissions.
- Keep Gutenberg block comments and attributes intact, never reserialize to lossy HTML.
- Store media IDs, sources, sha256 and ALT metadata as manifest references; binary uploads remain outside git by default.
- Preserve parent IDs, translation group IDs, front-page setting and post status.
- For every network site, use its own blog ID and namespace. Never infer site from URL alone.
- Export to an isolated branch, never commit direct to protected `main`.

## Conflict detection
Before any import, compare expected WP modified timestamp and normalized content hash against the target's current values. If mismatch, **stop**, show three-way diff and request review. Reject missing assets, unresolved site IDs and unmapped navigation links. Never silently overwrite newer edits made in WordPress.

## Deployment ordering
1. Staging snapshot and independent backup.
2. Media ID mapping (copy only approved, licensed media).
3. Content drafts and parent hierarchy.
4. Menus/navigation links.
5. Templates/template parts and Global Styles.
6. Links, translations, redirects and SEO verification.
7. Only after manual acceptance, publish and validate on production.

## Test matrix
- Exact per-site target ID; original pages unchanged.
- WordPress editor round-trip / block validation.
- Header, footer, menus, forms and key CTAs on mobile and desktop.
- 404/500 checks, images, ALT, redirects, canonical and hreflang.
- Read-only drift detection must produce no writes.
- Backups and rollback tested; PR, actor and rollback ID recorded.

## GitHub Actions policies
- PRs: lint, schema check, content-diff summary, secret scan and tests; no production side effects.
- Manual staging deployment may be proposed after approvals.
- Production deploy is never automatic on PR/merge/push.
- Existing plugin deploy workflow must not be presented as a content deploy system.
