#!/usr/bin/env python3
"""Deterministic single-Skill ZIP. No install, network access or publication."""
import argparse,hashlib,json,sys,zipfile
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
ALLOWED={'SKILL.md','VERSION.md','README.md','LICENSE','agents','assets','chatgpt-project','examples','references','scripts','tools'}
def package(output):
 output=Path(output).resolve()
 if ROOT==output or ROOT in output.parents:raise ValueError('output must be outside the Skill folder')
 output.parent.mkdir(parents=True,exist_ok=True);files=[]
 for p in sorted(ROOT.rglob('*')):
  rel=p.relative_to(ROOT)
  if p.is_symlink():raise ValueError('symlinks are not portable skill assets')
  if not p.is_file() or rel.parts[0] not in ALLOWED or any(part.startswith('.') or part=='__pycache__' for part in rel.parts) or p.suffix in ['.pyc','.zip']:continue
  files.append((p,ROOT.name+'/'+rel.as_posix()))
 if sum(name.endswith('/SKILL.md') for _,name in files)!=1:raise ValueError('exactly one top-level SKILL.md required')
 with zipfile.ZipFile(output,'w',compression=zipfile.ZIP_DEFLATED,compresslevel=9) as z:
  for p,name in files:
   info=zipfile.ZipInfo(name,date_time=(2026,1,1,0,0,0));info.compress_type=zipfile.ZIP_DEFLATED;info.external_attr=0o100644<<16;z.writestr(info,p.read_bytes())
 with zipfile.ZipFile(output) as z:
  if z.testzip() is not None:raise ValueError('archive CRC failed')
 return {'version':'2.1.0','file':str(output),'files':len(files),'bytes':output.stat().st_size,'sha256':hashlib.sha256(output.read_bytes()).hexdigest(),'installed':False}
def main():
 p=argparse.ArgumentParser();p.add_argument('--output',required=True);a=p.parse_args()
 try:print(json.dumps(package(a.output),indent=2));return 0
 except (ValueError,OSError) as ex:print(json.dumps({'error':str(ex)}));return 1
if __name__=='__main__':sys.exit(main())
