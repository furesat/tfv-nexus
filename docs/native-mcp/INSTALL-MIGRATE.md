# Install and migrate: Studio 0.24.0-rc3

Status: release candidate, not an approved production replacement. Never deactivate
Easy MCP AI just because the new ZIP has been built. Existing content and designs
are not migrated or rewritten by this release.

## First installation

1. Back up the existing Studio directory, database and uploads; test restoration.
2. Use a disposable Multisite clone. Verify the candidate ZIP SHA-256 against the
   supplied checksum, then replace the existing `tfv-dynamic-studio` plugin with it.
   This is still one plugin. Keep Easy MCP AI 2.4.1 active during validation.
3. In **Network Admin → TFV Nexus → AI Control Center**, authorise the intended
   WordPress actor and sites. Super Admin grants default to Owner Autopilot.
   Delegated administrators remain limited by site membership and capabilities.
4. Enable the native engine. Its initial state is off, preserving legacy OAuth.
5. Connect a second ChatGPT/Claude connection to
   `https://YOUR-HOST/wp-json/tfv-nexus-mcp/v1/mcp` and complete new OAuth consent.
   Tokens are deliberately not copied or widened. No per-subsite OAuth setup exists.
6. Call `tfv_network_sites` and `tfv_network_status`, with an explicit integer
   `site_id` on every call. Test content/media on two disposable sites and verify
   each write remains in the selected site. The native status call records a
   short-lived authenticated cutover probe.

## Policy examples

Use a global grant with `sites: *` for the unrestricted Network Owner. New sites
inherit it. To restrict an actor, list explicit site IDs and read/write operations.
Site-specific JSON only narrows the parent grant, for example:

```json
{"2":{"operations":["read"]},"3":{"denied_tools":["wp_cli_run"],"denied_categories":["users"]}}
```

Critical actions queue an exact actor/network/site/grant/payload hash. In the owner
browser, inspect the complete redacted request and approve that hash. It expires
after five minutes and is consumed once. OAuth callers cannot approve themselves.
Unknown REST endpoints are refused; use dedicated tools. Read-only WP-CLI is
allowed through the bounded in-process router; arbitrary eval/shell is refused.

## Future updates without a manual ZIP install

1. Build and test the candidate from a single reviewed Git commit. Retain ZIP hash.
2. Call `tfv-nexus-deploy/stage-package` (native MCP tool name
   `wp_ability_tfv_nexus_deploy_stage_package`) with SHA-256 and expected version.
3. Send the exact ZIP as a raw POST to the one-use returned upload URL. It goes to
   private storage outside the webroot and returns a verified deployment preview.
   The transfer works with private GitHub artifacts and does not require a public
   release URL or a ZIP attachment in WordPress Media Library.
   **Native MCP signed file-handoff alternative:** call
   `tfv-nexus-deploy/stage-from-url` with `download_url` (short-lived HTTPS
   signed URL under `*.oaiusercontent.com`), the independently computed
   inner Studio ZIP `sha256`, and `expected_version`. For GitHub Actions
   artifacts, include `archive_member: "tfv-dynamic-studio.zip"` to unwrap
   the one expected inner ZIP. The server fetches, checks size and checksum,
   then uses the same actor-bound, private preview path. It refuses unsafe
   origins, redirects, non-HTTPS, mismatched SHA, oversized files and unknown
   members. Signed URLs should never be copied into logs or PR comments.

4. Call `tfv-nexus-deploy/install-plugin` with the returned preview token,
   confirmation and `force: true`. Native calls also require `site_id`.
5. Production additionally requires the independently queued exact browser approval.
   The installer checks the entire installed tree against the preview, takes a
   verified private backup, enforces a network lock, compares every installed file
   with the ZIP and probes a fresh runtime over HTTP. Failure triggers verified
   rollback. Network activation must survive.

The incoming transfer is limited to 32 MiB, ten minutes and one use; at most eight
pending packages are retained per network. Configure PHP request limits above the
candidate ZIP size. The serving WordPress host must permit loopback health probes.
No downloaded code is accepted as an automatic upstream update.

## Retire the legacy plugin

Only after all release gates and real client tests pass: call native
`tfv_network_status`, then record completed validation in the owner browser within
ten minutes. The owner declaration is distinguished from automated test evidence.
The retirement button requires this version-specific, recent validation and a
separate acknowledgement. It deactivates Easy MCP AI network-wide without deleting
its tokens, consent, options or tables. Old client connections remain stored but
must use the native connection after retirement. Re-enable Easy MCP to resume its
old endpoint if necessary. Never use its uninstall/delete action during migration.

## Recovery

Retain the old ZIP and the private backup ZIP plus its JSON manifest. Check the
backup archive SHA-256, restore the complete `tfv-dynamic-studio` directory, compare
all file hashes, then verify network activation and every affected site. The
manifest records the activation timestamp and exact file inventory. A process
crash can leave `tfv_native_deploy_lock_NETWORK_ID` in the main site's options:
inspect the private recovery manifest and restore first, then have the Network
Owner remove that lock. Locks are never silently taken over by expiry.

The updater is a code backup, not a database/uploads transaction or full disaster
recovery system. Do not apply a schema-changing release without its own verified
DB recovery plan. No production cutover has been performed by this task.
