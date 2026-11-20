#!/usr/bin/env python3
"""Package STAR as an installable, independent Agent Skill without moving the legacy source tree.

The repository source folder stays design-architecture-director-v2 for auditability.
The installed public Skill is star/SKILL.md, with frontmatter name: star.
"""
from __future__ import annotations

import argparse
import hashlib
import json
import sys
import zipfile
from pathlib import Path

from check_package import frontmatter, skill_version
from package_studio import ROOT, collect, MAX_BYTES

PUBLIC_NAME = "star"
SOURCE_NAME = ROOT.name
VERSION = "1.0.1"


def package(output: str | Path, target: str = "chatgpt"):
    if target not in ("chatgpt", "claude"):
        raise ValueError("invalid target")
    if skill_version() != VERSION:
        raise ValueError("source version does not match STAR version")
    output = Path(output).resolve()
    if ROOT == output or ROOT in output.parents:
        raise ValueError("output must be outside source folder")

    files = collect(target)
    output.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(output, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for path, original_name in files:
            relative = original_name.removeprefix(SOURCE_NAME + "/")
            if relative == original_name:
                raise ValueError("unsafe source path")
            body = path.read_bytes()
            if relative == "SKILL.md":
                old = b"name: design-architecture-director-v2\n"
                if body.count(old) != 1:
                    raise ValueError("unexpected canonical frontmatter")
                body = body.replace(old, b"name: star\n", 1)
                meta = frontmatter(body.decode("utf-8"))
                if meta["name"] != PUBLIC_NAME or meta["metadata"]["version"] != VERSION:
                    raise ValueError("public skill metadata is invalid")
            item = zipfile.ZipInfo(PUBLIC_NAME + "/" + relative, date_time=(2026, 1, 1, 0, 0, 0))
            item.compress_type = zipfile.ZIP_DEFLATED
            item.external_attr = 0o100644 << 16
            archive.writestr(item, body)
    with zipfile.ZipFile(output) as archive:
        if archive.testzip() is not None:
            raise ValueError("ZIP integrity failure")
        names = set(archive.namelist())
        assert PUBLIC_NAME + "/SKILL.md" in names
        assert PUBLIC_NAME + "/references/studio/OPEN_POSSIBILITY.md" in names
        assert PUBLIC_NAME + "/scripts/vire.py" in names
        assert PUBLIC_NAME + "/scripts/visual_first.py" in names
        assert len(names) > 250
        if target == "chatgpt":
            assert PUBLIC_NAME + "/agents/openai.yaml" in names
            assert b"STAR 1.0" in archive.read(PUBLIC_NAME + "/agents/openai.yaml")
            assert b"$star" in archive.read(PUBLIC_NAME + "/agents/openai.yaml")
        if target == "claude":
            assert not any("/agents/" in name for name in names)
    if output.stat().st_size > MAX_BYTES:
        raise ValueError("ZIP size exceeds safety ceiling")
    return {
        "name": PUBLIC_NAME, "display_name": "STAR 1.0",
        "version": VERSION, "target": target,
        "files": len(files), "bytes": output.stat().st_size,
        "sha256": hashlib.sha256(output.read_bytes()).hexdigest(),
        "installed": False,
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", required=True)
    parser.add_argument("--target", choices=("chatgpt", "claude"), default="chatgpt")
    args = parser.parse_args()
    try:
        print(json.dumps(package(args.output, args.target), indent=2))
        return 0
    except (ValueError, OSError, AssertionError) as exc:
        print(json.dumps({"error": str(exc)}))
        return 1


if __name__ == "__main__":
    sys.exit(main())
