#!/usr/bin/env python3
"""Conservative screen-source gate for emoji and off-the-shelf icon libraries.

Rejects obvious violations, not a proof that all inline SVG paths are original.
Use alongside validate_ui_icons.py, human visual review and asset-rights checks.
"""
from __future__ import annotations

import argparse
import html
import re
import sys
from pathlib import Path

from validate_ui_icons import suspicious

LIBRARIES = (
    r"lucide(?:-react)?",
    r"react-icons(?:/[\w-]+)?",
    r"@heroicons/[\w/-]+",
    r"@fortawesome/[\w/-]+",
    r"font-awesome",
    r"bootstrap-icons",
    r"material-icons",
    r"@phosphor-icons/[\w/-]+",
    r"@tabler/icons(?:-[\w-]+)?",
    r"feather-icons",
    r"ionicons",
)
ICON_PACK = re.compile("|".join(LIBRARIES), re.I)
ICON_FONT = re.compile(r"(?:class(?:Name)?|font-family)\s*[:=]\s*[\"']?[^\"'\n]*(?:fa-[a-z]|material-icons|iconfont|bi-[a-z])", re.I)

def check_text(text: str):
    findings = []
    decoded = html.unescape(html.unescape(text))
    glyphs = suspicious(decoded)
    if glyphs:
        findings.append("Emoji/decorative pictogram " + " ".join(repr(c) for c in glyphs[:8]))
    if ICON_PACK.search(text):
        findings.append("Generic third-party icon pack reference")
    if ICON_FONT.search(text):
        findings.append("Stock icon-font usage")
    return findings

def main() -> int:
    p = argparse.ArgumentParser()
    p.add_argument("files", nargs="+", type=Path)
    a = p.parse_args()
    errors = 0
    for path in a.files:
        if not path.is_file():
            print("NOT_RUN", path, "file missing")
            errors += 1
            continue
        if path.suffix.lower() not in (".html", ".htm", ".css", ".js", ".jsx", ".ts", ".tsx", ".vue", ".svelte"):
            print("SKIP", path, "unsupported file type")
            continue
        found = check_text(path.read_text(encoding="utf8"))
        if found:
            errors += len(found)
            print("FAIL", path, "; ".join(found))
        else:
            print("PASS", path, "no detected emoji or stock icon-pack usage")
    return 2 if errors else 0

if __name__ == "__main__":
    sys.exit(main())
