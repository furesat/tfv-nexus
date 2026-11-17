#!/usr/bin/env python3
"""Portable *structural heuristics* for story/section rhythm; not visual QA or conversion proof."""
import re,sys,json,argparse
from pathlib import Path
VALID_ROLES={'orient','immerse','humanize','demonstrate','compare','evidence','explore','decide','convert','recover'}
VALID_MEDIA={'photography','people','craft-detail','typography','editorial-prose','illustration','map','interface','diagram','video'}
VALID_HEADS={'none','quiet','descriptive','expressive-single','poster-display','typographic-data'}
VALID_TEMPO={'immersive','intimate','quiet','dense','practical','playful','cinematic'}
VALID_STATUS={'VERIFIED','DECLARED','DEMO','UNKNOWN'}

def check_plan(doc):
    errors=[]; warnings=[]
    scenes=doc.get('scenes',[])
    if not isinstance(scenes,list) or len(scenes)<3:
        return ['scenes must have at least 3 scene objects'],warnings
    def required(k,minimum=8):
        if len(str(doc.get(k,'')).strip())<minimum:errors.append('missing useful '+k)
    for k in ('project','primary_message','first_useful_action','five_second_hypothesis','source_truth'):required(k)
    ids=[]
    for i,sc in enumerate(scenes):
        if not isinstance(sc,dict):errors.append(f'scene[{i}] not object');continue
        id=sc.get('id');ids.append(id)
        for k,allowed in [('scene_role',VALID_ROLES),('dominant_medium',VALID_MEDIA),('headline_mode',VALID_HEADS),('tempo',VALID_TEMPO),('evidence_status',VALID_STATUS)]:
            if sc.get(k) not in allowed:errors.append(f'scene[{i}] invalid {k}')
        for k in ('visitor_question','evidence','emotional_intent','user_action','brand_material'):
            if len(str(sc.get(k,'')).strip())<8:errors.append(f'scene[{i}] weak {k}')
        if sc.get('evidence_status')=='UNKNOWN':warnings.append(f'scene[{i}]: evidence unknown; do not invent facts')
    if len(ids)!=len(set(ids)):errors.append('scene ids must be unique')
    if len(scenes)>=5:
        media={s.get('dominant_medium') for s in scenes};head={s.get('headline_mode') for s in scenes}
        if len(media)<3:errors.append('full page repeats media; use at least 3 meaningful scene media')
        if len(head)<3:errors.append('full page repeats headline mode; use at least 3 purposeful modes')
        poster=sum(s.get('headline_mode')=='poster-display' for s in scenes)
        if poster>len(scenes)//2:errors.append('poster headline mode dominates >50% of full page')
        for i in range(len(scenes)-2):
            if len({s.get('dominant_medium') for s in scenes[i:i+3]})==1:
                errors.append(f'three consecutive sections use same medium at scene {i+1}')
    roles={s.get('scene_role') for s in scenes}
    if 'convert' not in roles:errors.append('page lacks honest decision/conversion scene')
    if not roles.intersection({'compare','demonstrate','evidence'}):errors.append('page lacks useful evidence/offer detail')
    if 'immerse' not in roles and 'humanize' not in roles:
        warnings.append('page is utility-only; confirm this fits the brand and conversion goal')
    if doc.get('site_type')=='hospitality':
        if not any(('room' in str(s.get('visitor_question','')).lower() or 'room' in str(s.get('evidence','')).lower()) for s in scenes):errors.append('hotel needs practical room information')
        if not any(any(word in str(s.get('evidence','')).lower() for word in ('date','booking','price','rate','reservation')) for s in scenes):errors.append('hotel needs accessible dates/rates/booking entry')
    return errors,warnings

def check_html(html):
    """Only flags source patterns; screenshots required for real image prominence, overlap and flow."""
    warns=[];errors=[]
    h=re.findall(r'<h[1-3]\b[^>]*>(.*?)</h[1-3]>',html,re.I|re.S)
    stripped=[re.sub('<[^>]+>',' ',s) for s in h]
    heading_upper=sum(bool(re.search(r'[A-ZÇĞİÖŞÜ]{5,}',s)) and len(re.findall(r'[A-ZÇĞİÖŞÜ]',s))>=max(8,len(re.findall(r'[A-Za-zÇĞİÖŞÜçğıöşü]',s))*.72) for s in stripped)
    if len(h)>=5 and heading_upper>=max(4,int(.7*len(h))):warns.append(f'{heading_upper}/{len(h)} headings predominantly uppercase; review whether page is all poster, or substantively varied')
    numbered=len(re.findall(r'\b0[1-9]\s*/\s*[A-ZÇĞİÖŞÜ]{3,}',html))
    if numbered>=3:warns.append('repeated numbered pseudo-index in markup; confirm labels encode a real index/sequence')
    if re.search(r'hero-photo|hero-backdrop|hero-image',html,re.I) and re.search(r'linear-gradient\(|brightness\(',html,re.I):
        warns.append('hero uses imagery + overlay/filter; actual crop and subject visibility must be inspected in screenshots')
    if len(re.findall(r'<img\b',html,re.I))==0:warns.append('no img elements in HTML; verify meaningful imagery elsewhere if brand depends on place/product')
    return errors,warns

def main():
    p=argparse.ArgumentParser(); group=p.add_mutually_exclusive_group(required=True); group.add_argument('--plan');group.add_argument('--html');p.add_argument('--json',action='store_true');a=p.parse_args()
    errs,warns=check_plan(json.loads(Path(a.plan).read_text('utf-8'))) if a.plan else check_html(Path(a.html).read_text('utf-8'))
    result={'ok':not errs,'errors':errs,'warnings':warns,'method':'structural scene-arc heuristic only; NOT image visibility, user testing, accessibility certification or conversion measurement'}
    print(json.dumps(result,indent=2,ensure_ascii=False));return bool(errs)
if __name__=='__main__':sys.exit(main())
