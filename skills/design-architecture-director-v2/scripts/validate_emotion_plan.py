#!/usr/bin/env python3
"""Validate structural emotional-design plans, not emotion/UX outcomes. Python stdlib."""
from __future__ import annotations
import argparse,json,sys
from pathlib import Path

ALLOWED={"OBSERVED","VERIFIED_EXTERNAL","DECLARED_BY_CLIENT","CONCEPT_ONLY","UNKNOWN"}
REQ={"visitor_question","scene_role","target_emotion","proof","evidence_status","dominant_medium","headline_mode","user_action"}

def validate(plan):
 errors=[]
 def err(s):errors.append(s)
 if not isinstance(plan,dict):return ["Plan must be JSON object"]
 v=plan.get('visitor');ep=plan.get('emotional_promise');dirs=plan.get('directions',[]);scenes=plan.get('scenes',[])
 if not isinstance(v,dict) or not all(isinstance(v.get(k),str) and v[k].strip() for k in ('audience','starting_state','job','concern','primary_action')):err('visitor must specify audience, starting_state, job, concern, primary_action')
 if not isinstance(ep,dict) or not all(isinstance(ep.get(k),str) and ep[k].strip() for k in ('core_feeling','secondary_feeling','transformation_before','transformation_after','promise','authentic_anchor')):err('emotional_promise requires two feelings, before/after, promise and authentic_anchor')
 if not isinstance(dirs,list) or len(dirs)<3:err('need 3 distinct emotional directions')
 else:
  motifs=set();mechs=set();ids=set()
  for d in dirs:
   if not isinstance(d,dict):err('direction is not an object');continue
   for f in ('id','concept','emotional_mechanism','architectural_route','distinct_motif','tradeoff'):
    if not isinstance(d.get(f),str) or not d[f].strip():err(f'direction missing {f}')
   if isinstance(d.get('id'),str):ids.add(d['id'])
   if isinstance(d.get('distinct_motif'),str):motifs.add(d['distinct_motif'].lower().strip())
   if isinstance(d.get('emotional_mechanism'),str):mechs.add(d['emotional_mechanism'].lower().strip())
  if len(motifs)<3 or len(mechs)<3:err('directions repeat emotional mechanisms or motifs')
  if len(ids)!=len(dirs):err('direction IDs not unique')
  if plan.get('selected_direction') not in ids:err('selected_direction must match direction id')
 if not isinstance(scenes,list) or len(scenes)<5:err('full site requires >=5 purposeful scenes')
 else:
  media=set();roles=set();ids=set();headlines=[]
  for i,s in enumerate(scenes):
   if not isinstance(s,dict):err(f'scene {i} is not an object');continue
   for k in REQ:
    if not isinstance(s.get(k),str) or not s[k].strip():err(f'scene {i} missing {k}')
   if s.get('evidence_status') not in ALLOWED:err(f'scene {i} evidence_status invalid')
   if not isinstance(s.get('id'),str) or not s.get('id'):err(f'scene {i} missing id')
   else:ids.add(s['id'])
   if isinstance(s.get('dominant_medium'),str):media.add(s['dominant_medium'])
   if isinstance(s.get('scene_role'),str):roles.add(s['scene_role'])
   headlines.append(s.get('headline_mode'))
  if len(ids)!=len(scenes):err('scene IDs not unique')
  if len(media)<3:err('scenes need >=3 dominant media; not a stack of uniform posters')
  if len(roles)<3:err('scenes need different visitor jobs')
  if len(set(headlines))<2:err('headline mode repeats in every scene')
  if not any(s.get('scene_role') in ('decide','convert','compare') for s in scenes if isinstance(s,dict)):err('no decision/comparison scene')
  if not any(s.get('scene_role') in ('reassure','recover') for s in scenes if isinstance(s,dict)):err('no reassurance/recovery scene')
 for name,keys in [('proof_to_action',('promise','evidence','objections','truthful_conversion')),('visual_translation',('photo','type','color','motion','scene_tempo')),('verification',('first_impression','audience_interviews','task_flow','browser_mobile','pricing_truth','claim_and_image_rights','conversion_experiment'))]:
  obj=plan.get(name)
  if not isinstance(obj,dict) or any(k not in obj for k in keys):err(f'{name} missing fields')
 if isinstance(plan.get('verification'),dict):
  for k in ('first_impression','audience_interviews','task_flow','browser_mobile','conversion_experiment'):
   if plan['verification'].get(k) not in ('PASS','FAIL','NOT_RUN','CONCEPT_ONLY'):
    err(f'verification.{k} must be PASS / FAIL / NOT_RUN / CONCEPT_ONLY')
 if not isinstance(plan.get('sources'),list) or not plan['sources']:err('source references needed')
 return errors

def main(argv=None):
 p=argparse.ArgumentParser();p.add_argument('--input',required=True);a=p.parse_args(argv)
 try:d=json.loads(Path(a.input).read_text(encoding='utf-8'));errors=validate(d)
 except Exception as e:print(f'ERROR: {e}');return 2
 for x in errors:print('FAIL:',x)
 print('PASS: structural emotion plan' if not errors else f'FAIL: {len(errors)} structural issues; no claim about sales or user emotion')
 return bool(errors)
if __name__=='__main__':sys.exit(main())
