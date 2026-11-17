#!/usr/bin/env python3
"""Structural proposal and anti-clone checks. NOT screenshot similarity or visual certification."""
import json,sys
from itertools import combinations
from pathlib import Path

ROOT=Path(__file__).resolve().parents[1]
AXES=('information_architecture','spatial_grammar','typography_voice','color_strategy','media_grammar','density_rhythm','interaction_model')
SIGNATURE=('hero_geometry','product_layout','section_flow','spatial_family','font_display','font_body','palette_logic')
STRUCTURAL=SIGNATURE[:3]
DNA=('type_structure','type_accent','label_system','surface_family','ink_family','accent_treatment','section_rhythm')

def norm(value):return str(value).casefold().strip()

def compare(sig, memory):
    scores=[]
    for row in memory['entries']:
        old=row['signature']
        points=sum(weight for key,weight in memory['weights'].items() if norm(sig.get(key))==norm(old.get(key)))
        clone_structure=all(norm(sig.get(x))==norm(old.get(x)) for x in STRUCTURAL)
        scores.append((points,row['id'],clone_structure))
    return sorted(scores,reverse=True)

def validate(data):
    failures=[]
    brief=data.get('creative_brief',{})
    if len(brief.get('questions_asked',[]))>3:failures.append('Ask no more than three creative-brief questions.')
    if brief.get('source') not in ('INFERRED','USER','MIXED'):failures.append('Brief provenance must be USER/MIXED/INFERRED.')
    routes=data.get('directions',[])
    if len(routes)!=3:failures.append('Exactly three routes required.')
    ids=[x.get('id') for x in routes]
    if len(set(ids))!=len(ids) or data.get('chosen_direction') not in ids:failures.append('IDs must be unique and chosen_direction must match.')
    for a,b in combinations(routes,2):
        va,vb=a.get('axes',{}),b.get('axes',{})
        delta=[k for k in AXES if norm(va.get(k))!=norm(vb.get(k))]
        if len(delta)<3 or not ({'spatial_grammar','typography_voice'} & set(delta)):
            failures.append(f'{a.get("id")}/{b.get("id")}: fewer than three meaningful axes.')
        sa,sb=a.get('structured_signature',{}),b.get('structured_signature',{})
        if any(not sa.get(k) or not sb.get(k) for k in SIGNATURE):
            failures.append('Missing typed structured_signature fields.');continue
        diffs=[k for k in SIGNATURE if norm(sa[k])!=norm(sb[k])]
        if len(diffs)<4 or len(set(diffs)&set(STRUCTURAL))<2:
            failures.append(f'{a.get("id")}/{b.get("id")}: cloned composition signature (structural changes <2 or total changes <4).')
    for a,b in combinations(routes,2):
        da,db=a.get('visual_dna',{}),b.get('visual_dna',{})
        if any(not da.get(k) or not db.get(k) for k in DNA):
            failures.append('Missing visual_dna fields.');continue
        count=sum(norm(da[k])!=norm(db[k]) for k in DNA)
        if count<3: failures.append(f'{a.get("id")}/{b.get("id")}: visual DNA too similar (<3 style differences).')
    for route in routes:
        wire=route.get('wireframe',{})
        if wire.get('grayscale_first') is not True or len(wire.get('zones',[]))<3 or len(wire.get('ascii_thumbnail',''))<60:
            failures.append(f'{route.get("id")}: missing 3-zone grayscale wireframe.')
    selected=next((x for x in routes if x.get('id')==data.get('chosen_direction')),None)
    if selected:
        mem=json.loads((ROOT/'references/PORTFOLIO_MEMORY.json').read_text())
        candidates=compare(selected.get('structured_signature',{}),mem)
        for score,name,structure in candidates:
            if score>=75 or structure:failures.append(f'Near-clone: {name} ({score}/100 declared signature similarity).')
        dna=selected.get('visual_dna',{})
        if any(not dna.get(k) for k in DNA): failures.append('Selected route lacks complete visual_dna.')
        else:
            matches=[]
            for row in mem['entries']:
                if not row.get('visual_dna'): continue
                score=sum(weight for key,weight in mem['visual_dna_weights'].items() if norm(dna.get(key))==norm(row['visual_dna'].get(key)))
                matches.append((score,row['id']))
                if score>=75: failures.append(f'Visual DNA repeats {row["id"]} ({score}/100 categorical match).')
            if matches:
                strongest=max(matches)
                if 55<=strongest[0]<75:print(f'WARN visual DNA similar to {strongest[1]}={strongest[0]}/100')
                else:print(f'Nearest visual DNA: {strongest[1]}={strongest[0]}/100')
        if candidates and candidates[0][0]>=60 and candidates[0][0]<75:
            print(f'WARN portfolio similarity {candidates[0][1]}={candidates[0][0]}/100')
        else:
            print('Nearest portfolio signature: '+str(candidates[0][0])+'/100' if candidates else 'No portfolio baseline.')
    return failures

def main(path):
    obj=json.loads(Path(path).read_text(encoding='utf-8'))
    problems=validate(obj)
    if problems:print('FAIL\n'+'\n'.join(problems));return 1
    print('PASS: 3 distinct declared wireframes, brief and portfolio signature check. Real visual review NOT_RUN.')
    return 0
if __name__=='__main__':sys.exit(main(sys.argv[1] if len(sys.argv)>1 else 'examples/bakery-directions.json'))
