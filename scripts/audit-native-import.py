#!/usr/bin/env python3
"""Read-only provenance audit against the explicit upstream snapshot directory."""
from pathlib import Path
import argparse,hashlib,json
parser=argparse.ArgumentParser();parser.add_argument('upstream',type=Path);args=parser.parse_args()
repo=Path(__file__).resolve().parents[1]
runtime=repo/'packages/studio/includes/native/vendor'
manifest=json.loads((runtime/'UPSTREAM-PROVENANCE.json').read_text())
errors=[];adapted=[];namespace_only=[]
for item in manifest['files']:
    original=args.upstream/item['path'];current=runtime/item['path']
    if not original.is_file() or hashlib.sha256(original.read_bytes()).hexdigest()!=item['sha256']:
        errors.append(item['path']);continue
    if not current.is_file():errors.append('missing derivative: '+item['path']);continue
    data=original.read_bytes()
    if original.suffix in ('.php','.js','.css','.html','.json'):
        data=data.decode('utf-8').replace('Easy_MCP_AI','TFV_Native_MCP').replace('easy_mcp_ai','tfv_native_mcp').replace('EASY_MCP_AI','TFV_NATIVE_MCP').replace('easy-mcp-ai','tfv-nexus-mcp').encode()
    (namespace_only if current.read_bytes()==data else adapted).append(item['path'])
print(json.dumps({'source_commit':manifest['commit'],'original_files_verified':len(manifest['files'])-len(errors),'errors':errors,'namespace_only_or_unchanged':len(namespace_only),'manually_adapted_files':adapted},indent=2))
raise SystemExit(bool(errors))
