#!/usr/bin/env python3
"""V2 static evidence/completeness validator. No website/browser/emotion certification."""
import argparse,json,sys
from pathlib import Path
CHECKS=['source_truth','image_provenance','mobile_375','desktop_1024','responsive_overflow','keyboard_focus','contrast','type_locale','booking_or_conversion','originality_review']
ROLES=['evidence-analyst','emotion-strategist','architecture-director','image-art-director','typography-director','color-director','experience-conversion-designer','quality-challenger']

def validate(d):
 e=[]
 if d.get('schema_version')!='2.0':e.append('schema_version must equal 2.0')
 for k in ['project','mode','brief','research','evidence','emotional_promise','team','directions','selection','image_direction','experience','dissent','checks','delivery']:
  if k not in d:e.append('missing root '+k)
 if e:return e
 for k in ['name','purpose']:
  if not str(d['project'].get(k,'')).strip():e.append('project missing '+k)
 if d['mode'] not in ['standard','experimental','audit']:e.append('unknown mode')
 if d['delivery'].get('stage') not in ['IDEA','PROTOTYPE','RELEASE']:e.append('invalid stage')
 if d['delivery'].get('release_status') not in ['REVIEW_ONLY','BLOCKED','READY_FOR_OWNER_APPROVAL']:e.append('invalid release_status')
 for k in ['starting_state','desired_state','truth_anchor','action']:
  if not str(d['emotional_promise'].get(k,'')).strip():e.append('emotional_promise missing '+k)
 # only evidence actually opened should be claimed read
 if not isinstance(d['research'].get('read_ids'),list):e.append('research.read_ids must be list')
 sources=d['research'].get('considered_27',[])
 if d['delivery'].get('stage') in ['PROTOTYPE','RELEASE'] and len(sources)!=27:e.append('27-source applicability ledger required for website prototype/release')
 if sources:
  ids=[x.get('id') for x in sources if isinstance(x,dict)]
  if len(set(ids))!=len(ids):e.append('duplicate source IDs')
  if len(sources)==27 and set(ids)!={f'AGDI-SRC-{i:02d}' for i in range(1,28)}:e.append('27 IDs not canonical')
  for x in sources:
   if x.get('decision') not in ['APPLIED','CONSTRAINT','NOT_APPLICABLE','SOURCE_LIMITED'] or not str(x.get('reason','')).strip():e.append('invalid source applicability')
 if not isinstance(d['evidence'],list):e.append('evidence must be list')
 for ev in d['evidence']:
  if ev.get('status') not in ['OBSERVED','USER_GIVEN','VERIFIED_EXTERNAL','INFERRED','CONCEPT_ONLY','UNKNOWN']:e.append('invalid evidence status')
  if not ev.get('detail'):e.append('evidence missing detail')
 if not isinstance(d['team'],list):e.append('team must be list')
 team=d['team'] if isinstance(d['team'],list) else []
 active={x.get('role') for x in team if isinstance(x,dict)}
 for r in ROLES:
  if d['delivery'].get('stage') in ['PROTOTYPE','RELEASE'] and r not in active:e.append('missing specialist role '+r)
 for x in team:
  if x.get('status') not in ['DONE','BLOCKED','NOT_RUN']:e.append('invalid role status')
  if x.get('status')=='DONE':
   for k in ['recommendation','reason','tradeoff']:
    if not str(x.get(k,'')).strip():e.append('role lacks '+k+': '+str(x.get('role')))
   if not isinstance(x.get('evidence_ids'),list):e.append('role evidence_ids must be list')
 if d['delivery'].get('stage') in ['PROTOTYPE','RELEASE']:
  directions=d['directions']
  if len(directions)<3:e.append('full website requires at least three structural directions')
  else:
   for k in ['spatial_grammar','hero_medium','emotional_mechanism']:
    values=[str(x.get(k,'')).strip().casefold() for x in directions]
    if len(set(values))<2 or not all(values):e.append('routes too similar/missing in '+k)
  ids={x.get('id') for x in directions}
  if d['selection'].get('id') not in ids:e.append('selection missing/not among routes')
  if len(d['selection'].get('rejected',[]))<2:e.append('reject reasons for two alternates required')
 if not d['image_direction'].get('shots'):e.append('Image Art Director must provide shot or purposeful no-image visual plan')
 if not d['experience'].get('critical_action'):e.append('missing experience critical action')
 if not isinstance(d['dissent'],list) or not d['dissent']:e.append('Quality Challenger dissent or no-objection rationale required')
 for k in CHECKS:
  c=d['checks'].get(k)
  if not isinstance(c,dict) or c.get('status') not in ['PASS','FAIL','NOT_RUN']:e.append('check invalid/missing '+k)
  elif c['status'] in ['PASS','FAIL'] and not str(c.get('evidence','')).strip():e.append('check claims no evidence '+k)
 ready=d['delivery'].get('release_status')=='READY_FOR_OWNER_APPROVAL'
 if ready:
  if d['delivery'].get('stage')!='RELEASE':e.append('ready but not release stage')
  if any((d['checks'].get(k) or {}).get('status')!='PASS' for k in CHECKS):e.append('ready without every required check PASS')
  if any(x.get('severity') in ['P0','P1'] and x.get('status')!='RESOLVED' for x in d['dissent']):e.append('ready with unresolved blocker')
 if d['delivery'].get('owner_approval') is True and d['delivery'].get('stage')=='IDEA':e.append('owner approval cannot be implied by IDEA')
 return sorted(set(e))

def main():
 p=argparse.ArgumentParser();p.add_argument('--input',required=True);a=p.parse_args()
 try:d=json.loads(Path(a.input).read_text(encoding='utf-8'))
 except Exception as ex:print('INVALID: unreadable JSON:',ex);return 2
 issues=validate(d)
 if issues:
  for s in issues:print('FAIL:',s)
  return 1
 print('PASS: V2 manifest completeness, internal consistency and evidence status; no browser/visual performance certification')
 return 0
if __name__=='__main__':sys.exit(main())
