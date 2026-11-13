# TFV Platform Task Board

Checked boxes mean verified; unchecked items are not yet complete.

## Done / observed 2026-11-10
- [x] Existing private repo `furesat/tfv-dynamic-studio` confirmed with `main` and workflows.
- [x] GitHub build and manual opt-in deploy workflows found in existing repo.
- [x] WordPress site access verified read-only through TFV / Easy MCP AI.
- [x] WordPress network-active TFV Dynamic Studio version 0.7.1 observed.
- [x] Current site's public pages, menu inventory and media count queried.
- [x] Foundation docs drafted on an isolated GitHub branch (not merged).

## Next: control plane
- [ ] Create private `furesat/tfv-platform` (requires a GitHub repository creation action or human creation).
- [ ] Transfer these docs to new repo and enable appropriate PR review controls.
- [ ] Determine whether GitHub Projects is desired for task tracking.
- [ ] Reconcile outstanding plugin PRs #25 and #27 independently; do not auto-merge.
- [ ] Verify full network site list, IDs, paths, status and locale.
- [ ] Establish and test external full-site backups before any import/export deployment.

## Next: export and sync
- [ ] Choose canonical content schema and WordPress object-ID mapping.
- [ ] Export first page + header/footer + nav to GitHub as read-only sample.
- [ ] Run structured diff, no-op round trip and Gutenberg validation.
- [ ] Build preview/confirm staged importer with optimistic concurrency checks.
- [ ] Add CI tests for languages, links, images, security and responsive layout.
- [ ] Validate staging restoration/rollback and record evidence.
- [ ] Authorize first production change separately only after staging approval.

## Never silently do
- [ ] No automatic merge of AI PRs.
- [ ] No automatic deployment on push.
- [ ] No hard-delete, URL redirect switch, domain move or network-site migration without explicit approval.
