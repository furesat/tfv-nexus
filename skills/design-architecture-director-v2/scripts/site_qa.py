#!/usr/bin/env python3
"""Cheap source checks. HTML inspection is never a browser or visual test."""
import argparse,json,re,sys
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import urlsplit,unquote
from validate_typographic_composition import check_html
class Page(HTMLParser):
 def __init__(self):super().__init__();self.ids=[];self.anchors=[];self.images=[];self.owned=[];self.lang=None;self.in_h1=0;self.h1=0
 def handle_starttag(self,tag,attrs):
  a=dict(attrs)
  if tag=='html':self.lang=a.get('lang')
  if a.get('id'):self.ids.append(a['id'])
  if tag=='h1':self.h1+=1
  if tag=='img':self.images.append(a)
  if tag=='a':self.anchors.append(a.get('href',''))
  if tag=='script' and a.get('src'):self.owned.append(a['src'])
  if tag=='link' and a.get('rel')=='stylesheet' and a.get('href'):self.owned.append(a['href'])
def local_dependencies(path,root):
 root=Path(root).resolve();result=set();visited=set()
 def resolve(url,parent):
  parsed=urlsplit(url)
  if parsed.scheme or parsed.netloc or not parsed.path:return None
  rel=unquote(parsed.path);p=(root/rel.lstrip('/') if rel.startswith('/') else parent/rel).resolve()
  if root not in p.parents:raise ValueError('owned dependency escapes workspace')
  if not p.is_file():raise ValueError('missing owned dependency '+rel)
  return p
 def visit(current):
  current=Path(current).resolve()
  if current in visited:return
  visited.add(current);suffix=current.suffix.lower()
  if suffix not in ['.html','.htm','.css','.js','.mjs','.cjs']:return
  source=current.read_text();urls=[]
  if suffix in ['.html','.htm']:
   page=Page();page.feed(source);urls+=page.owned
  elif suffix=='.css':
   urls+=re.findall(r'@import\s+["\']([^"\']+)["\']',source)
   urls+=re.findall(r'url\(\s*["\']?([^\s)"\']+)',source)
  else:
   # Follow literal owned modules; bare imports belong to the explicit build/lock inventory.
   urls+=re.findall(r'(?:\bfrom\s*|\bimport\s*\(?\s*|\brequire\s*\(\s*)["\']((?:\.{1,2}/|/)[^"\']+)["\']',source)
  for url in urls:
   dep=resolve(url,current.parent)
   if dep is None:continue
   result.add(str(dep.relative_to(root)));visit(dep)
 visit(path);result.discard(str(Path(path).resolve().relative_to(root)))
 return sorted(result)
def scan(path,root):
 path=Path(path).resolve();root=Path(root).resolve();source=path.read_text();p=Page();p.feed(source);findings=[]
 def issue(code,severity,observed):findings.append({'code':code,'severity':severity,'basis':'SOURCE_OBSERVED','observed':observed})
 if not p.lang:issue('HTML_LANG','P1','HTML language missing')
 if not p.h1:issue('H1','P2','No semantic primary heading')
 if len(set(p.ids))!=len(p.ids):issue('DUPLICATE_ID','P1','Repeated IDs can break labels/anchors')
 for href in p.anchors:
  if href in ['','#']:issue('EMPTY_LINK','P2','Link has no useful destination')
  elif href.startswith('#') and href[1:] not in p.ids:issue('MISSING_ANCHOR','P1',href)
 for img in p.images:
  if 'alt' not in img:issue('IMAGE_ALT','P1','Missing alt attribute for '+img.get('src','unknown image'))
 errors,warnings=check_html(source)
 for e in errors:issue('TYPE_COMPOSITION_REVIEW','P2',e)
 for w in warnings:issue('TYPE_COMPOSITION_REVIEW','P3',w)
 deps=[]
 try:deps=local_dependencies(path,root)
 except ValueError as ex:issue('OWNED_DEPENDENCY','P1',str(ex))
 return {'method':'STATIC_SOURCE_ONLY','target':str(path.relative_to(root)),'findings':findings,'owned_dependencies':deps,'requires_actual_browser':['reflow','image loading/crop','keyboard','locale states','conversion','visual review'],'status':'FAIL' if any(x['severity'] in ['P0','P1'] for x in findings) else 'REVIEW_REQUIRED' if findings else 'SOURCE_CHECKS_PASSED'}
def main():
 p=argparse.ArgumentParser();p.add_argument('--html',required=True);p.add_argument('--workspace',required=True);a=p.parse_args()
 try:r=scan(a.html,a.workspace)
 except (OSError,ValueError) as ex:r={'status':'FAIL','error':str(ex)}
 print(json.dumps(r,ensure_ascii=False,indent=2));return int(r['status']=='FAIL')
if __name__=='__main__':sys.exit(main())
