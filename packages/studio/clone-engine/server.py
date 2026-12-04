#!/usr/bin/env python3
"""Private clone capture service; run behind an owner-controlled TLS proxy or on loopback."""
from __future__ import annotations
import argparse
import hmac
import json
import os
import re
import secrets
import shutil
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path

from clone_site import Capture, CloneError, Limits, digest

JOB_RE = re.compile(r'^[a-f0-9]{32}$')

class Jobs:
    def __init__(self, directory: Path, token: str):
        if len(token) < 32:
            raise ValueError('TFV_CLONE_TOKEN must contain at least 32 characters')
        self.directory = directory.resolve()
        self.directory.mkdir(mode=0o700,parents=True,exist_ok=True)
        os.chmod(self.directory,0o700)
        self.token=token

    @staticmethod
    def _identity(data):
        site,actor=data.get('site_id'),data.get('actor_id')
        if type(site) is not int or site<1 or type(actor) is not int or actor<1:
            raise CloneError('Explicit positive site and actor identity required')
        return {'site_id':site,'actor_id':actor}

    def capture(self,data,fetcher=None):
        ident=self._identity(data)
        if data.get('authorized') is not True:
            raise CloneError('Source reproduction authorization required')
        if sum(1 for p in self.directory.iterdir() if p.is_dir()) >= 20:
            raise CloneError('Worker job retention limit reached; owner must remove old captures')
        asset_hosts,aliases=data.get('asset_hosts',[]),data.get('alias_hosts',[])
        if not isinstance(asset_hosts,list) or not isinstance(aliases,list) or len(asset_hosts)+len(aliases)>15:
            raise CloneError('Invalid host allowlist')
        capture=Capture(data.get('url'),authorized=True,limits=Limits(pages=data.get('max_pages',12)),asset_hosts=asset_hosts,aliases=aliases,fetcher=fetcher)
        manifest=capture.run()
        job_id=secrets.token_hex(16)
        directory=self.directory/job_id
        directory.mkdir(mode=0o700)
        try:
            archive=directory/'snapshot.zip'
            capture.write_zip(archive)
            archive.chmod(0o600)
            metadata={**ident,'manifest':manifest,'archive_sha256':digest(archive.read_bytes()),'archive_bytes':archive.stat().st_size}
            (directory/'job.json').write_text(json.dumps(metadata,ensure_ascii=False),encoding='utf-8')
            (directory/'job.json').chmod(0o600)
            return self.report({**ident,'job_id':job_id})
        except BaseException:
            shutil.rmtree(directory,ignore_errors=True)
            raise

    def _read(self,data):
        ident=self._identity(data)
        job=data.get('job_id','')
        if not isinstance(job,str) or not JOB_RE.fullmatch(job):
            raise CloneError('Capture not found')
        path=self.directory/job/'job.json'
        if not path.is_file() or path.is_symlink():
            raise CloneError('Capture not found')
        metadata=json.loads(path.read_text(encoding='utf-8'))
        if any(metadata.get(k)!=v for k,v in ident.items()):
            raise CloneError('Capture not found')
        return job,metadata

    def report(self,data):
        job,m=self._read(data)
        manifest=m['manifest']
        return {'job_id':job,'source':manifest['source'],'mode':manifest['mode'],'pages':[{k:p[k] for k in ('path','title','sha256','bytes')} for p in manifest['pages']], 'asset_count':len(manifest['assets']), 'issue_count':len(manifest['issues']), 'issues':manifest['issues'][:30], 'archive_sha256':m['archive_sha256'],'archive_bytes':m['archive_bytes'],'fidelity_verified':False,'limitations':manifest['limitations']}

    def page(self,data):
        job,m=self._read(data)
        page=data.get('page_index')
        pages=m['manifest']['pages']
        if type(page) is not int or not 0<=page<len(pages):
            raise CloneError('Invalid page index')
        # Bounded by the capture and by the per-response envelope. Never return raw HTML or scripts.
        p=pages[page]
        items=p['editable_content']
        offset,limit=data.get('offset',0),data.get('limit',25)
        if type(offset) is not int or offset<0 or type(limit) is not int or not 1<=limit<=25:
            raise CloneError('Invalid content window')
        result={'job_id':job,'page_index':page,'title':p['title'],'path':p['path'],'total_items':len(items),'offset':offset,'items':items[offset:offset+limit]}
        if len(json.dumps(result,ensure_ascii=False).encode())>512*1024:
            raise CloneError('Page preview exceeds response budget; request fewer items')
        return result

    def verify(self,data):
        job,m=self._read(data)
        archive=self.directory/job/'snapshot.zip'
        if not archive.is_file() or archive.is_symlink() or archive.stat().st_size!=m['archive_bytes']:
            return {'job_id':job,'valid':False,'scope':'Stored archive byte length and SHA-256 only.'}
        return {'job_id':job,'valid':hmac.compare_digest(digest(archive.read_bytes()),m['archive_sha256']),'sha256':m['archive_sha256'],'scope':'Stored archive byte length and SHA-256 only. No deployment or visual fidelity verification.'}

    def dispatch(self,path,data):
        method={'/v1/capture':self.capture,'/v1/report':self.report,'/v1/page':self.page,'/v1/verify':self.verify}.get(path)
        if method is None: raise CloneError('Unknown operation')
        return method(data)


def handler(jobs):
    class Handler(BaseHTTPRequestHandler):
        def log_message(self,*args):
            # Never include source addresses, request headers, or secrets in access logs.
            pass
        def reply(self,status,data):
            body=json.dumps(data,ensure_ascii=False).encode()
            self.send_response(status);self.send_header('Content-Type','application/json; charset=utf-8');self.send_header('Content-Length',str(len(body)));self.send_header('Cache-Control','no-store');self.end_headers();self.wfile.write(body)
        def do_POST(self):
            auth=self.headers.get('Authorization','')
            if not hmac.compare_digest(auth.encode(),('Bearer '+jobs.token).encode()):
                self.reply(401,{'error':'Unauthorized'});return
            try:
                length=int(self.headers.get('Content-Length','0'))
                if not 0<length<=16384:
                    raise CloneError('Request body exceeds limit')
                data=json.loads(self.rfile.read(length))
                if not isinstance(data,dict): raise CloneError('Expected JSON object')
                self.reply(200,jobs.dispatch(self.path,data))
            except (CloneError,ValueError,TypeError,json.JSONDecodeError) as exc:
                self.reply(400,{'error':str(exc)[:240]})
            except (OSError,RuntimeError):
                self.reply(500,{'error':'Capture worker failed'})
    return Handler


def main():
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument('--storage',type=Path,required=True)
    p.add_argument('--port',type=int,default=8793)
    a=p.parse_args()
    jobs=Jobs(a.storage,os.environ.get('TFV_CLONE_TOKEN',''))
    # Single worker, no uncontrolled parallel captures. Deployment must add OS-level isolation and timeout.
    HTTPServer(('127.0.0.1',a.port),handler(jobs)).serve_forever()

if __name__=='__main__': main()
