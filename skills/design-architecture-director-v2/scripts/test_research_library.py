#!/usr/bin/env python3
"""Test local research cards, paths and route retrieval without network."""
from pathlib import Path
import sys,json
ROOT=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(ROOT/'scripts'))
import find_research
A=json.loads((ROOT/'references'/'research-library.json').read_text())
assert len(A['cards'])==77, len(A['cards'])
assert len(set(x['id'] for x in A['cards']))==77
assert all((ROOT/'references'/x['path']).is_file() for x in A['cards'])
assert all(x['url'].startswith('https://') for x in A['cards'])
assert {x['group'] for x in A['cards']}=={'base','typography','narrative','radar'}
for stage in find_research.STAGES:
 out=find_research.select(A,'Alp otel butik oda rezervasyon fotoğraf güven satış UX',stage,8)
 assert len(out)==8
 assert all(x['score']>=0 for x in out)
for id in ['NARR-08','NARR-09','NARR-10']:
 assert id in {x['id'] for x in find_research.select(A,'boutique hotel booking stay room', 'booking',30)}
assert {'NARR-08','NARR-09','NARR-10'} <= {x['id'] for x in find_research.select(A,'8 odalı Alp oteli rezervasyon','booking',7)}
print('PASS: 77 embedded original notes, topic and stage routing, verified on-disk paths')
