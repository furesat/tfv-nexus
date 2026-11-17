#!/usr/bin/env python3
"""Validate all 27 independent source decisions. Not a factual/visual quality check."""
import json, sys
from pathlib import Path

def main(path):
    root=Path(__file__).resolve().parents[1]
    catalog=json.loads((root/'references/source-catalog.json').read_text(encoding='utf-8'))
    obj=json.loads(Path(path).read_text(encoding='utf-8'))
    rows=obj.get('source_coverage',[])
    expected={s['id']:s for s in catalog['sources']}
    found=[r.get('id') for r in rows]
    failures=[]
    if len(rows)!=27 or set(found)!=set(expected) or len(found)!=len(set(found)):
        failures.append('Source IDs must cover each of the 27 records exactly once.')
    choices={'APPLIED','CONSTRAINT','NOT_APPLICABLE','SOURCE_LIMITED'}
    for idx,row in enumerate(rows):
        sid=row.get('id'); d=row.get('decision');why=row.get('reason')
        if sid not in expected: failures.append(f'[{idx}] Unknown source: {sid}');continue
        if d not in choices:failures.append(f'[{idx}] Missing/invalid status for {sid}')
        if not isinstance(why,str) or len(why.strip())<20: failures.append(f'[{idx}] Weak rationale for {sid}')
        if expected[sid]['verification']=='SEARCH_VERIFIED_ACCESS_RESTRICTED' and d!='SOURCE_LIMITED':
            failures.append(f'[{idx}] Restricted source {sid} must be SOURCE_LIMITED without independent verification')
    if failures:
        print('FAIL\n'+'\n'.join(failures));return 1
    print('PASS: all 27 source IDs, statuses, restricted source handling and rationales structurally valid.')
    return 0
if __name__=='__main__':sys.exit(main(sys.argv[1] if len(sys.argv)>1 else 'examples/bakery-research-ledger.json'))
