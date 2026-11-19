#!/usr/bin/env python3
"""Task routing. Plans never certify execution. No network or paid APIs."""
import argparse,json,unicodedata
from pathlib import Path
BASE=Path(__file__).resolve().parents[1]
VERSION='2.3.2'
import sys
sys.path.insert(0,str(BASE/'scripts'))
from specialists import infer_tags,select_specialists,lead_specialists,SPECIALISTS
from evidence import applicable_rules
ALL_ROLES=['master-director','evidence-analyst','emotion-strategist','architecture-director','narrative-editor','image-art-director','typography-director','color-director','experience-conversion-designer','interaction-engineer','quality-challenger']
MODULES={
 'master-director':['references/studio/EXECUTION_CONTRACT.md'],
 'evidence-analyst':['references/studio/EVIDENCE_PROTOCOL.md'],
 'emotion-strategist':['references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md'],
 'architecture-director':['references/SCENE_ARCHITECTURE.md','references/VISUAL_DNA_PROTOCOL.md'],
 'narrative-editor':['references/SCENE_ARCHITECTURE.md'],
 'image-art-director':['references/studio/IMAGE_ART_DIRECTOR.md'],
 'typography-director':['references/TYPOGRAPHY_DIVERSITY_PROTOCOL.md','references/TYPOGRAPHY_IS_COMPOSITION.md'],
 'color-director':['references/color-intelligence/PALETTE_INTELLIGENCE.md'],
 'experience-conversion-designer':['references/studio/EXECUTION_CONTRACT.md'],
 'interaction-engineer':['references/studio/BROWSER_PROTOCOL.md'],
 'quality-challenger':['references/studio/QUALITY_REPAIR_LOOP.md']}
def norm(value):
 s=unicodedata.normalize('NFKD',value.casefold()).replace('ı','i')
 return ''.join(c for c in s if not unicodedata.combining(c))
def route(task,photos=False,mode='standard',kind=None,required_roles=None,target='static',tags=None,required_specialists=None):
 s=norm(task)
 hospitality=any(w in s for w in ['otel','hotel','gasthaus','gastehaus','gaestehaus','weinstube','weingut','vineyard','winery','pension','zimmer','konukevi','konaklama','restaurant','restoran','chalet','villa','desert house'])
 photo=photos or any(w in s for w in ['fotograf','gorselden','photo','image','gorsel','resimden'])
 interactive=any(w in s for w in ['rezerv','booking','form','checkout','sepet','filter','filtre','menu','interaction','etkilesim','animasyon','animation'])
 typ=any(w in s for w in ['font','typograph','tipograf','yazi tipi'])
 col=any(w in s for w in ['renk','color','colour','palet'])
 if kind=='site':kind='new-site'
 if kind is None:kind='audit' if any(w in s for w in ['audit','denet','incele','review','critique','karsilastir']) else 'new-site'
 if kind not in ['new-site','redesign','repair','audit','typography','color','interaction']:raise ValueError('unknown task kind')
 if target not in ['static','wordpress']:raise ValueError('unknown target')
 roles=ALL_ROLES.copy() if kind in ['new-site','redesign','audit'] else ['master-director','evidence-analyst','experience-conversion-designer','quality-challenger']
 if kind not in ['new-site','redesign','audit']:
  for role,active in [('typography-director',typ or kind=='typography'),('color-director',col or kind=='color'),('image-art-director',photo),('interaction-engineer',interactive or kind in ['repair','interaction'])]:
   if active:roles.insert(-1,role)
 for role in required_roles or []:
  if role not in ALL_ROLES:raise ValueError('unknown explicit role '+role)
  if role not in roles:roles.insert(-1,role)
 first=['references/intelligence/DESIGN_PIPELINE.md','references/studio/EXECUTION_CONTRACT.md','references/studio/EVIDENCE_PROTOCOL.md']
 optional={role:MODULES[role] for role in roles}
 if hospitality:optional['hospitality']=['references/HOSPITALITY_EXPERIENCE_EVIDENCE.md']
 if photo:optional['photo']=['references/PHOTO_TO_SITE_ROUTE.md','references/studio/IMAGE_ART_DIRECTOR.md']
 if target=='wordpress':optional['wordpress']=['references/studio/WORDPRESS_ADAPTER.md']
 if mode=='experimental':optional['experimental']=['references/cloud/FRONTEND_ART_DIRECTION.md','references/cloud/BOLD_SELECTION_GATE.md','references/cloud/VISUAL_PHILOSOPHY.md']
 ctx=sorted(set(tags if tags is not None else infer_tags(task)))
 specialists=select_specialists(kind,ctx,{'photos':photo},mode,required_specialists or [])
 optional['intelligence']=['references/intelligence/PURPOSE_BRIEF.md','references/intelligence/DESIGN_PLAN_SCHEMA.md','references/intelligence/SPECIALIST_ORCHESTRATION.md','references/studio/QUALITY_REPAIR_LOOP.md']
 optional['specialist_references']=sorted({r for sid in specialists for r in SPECIALISTS[sid]['references']})
 paths=list(dict.fromkeys(first+[p for group in optional.values() for p in group]))
 rules=applicable_rules(ctx)
 return {'context_tags':ctx,'context_tags_status':'KEYWORD_HINTS_CONFIRM_AGAINST_BRIEF','specialists':specialists,'lead_specialists':lead_specialists(ctx,mode),'rules':[{'id':r['id'],'hard':r['hard'],'contraindicated_here':r['contraindicated_here']} for r in rules],'skill':'design-architecture-director-v2','version':VERSION,'mode':mode,'kind':kind,'target':target,'flags':{'photos':photo,'hospitality':hospitality,'interaction':interactive},'team':roles,'explicit_required_roles':required_roles or [],'read_first':first,'on_demand':optional,'existing_paths':{p:(BASE/p).is_file() for p in paths},'limits':{'initial_files':3,'research_notes_per_question':6},'note':'PLAN_ONLY. Roles are additive. Catalogs are queried, not dumped into context. Read/execution evidence must be separately recorded.'}
def inventory():
 return {'name':'design-architecture-director-v2','version':VERSION,'source27':(BASE/'references/source-catalog.json').is_file(),'research77':(BASE/'references/research-library.json').is_file(),'font_seed':(BASE/'references/font-universe/seed-104.json').is_file(),'palette_engine':(BASE/'scripts/palette_engine.py').is_file(),'image_director':(BASE/'references/studio/IMAGE_ART_DIRECTOR.md').is_file(),'evidence_register':(BASE/'references/evidence-library/SOURCE_REGISTER.json').is_file(),'rules':(BASE/'references/evidence-library/RULES.json').is_file(),'specialists':len(SPECIALISTS)}
def main():
 p=argparse.ArgumentParser();sp=p.add_subparsers(dest='command',required=True);r=sp.add_parser('route');r.add_argument('--task',required=True);r.add_argument('--photos',action='store_true');r.add_argument('--mode',choices=['standard','experimental'],default='standard');r.add_argument('--kind',choices=['site','new-site','redesign','repair','audit','typography','color','interaction']);r.add_argument('--target',choices=['static','wordpress'],default='static');r.add_argument('--require-role',action='append',default=[]);r.add_argument('--tags',default=None,help='comma-separated context tags overriding keyword inference');r.add_argument('--require-specialist',action='append',default=[]);sp.add_parser('inventory');a=p.parse_args()
 print(json.dumps(inventory() if a.command=='inventory' else route(a.task,a.photos,a.mode,a.kind,a.require_role,a.target,[t for t in a.tags.split(',') if t] if a.tags else None,a.require_specialist),ensure_ascii=False,indent=2))
if __name__=='__main__':main()
