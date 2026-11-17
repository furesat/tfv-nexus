#!/usr/bin/env python3
"""Deterministic package checks; no browser or real visual evaluation."""
from pathlib import Path
import json,sys,copy
R=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(R/'scripts'))
from validate_photo_evidence import verify
example=json.loads((R/'examples/lebzelter-photo-evidence.json').read_text(encoding='utf-8'))
e,w=verify(example);assert not e,e
assert len(example['photos'])==8 and len(example['scene_evidence'])>=5
assert len(set(p['file'] for p in example['photos']))==8
assert example['booking_mode']=='DEMO_ONLY'
s=(R/'SKILL.md').read_text(encoding='utf-8')
assert 'PHOTO_TO_SITE_ROUTE.md' in s
assert (R/'references/PHOTO_TO_SITE_ROUTE.md').is_file()
assert (R/'assets/visual-to-site-prompt-tr.md').is_file()
assert json.loads((R/'references/research-library.json').read_text(encoding='utf-8'))['total_records']==77
negative=copy.deepcopy(example);negative['claims'][0]['evidence_ids']=['P99'];assert verify(negative)[0]
negative=copy.deepcopy(example);negative['claims'][3]['publish_as_operational_fact']=True;assert verify(negative)[0]
negative=copy.deepcopy(example);negative['booking_mode']='LIVE';assert verify(negative)[0]
negative=copy.deepcopy(example);negative['claims'][0]['status']='VERIFIED_EXTERNAL';assert verify(negative)[0]
negative=copy.deepcopy(example);negative['scene_evidence'][0]['photo_ids']=['P99'];assert verify(negative)[0]
negative=copy.deepcopy(example);negative['photos'][0]['id']=negative['photos'][1]['id'];assert verify(negative)[0]
print('PASS: image-to-site route + 8-image sample + 6 expected failure cases; existing 77-card library intact')
