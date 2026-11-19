#!/usr/bin/env python3
"""Deterministic Skill ZIPs from ONE canonical source. No install, network access or publication.

  python3 scripts/package_studio.py --target chatgpt --output ../../dist/...-chatgpt.zip
  python3 scripts/package_studio.py --target claude  --output ../../dist/...-claude.zip

Both archives contain a single top-level folder named after the Skill with SKILL.md at its
root (Agent Skills layout). The ChatGPT build adds agents/openai.yaml and the ChatGPT
project fallback; the Claude build omits those OpenAI-only files. Content is otherwise identical.
"""
import argparse
import hashlib
import json
import sys
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / 'scripts'))
from check_package import frontmatter, skill_version  # noqa: E402

COMMON = {'SKILL.md', 'VERSION.md', 'README.md', 'CHANGELOG.md', 'LICENSE', 'assets', 'examples', 'references', 'scripts', 'tools', 'evals'}
TARGET_EXTRA = {'chatgpt': {'agents', 'chatgpt-project'}, 'claude': set()}
MAX_BYTES = 30 * 1024 * 1024  # conservative self-imposed ceiling; host upload limits are not verified here


def collect(target):
    allowed = COMMON | TARGET_EXTRA[target]
    files = []
    for p in sorted(ROOT.rglob('*')):
        rel = p.relative_to(ROOT)
        if p.is_symlink():
            raise ValueError('symlinks are not portable skill assets: ' + str(rel))
        if not p.is_file() or rel.parts[0] not in allowed:
            continue
        if any(part.startswith('.') or part == '__pycache__' for part in rel.parts) or p.suffix in ('.pyc', '.zip'):
            continue
        if rel.parts[0] == 'evals' and len(rel.parts) > 1 and rel.parts[1] == 'results' and rel.suffix == '.log':
            continue
        files.append((p, ROOT.name + '/' + rel.as_posix()))
    return files


def package(output, target='chatgpt'):
    if target not in TARGET_EXTRA:
        raise ValueError('target must be chatgpt or claude')
    output = Path(output).resolve()
    if ROOT == output or ROOT in output.parents:
        raise ValueError('output must be outside the Skill folder')
    fm = frontmatter((ROOT / 'SKILL.md').read_text(encoding='utf-8'))
    if fm.get('name') != ROOT.name:
        raise ValueError('frontmatter name must equal the folder name')
    files = collect(target)
    if sum(name == ROOT.name + '/SKILL.md' for _, name in files) != 1:
        raise ValueError('exactly one top-level SKILL.md required')
    if target == 'claude' and any('/agents/' in n or '/chatgpt-project/' in n for _, n in files):
        raise ValueError('OpenAI-only files leaked into Claude package')
    output.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(output, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        for p, name in files:
            info = zipfile.ZipInfo(name, date_time=(2026, 1, 1, 0, 0, 0))
            info.compress_type = zipfile.ZIP_DEFLATED
            info.external_attr = 0o100644 << 16
            z.writestr(info, p.read_bytes())
    with zipfile.ZipFile(output) as z:
        if z.testzip() is not None:
            raise ValueError('archive CRC failed')
        tops = {n.split('/')[0] for n in z.namelist()}
        if tops != {ROOT.name}:
            raise ValueError('archive must have exactly one top-level folder')
    size = output.stat().st_size
    if size > MAX_BYTES:
        raise ValueError(f'archive {size} bytes exceeds the {MAX_BYTES} byte ceiling')
    return {'target': target, 'version': skill_version(), 'file': str(output), 'files': len(files), 'bytes': size,
            'sha256': hashlib.sha256(output.read_bytes()).hexdigest(), 'installed': False,
            'note': 'Built and integrity-checked locally; upload/installation into ChatGPT or Claude is NOT_RUN by this script.'}


def main():
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--output', required=True)
    p.add_argument('--target', choices=sorted(TARGET_EXTRA), default='chatgpt')
    a = p.parse_args()
    try:
        print(json.dumps(package(a.output, a.target), indent=2))
        return 0
    except (ValueError, OSError) as ex:
        print(json.dumps({'error': str(ex)}))
        return 1


if __name__ == '__main__':
    sys.exit(main())
