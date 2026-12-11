#!/usr/bin/env python3
"""Build a deterministic, explicitly allowlisted Free alpha ZIP.

No Internal or Pro files are read or copied. This is not a release approval.
"""
import argparse
import hashlib
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

ROOT = Path(__file__).resolve().parents[1]
SOURCE = ROOT / "packages" / "nexus-free"
FILES = ("LICENSE", "mcp.php", "readme.txt", "tfv-nexus-free.php")


def build(output):
    output = Path(output)
    payload = {}
    for name in FILES:
        path = SOURCE / name
        if path.is_symlink() or not path.is_file():
            raise ValueError(f"Missing or unsafe source: {name}")
        payload[name] = path.read_bytes()
    output.parent.mkdir(parents=True, exist_ok=True)
    with ZipFile(output, "w", compression=ZIP_DEFLATED, compresslevel=9) as archive:
        for name, data in payload.items():
            entry = ZipInfo(f"tfv-nexus-free/{name}", (1980, 1, 1, 0, 0, 0))
            entry.create_system = 3
            entry.external_attr = 0o100644 << 16
            archive.writestr(entry, data, compress_type=ZIP_DEFLATED, compresslevel=9)
    with ZipFile(output) as archive:
        expected = [f"tfv-nexus-free/{name}" for name in FILES]
        if archive.namelist() != expected or archive.testzip() is not None:
            raise RuntimeError("Archive verification failed")
    return hashlib.sha256(output.read_bytes()).hexdigest()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, default=ROOT / "dist" / "tfv-nexus-free-alpha.zip")
    args = parser.parse_args()
    print(f"{build(args.output)}  {args.output}")
