#!/usr/bin/env python3
"""Static sanity of a portable Agent Skill package (no network calls)."""
import json,re,sys
from pathlib import Path
R=Path(__file__).resolve().parents[1]
def main():
    text=(R/'SKILL.md').read_text(encoding='utf-8')
    assert text.startswith('---\n'), 'Missing YAML frontmatter'
    md=re.search(r'^name:\s*([a-z0-9-]+)$',text,re.M)
    assert md and md.group(1)==R.name, 'Skill name must match folder'
    assert text.count('\n---\n')>=1, 'Frontmatter must close'
    catalog=json.loads((R/'references/source-catalog.json').read_text(encoding='utf-8'))
    assert catalog['research_records']==27
    sources=catalog['sources']
    assert len(sources)==27 and len(set(x['id'] for x in sources))==27
    assert len(set(x['url'] for x in sources))==25
    for s in sources:
        p=R/'references'/s['file']
        assert p.is_file(),f'Missing {p}'
        assert s['url'].startswith('https://')
        assert not s['copied_external_content']
    assert (R/'references/ORIGINAL_MICRO_ICONS.md').is_file(), 'Missing mandatory icon policy'
    assert (R/'scripts/validate_ui_icons.py').is_file(), 'Missing icon scanner'
    assert 'ORIGINAL_MICRO_ICONS.md' in text, 'Main Skill must reference icon policy'
    assert (R/'references/VISUAL_DNA_PROTOCOL.md').is_file()
    assert (R/'references/BRIEF_WIREFRAME_PROTOCOL.md').is_file()
    assert (R/'references/PORTFOLIO_MEMORY.json').is_file()
    assert sum(json.loads((R/'references/PORTFOLIO_MEMORY.json').read_text())['weights'].values())==100
    assert sum(json.loads((R/'references/PORTFOLIO_MEMORY.json').read_text())['visual_dna_weights'].values())==100
    assert 'VERSION: 2.1.0' in text
    for path in ['scripts/studio.py','scripts/studio_contract.py','scripts/site_qa.py','scripts/design_memory.py','scripts/wordpress_check.py','scripts/browser_probe.js','references/studio/EXECUTION_CONTRACT.md','references/studio/EVIDENCE_PROTOCOL.md','references/studio/QUALITY_REPAIR_LOOP.md','references/studio/BROWSER_PROTOCOL.md','references/studio/WORDPRESS_ADAPTER.md','references/studio/DESIGN_MEMORY.md','agents/openai.yaml']:
        assert (R/path).is_file(),f'Missing V2.1 resource {path}'
    assert json.loads((R/'assets/design-manifest-template.json').read_text())['schema_version']=='2.1'
    for link in re.findall(r'\]\(([^)]+)\)',text):
        if not re.match(r'https?://',link):assert (R/link).is_file(),f'Broken root reference {link}'
    print(f'PASS: {R.name}, one SKILL.md, 27 source files, 25 upstream URLs, SVG icon gate present')
    return 0
if __name__=='__main__':sys.exit(main())
