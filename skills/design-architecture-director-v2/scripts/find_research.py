#!/usr/bin/env python3
"""Offline selection of research notes for a design brief. Does not fetch web pages."""
import argparse,json,re
from pathlib import Path
ROOT=Path(__file__).resolve().parent.parent
DB=ROOT/'references'/'research-library.json'
TOPICS={
 'typography':['typography','type','fonts','font','headlines','typeface','serif','yazı','yazi','tipografi','başlık','baslik','hierarchy'],
 'composition':['composition','grid','layout','design','flow','rhythm','architect','layout','tasarım','tasarim','okuma','ritim','story'],
 'imagery':['imagery','photo','photography','images','hero','picture','visual','illustration','fotoğraf','fotograf','görsel','gorsel'],
 'hospitality':['hotel','room','booking','villa','lodging','hospitality','travel','accommodation','guest','otel','oda','rezervasyon','konaklama','dağ','dag'],
 'conversion':['conversion','booking','price','trust','action','button','ecommerce','user','interaction','reserve','rezervasyon','fiyat','satış','satis'],
 'accessibility':['WCAG','a11y','accessible','mobile','reflow','responsive','contrast','keyboard','erişilebilir','mobil','taşma','tasma'],
 'branding':['brand','mood','art','emotion','feel','identity','personality','story','marka','ruh','duygu','özgün','ozgun']}
STAGES={
 'brief':['branding','hospitality','conversion'],
 'direction':['branding','typography','composition'],
 'typography':['typography','composition'],
 'narrative':['imagery','composition','hospitality','branding'],
 'booking':['hospitality','conversion','accessibility'],
 'qa':['accessibility','conversion','imagery'],
 'all':[]}
def tokenize(s):return set(re.findall(r'[^\W_]+',str(s).casefold(),flags=re.UNICODE))
def rank(source,brief,stage):
 terms=tokenize(brief);titles=tokenize(source['title']+' '+source['publisher']);topics=set(source['topics']);
 hints={k for k,kw in TOPICS.items() if terms & set(map(str.casefold,kw))};
 stage_topics=set(STAGES[stage]);
 score=len(terms & titles)*2+len(topics & hints)*4+len(topics&stage_topics)*5
 if source['id'].startswith('NARR-') and stage=='narrative':score+=1
 if stage=='booking' and source['id'] in {'NARR-08','NARR-09','NARR-10'}:score+=12
 if stage=='narrative' and source['id'] in {'NARR-01','NARR-05','NARR-06','NARR-13'}:score+=6
 if 'hotel' in terms or 'otel' in terms or 'konaklama' in terms:score+=3 if 'hospitality' in topics else 0
 return score

def select(data,brief,stage,limit):
 items=[]
 for card in data['cards']:
  result=dict(card);result['score']=rank(card,brief,stage)
  items.append(result)
 items.sort(key=lambda r:(-r['score'],r['id']))
 return items[:limit]

def main():
 p=argparse.ArgumentParser(description=__doc__)
 p.add_argument('--task',required=True,help='Task or design brief in Turkish, English or German')
 p.add_argument('--stage',choices=sorted(STAGES),default='all')
 p.add_argument('--limit',type=int,default=8)
 p.add_argument('--json',action='store_true')
 a=p.parse_args()
 data=json.loads(DB.read_text(encoding='utf-8'))
 if not 1<=a.limit<=len(data['cards']):p.error('limit exceeds the card count')
 results=select(data,a.task,a.stage,a.limit)
 for x in results:
  target=ROOT/'references'/x['path']
  if not target.is_file():raise FileNotFoundError('Missing embedded research note: '+str(target))
 if a.json:print(json.dumps(results,ensure_ascii=False,indent=2))
 else:
  for c in results: print(f"{c['id']} | relevance={c['score']} | {c['title']}\n  OPEN: references/{c['path']}\n  ORIGINAL: {c['url']}")
  print('NOTE: Offline relevance hints, not new external verification or aesthetic certification.')
if __name__=='__main__':main()
