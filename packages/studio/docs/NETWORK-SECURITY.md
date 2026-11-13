# Security assessment: Network Manager RC

## Boundaries

- WordPress Multisite only; Network Manager is unloaded on single-site installs.
- Super Admin **and** required `manage_network`/`manage_network_options`/`manage_sites` capability on both Abilities and REST execution.
- Authenticated Network Admin forms use WordPress nonces. No external writable endpoints without WordPress authentication.
- Every write is based on a server-side, user-scoped expiring preview token and a literal matching confirmation phrase.
- AI writes default to **off**, and only a Super Admin can enable them from the Network Admin interface.
- `switch_to_blog` always uses `try/finally` and restores context even on thrown exceptions.
- No raw PHP or SQL execution. IDs, slugs, language codes and site targets are restricted and validated.
- No AI site/user deletion, Super Admin grant, plugin update, direct domain changes, or live migration.
- Per-target attachment copy creates new WordPress IDs and records remapping. Source media must be a local readable image under a 20 MiB limit.
- Audit records exclude secret-like context keys; network snapshots are in WP's options database and need independent backups.

## Single-draft publishing security (0.4.1-rc1)

Read-only `list-drafts` is scoped to one existing site. `publish-page` is a live write and requires authenticated Super Admin, `manage_network_options`, target `publish_pages` and `edit_post`, the existing AI-write switch, a user-bound expiring preview and literal `CONFIRM PUBLISH-PAGE`. Network Admin actions also require a CSRF nonce. Page type, draft status, title, slug collision, parent status, reserved main homepage/language roots, and a content/metadata fingerprint are checked at preview and execution. Snapshot and audit are recorded before the live transition.

Rollback is another approved operation and refuses to revert a published page edited since the snapshot. It does not revoke caches, external bookmarks or crawlers. This is not bulk publish, translation, live URL migration or menu editing; a separate staging E2E and offsite backup review remain necessary.

## Residual risks

1. WordPress site-create operations require human/manual reversal; they are not deleted automatically.
2. Snapshot and transient writes are not a fully atomic distributed lock; concurrent administrators could race. Restrict first release to a single operator pending dedicated concurrency tests.
3. Synced page drafts may have raw HTML or third-party block URLs referencing the source site. Review in Gutenberg before publishing.
4. Sync doesn't include menu/global styles/template parts/fonts; see roadmap and migration checklist. Avoid promoting RC as complete migration automation.
5. Rollback may leave copied, unattached media files on target. Offsite backups and staging restore tests remain required.
6. Granting a third-party AI connector an all-network Super Admin account is high impact. Prefer a separately provisioned dedicated Super Admin account, short-lived credentials, MFA where possible, and revocation after operation. Never paste credentials into prompts.


## Layout copying safety review

The `sync-layout` operation inherits the server-side Super Admin + `manage_network_options`, default-off AI writes, ten-minute actor-bound preview, exact typed confirmation, audit trail and snapshot rollback. It only accepts `template-part`, `navigation`, and `global-styles` from real WP sites. It checks active theme equivalence, a 512 KiB content cap, source fingerprint and target modification fingerprint. Target customization is protected unless overwrite was explicitly part of the preview. No arbitrary SQL, PHP evaluation or theme-file edits.

Navigation references require prior per-target mapping; otherwise copying stops with a descriptive error. Cross-site attachment IDs are recreated via the Media Library. Global Styles with uploaded file paths and block markup containing source upload URLs are denied. Existing external links are not translated or rewritten silently; reviewers must audit custom links on staging.

Known limitations: non-atomic remote upload + DB insert, race windows between fingerprint checks and writes, non-tamperproof network option logs, bounded in-database backups, incomplete rollback of newly created physical image files, and no automatic backup of unrelated classic menus or hard-coded custom code. A real backup/restore drill and concurrent Super Admin staging test are required before production.

### Stored Site Editor links and theme ownership

Menu navigation copies rewrite verified link IDs and their serialized saved anchor HTML to the target URL. If any source-site link or source attachment URL survives validation, the operation fails closed. Logo-home links are rewritten for the target language's blog root. Template parts and Global Styles are associated with the target `wp_theme` taxonomy to remain visible to Site Editor. Existing customized target resources require explicit overwrite plus preview, and rollback blocks overwriting newer target edits. Source links embedded in custom HTML may still need manual editing; no automated live URL cutover is attempted.
