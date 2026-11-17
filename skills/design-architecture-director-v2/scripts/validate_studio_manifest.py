#!/usr/bin/env python3
import argparse,json,sys
from pathlib import Path
from studio_contract import validate,assess
def main():
 p=argparse.ArgumentParser();p.add_argument('--input',required=True);p.add_argument('--workspace',required=True);p.add_argument('--require-ready',action='store_true');a=p.parse_args()
 try:r=assess(json.loads(Path(a.input).read_text()),a.workspace)
 except (OSError,ValueError,TypeError) as ex:r={'valid_manifest':False,'release_status':'BLOCKED','errors':[str(ex)]}
 print(json.dumps(r,ensure_ascii=False,indent=2));return 0 if r['valid_manifest'] and (not a.require_ready or r['release_status']=='READY_FOR_OWNER_APPROVAL') else 1
if __name__=='__main__':sys.exit(main())
