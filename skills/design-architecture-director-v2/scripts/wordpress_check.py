#!/usr/bin/env python3
"""Read-only exported block audit. Never proves WordPress editor acceptance."""
import argparse,json,sys,re
def check(data,registered,site_id):
 errors=[]
 if type(site_id) is not int or site_id<1:return ['explicit positive site ID required']
 if not isinstance(data,dict) or data.get('site_id')!=site_id:return ['export site ID mismatch']
 if not isinstance(registered,list) or not registered or any(not isinstance(x,str) for x in registered):return ['actual registered block-name list required']
 if not isinstance(data.get('blocks'),list) or not data['blocks']:return ['nonempty exported block tree required']
 def visit(blocks):
  for b in blocks:
   if not isinstance(b,dict):errors.append('invalid block object');continue
   name=b.get('blockName');attrs=b.get('attrs',{})
   if name not in registered:errors.append('unregistered block '+str(name))
   if name in ['core/html','core/freeform']:errors.append('uneditable layout block '+name)
   if not isinstance(attrs,dict):errors.append('block attrs must be object');continue
   if name=='core/image' and (type(attrs.get('id')) is not int or attrs['id']<1 or not attrs.get('alt')):errors.append('image needs site media ID and locale ALT')
   raw=json.dumps(b.get('innerHTML',''))
   if re.search(r'<script\b|!important',raw,re.I):errors.append('inline script or CSS override in block')
   if re.search(r'#[0-9a-fA-F]{3,8}\b',json.dumps(attrs.get('style',{}))):errors.append('hard-coded block color; use tokens')
   children=b.get('innerBlocks',[])
   if not isinstance(children,list):errors.append('innerBlocks must be list')
   else:visit(children)
 visit(data['blocks']);return errors
def main():
 p=argparse.ArgumentParser();p.add_argument('--export',required=True);p.add_argument('--registered',required=True);p.add_argument('--site-id',type=int,required=True);a=p.parse_args()
 try:
  from pathlib import Path
  errors=check(json.loads(Path(a.export).read_text()),json.loads(Path(a.registered).read_text()),a.site_id)
 except (ValueError,OSError,TypeError) as ex:errors=[str(ex)]
 print(json.dumps({'method':'OFFLINE_EXPORT_ONLY','errors':errors,'native_editor_roundtrip':'NOT_RUN'},ensure_ascii=False,indent=2));return int(bool(errors))
if __name__=='__main__':sys.exit(main())
