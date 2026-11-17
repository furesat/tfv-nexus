#!/usr/bin/env python3
"""Font Universe: offline curated seed plus opt-in live metadata synchronization.

Examples:
  python scripts/font_catalog.py stats
  python scripts/font_catalog.py sync --provider fontsource
  python scripts/font_catalog.py sync --provider google-mirror
  python scripts/font_catalog.py search --category serif --latin-ext --limit 30
  python scripts/font_catalog.py search --construction blackletter
  python scripts/font_catalog.py specimen --family Grenze
"""
import argparse, json, re, sys, urllib.request
from pathlib import Path
from collections import Counter
ROOT=Path(__file__).resolve().parents[1]
DATA=ROOT/'references'/'font-universe'
SEED=DATA/'seed-104.json'
CACHE=DATA/'catalog-cache.json'
UA={'User-Agent':'TFV-Design-Research/1.0 (metadata only)'}
SPECIMEN='Österreich · Grüße · Straße · Schönbrunn · İyi günler · ığüşöç · ŞÜĞİ'

def load(path):
    return json.loads(path.read_text(encoding='utf-8'))

def get(url):
    req=urllib.request.Request(url,headers=UA)
    with urllib.request.urlopen(req,timeout=25) as r:
        if r.status!=200:raise RuntimeError('HTTP '+str(r.status))
        return json.load(r)

def candidate(name,base=None):
    base=base or {}
    return {'family':name,'category':str(base.get('category') or 'unknown'),'construction':base.get('construction') or 'review-needed','curated_group':base.get('curated_group'),'metadata_source':base.get('metadata_source') or 'online','subsets':base.get('subsets') or [],'weights':base.get('weights') or [],'styles':base.get('styles') or [],'variable':base.get('variable'), 'language_status':'NOT_TESTED','license_status':'NOT_TESTED'}

def sync(provider):
    base={x['family'].casefold():x for x in load(SEED)}
    if provider=='fontsource':
        raw=get('https://api.fontsource.org/v1/fonts')
        if not isinstance(raw,list):raise RuntimeError('Fontsource JSON is not a font array')
        catalog=[]
        for x in raw:
            name=x.get('family')
            if not name or not isinstance(name,str):continue
            row=candidate(name,base.get(name.casefold()))
            row.update(category=x.get('category') or row['category'],subsets=x.get('subsets') or [],weights=x.get('weights') or [],styles=x.get('styles') or [],variable=x.get('variable'),metadata_source='Fontsource API')
            catalog.append(row)
    else:
        origin='https://raw.githubusercontent.com/hasinhayder/google-fonts/main/'
        index=get(origin+'fonts.json')
        names=index['fonts']
        categories={}
        for cat in ['serif','sans-serif','display','handwriting','monospace']:
            group=get(origin+'categories/'+cat+'/fonts.json')
            for nm in group['fonts']:categories[nm.casefold()]=cat
        catalog=[]
        for nm in names:
            row=candidate(nm,base.get(nm.casefold()))
            row.update(category=categories.get(nm.casefold(),row['category']),metadata_source='Google Fonts metadata mirror (2026-04 snapshot)')
            catalog.append(row)
    merged={x['family'].casefold():x for x in catalog}
    for x in load(SEED):merged.setdefault(x['family'].casefold(),x)
    if len(merged)<100:raise RuntimeError('Suspiciously small catalog, refusing to overwrite cache')
    out={'provider':provider,'count':len(merged),'meta':'Catalog metadata only, not font binaries; no inferred license/language approval','fonts':sorted(merged.values(),key=lambda x:x['family'].casefold())}
    CACHE.write_text(json.dumps(out,ensure_ascii=False,indent=1)+'\n',encoding='utf-8')
    print('Synced',len(merged),'font families to',CACHE)

def records():
    return (load(CACHE).get('fonts') if CACHE.exists() else load(SEED))

def matches(x,a):
    if a.query and a.query.casefold() not in x['family'].casefold():return False
    if a.category and x['category']!=a.category:return False
    if a.construction and x['construction']!=a.construction:return False
    if a.latin_ext and 'latin-ext' not in x['subsets']:return False
    if a.variable and x['variable'] is not True:return False
    return True

def main():
    p=argparse.ArgumentParser(description=__doc__)
    sub=p.add_subparsers(dest='cmd',required=True)
    s=sub.add_parser('sync');s.add_argument('--provider',choices=['fontsource','google-mirror'],default='fontsource')
    sub.add_parser('stats')
    q=sub.add_parser('search');q.add_argument('--query',default='');q.add_argument('--category');q.add_argument('--construction');q.add_argument('--latin-ext',action='store_true');q.add_argument('--variable',action='store_true');q.add_argument('--limit',type=int,default=30)
    sp=sub.add_parser('specimen');sp.add_argument('--family',required=True)
    a=p.parse_args()
    if a.cmd=='sync':sync(a.provider);return
    allfonts=records()
    if a.cmd=='stats':
        print('Available families:',len(allfonts),'(cached metadata)' if CACHE.exists() else '(offline curated seed only)')
        print('Categories:',dict(Counter(x['category'] for x in allfonts)))
        print('Curated construction tags:',dict(Counter(x['construction'] for x in allfonts if x['construction']!='review-needed')))
        print('Glyph and license validation: NOT_TESTED until each selected font is actually inspected')
    elif a.cmd=='search':
        m=[x for x in allfonts if matches(x,a)]
        for x in m[:max(0,a.limit)]:print(f"{x['family']:33} | {x['category']:11} | {x['construction']:22} | latin-ext={('latin-ext' in x['subsets']) if x['subsets'] else '?'} | variable={x['variable']}")
        print('Matching',len(m),'displayed',min(len(m),max(0,a.limit)))
    else:
        x=next((r for r in allfonts if r['family'].casefold()==a.family.casefold()),None)
        if not x:raise SystemExit('Family not in available catalog; run sync or check spelling')
        print(json.dumps(x,ensure_ascii=False,indent=2))
        print('Specimen to test in ACTUAL browser, each weight/style:',SPECIMEN)
        print('License and language remain NOT_TESTED; metadata coverage is not rendered proof.')
if __name__=='__main__':main()
