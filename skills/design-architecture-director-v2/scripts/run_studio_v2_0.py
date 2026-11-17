#!/usr/bin/env python3
"""Deterministic specialist routing, NOT automatic independent agents or proof of reads."""
from pathlib import Path
import argparse,json,re
BASE=Path(__file__).resolve().parents[1]
CORE=['evidence-analyst','emotion-strategist','architecture-director','narrative-editor','image-art-director','typography-director','color-director','experience-conversion-designer','quality-challenger']
MODULES={
 'evidence-analyst':['references/design-radar/SOURCE_ROUTER.md','references/research-library.json'],
 'emotion-strategist':['references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md'],
 'architecture-director':['references/SCENE_ARCHITECTURE.md','references/VISUAL_DNA_PROTOCOL.md'],
 'narrative-editor':['references/SCENE_ARCHITECTURE.md'],
 'image-art-director':['references/studio/IMAGE_ART_DIRECTOR.md'],
 'typography-director':['references/TYPOGRAPHY_DIVERSITY_PROTOCOL.md','references/font-universe/seed-104.json'],
 'color-director':['scripts/palette_engine.py'],
 'experience-conversion-designer':['references/studio/TEAM_CHARTER.md'],
 'interaction-engineer':['references/studio/QA_EVIDENCE.md'],
 'quality-challenger':['references/VISUAL_QA_DIRECTOR.md','references/studio/QA_EVIDENCE.md']}
def route(task,photos=False,mode='standard',kind=None):
 s=task.casefold()
 audit=kind=='audit' or any(w in s for w in ['audit','incele','hata tespit','review','karşılaştır','critique'])
 typ=kind=='typography' or any(w in s for w in ['font','typograf','yazı tipi'])
 col=kind=='color' or any(w in s for w in ['renk palet','color palette','colour palette'])
 is_photo=photos or any(w in s for w in ['fotoğraf','fotoğraftan','görselden','photograph','photo-to-site','resimden'])
 hotel=any(w in s for w in ['otel','hotel','resort','chalet','berghaus','konaklama','villa','desert house'])
 interactive=any(w in s for w in ['rezervasyon','booking','form','checkout','seçici','slider','animation','animasyon'])
 roles=CORE.copy()
 if kind in ['typography','color'] or (typ or col) and not any(w in s for w in ['site','website','web sitesi','design a page','tasarla']):
  roles=['evidence-analyst','emotion-strategist', 'typography-director' if typ or kind=='typography' else 'color-director','quality-challenger']
 if audit:roles=['evidence-analyst','experience-conversion-designer','image-art-director','quality-challenger']
 if interactive and not audit and 'interaction-engineer' not in roles:roles.insert(-1,'interaction-engineer')
 docs=['references/studio/ROUTER.md','references/studio/TEAM_CHARTER.md']
 for role in roles:docs.extend(MODULES[role])
 if is_photo:docs += ['references/PHOTO_TO_SITE_ROUTE.md','references/studio/IMAGE_ART_DIRECTOR.md']
 if hotel:docs.append('references/HOSPITALITY_EXPERIENCE_EVIDENCE.md')
 if mode=='experimental':docs += ['references/cloud/FRONTEND_ART_DIRECTION.md','references/cloud/BOLD_SELECTION_GATE.md','references/cloud/VISUAL_PHILOSOPHY.md']
 docs=list(dict.fromkeys(docs))
 return {'skill':'design-architecture-director-v2','version':'2.0.0','mode':mode,'kind':kind or ('audit' if audit else 'new-site'),'flags':{'photos':is_photo,'hospitality':hotel,'interaction':interactive},'team':roles,'read_first':docs,'existing_paths':{p:(BASE/p).is_file() for p in docs},'note':'Routing output is a plan; it is NOT evidence that a resource was read or a role executed.'}
def inventory():
 groups=['references/sources','references/design-radar/sources','references/emotion-intelligence/sources','references/cloud','references/studio','scripts']
 return {'name':'design-architecture-director-v2','counts':{x:len(list((BASE/x).rglob('*'))) if (BASE/x).exists() else 0 for x in groups},'source27':(BASE/'references/source-catalog.json').is_file(),'research77':(BASE/'references/research-library.json').is_file(),'font_seed':(BASE/'references/font-universe/seed-104.json').is_file(),'palette_engine':(BASE/'scripts/palette_engine.py').is_file(),'image_director':(BASE/'references/studio/IMAGE_ART_DIRECTOR.md').is_file()}
def main():
 p=argparse.ArgumentParser();sp=p.add_subparsers(dest='command',required=True);r=sp.add_parser('route');r.add_argument('--task',required=True);r.add_argument('--photos',action='store_true');r.add_argument('--mode',choices=['standard','experimental'],default='standard');r.add_argument('--kind',choices=['site','audit','typography','color']);sp.add_parser('inventory')
 a=p.parse_args();print(json.dumps(inventory() if a.command=='inventory' else route(a.task,a.photos,a.mode,a.kind),ensure_ascii=False,indent=2))
if __name__=='__main__':main()
