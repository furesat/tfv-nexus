#!/usr/bin/env python3
"""Offline Font Universe contract tests. No network or browser claims."""
import json,sys,subprocess
from pathlib import Path
R=Path(__file__).resolve().parents[1]
base=R/'references'/'font-universe';seed=json.loads((base/'seed-104.json').read_text(encoding='utf-8'));manifest=json.loads((base/'MANIFEST.json').read_text())
assert len(seed)==104 and len({x['family'].casefold() for x in seed})==104
assert len(set(x['curated_group'] for x in seed))==9
assert len(manifest['construction_tags'])==16
assert all(x['license_status']=='NOT_TESTED' and x['language_status']=='NOT_TESTED' for x in seed)
assert all(x['construction']!='review-needed' for x in seed)
assert len(manifest['groups'])==9 and sum(manifest['groups'].values())==104
skill=(R/'SKILL.md').read_text()
assert 'TYPOGRAPHY_DIVERSITY_PROTOCOL.md' in skill and 'FONT_LIBRARY_ARCHITECTURE.md' in skill
assert 'PHOTO_TO_SITE_ROUTE.md' in skill and 'ORIGINAL_MICRO_ICONS.md' in skill
html=(R/'tools'/'font-universe.html').read_text()
assert 'https://api.fontsource.org/v1/fonts' in html and 'İyi günler' in html and 'latinExt' in html
cli=(R/'scripts'/'font_catalog.py')
for args in [['stats'],['search','--construction','blackletter'],['specimen','--family','Grenze']]:
 p=subprocess.run([sys.executable,str(cli),*args],capture_output=True,text=True)
 assert p.returncode==0,(args,p.stderr)
assert 'NOT_TESTED' in subprocess.run([sys.executable,str(cli),'specimen','--family','Grenze'],capture_output=True,text=True).stdout
assert 'fonts.json' in cli.read_text() and 'fontsource.org/v1/fonts' in cli.read_text()
print('PASS: 104 offline seed, 9 editorial classes, 16 construction lenses, remote sync/HTML specs, original routes maintained')
