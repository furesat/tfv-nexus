#!/usr/bin/env python3
"""Portable type/layout heuristics. NOT a visual, conversion, license or accessibility test."""
import json, sys, re, argparse
from pathlib import Path
ARCH_TYPES='single-family-quiet single-family-variable type-as-index poster-typographic image-dominant content-first catalogue-first archival-fieldguide brutalist-functional serif-led-classic slab-material diagrammatic cinematic-quiet vernacular-original'.split()
HERO_DRIVERS={'text','image','tool','diagram','video','artifact','product','map','timeline'}

def check_plan(plan):
 errors=[]; warns=[]
 items=plan.get('candidates',[])
 if len(items)!=3:errors.append('Need exactly 3 distinct direction candidates')
 seen=set()
 for i,item in enumerate(items):
  id=item.get('id','')
  if not id or id in seen:errors.append(f'candidate[{i}]: duplicate or missing id')
  seen.add(id)
  if item.get('type_architecture') not in ARCH_TYPES:errors.append(f'candidate[{i}]: missing valid typographic architecture')
  if item.get('hero_driver') not in HERO_DRIVERS:errors.append(f'candidate[{i}]: missing valid hero medium')
  if len(str(item.get('reading_path','')))<30:errors.append(f'candidate[{i}]: reading path not documented')
  if len(str(item.get('soul_move','')))<50:errors.append(f'candidate[{i}]: missing story-based signature')
  if item.get('has_colored_italic_interruption') and item.get('uses_generic_mono_kickers'):
   errors.append(f'candidate[{i}]: AI formula: italic color-word plus decorative mono kicker')
  if item.get('font_family_count',0)>3:warns.append(f'candidate[{i}]: more than 3 families; justify or simplify')
 if len(set(x.get('type_architecture') for x in items))<3:errors.append('Candidates must have three different type architectures')
 if len(set(x.get('hero_driver') for x in items))<2:errors.append('Candidates repeat same hero medium; use non-text focal point')
 if not any(x.get('font_family_count')==1 for x in items):errors.append('At least one single-family candidate is required unless binding client exception documented')
 if not any(x.get('hero_driver') not in {'text'} for x in items):errors.append('At least one non-text-led hero is required')
 if len(set(x.get('reading_path') for x in items))<3:errors.append('Three reading paths must differ')
 return errors,warns

def check_html(html):
 warnings=[]; errors=[]
 headings=re.findall(r'<h[1-3]\b[^>]*>(.*?)</h[1-3]>',html,re.I|re.S)
 accent_headings=0
 for h in headings:
  has_em=re.search(r'<(?:em|i)\b|class=["\'][^"\']*(?:italic|accent|serif|emph)[^"\']*["\']',h,re.I)
  has_span=re.search(r'<span\b[^>]*(?:class|style)=',h,re.I)
  if has_em or has_span and re.search(r'<em\b',h,re.I):accent_headings+=1
 if accent_headings>=2:
  errors.append(f'{accent_headings} prominent headings use italic/accent interruptions; review repeated AI design formula, redesign weaker headings')
 elif accent_headings:
  warnings.append('Headline italic/accent interruption detected; require brand-specific rationale (not automatically a failure)')
 mono_eyebrow=bool(re.search(r'(?:\.eyebrow|\.kicker|\.section-index|\.micro)\s*[,{][^}]*?(?:mono|monospace)',html,re.I|re.S))
 fake_seq=len(re.findall(r'\b(?:0[1-9]|1[0-9])\s*/\s*(?:[A-ZÇĞİÖŞÜ]{3,}|[A-Za-z\s]{4,})',html))
 if mono_eyebrow: warnings.append('Monospace eyebrow/kicker system appears; check information purpose and avoid repeating it by habit')
 if fake_seq>=3:warnings.append('Repeated section indices found; verify meaningful sequence rather than ornamental numbering')
 return errors,warnings

def main():
 p=argparse.ArgumentParser();g=p.add_mutually_exclusive_group(required=True);g.add_argument('--plan');g.add_argument('--html');p.add_argument('--json',action='store_true');a=p.parse_args()
 if a.plan:
  errors,warns=check_plan(json.loads(Path(a.plan).read_text('utf-8')))
 else: errors,warns=check_html(Path(a.html).read_text('utf-8'))
 result={'ok':not errors,'errors':errors,'warnings':warns,'method':'heuristic type-grammar scanner; real screenshot checks still required'}
 print(json.dumps(result,ensure_ascii=False,indent=2))
 return 0 if not errors else 1
if __name__=='__main__':sys.exit(main())
