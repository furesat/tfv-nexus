#!/usr/bin/env python3
"""Refresh portfolio descriptors from actual files. No invented screenshot similarity."""
import argparse,hashlib,json,re,sys,datetime,subprocess
from html.parser import HTMLParser
from pathlib import Path
class Structure(HTMLParser):
 def __init__(self):super().__init__();self.sections=[];self.headings=[];self.current=None;self.text=[]
 def handle_starttag(self,t,a):
  a=dict(a)
  if t=='section':self.sections.append({'id':a.get('id'),'class':a.get('class','')})
  if t in ['h1','h2']:self.current=t;self.text=[]
 def handle_data(self,s):
  if self.current:self.text.append(s)
 def handle_endtag(self,t):
  if self.current==t:self.headings.append({'level':t,'text':' '.join(' '.join(self.text).split())});self.current=None
def describe(path,root):
 p=Path(path);source=p.read_text();structure=Structure();structure.feed(source)
 siblings=[x for x in p.parent.glob('*') if x.suffix in ['.css','.js']];parts=[p]+siblings
 css=source+'\n'+'\n'.join(x.read_text() for x in siblings if x.suffix=='.css')
 heading_html=re.findall(r'<h[12]\b[^>]*>(.*?)</h[12]>',source,re.S|re.I)
 return {'project':p.parent.name,'source_path':str(p.relative_to(root)),'source_files':[{'path':str(x.relative_to(root)),'sha256':hashlib.sha256(x.read_bytes()).hexdigest()} for x in parts],'basis':'SOURCE_OBSERVED_NOT_RENDERED','heading_structure':structure.headings,'section_sequence':structure.sections,'descriptors':{'grid_column_declarations':re.findall(r'grid-template-columns\s*:\s*([^;}]+)',css),'font_families':list(dict.fromkeys(re.findall(r'font-family\s*:\s*([^;}]+)',css))),'accent_heading_count':sum(bool(re.search(r'<em\b',h,re.I)) for h in heading_html),'mono_label_system':bool(re.search(r'(eyebrow|kicker|section-index)[^}]{0,200}(mono|monospace)',css,re.I))},'rendered_evidence':[]}
def scan(root):
 root=Path(root).resolve();paths=sorted(root.glob('tasarimlar/*/index.html'))
 if not paths:paths=sorted(root.glob('*/index.html'))
 revision=subprocess.run(['git','rev-parse','HEAD'],cwd=root,capture_output=True,text=True).stdout.strip()
 return {'version':'2.1','source_revision':revision or None,'generated_at':datetime.datetime.now(datetime.timezone.utc).isoformat(),'scope':'all discovered project entrypoints; chronological recency must be established from real history','available_count':len(paths),'entries':[describe(p,root) for p in paths],'limitations':['source descriptors are not computed styles','no automated beauty or image similarity score','attach actual full-page screens and review composition before originality approval']}
def main():
 p=argparse.ArgumentParser();p.add_argument('--root',required=True);p.add_argument('--output',required=True);a=p.parse_args();d=scan(a.root);Path(a.output).write_text(json.dumps(d,ensure_ascii=False,indent=2)+'\n');print(json.dumps({'entries':len(d['entries']),'output':a.output,'basis':'SOURCE_ONLY'}))
if __name__=='__main__':main()
