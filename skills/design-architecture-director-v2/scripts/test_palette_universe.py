#!/usr/bin/env python3
"""Actual offline 9,216-candidate and WCAG semantic pair test; no device QA claims."""
import sys,json,subprocess
from pathlib import Path
R=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(R/'scripts'))
from palette_engine import SEEDS,HARMONIES,TONES,ROTATIONS,catalog,contrast,audit,select
p=catalog()
assert len(p)==24*8*8*6==9216
assert len({x['id'] for x in p})==9216
assert len({tuple(x['colors'][k] for k in ('background','primary','accent')) for x in p})>=9000
assert len({x['anchor'] for x in p})==24
assert len({x['harmony'] for x in p})==8
assert len({x['tone'] for x in p})==8
for x in p:
  v=audit(x)
  assert v['passed'],(x['id'],v['failures'])
  assert all(k in x['colors'] for k in ['background','surface','surface_alt','text','muted_text','primary','on_primary','secondary','on_secondary','accent','focus','border','success','error','warning'])
from_disk=json.loads((R/'references/color-intelligence/catalog-9216.json').read_text())
assert from_disk['candidate_count']==9216 and from_disk['palettes'][0]['id']==p[0]['id']
for brief in ('Tarihi Zell am See otel','Fas çöl oteli','Modern teknoloji','family mountain lodge'):
  choices=select(brief,'warm, quiet',count=3)
  assert len(choices)==3 and len({x['anchor'] for x in choices})==3 and len({x['harmony'] for x in choices})==3
s=select('historic hotel','warm',brand_colors=['#E5B74D'])
assert all(x['colors']['brand_identity']=='#E5B74D' for x in s)
assert len(select('forest lodge','',photo_colors=['#25806E']))==3
assert all(x['id']!=s[0]['id'] for x in select('historic hotel','warm',brand_colors=['#E5B74D'],exclude=[s[0]['id']]))
md=(R/'SKILL.md').read_text()
assert 'PALETTE_INTELLIGENCE.md' in md and 'palette_engine.py' in md
assert (R/'references/color-intelligence/SOURCES_INDEX.md').exists()
assert len(list((R/'references/color-intelligence/sources').glob('PS-*.md')))==12
assert 'font universe' in md.lower() or 'FONT_LIBRARY_ARCHITECTURE.md' in md
assert 'PHOTO_TO_SITE_ROUTE.md' in md
print('PASS: 9,216 generated palettes, 9,000+ distinct triplets, 12 source notes, WCAG role pairs, bilingual/photo/brand selection, previous skills retained')
