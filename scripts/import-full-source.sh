#!/usr/bin/env bash
# Only pushes to the TFV Nexus migration branch. Does not mutate Studio or production.
set -Eeuo pipefail
SOURCE_REPO="furesat/tfv-dynamic-studio"
DEST_REPO="furesat/tfv-nexus"
SOURCE_COMMIT="dacc3ece16de344fe91baf8bae7867174e3c5a36"
EXPECTED_TREE="6aadf3fbadbd2d054485483acc1305f12cd90900"
DEST_BRANCH="migration/complete-source-snapshot"
SNAPSHOT_PATH="sources/tfv-dynamic-studio"
for cmd in gh git tar mktemp; do
  command -v "$cmd" >/dev/null || { echo "Missing command: $cmd" >&2; exit 1; }
done
gh auth status >/dev/null || { echo "Authenticate for destination repo with gh auth login (or GH_TOKEN)." >&2; exit 1; }
temp="$(mktemp -d)"
trap 'rm -rf "$temp"' EXIT
echo "Cloning private Studio source read-only..."
if [[ -n "${TFV_NEXUS_SOURCE_READ_TOKEN:-}" ]]; then
  GH_TOKEN="$TFV_NEXUS_SOURCE_READ_TOKEN" gh repo clone "$SOURCE_REPO" "$temp/source" -- --no-checkout
else
  gh repo clone "$SOURCE_REPO" "$temp/source" -- --no-checkout
fi
if [[ -n "${TFV_NEXUS_SOURCE_READ_TOKEN:-}" ]]; then
  GH_TOKEN="$TFV_NEXUS_SOURCE_READ_TOKEN" git -C "$temp/source" fetch -q origin "refs/pull/37/head:refs/remotes/origin/legacy-pr-37"
else
  git -C "$temp/source" fetch -q origin "refs/pull/37/head:refs/remotes/origin/legacy-pr-37"
fi
git -C "$temp/source" cat-file -e "$SOURCE_COMMIT^{commit}" || {
  echo "Frozen source commit is not available; stopping." >&2; exit 1;
}
source_tree="$(git -C "$temp/source" rev-parse "$SOURCE_COMMIT^{tree}")"
[[ "$source_tree" == "$EXPECTED_TREE" ]] || {
  echo "Source tree has unexpected SHA; stopping." >&2; exit 1;
}
echo "Cloning the target migration branch..."
gh repo clone "$DEST_REPO" "$temp/destination" -- --branch "$DEST_BRANCH" --single-branch
dest="$temp/destination"
mkdir -p "$dest/sources"
rm -rf "$dest/$SNAPSHOT_PATH"
mkdir -p "$dest/$SNAPSHOT_PATH"
echo "Extracting all tracked source files, including binary assets..."
git -C "$temp/source" archive "$SOURCE_COMMIT" | tar -x -C "$dest/$SNAPSHOT_PATH"
# The original source may track paths ignored by its own .gitignore.
# Force-add is necessary to preserve exact Git tree identity.
git -C "$dest" add --force --all -- "$SNAPSHOT_PATH"
tree="$(git -C "$dest" write-tree)"
copied_tree="$(git -C "$dest" rev-parse "$tree:$SNAPSHOT_PATH")"
[[ "$copied_tree" == "$source_tree" ]] || {
  echo "Snapshot SHA differs. No push was made." >&2
  echo "Expected: $source_tree; actual: $copied_tree" >&2
  exit 1
}
count="$(git -C "$temp/source" ls-tree -r --name-only "$SOURCE_COMMIT" | wc -l | tr -d ' ')"
echo "Verified $count Git-tracked files, exact tree SHA $copied_tree."
if git -C "$dest" diff --cached --quiet; then
  echo "Snapshot already complete. No commit needed."
else
  git -C "$dest" commit -m "chore(nexus): import frozen full Studio PR37 snapshot [skip ci]"
  git -C "$dest" push origin "HEAD:refs/heads/$DEST_BRANCH"
  echo "Pushed only to $DEST_REPO branch $DEST_BRANCH."
fi
echo "No Studio changes, merges, workflow runs or WordPress deployments requested."
