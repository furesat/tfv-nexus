#!/usr/bin/env python3
"""Local state/evidence operations. No deployment, model API or invented QA."""
import argparse,json,sys
from pathlib import Path
from studio_contract import template,source_state,artifact,assess
def main():
 p=argparse.ArgumentParser();sp=p.add_subparsers(dest='cmd',required=True)
 init=sp.add_parser('init');init.add_argument('--brief',required=True);init.add_argument('--kind',default='new-site',choices=['new-site','redesign','repair','audit','typography','color','interaction']);init.add_argument('--target',default='static',choices=['static','wordpress']);init.add_argument('--languages',default='de,tr');init.add_argument('--source',action='append',required=True);init.add_argument('--name',required=True);init.add_argument('--purpose',required=True);init.add_argument('--run-id',required=True);init.add_argument('--author',required=True);init.add_argument('--url',default='');init.add_argument('--route',action='append',default=[],help='Explicit locale URL, e.g. de=https://example.test/de/; repeat for every required page/locale')
 for name in ['seal-source','evidence','verify']:
  sub=sp.add_parser(name);sub.add_argument('--manifest',required=True);sub.add_argument('--workspace',required=True)
  if name=='evidence':
   sub.add_argument('--path',required=True);sub.add_argument('--kind',required=True);sub.add_argument('--id',required=True);sub.add_argument('--capture-id')
  if name=='seal-source':sub.add_argument('--source',action='append')
  if name=='verify':sub.add_argument('--require-ready',action='store_true')
 init.add_argument('--manifest',required=True);init.add_argument('--workspace',required=True);a=p.parse_args();dest=Path(a.manifest)
 try:
  if a.cmd=='init':
   if dest.exists():raise ValueError('refusing to overwrite an existing manifest')
   d=template(a.brief,a.kind,a.target,a.languages.split(','),a.source,a.workspace,a.url);d['project'].update(name=a.name,purpose=a.purpose);d['run']={'id':a.run_id,'author':a.author}
   if a.route:
    d['project']['routes']=[]
    for value in a.route:
     locale,sep,url=value.partition('=')
     if not sep or not locale or not url:raise ValueError('route must be locale=actual-url')
     d['project']['routes'].append({'lang':locale,'url':url})
  else:d=json.loads(dest.read_text())
  if a.cmd=='seal-source':
   d['project']['source']=source_state(a.workspace,a.source or [x['path'] for x in d['project']['source']['files']])
   for check in d['checks'].values():
    if check.get('status') in ['PASS','FAIL']:check['previous']=dict(check)
    check.update(status='NOT_RUN',evidence_ids=[],reason='Source resealed; rerun verification.')
   d['delivery']['requested_status']='REVIEW_ONLY'
  if a.cmd=='evidence':
   if any(x.get('id')==a.id for x in d['evidence']):raise ValueError('immutable evidence ID already exists')
   meta={'capture_id':a.capture_id} if a.capture_id else {};d['evidence'].append(artifact(a.workspace,a.path,a.kind,d,a.id,**meta))
  if a.cmd=='verify':
   r=assess(d,a.workspace);print(json.dumps(r,ensure_ascii=False,indent=2));return 0 if r['valid_manifest'] and (not a.require_ready or r['release_status']=='READY_FOR_OWNER_APPROVAL') else 1
  dest.parent.mkdir(parents=True,exist_ok=True);dest.write_text(json.dumps(d,ensure_ascii=False,indent=2)+'\n');print(json.dumps({'manifest':str(dest),'operation':a.cmd,'status':'RECORDED_NOT_VERIFIED'}));return 0
 except (OSError,ValueError,TypeError,KeyError) as ex:print(json.dumps({'error':str(ex)}));return 2
if __name__=='__main__':sys.exit(main())
