#!/usr/bin/env python3
"""Pin the complete, unmodified upstream Easy MCP AI source into this repository."""
from __future__ import annotations

import hashlib
import json
import re
import shutil
import stat
import urllib.request
import zipfile
from datetime import datetime, timezone
from io import BytesIO
from pathlib import Path, PurePosixPath

VERSION = "2.4.1"
URL = f"https://downloads.wordpress.org/plugin/easy-mcp-ai.{VERSION}.zip"
BASE = Path(__file__).resolve().parent
OUT = BASE / "upstream"
MAX_BYTES = 60 * 1024 * 1024
MAX_FILES = 5000

request = urllib.request.Request(URL, headers={"User-Agent": "TFV-Upstream-Importer/1.0"})
with urllib.request.urlopen(request, timeout=45) as response:
    raw = response.read(MAX_BYTES + 1)
if len(raw) > MAX_BYTES:
    raise ValueError("Upstream archive is unexpectedly large")
zip_sha256 = hashlib.sha256(raw).hexdigest()

entries: list[tuple[zipfile.ZipInfo, Path]] = []
seen: set[str] = set()
total_bytes = 0
with zipfile.ZipFile(BytesIO(raw)) as archive:
    for entry in archive.infolist():
        if entry.is_dir() or entry.filename.startswith("__MACOSX/"):
            continue
        if not entry.filename.startswith("easy-mcp-ai/"):
            raise ValueError(f"Unexpected archive root: {entry.filename!r}")
        relative = entry.filename.removeprefix("easy-mcp-ai/")
        components = PurePosixPath(relative).parts
        if not components or any(component in (".", "..") for component in components):
            raise ValueError(f"Unsafe path: {entry.filename!r}")
        if "\\" in relative or relative.startswith("/"):
            raise ValueError(f"Unsafe path separator: {entry.filename!r}")
        if stat.S_ISLNK((entry.external_attr >> 16) & 0xFFFF):
            raise ValueError(f"Symlink not allowed: {entry.filename!r}")
        if relative in seen:
            raise ValueError(f"Duplicate archive path: {relative!r}")
        seen.add(relative)
        total_bytes += entry.file_size
        if total_bytes > MAX_BYTES:
            raise ValueError("Upstream archive expands too large")
        entries.append((entry, Path(*components)))
    if not 800 <= len(entries) <= MAX_FILES:
        raise ValueError(f"Unexpected source file count: {len(entries)}")
    main = archive.read("easy-mcp-ai/easy-mcp-ai.php").decode("utf-8")
    match = re.search(r"(?mi)^\s*\*\s*Version:\s*(\S+)", main)
    if not match or match.group(1) != VERSION:
        raise ValueError(f"Wrong upstream plugin version: {match.group(1) if match else 'missing'}")
    if "GPL-2.0-or-later" not in main:
        raise ValueError("Could not verify original GPL license header")
    if OUT.exists():
        shutil.rmtree(OUT)
    OUT.mkdir(parents=True, exist_ok=True)
    for info, relative in entries:
        destination = OUT / relative
        destination.parent.mkdir(parents=True, exist_ok=True)
        with archive.open(info) as source, destination.open("wb") as target:
            shutil.copyfileobj(source, target)
        destination.chmod(0o644)

provenance = {
    "name": "Easy MCP AI",
    "version": VERSION,
    "source": URL,
    "archive_sha256": zip_sha256,
    "file_count": len(entries),
    "uncompressed_bytes": total_bytes,
    "imported_at_utc": datetime.now(timezone.utc).isoformat(),
    "license": "GPL-2.0-or-later",
    "note": "Exact contents of official WordPress.org release ZIP; no changes to vendor code.",
}
(BASE / "UPSTREAM-PROVENANCE.json").write_text(
    json.dumps(provenance, indent=2, ensure_ascii=False) + "\n", encoding="utf-8"
)
print(json.dumps(provenance, indent=2))
