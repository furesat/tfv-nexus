#!/usr/bin/env bash
# Builds an installable tfv-nexus.zip from plugins/tfv-nexus (no tests, no dev config).
# Usage: bash scripts/build-nexus-zip.sh [output-dir]   (default: dist/)
# Only writes the ZIP. It installs and deploys nothing.
set -Eeuo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
out="${1:-$root/dist}"
mkdir -p "$out"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
mkdir "$tmp/tfv-nexus"
(cd "$root/plugins/tfv-nexus" && tar -cf - --exclude=./tests --exclude=./phpcs.xml.dist .) | tar -xf - -C "$tmp/tfv-nexus"
cp "$root/LICENSE" "$tmp/tfv-nexus/LICENSE"
rm -f "$out/tfv-nexus.zip"
(cd "$tmp" && zip -qr "$out/tfv-nexus.zip" tfv-nexus)
version="$(grep -m1 'Version:' "$root/plugins/tfv-nexus/tfv-nexus.php" | awk '{print $NF}')"
echo "Built $out/tfv-nexus.zip (TFV Nexus $version, $(unzip -l "$out/tfv-nexus.zip" | tail -1 | awk '{print $2}') files)"
