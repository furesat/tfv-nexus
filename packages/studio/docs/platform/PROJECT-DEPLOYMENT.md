# Nexus Project Deployment Engine — experimental phase 1

Status: feature branch only. Off by default. Not a production release. The existing Studio self-update pipeline remains unchanged, and no Atelier source or planning protocol is modified.

## Why
A 66-page, three-language project should be transferred as one bounded, checksum-pinned archive instead of retransmitting every page in MCP calls. No local filesystem path supplied by a client is accepted by WordPress.

## Package v1
```
project.zip
  manifest.json
  pages/de/home.html
  pages/en/home.html
  pages/fr/home.html
  posts/de/news.html
  projects/de/example.html
  styles/main.css
  scripts/main.js
  templates/default.html
  assets/hero.webp
  translations.json
```
Only manifest and at least one referenced content file are required. Paths are relative to the ZIP root, portable ASCII, bounded and case-insensitively unique. The outer SHA-256 pins the ZIP; manifest.files maps every other member to its lowercase SHA-256. Example (replace the digest with the actual hash):

```json
{
  "schema_version": 1,
  "project_id": "example",
  "version": "1.0.0",
  "design_priority": "design-first",
  "content": [
    {"id":"home","locale":"de","type":"page","title":"Startseite","slug":"startseite","path":"pages/de/home.html"}
  ],
  "assets": [],
  "files": {"pages/de/home.html":"<actual lowercase SHA-256>"}
}
```

Content HTML is intended to be serialized editable Gutenberg blocks, not an opaque imported document. Phase 1 does not certify editability, parse translation mappings, trust embedded URLs or approve executable browser content. CSS/JS are inert archive members only; arbitrary PHP, executable archive paths, symlinks, encryption, oversized/expanding ZIPs and unknown file types are refused. No extraction occurs.

## Implemented abilities (experimental)
The module is opt-in per site through Studio Modules, with WordPress Abilities API and ZipArchive prerequisites. Network super admin, site scope, current actor and capabilities are required. The MCP gateway supplies explicit site_id; callbacks operate on the current scoped site.
- tfv-project/stage-project: download_url + sha256. Existing approved oaiusercontent.com handoff hosts or exact owner-configured HTTPS hostnames via TFV_PROJECT_HANDOFF_HOSTS in wp-config.php. WP safe HTTP, no redirects, 32 MiB compressed, 128 MiB expanded, 16 MiB per file, 3,000 entries, 500 content files. Private storage outside webroot, 30 min retention, network lock, maximum eight pending archives. No raw URL in audit.
- tfv-project/validate-project: stage_id. Rechecks SHA and archive structure, current site and actor. No site content writes.
- tfv-project/preview-project: stage_id. Inventory-only preview of unresolved gates, explicitly NOT a rendered frontend and never deploy-ready.

Direct ZIP upload tickets and Claude file-handoff domain verification remain open. No broad host allowlist or arbitrary URL import is enabled.

## Required next implementation, before enabling any content deployment
1. Strict content/asset policy validation: native registered block round-trip and content ownership; reject raw scripts and unsafe HTML; verify media magic/MIME, font provenance, CSS scope and URLs; scripts must be separately reviewed and approved, or use existing reviewed components. Never execute archive PHP. Integrate design-priority policy, preserve full content editability in both modes.
2. Explicit locale-to-site map; validate every site's delegation/capabilities and target locale. Resolve stable project/content IDs, parent/navigation and translation relations; refuse slug collisions or external objects. Plan expected revisions and content/asset hashes. No silent publishing.
3. preview-project rendered mode: isolated staging site or safe draft preview with authenticated access, screenshots at desktop/mobile, no indexing, no production changes; issue an actor/site/hash/revision-bound short-lived approval token only after checks.
4. deploy-project: one approved immutable plan, per-site locks, revalidate all permissions and hashes, durable pre-write snapshot and mutation journal, idempotency key and resumable batches. On failure stop and compensate; never claim database transaction semantics for filesystem/media/hooks. Preserve existing published content until explicit cutover.
5. import-content-batch: use project-owned stable IDs, bounded batches, WordPress APIs, native Gutenberg content, media IDs and real language relationships; no model retransmission of body bytes. Reuse shared plan/approval, not independent authority.
6. register-project-assets: content-addressed allowlisted files, validated media through Media Library, scoped styles, reviewed script components only, site-specific enqueue, no arbitrary code or PHP. Respect editability-first vs design-first.
7. rollback-project: separate preview/owner confirmation; compare post-deployment revisions, refuse to overwrite later customer edits, restore posts/settings/media references from verified backups, trash only project-created objects where safe; log partial failures.
8. Test actor/site isolation, stale approval, replay, hash changes, unsafe ZIP members, interrupted batch, rollback with customer edits, locale mapping, actual browser rendering and Gutenberg/customer-role save/reopen. Run PHP single+multisite, MCP platform, PHPCS and editor tests before review.

## Evidence / limitations
Phase 1 includes an archive validator, opt-in staging and dry-run abilities, and PHP regression cases. Integration, PHPCS and browser validation require a disposable WordPress installation. No production installation or site mutation is authorized by this branch. Existing project policy and Atelier are unchanged. Version remains unchanged until reviewed release integration.
