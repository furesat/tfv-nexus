# Repository migration: Studio PR #37 → TFV Nexus

Source: private `furesat/tfv-dynamic-studio`, unmerged PR #37, frozen commit `dacc3ece16de344fe91baf8bae7867174e3c5a36`.
Destination: private `furesat/tfv-nexus`, branch `migration/complete-source-snapshot`.
Frozen tree SHA: `6aadf3fbadbd2d054485483acc1305f12cd90900`, exactly 1,985 Git-tracked files.

The Nexus prototype and docs have been copied independently. **The complete Studio snapshot is still pending.**

## Execute the full binary-safe import

Requires Git, tar and GitHub CLI authenticated to both private repositories (`gh auth login`).

```bash
gh repo clone furesat/tfv-nexus
cd tfv-nexus
git switch migration/complete-source-snapshot
bash scripts/import-full-source.sh
```

The script only pushes to the destination feature branch, and checks exact Git tree equality after copying *all* files, including executable modes, symlinks and binary assets. It has no deploy logic or source repository mutations. Nested `.github/workflows` from the source do not activate as target-root Actions.

After verified import: independently check licensed Easy MCP AI upstream SHA/provenance; inspect Nexus staging safety; close the old unmerged Studio PR #37 as superseded **without merging it**. Its Nexus files were only on the PR branch, never on `main`. Do not delete any Studio production/plugin files. No production rollout before Multisite isolation, concurrent writes, recovery and rollback testing, security review and explicit human approval.

## GitHub Actions alternative (manual only)

The optional workflow `.github/workflows/import-frozen-source.yml` requires a repository secret `TFV_NEXUS_SOURCE_READ_TOKEN` (fine-grained token with read-only Contents on the private Studio repository). GitHub's built-in `GITHUB_TOKEN` writes only to the Nexus repository. The workflow is `workflow_dispatch` only, cannot run automatically on push or PR. It will only be visible for manual dispatch once its workflow definition exists on the default branch. Do not merge incomplete source as if the snapshot were complete.
