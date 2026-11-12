#!/usr/bin/env bash
# Builds the installable plugin: tfv-dynamic-studio.zip (design engine + platform modules, one plugin).
#
#   bash scripts/build-zip.sh [output-dir]      default output: dist/
#
# Compiles Studio's assets when they are missing (npm ci && npm run build in packages/studio),
# then runs Studio's own packaging (bin/build-zip.mjs). Only writes the ZIP; it installs and deploys nothing.
set -Eeuo pipefail
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
studio="$root/packages/studio"
out="${1:-$root/dist}"
mkdir -p "$out"
cd "$studio"
if [[ ! -d node_modules ]]; then npm ci --no-audit --no-fund >/dev/null; fi
npm run build >/dev/null
node bin/build-zip.mjs >/dev/null
cp dist/tfv-dynamic-studio.zip "$out/tfv-dynamic-studio.zip"
version="$(grep -m1 'Version:' tfv-dynamic-studio.php | awk '{print $NF}')"
echo "Built $out/tfv-dynamic-studio.zip (TFV Dynamic Studio $version, $(unzip -l "$out/tfv-dynamic-studio.zip" | tail -1 | awk '{print $2}') files, $(du -h "$out/tfv-dynamic-studio.zip" | cut -f1))"
