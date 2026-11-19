#!/usr/bin/env python3
"""Static sanity of the portable Agent Skill package (no network calls).

Checks Agent Skills frontmatter rules (name, description, allowed keys), version
consistency across files, links, retained 2.1 knowledge and the 2.2 intelligence layer.
"""
import json
import re
import sys
from pathlib import Path

R = Path(__file__).resolve().parents[1]
ALLOWED_KEYS = {'name', 'description', 'license', 'compatibility', 'metadata', 'allowed-tools'}
NAME_RE = re.compile(r'^[a-z0-9](?:[a-z0-9]|-(?!-))*[a-z0-9]$')


def frontmatter(text):
    """Minimal parser for the flat frontmatter this Skill uses (scalars plus one-level maps)."""
    if not text.startswith('---\n'):
        raise ValueError('Missing YAML frontmatter')
    end = text.find('\n---\n', 4)
    if end < 0:
        raise ValueError('Frontmatter must close')
    data, current = {}, None
    for line in text[4:end].splitlines():
        if not line.strip():
            continue
        if line.startswith('  ') and current:
            k, _, v = line.strip().partition(':')
            data[current][k.strip()] = v.strip().strip('"\'')
            continue
        k, _, v = line.partition(':')
        k, v = k.strip(), v.strip()
        if v == '':
            data[k] = {}
            current = k
        else:
            data[k] = v.strip('"\'') if not (v.startswith("'") and v.endswith("'")) else v[1:-1]
            current = None
    return data


def skill_version():
    return frontmatter((R / 'SKILL.md').read_text(encoding='utf-8'))['metadata']['version']


def main():
    text = (R / 'SKILL.md').read_text(encoding='utf-8')
    fm = frontmatter(text)
    unknown = set(fm) - ALLOWED_KEYS
    assert not unknown, f'Unknown frontmatter keys {unknown}'
    name = fm.get('name', '')
    assert name == R.name, 'Skill name must match folder'
    assert 1 <= len(name) <= 64 and NAME_RE.match(name), 'name must be 1-64 lowercase letters, digits and single hyphens'
    desc = fm.get('description', '')
    assert 1 <= len(desc) <= 1024, f'description must be 1-1024 characters (is {len(desc)})'
    assert '<' not in desc and '>' not in desc, 'description must not contain angle brackets'
    version = skill_version()
    assert re.match(r'^\d+\.\d+\.\d+$', version), 'metadata.version must be semver'
    body_lines = text[text.find('\n---\n', 4) + 5:].count('\n')
    assert body_lines < 500, 'SKILL.md body should stay under 500 lines'

    # Version consistency across canonical files.
    assert f'# Design Architecture Director Studio · {version}' in text
    assert (R / 'VERSION.md').read_text().splitlines()[0].strip() == version, 'VERSION.md mismatch'
    assert version in (R / 'README.md').read_text().splitlines()[0], 'README title must carry the version'
    assert f'## {version}' in (R / 'CHANGELOG.md').read_text(), 'CHANGELOG needs an entry for this version'
    assert f"VERSION='{version}'" in (R / 'scripts/run_studio.py').read_text(), 'run_studio VERSION mismatch'
    assert f"'skill_version':'{version}'" in (R / 'scripts/studio_contract.py').read_text(), 'studio_contract skill_version mismatch'
    assert '.'.join(version.split('.')[:2]) in (R / 'agents/openai.yaml').read_text(), 'openai.yaml display name should carry the major.minor version'
    assert (R / 'chatgpt-project/INSTRUCTIONS.md').read_text().startswith(f'VERSION: {version}'), 'ChatGPT project instructions version'
    tmpl = json.loads((R / 'assets/design-manifest-template.json').read_text())
    assert tmpl['schema_version'] == '2.1' and tmpl['skill_version'] == version

    # Retained 2.0/2.1 knowledge.
    catalog = json.loads((R / 'references/source-catalog.json').read_text(encoding='utf-8'))
    assert catalog['research_records'] == 27
    sources = catalog['sources']
    assert len(sources) == 27 and len({x['id'] for x in sources}) == 27
    assert len({x['url'] for x in sources}) == 25
    for s in sources:
        assert (R / 'references' / s['file']).is_file(), f'Missing {s["file"]}'
        assert s['url'].startswith('https://') and not s['copied_external_content']
    mem = json.loads((R / 'references/PORTFOLIO_MEMORY.json').read_text())
    assert sum(mem['weights'].values()) == 100 and sum(mem['visual_dna_weights'].values()) == 100
    for path in ['scripts/studio.py', 'scripts/studio_contract.py', 'scripts/site_qa.py', 'scripts/design_memory.py', 'scripts/wordpress_check.py',
                 'scripts/browser_probe.js', 'scripts/validate_ui_icons.py', 'references/ORIGINAL_MICRO_ICONS.md', 'references/VISUAL_DNA_PROTOCOL.md',
                 'references/BRIEF_WIREFRAME_PROTOCOL.md', 'references/studio/EXECUTION_CONTRACT.md', 'references/studio/EVIDENCE_PROTOCOL.md',
                 'references/studio/QUALITY_REPAIR_LOOP.md', 'references/studio/BROWSER_PROTOCOL.md', 'references/studio/WORDPRESS_ADAPTER.md',
                 'references/studio/DESIGN_MEMORY.md', 'agents/openai.yaml']:
        assert (R / path).is_file(), f'Missing retained resource {path}'
    assert 'ORIGINAL_MICRO_ICONS.md' in text, 'Main Skill must reference icon policy'

    # 2.2 intelligence layer.
    for path in ['references/intelligence/DESIGN_PIPELINE.md', 'references/intelligence/PURPOSE_BRIEF.md', 'references/intelligence/SPECIALIST_ORCHESTRATION.md',
                 'references/intelligence/EVALUATION_RUBRIC.md', 'references/intelligence/ANTI_GENERIC.md', 'references/intelligence/ETHICAL_PERSUASION.md',
                 'references/evidence-library/SOURCE_REGISTER.json', 'references/evidence-library/RULES.json', 'references/evidence-library/INDEX.md',
                 'scripts/design_plan.py', 'scripts/house_style.py', 'scripts/contrast.py', 'references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json', 'scripts/evidence.py', 'scripts/specialists.py', 'scripts/anti_generic.py', 'scripts/ethics_scan.py',
                 'evals/grade.py', 'evals/README.md', 'CHANGELOG.md']:
        assert (R / path).is_file(), f'Missing 2.2 resource {path}'
    sys.path.insert(0, str(R / 'scripts'))
    from evidence import validate_library, render_index
    errors, summary = validate_library()
    assert not errors, 'Evidence library invalid: ' + '; '.join(errors[:5])
    assert (R / 'references/evidence-library/INDEX.md').read_text(encoding='utf-8') == render_index(), 'INDEX.md is stale; run scripts/evidence.py index'
    scenarios = sorted((R / 'evals/scenarios').glob('*.json'))
    assert len(scenarios) >= 6, 'At least six evaluation scenarios required'

    for link in re.findall(r'\]\(([^)]+)\)', text):
        if not re.match(r'https?://', link):
            assert (R / link).is_file(), f'Broken root reference {link}'
    print(f'PASS: {R.name} {version}; frontmatter valid ({len(desc)}-char description); 27 legacy sources; '
          f'{summary["records"]} evidence records; {summary["rules"]} rules; {len(scenarios)} eval scenarios; links resolve')
    return 0


if __name__ == '__main__':
    try:
        sys.exit(main())
    except (AssertionError, ValueError) as ex:
        print('FAIL:', ex)
        sys.exit(1)
