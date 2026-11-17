#!/usr/bin/env python3
"""Design Intelligence Palette Universe v1.0: 9,216 deterministic candidate schemes.

Original generation logic, derived from documented color-system design approaches.
Generated combinations are NOT individually validated by research or user tests.
"""
from __future__ import annotations
import argparse
import colorsys
from functools import lru_cache
import hashlib
import json
import math
import re
from pathlib import Path

SEEDS = [
 ('mineral-blue',202,'mineral stone, sea haze, alpine sky','hotel architecture outdoors water calm research','quiet spacious precise'),
 ('deep-pine',152,'conifer, patinated metal, botanical heritage','forest lodge wellness botanical heritage hotel','grounded restorative intimate'),
 ('oxidized-teal',183,'verdigris, weathered copper, sea glass','coastal hotel old town historic café spa','nostalgic tactile peaceful'),
 ('lichen',101,'moss, stone lichen, meadow','garden farm nature wellness organic','natural grounded gentle'),
 ('ochre',43,'sandstone, earth pigment, harvest','desert adobe culinary artisan hospitality','warm welcoming historical'),
 ('terracotta',19,'fired clay, brick, canyon walls','desert restaurant pottery heritage house','earthy grounded warm'),
 ('chestnut',27,'aged timber, leather, warm bread','family hotel bakery heritage restaurant','cosy intimate nostalgic'),
 ('cherry',349,'vintage red lacquer, fruit, painted shutters','restaurant village cinema theatre family','energetic nostalgic convivial'),
 ('saffron',55,'golden plaster, saffron, sunset','market cultural boutique bakery desert','joyful festive energetic'),
 ('lavender-ash',274,'faded lilac textiles, dusk','gallery boutique fragrance cultural editorial','reflective dreamlike subtle'),
 ('indigo',246,'night indigo, deep blue textiles','night sky observatory hospitality tech','mysterious contemplative bold'),
 ('cobalt',225,'enameled sign blue, ceramics, lake','sport mountain hotel civic travel','dynamic confident spacious'),
 ('cerulean',195,'clear sky, glacier meltwater','outdoor tourism travel coastal tech','airy dynamic fresh'),
 ('jade',161,'green glazed ceramic, foliage','spa botanical hotel tea food','fresh restorative tactile'),
 ('mulberry',315,'velvet upholstery, old print ink','art hotel gallery luxury fashion','sensual theatrical expressive'),
 ('wine',337,'aged wine pigment, stained wood','wine hospitality restaurant traditional','intimate heritage sophisticated'),
 ('ember',10,'flame, baked terracotta, copper','fireplace alpine lodge restaurant craft','warm energetic grounded'),
 ('lemon',67,'lemon peel, pale floral garden','kids play café summer market','optimistic lively bright'),
 ('olive',84,'olive grove, dried herbs','mediterranean restaurant farm hotel','grounded familiar tranquil'),
 ('rose-clay',358,'plaster blush, mineral rose','boutique hotel fashion florals','warm soft human'),
 ('slate',212,'weathered slate, cool architecture','architecture consultancy modern museum','measured restrained intellectual'),
 ('aquamarine',173,'turquoise painted awning, water','alpine heritage hotel coastal café','inviting bright local'),
 ('aubergine',288,'aubergine, theatrical velvet','night dining boutique theatre','expressive dramatic refined'),
 ('apricot',31,'apricot stone, golden daylight','bed breakfast family restaurant artisan','gentle sunny personable')
]
HARMONIES = {
 'monochrome': (0,0,'material and tonal family'),
 'adjacent': (28, -32,'analogous low-friction grouping'),
 'opposition': (180, 12,'complementary tension'),
 'split': (152,208,'split-complementary expression'),
 'triadic': (120,240,'three-way chromatic balance'),
 'tetradic': (88,179,'rectangular/paired balance'),
 'near-neutral': (14, 180,'quiet neutral with pointed accent'),
 'asymmetric': (56, 198,'editorial asymmetry with intentional accent'),
}
TONES = [
 ('chalk-day', 'light', .955,.921,.71,.34,.50, 'quiet open'),
 ('warm-paper', 'light', .944,.885,.70,.30,.63, 'tactile archival'),
 ('gallery-white', 'light', .985,.948,.82,.28,.68, 'precise spacious'),
 ('sunlit-pigment', 'light', .930,.865,.80,.37,.74, 'radiant convivial'),
 ('nocturne', 'dark', .095,.155,.40,.56,.73, 'deep intimate'),
 ('ink-room', 'dark', .145,.205,.43,.61,.80, 'cinematic dramatic'),
 ('velvet-evening', 'dark', .190,.240,.38,.59,.85, 'expressive theatrical'),
 ('mist-middle', 'light', .887,.831,.64,.30,.56, 'muted natural'),
]
ROTATIONS = [-19,-11,-4,5,13,21]


def hsl(h:float,s:float,l:float)->str:
    r,g,b=colorsys.hls_to_rgb((h%360)/360, min(1,max(0,l)),min(1,max(0,s)))
    return '#'+''.join(f'{round(c*255):02X}' for c in (r,g,b))

def rgb(value):
    m=re.fullmatch(r'#([0-9A-Fa-f]{6})',value)
    if not m: raise ValueError('Expected #RRGGBB')
    return tuple(int(m[1][i:i+2],16)/255 for i in (0,2,4))

def brightness(value):
    c=[v/12.92 if v<=.04045 else ((v+.055)/1.055)**2.4 for v in rgb(value)]
    return .2126*c[0]+.7152*c[1]+.0722*c[2]

def contrast(a,b):
    x,y=brightness(a),brightness(b)
    return (max(x,y)+.05)/(min(x,y)+.05)

def legible_on(bg,minimum=4.5):
    dark='#111D1C';light='#FFFFFF'
    if max(contrast(dark,bg),contrast(light,bg)) < minimum:
        dark='#000000'
    if contrast(dark,bg)>=minimum and contrast(light,bg)>=minimum:
        return dark if contrast(dark,bg)>=contrast(light,bg) else light
    return dark if contrast(dark,bg)>=minimum else light

def ensure_distinct(bg,hue,sat,light,threshold=3):
    def cand(l):return hsl(hue,sat,l)
    out=cand(light)
    if contrast(out,bg)>=threshold:return out
    # Keep chroma family and move tone, starting from the preferred direction.
    options=[cand(i/100) for i in range(6,96)]
    good=[x for x in options if contrast(x,bg)>=threshold]
    if good:
        good.sort(key=lambda x: abs(brightness(x)-brightness(out)))
        return good[0]
    return '#162422' if contrast('#162422',bg)>=threshold else '#FFFFFF'

def mix(a,b,t):
    x=rgb(a);y=rgb(b)
    return '#'+''.join(f'{round((u*(1-t)+v*t)*255):02X}' for u,v in zip(x,y))

def adjust_from_text(bg,text, target):
    # mix closer to text, preserving contrast from the background.
    for n in range(5,101):
        value=mix(bg,text,n/100)
        if contrast(bg,value)>=target: return value
    return text

def build(seed,harmony,tone,rotation_index):
    sid,h,material,contexts,moods=seed
    delta1,delta2,principle=HARMONIES[harmony]
    tname,mode,bgl,surfl,base_sat,primaryl,accent_sat,feeling=tone
    offset=ROTATIONS[rotation_index]
    if harmony=='monochrome':delta1,delta2=4+rotation_index, -8-rotation_index
    if harmony=='near-neutral':delta1+=offset//2
    bh=h+offset*.18
    bg=hsl(bh,.10 if mode=='light' else .19,bgl)
    surface=hsl(bh-7,.10 if mode=='light' else .20,surfl)
    surface_alt=hsl(bh+18,.15 if mode=='light' else .23, max(0,min(1,surfl+(-.065 if mode=='light' else .055))))
    text=legible_on(bg,7)
    primary=ensure_distinct(bg,bh,base_sat,primaryl,3)
    on_primary=legible_on(primary)
    secondary_hue=bh+delta1+offset
    accent_hue=bh+delta2-offset*.8
    secondary=ensure_distinct(bg,secondary_hue, max(.28,base_sat*.82), .36 if mode=='light' else .70,3)
    on_secondary=legible_on(secondary)
    accent=hsl(accent_hue,accent_sat, .48 if mode=='light' else .72)
    focus=ensure_distinct(bg,bh+180,.88,.33 if mode=='light' else .71,3)
    muted=adjust_from_text(bg,text,4.55)
    border=adjust_from_text(bg,text,3.05)
    success=ensure_distinct(bg,146,.64,.33 if mode=='light' else .68,3)
    error=ensure_distinct(bg,7,.72,.35 if mode=='light' else .70,3)
    warning=ensure_distinct(bg,43,.81,.34 if mode=='light' else .72,3)
    result={'id':f'{sid}--{harmony}--{tname}--{rotation_index+1}',
      'anchor':sid,'harmony':harmony,'tone':tname,'mode':mode,'variation':rotation_index+1,
      'material':material,'subjects':contexts,'feelings':moods+' '+feeling,'method':principle,
      'colors':{'background':bg,'surface':surface,'surface_alt':surface_alt,
       'text':text,'muted_text':muted,'primary':primary,'on_primary':on_primary,
       'secondary':secondary,'on_secondary':on_secondary,'accent':accent,'focus':focus,
       'border':border,'success':success,'error':error,'warning':warning}}
    return result

@lru_cache(maxsize=1)
def catalog():
    return [build(seed,harmony,tone,i) for seed in SEEDS
            for harmony in HARMONIES for tone in TONES for i in range(len(ROTATIONS))]


def audit(p):
    c=p['colors']; checks={
    'text/background WCAG AA normal':round(contrast(c['text'],c['background']),2),
    'muted/background WCAG AA normal':round(contrast(c['muted_text'],c['background']),2),
    'on_primary/primary WCAG AA normal':round(contrast(c['on_primary'],c['primary']),2),
    'on_secondary/secondary WCAG AA normal':round(contrast(c['on_secondary'],c['secondary']),2),
    'primary/background non-text visual distinction':round(contrast(c['primary'],c['background']),2),
    'focus/background non-text visual distinction':round(contrast(c['focus'],c['background']),2),
    'border/background non-text visual distinction':round(contrast(c['border'],c['background']),2),
    }
    failures=[k for k,v in checks.items() if v < (3 if 'non-text' in k else 4.5)]
    return {'passed':not failures,'failures':failures,'ratios':checks,
    'not_verified':['text over photo','hover/disabled/overlay variants','color-vision deficiency simulated tests','user test','device screenshot']}

def hueof(v):
    r,g,b=rgb(v)
    h,l,s=colorsys.rgb_to_hls(r,g,b)
    return round(h*360,2)

def distance(a,b):
    v=abs(a-b)%360;return min(v,360-v)

def select(brief,mood='',photo_colors=None,brand_colors=None,count=3,exclude=None):
    """Rank on context/feelings, optional observed image hues, plus archetype diversity.
    A brand palette is a hard input; do not replace exact owner-specified colors silently.
    """
    text=(brief+' '+mood).lower()
    # Expand multilingual task words into comparable intent tags. These are search hints,
    # not claims that a specific color causes a universal emotional response.
    translations={
        'otel':'hotel hospitality', 'konaklama':'hotel hospitality', 'dağ':'alpine mountain outdoors',
        'alp':'alpine mountain', 'orman':'forest botanical', 'göl':'lake water',
        'deniz':'sea coastal water', 'sahil':'coastal sea', 'plaj':'coastal summer',
        'çöl':'desert sandstone', 'fas':'desert adobe heritage',
        'restoran':'restaurant dining culinary', 'mutfak':'restaurant culinary food',
        'pastane':'bakery artisan', 'fırın':'bakery bread craft', 'poğaça':'bakery bread',
        'kilise':'heritage cultural historic', 'eczane':'wellness medical',
        'teknoloji':'tech precise', 'yapay zeka':'tech', 'butik':'boutique intimate',
        'aile':'family personable', 'sıcak':'warm cosy', 'sessiz':'quiet calm',
        'sakin':'quiet calm', 'güven':'grounded calm', 'lüks':'luxury sophisticated',
        'romantik':'intimate gentle', 'tarihi':'heritage historic', 'eski':'heritage nostalgic',
        'zanaat':'artisan craft', 'eğlenceli':'playful lively', 'gece':'night dramatic',
        'otelzimmer':'hotel', 'berghaus':'alpine lodge hotel', 'gasthaus':'restaurant family heritage',
        'gemütlich':'cosy warm', 'ruh':'intimate human',
    }
    for original,expanded in translations.items():
        if original in text:text+=' '+expanded
    photos=[]
    for value in photo_colors or []:
        try:photos.append(hueof(value))
        except ValueError:pass
    owns=[]
    for value in brand_colors or []:
        try:owns.append(hueof(value))
        except ValueError:pass
    ranked=[]
    for p in catalog():
        tags=(p['subjects']+' '+p['feelings']+' '+p['material']).lower()
        terms={x for x in re.findall(r'[a-zçğıöşüäöüß-]{3,}',text)}
        score=sum(4 if x in p['subjects'] else 2 for x in terms if x in tags)
        if p['mode']=='dark' and any(w in text for w in ['night','gece','luxury','sinema','dramatic','bar']):score+=4
        if p['mode']=='light' and any(w in text for w in ['family','aile','sunlight','bright','güneş','calm','sakin']):score+=4
        if photos:score+=max(0,18-min(distance(hueof(p['colors']['primary']),h) for h in photos)/10)
        if owns:score+=max(0,25-min(distance(hueof(p['colors']['primary']),h) for h in owns)/6)
        if any(w in text for w in ['bold','cesur','experimental','avangart']):
            score+=4 if p['harmony'] in ('split','triadic','asymmetric','tetradic') else 0
        if any(w in text for w in ['quiet','sakin','sessiz','minimal']):
            score+=4 if p['harmony'] in ('monochrome','adjacent','near-neutral') else 0
        if p['id'] in (exclude or []):score-=1000
        # stable tie-break, not 'preferred' hue; content is the main signal.
        tiebreak=int(hashlib.sha256((p['id']+text).encode()).hexdigest()[:6],16)/16777215/1000
        ranked.append((score+tiebreak,p))
    ranked.sort(key=lambda r:r[0],reverse=True)
    chosen=[]
    for score,p in ranked:
        if len(chosen)>=count:break
        if any(p['harmony']==v['harmony'] for v in chosen) and len(chosen)<3:continue
        if any(p['tone']==v['tone'] for v in chosen) and len(chosen)<3:continue
        if any(p['anchor']==v['anchor'] for v in chosen) and len(chosen)<min(3,count):continue
        # Original brand color remains an explicit immutable brand identity token.
        if brand_colors:
            p={**p,'colors':{**p['colors'],'brand_identity':brand_colors[0].upper()}}
        chosen.append(p)
    return chosen

def main():
    parser=argparse.ArgumentParser()
    parser.add_argument('command',choices=['stats','generate','select','audit','palette'])
    parser.add_argument('--output');parser.add_argument('--brief',default='');parser.add_argument('--mood',default='')
    parser.add_argument('--photo-hex',action='append',default=[])
    parser.add_argument('--brand-hex',action='append',default=[])
    parser.add_argument('--id');parser.add_argument('--count',type=int,default=3)
    parser.add_argument('--exclude',action='append',default=[])
    x=parser.parse_args()
    if x.command=='stats':data={'source_seeds':len(SEEDS),'harmonies':len(HARMONIES),'tones':len(TONES),'variations':len(ROTATIONS),'candidate_count':len(catalog()),'notice':'algorithmic combinations, not independently researched or user-tested'}
    elif x.command=='generate':data={'schema':'tfv-palette-catalog-v1','provenance':'Original deterministic palette generation informed by the cited literature, not an upstream palette dump','candidate_count':len(catalog()),'palettes':catalog()}
    elif x.command=='select':data={'brand_colors_are_constraints':bool(x.brand_hex),'observed_photo_hues':x.photo_hex,'suggestions':select(x.brief,x.mood,x.photo_hex,x.brand_hex,x.count,x.exclude),'note':'Human designer must validate visual composition and real interactive context; supplied brand colors must be preserved exactly when they are a binding brief requirement'}
    elif x.command in ('audit','palette'):
        p=next((p for p in catalog() if p['id']==x.id),None)
        if not p:parser.error('Unknown --id')
        data={'palette':p,'audit':audit(p)} if x.command=='audit' else p
    if x.output:Path(x.output).write_text(json.dumps(data,ensure_ascii=False,separators=(',',':'))+'\n')
    else:print(json.dumps(data,ensure_ascii=False,indent=2))
if __name__=='__main__':main()
