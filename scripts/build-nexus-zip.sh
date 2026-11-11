#!/usr/bin/env bash
# Builds an installable tfv-nexus.zip from plugins/tfv-nexus (no tests, no dev config).
#
#   bash scripts/build-nexus-zip.sh [output-dir]                      Nexus only (default output: dist/)
#   STUDIO_DIR=/path/to/tfv-dynamic-studio bash scripts/build-nexus-zip.sh [output-dir]
#                                                                     suite ZIP with Studio bundled under modules/studio/
#
# STUDIO_DIR must be a TFV Dynamic Studio checkout with compiled assets
# (`npm ci && npm run build`). The same runtime files as Studio's own
# bin/build-zip.mjs are copied, unchanged.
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
if [[ -n "${STUDIO_DIR:-}" ]]; then
  [[ -f "$STUDIO_DIR/tfv-dynamic-studio.php" ]] || { echo "STUDIO_DIR is not a TFV Dynamic Studio checkout." >&2; exit 1; }
  [[ -f "$STUDIO_DIR/build/base/index.css" ]] || { echo "Studio has no compiled assets. Run 'npm ci && npm run build' in STUDIO_DIR first." >&2; exit 1; }
  mkdir -p "$tmp/tfv-nexus/modules/studio/assets"
  for entry in tfv-dynamic-studio.php readme.txt LICENSE includes patterns skills build languages; do
    cp -R "$STUDIO_DIR/$entry" "$tmp/tfv-nexus/modules/studio/$entry"
  done
  for entry in css js fonts demo; do
    cp -R "$STUDIO_DIR/assets/$entry" "$tmp/tfv-nexus/modules/studio/assets/$entry"
  done
  find "$tmp/tfv-nexus/modules/studio" \( -name '*.map' -o -name '.DS_Store' \) -delete
  studio_version="$(grep -m1 'Version:' "$STUDIO_DIR/tfv-dynamic-studio.php" | awk '{print $NF}')"
  studio_commit="$(git -C "$STUDIO_DIR" rev-parse --short HEAD 2>/dev/null || echo unknown)"
  printf 'TFV Dynamic Studio %s, commit %s, bundled unchanged by scripts/build-nexus-zip.sh.\n' "$studio_version" "$studio_commit" > "$tmp/tfv-nexus/modules/studio/BUNDLED.txt"
  studio_note="with TFV Dynamic Studio $studio_version ($studio_commit)"
fi
rm -f "$out/tfv-nexus.zip"
(cd "$tmp" && zip -qr "$out/tfv-nexus.zip" tfv-nexus)
version="$(grep -m1 'Version:' "$root/plugins/tfv-nexus/tfv-nexus.php" | awk '{print $NF}')"
echo "Built $out/tfv-nexus.zip (TFV Nexus $version $studio_note, $(unzip -l "$out/tfv-nexus.zip" | tail -1 | awk '{print $2}') files, $(du -h "$out/tfv-nexus.zip" | cut -f1))"
