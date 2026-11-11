# Repository migration: Studio PR #37 → TFV Nexus

Source: private `furesat/tfv-dynamic-studio`, unmerged PR #37, frozen commit `dacc3ece16de344fe91baf8bae7867174e3c5a36`.
Destination: private `furesat/tfv-nexus`, branch `migration/complete-source-snapshot`.
Frozen tree SHA: `6aadf3fbadbd2d054485483acc1305f12cd90900`, exactly 1,985 Git-tracked files.

## Full import completed (2026-11-11)

Mac workstation output confirmed:

```text
Verified 1985 Git-tracked files, exact tree SHA 6aadf3fbadbd2d054485483acc1305f12cd90900.
[migration/complete-source-snapshot ba16754] chore(nexus): import frozen full Studio PR37 snapshot [skip ci]
Pushed only to furesat/tfv-nexus branch migration/complete-source-snapshot.
```

The import script verifies the exact source tree before pushing, preserving executable modes, symlinks and binaries. No Studio repository mutation or WordPress deployment took place.

Independently verify the remote branch:

```bash
git fetch origin migration/complete-source-snapshot
test "$(git rev-parse origin/migration/complete-source-snapshot:sources/tfv-dynamic-studio)" = "6aadf3fbadbd2d054485483acc1305f12cd90900"
test "$(git ls-tree -r --name-only origin/migration/complete-source-snapshot:sources/tfv-dynamic-studio | wc -l | tr -d ' ')" = "1985"
echo "PASS: remote source snapshot matches frozen reference"
```

## Remaining work, not yet verified

- Review Easy MCP AI 2.4.1 upstream provenance/license and original Studio plugin snapshot.
- Run PHP lint and isolated security/lifecycle tests; check PHP 7.4 and 8.3 compatibility.
- Validate real staging WordPress Multisite: registration, Super Admin/permissions, user approval+nonce, per-site isolation, concurrent requests, stale SHA, invalid PHP/JSON, blocked paths, backup permissions, rollback and manual recovery.
- Keep PR #2 unmerged until independent review.
- Close old Studio PR #37 **without merging** only after the migration is independently accepted, then review Nexus-only cleanup separately. Do not delete active Studio/plugin files.

## Manual import workflow

The optional `.github/workflows/import-frozen-source.yml` is `workflow_dispatch` only. It requires separate `TFV_NEXUS_SOURCE_READ_TOKEN` read permission on private Studio. It is not required now that the Mac import completed. Do not enable an automatic trigger or deploy to production.
