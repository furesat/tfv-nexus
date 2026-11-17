#!/usr/bin/env python3
"""Tests for portable scene arc checker (no external packages)."""
import json,sys,copy
from pathlib import Path
root=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(root/'scripts'))
from validate_scene_arc import check_plan,check_html
p=json.loads((root/'examples/hotel-scene-arc.json').read_text('utf-8'))
assert not check_plan(p)[0],check_plan(p)
q=copy.deepcopy(p)
for x in q['scenes']:
    x['headline_mode']='poster-display'
    x['dominant_medium']='typography'
assert any('poster headline' in x for x in check_plan(q)[0])
assert any('at least 3 meaningful' in x for x in check_plan(q)[0])
q=copy.deepcopy(p)
q['scenes'][-1]['scene_role']='orient'
assert any('conversion scene' in x for x in check_plan(q)[0])
q=copy.deepcopy(p)
for x in q['scenes']:x['evidence_status']='UNKNOWN'
assert len(check_plan(q)[1])==len(q['scenes'])
q=copy.deepcopy(p)
q['scenes'][2]['id']=q['scenes'][1]['id']
assert any('unique' in x for x in check_plan(q)[0])
html='<h1>HIER OBEN BLEIBT DIE WELT</h1><h2>NUR ACHT GÄSTE</h2><h2>DRAUSSEN IST DAS LEBEN</h2><h2>WILD WÄRMEND EHRLICH</h2><h2>DEINE GESCHICHTE</h2>'
assert any('uppercase' in x for x in check_html(html)[1]);assert not check_html(html)[0]
assert check_html('<h1>Unsere Zimmer</h1><h2>Ein Abend am Feuer</h2>')[0]==[]
assert (root/'references/SCENE_ARCHITECTURE.md').exists()
notes=list((root/'references/narrative-research').glob('NARR-*.md'))
assert len(notes)==15,(len(notes),notes)
print('PASS scene architecture regression: 7 cases; 15 additional source cards')
