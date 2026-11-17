#!/usr/bin/env python3
"""Design Radar offline packaging and provenance checks. No network calls."""
from pathlib import Path
import json
B=Path(__file__).resolve().parents[1]
a=json.loads((B/'references/research-library.json').read_text())
r=json.loads((B/'references/design-radar/catalog.json').read_text())
assert len(a['cards'])==77 and len(r['new_records'])==21
assert a['counts']=={'base':27,'typography':14,'narrative':15,'radar':21}
assert len({x['id'] for x in a['cards']})==77
ids={x['id'] for x in a['cards']}
assert {'NARR-08','AGDI-SRC-04','RD-02','RD-09','RD-18'} <=ids
assert all((B/'references'/x['path']).is_file() for x in a['cards'])
radar=r['new_records']
assert len({x['url'].rstrip('/') for x in radar})==21
assert all(x['status']=='REVIEWED' and x['checked_on']=='2026-11-17' and not x['licensed_content_included'] for x in radar)
for x in radar:
 t=(B/'references'/x['path']).read_text()
 assert all(z in t for z in ('Official link:', 'What TFV should try', 'Caveat and rights'))
assert (B/'references/design-radar/WEEKLY_MONITOR.md').is_file()
assert (B/'references/design-radar/SOURCE_ROUTER.md').is_file()
print('PASS: 77 total, 21 first wave, 56 preserved, 21 source notes, rights and weekly protocol')
