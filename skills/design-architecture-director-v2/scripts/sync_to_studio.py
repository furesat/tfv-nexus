#!/usr/bin/env python3
"""Copy the canonical 2.2 design-intelligence knowledge into the TFV Dynamic Studio skill.

One source of truth: this portable Skill. The WordPress plugin skill
`packages/studio/skills/design-architecture-director/references/intelligence/`
receives byte-identical copies, which its PHP validator and get-skill parts read.

  python3 scripts/sync_to_studio.py          # copy
  python3 scripts/sync_to_studio.py --check  # CI: fail when the plugin copy drifted
"""
import argparse
import hashlib
import sys
from pathlib import Path

SKILL = Path(__file__).resolve().parents[1]
REPO = SKILL.parents[1]
TARGET = REPO / 'packages/studio/skills/design-architecture-director/references/intelligence'
FILES = {
    'SOURCE_REGISTER.json': 'references/evidence-library/SOURCE_REGISTER.json',
    'RULES.json': 'references/evidence-library/RULES.json',
    'EVIDENCE_INDEX.md': 'references/evidence-library/INDEX.md',
    'HOUSE_STYLE_BASELINE.json': 'references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json',
    'DESIGN_PIPELINE.md': 'references/intelligence/DESIGN_PIPELINE.md',
    'PURPOSE_BRIEF.md': 'references/intelligence/PURPOSE_BRIEF.md',
    'SPECIALIST_ORCHESTRATION.md': 'references/intelligence/SPECIALIST_ORCHESTRATION.md',
    'EVALUATION_RUBRIC.md': 'references/intelligence/EVALUATION_RUBRIC.md',
    'ANTI_GENERIC.md': 'references/intelligence/ANTI_GENERIC.md',
    'ETHICAL_PERSUASION.md': 'references/intelligence/ETHICAL_PERSUASION.md',
}
README = """# Design intelligence 2.2 (synced copy, do not edit here)

Canonical source: `skills/design-architecture-director-v2/` in furesat/tfv-nexus.
Update the canonical files there and run `python3 skills/design-architecture-director-v2/scripts/sync_to_studio.py`.
CI fails when this folder drifts (`--check`).

Original Skill content by the owner, CC-BY-4.0; summaries of third-party research are original wording with
citations. The WordPress plugin reads RULES.json and HOUSE_STYLE_BASELINE.json to validate the
design-architecture-director handoff on the server.
"""


def digest(p):
    return hashlib.sha256(p.read_bytes()).hexdigest()


def main(argv=None):
    a = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    a.add_argument('--check', action='store_true')
    args = a.parse_args(argv)
    drift = []
    for name, src in FILES.items():
        s, t = SKILL / src, TARGET / name
        if args.check:
            if not t.is_file() or digest(s) != digest(t):
                drift.append(name)
        else:
            TARGET.mkdir(parents=True, exist_ok=True)
            t.write_bytes(s.read_bytes())
    readme = TARGET / 'README.md'
    if args.check:
        if not readme.is_file() or readme.read_text(encoding='utf-8') != README:
            drift.append('README.md')
        if drift:
            print('DRIFT: plugin copy differs from canonical skill: ' + ', '.join(drift) + '. Run scripts/sync_to_studio.py.')
            return 1
        print(f'PASS: {len(FILES)} files in sync with {TARGET.relative_to(REPO)}')
        return 0
    readme.write_text(README, encoding='utf-8')
    print(f'synced {len(FILES)} files to {TARGET.relative_to(REPO)}')
    return 0


if __name__ == '__main__':
    sys.exit(main())
