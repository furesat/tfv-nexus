# TFV Nexus | Next batch quality gates (2026-11-16)

Status: **development branch only**. No production upload, no release, no merge. The live Studio is still `0.24.0-rc3`; main currently contains `0.24.0-rc4`. Assign a new release version only after integrating independently reviewed branches and completing full CI.

## Confirmed defects being fixed in this branch

1. **Template examples can leak into live pages.** `tfv-studio/create-page` was guarded in rc4, but `tfv-studio/insert-section` could still append default sample copy, hero CTAs or gallery content directly to an already published page. Fix: return HTTP 409 and structured sample warnings for a published page, while allowing editable draft insertion with the warning attached. Verified custom blocks remain allowed on published pages.
2. **Collection create/update was not atomic for bad media.** `save-collection-item` wrote its post and meta before rejecting an invalid `image_id`. Fix: validate the site-local attachment first. Both create and update must leave the database unchanged on media validation failure.
3. **Stale demo image captions.** Replacing a sample gallery image ID could leave the original ALT and caption without warning. Fix: include inherited ALT/caption fields in the template review without falsely flagging a replaced media ID.

## Next releases, ordered by user impact

### P0: Publishing and deployment safety

- Persist each generated page's unresolved template review state so `tfv-network/publish-page` and other AI write flows cannot bypass the `create-page` warning. A human editor must be able to review and clear it deliberately. Tests: draft creation, replacement, human clearance, cross-site isolation, stale confirmation.
- Fix the end-to-end Native MCP release handoff so the stable package identity (version, SHA-256, actor, network) and the ephemeral signed download URL are handled without repeat approval loops. Never weaken exact approvals for the actual install. Regressions: URL rotation, expiration, forged checksum, wrong actor, one-use token, backup, rollback.
- Audit WP post meta and media writes for other cases where validation occurs *after* a mutation. Add failure injection tests (database write failure, permission revocation, concurrent post update).

### P1: Quality assurance as an MCP ability

- Add a **read-only, bounded `audit-site-integrity`** ability. Validate Gutenberg/internal URL targets and page anchors against site-local published content, attachment IDs and alt text, placeholder CTAs, missing destination pages, and navigation. No arbitrary remote crawling or SSRF. Preserve Multisite subdirectory isolation and report exact block paths. A manual run on Porsche site ID 8 found no missing target among 84 internal link references, but this should be automated for every client.
- Keep `audit-editability` separate from visual QA. A score of 100 is an editor interoperability result, **not** a claim that pages look good or render correctly. Add desktop/tablet/mobile screenshot evidence and responsive/keyboard checks to delivery readiness.
- Add image-source and licensing provenance metadata to each upload and exposed media reference. A publicly visible press image is not automatically licensed for commercial reuse.
- Add a locale/content consistency warning. Porsche site ID 8 currently stores `tr_TR` as WPLANG while most frontend copy is German. Never silently alter the site's locale.

### P2: Reusable agency capabilities

- Premium `wp_navigation` creation and safe menu preview on a per-site basis, not accidental `core/page-list` auto-menus for client deliveries.
- Dedicated `tfv_vehicle` collection and real inventory/status/filter components for showroom sites. Porsche demo currently uses explanatory tabs, not a live vehicle stock filter. Any availability/prices must come from real client data.
- Standardize idempotent batch editing with `if_match`, revision/backup pointers, dry run, and per-site rate/cost limits. Preserve normal Gutenberg editability and a human approval path for destructive actions.
- Make Native MCP a complete, self-contained runtime before any legacy plugin cutover. Keep the current parallel mode until exact auth, permissions, resources, audit and deployment tests pass.

## Release acceptance

- Do not merge or run the final release workflow until the owner asks. No live update during development.
- Test PHP 7.4, 8.3, 8.4 and 8.5 on disposable WordPress Multisite, plus single-site tests.
- Run complete `tests/php/run.php`, native MCP/OAuth/scope regressions, `tests/mcp/platform.mjs`, editor/Playwright validation, PHPCS and release ZIP checksum validation.
- Validate site ID isolation, stale previews, symlinks and traversal, rollback after interrupted installs, and release approval isolation.
- Verify the site is editable (100 score), visually reviewed across breakpoints, and has no unresolved sample media or placeholder links. Report each gate independently.
