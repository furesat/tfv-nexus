#!/usr/bin/env python3
"""Conservative UI hygiene for emoji, stock icon packs and leaked creator notes.

Rejects obvious violations, not a proof that all inline SVG paths are original.
Use alongside validate_ui_icons.py, human visual review and asset-rights checks.
"""
from __future__ import annotations

import argparse
import html
import re
import sys
from pathlib import Path
from html.parser import HTMLParser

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


# These are production/QA annotations, not useful visitor-facing interface copy.
# A necessary disclosure can be written contextually, without turning art-direction
# metadata into decorative mini-labels. No generic slash triptych is automatically
# rejected: real editorial copy must remain creatively free.
LEAKED_PROCESS_COPY = re.compile(
    r"(?:\ban original visual metaphor\b|\bno audio analysis\b|"
    r"\billustration\s*/\s*not live audio\b|"
    r"\bözgün bir görsel metafor\b|\bses analizi değildir\b|"
    r"\bgörsel yorum\s*/\s*canlı ses değil\b)",
    re.I,
)

class VisibleCopy(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.tags = []
        self.leaks = []

    def handle_starttag(self, tag, attrs):
        self.tags.append(tag)
        if tag in ("script", "style", "head", "template"):
            return
        for key, value in attrs:
            if key in ("data-en", "data-tr", "data-de", "data-fr") and value:
                self._check(value)

    def handle_endtag(self, tag):
        if tag in self.tags:
            i = len(self.tags) - 1 - self.tags[::-1].index(tag)
            del self.tags[i:]

    def handle_data(self, data):
        if not any(t in self.tags for t in ("script", "style", "head", "template")):
            self._check(data)

    def _check(self, data):
        if LEAKED_PROCESS_COPY.search(html.unescape(data)):
            self.leaks.append(data.strip()[:130])

def leaked_copy(text):
    parser = VisibleCopy()
    parser.feed(text)
    parser.close()
    return list(dict.fromkeys(parser.leaks))

def check_text(text: str, *, html_source: bool = False):
    findings = []
    decoded = html.unescape(html.unescape(text))
    glyphs = suspicious(decoded)
    if glyphs:
        findings.append("Emoji/decorative pictogram " + " ".join(repr(c) for c in glyphs[:8]))
    if ICON_PACK.search(text):
        findings.append("Generic third-party icon pack reference")
    if ICON_FONT.search(text):
        findings.append("Stock icon-font usage")
    if html_source:
        for leaked in leaked_copy(text):
            findings.append("Internal creator/QA commentary exposed as page copy: " + leaked)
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
        found = check_text(path.read_text(encoding="utf8"), html_source=path.suffix.lower() in (".html", ".htm"))
        if found:
            errors += len(found)
            print("FAIL", path, "; ".join(found))
        else:
            print("PASS", path, "no detected icon shortcut or leaked creator notes")
    return 2 if errors else 0

if __name__ == "__main__":
    sys.exit(main())
