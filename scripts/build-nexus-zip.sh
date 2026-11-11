#!/usr/bin/env bash
# Builds the installable tfv-nexus.zip: TFV Nexus with TFV Dynamic Studio bundled under modules/studio/.
#
#   bash scripts/build-nexus-zip.sh [output-dir]        suite ZIP (default output: dist/)
#   NO_STUDIO=1 bash scripts/build-nexus-zip.sh         Nexus alone, for a site that runs a separate Studio plugin
#   STUDIO_DIR=/other/checkout bash scripts/build-nexus-zip.sh   bundle another Studio checkout
#
# Studio is taken from packages/studio and needs its compiled assets first:
#   (cd packages/studio && npm ci && npm run build)
# The same runtime files as Studio's own bin/build-zip.mjs are copied, unchanged.
# Only writes the ZIP. It installs and deploys nothing.
set -Eeuo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
out="${1:-$root/dist}"
mkdir -p "$out"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
mkdir "$tmp/tfv-nexus"
(cd "$root/plugins/tfv-nexus" && tar -cf - --exclude=./tests --exclude=./phpcs.xml.dist --exclude=./modules .) | tar -xf - -C "$tmp/tfv-nexus"
cp "$root/LICENSE" "$tmp/tfv-nexus/LICENSE"
studio_note="without Studio"
STUDIO_DIR="${STUDIO_DIR:-$root/packages/studio}"
if [[ -z "${NO_STUDIO:-}" ]]; then
  [[ -f "$STUDIO_DIR/tfv-dynamic-studio.php" ]] || { echo "STUDIO_DIR is not a TFV Dynamic Studio checkout." >&2; exit 1; }
  [[ -f "$STUDIO_DIR/build/base/index.css" ]] || { echo "Studio has no compiled assets. Run: (cd $STUDIO_DIR && npm ci && npm run build)" >&2; exit 1; }
  mkdir -p "$tmp/tfv-nexus/modules/studio/assets"
  for entry in tfv-dynamic-studio.php readme.txt LICENSE includes patterns skills build languages; do
    cp -R "$STUDIO_DIR/$entry" "$tmp/tfv-nexus/modules/studio/$entry"
  done
  for entry in css js fonts demo; do
    cp -R "$STUDIO_DIR/assets/$entry" "$tmp/tfv-nexus/modules/studio/assets/$entry"
  done
  find "$tmp/tfv-nexus/modules/studio" \( -name '*.map' -o -name '.DS_Store' \) -delete
  studio_version="$(grep -m1 'Version:' "$STUDIO_DIR/tfv-dynamic-studio.php" | awk '{print $NF}')"
  studio_commit="$(git -C "$STUDIO_DIR" log -1 --format=%h -- . 2>/dev/null || echo unknown)"
  printf 'TFV Dynamic Studio %s, commit %s, bundled unchanged by scripts/build-nexus-zip.sh.\n' "$studio_version" "$studio_commit" > "$tmp/tfv-nexus/modules/studio/BUNDLED.txt"
  studio_note="with TFV Dynamic Studio $studio_version ($studio_commit)"
fi
rm -f "$out/tfv-nexus.zip"
(cd "$tmp" && zip -qr "$out/tfv-nexus.zip" tfv-nexus)
version="$(grep -m1 'Version:' "$root/plugins/tfv-nexus/tfv-nexus.php" | awk '{print $NF}')"
echo "Built $out/tfv-nexus.zip (TFV Nexus $version $studio_note, $(unzip -l "$out/tfv-nexus.zip" | tail -1 | awk '{print $2}') files, $(du -h "$out/tfv-nexus.zip" | cut -f1))"
