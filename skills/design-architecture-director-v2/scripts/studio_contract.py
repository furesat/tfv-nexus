#!/usr/bin/env python3
"""Offline artifact integrity and delivery gates. Not truth, beauty or execution attestation."""
import datetime,hashlib,json,re,struct,zlib,io
from pathlib import Path
from urllib.parse import urlsplit,urlunsplit
from run_studio import route
FULL={'new-site','redesign'}
WEB=FULL|{'audit','repair','interaction'}
KINDS={'source','design_artifact','read_receipt','browser_dom','browser_screenshot','interaction_log','test_log','design_review','rights_record','wp_audit','wp_roundtrip'}
def text(v):return isinstance(v,str) and bool(v.strip())
def sha(p):return hashlib.sha256(Path(p).read_bytes()).hexdigest()
def scoped(root,path):
 if not text(path) or Path(path).is_absolute():raise ValueError('artifact path must be workspace-relative')
 root=Path(root).resolve();p=(root/path).resolve()
 if root not in p.parents:raise ValueError('path escapes workspace, including symlink')
 if not p.is_file():raise ValueError('file does not exist: '+path)
 return p
def source_state(root,paths):
 if len(paths)!=len(set(paths)):raise ValueError('duplicate source path')
 files=[{'path':p,'sha256':sha(scoped(root,p))} for p in sorted(paths)]
 return {'files':files,'digest':hashlib.sha256(json.dumps(files,sort_keys=True,separators=(',',':')).encode()).hexdigest()}
def language(v):return str(v).replace('_','-').split('-')[0].lower()
def canonical_url(value):
 q=urlsplit(value)
 if q.scheme not in ['http','https'] or not q.netloc or q.username or q.password:raise ValueError('actual scoped HTTP(S) target URL required')
 return urlunsplit((q.scheme.lower(),q.netloc.lower(),q.path.rstrip('/') or '/', '', ''))
def targets(d):
 p=d['project'];langs={language(l) for l in d['task']['languages']};routes=p.get('routes')
 if routes is None:routes=[{'url':p.get('url'),'lang':l} for l in langs] if p.get('url') else []
 if not isinstance(routes,list):raise ValueError('project.routes must be a list')
 result=set()
 for item in routes:
  if not isinstance(item,dict) or language(item.get('lang')) not in langs:raise ValueError('route language outside requested scope')
  result.add((canonical_url(item.get('url')),language(item['lang'])))
 if result and {l for _,l in result}!=langs:raise ValueError('explicit target routes must cover requested languages')
 return result
def contrast(fg,bg):
 def lum(h):
  if not isinstance(h,str) or not re.fullmatch(r'#[0-9a-fA-F]{6}',h):raise ValueError('contrast colors must be #RRGGBB')
  vals=[int(h[i:i+2],16)/255 for i in (1,3,5)];vals=[x/12.92 if x<=.04045 else ((x+.055)/1.055)**2.4 for x in vals]
  return sum(x*w for x,w in zip(vals,[.2126,.7152,.0722]))
 a,b=sorted([lum(fg),lum(bg)]);return (b+.05)/(a+.05)
def required_checks(d):
 t=d['task'];keys=['source_truth','implementation','visual_review','originality']
 if t['kind'] in WEB:keys+=['responsive_reflow','images','keyboard','contrast','locale','conversion']
 if t['kind'] in FULL:keys+=['image_direction','typography','media_rights']
 if t['kind']=='typography':keys+=['typography','locale','contrast']
 if t['kind']=='color':keys+=['contrast']
 if t['target']=='wordpress':keys+=['wp_structure','wp_editability','wp_roundtrip']
 return list(dict.fromkeys(keys))
def template(brief,kind='new-site',target='static',languages=None,paths=None,root='.',url=''):
 plan=route(brief,kind=kind,target=target)
 d={'schema_version':'2.1','skill_version':'1.0.3','run':{'id':'','author':''},'project':{'name':'','purpose':'','url':url,'source':source_state(root,paths or [])},'task':{'kind':kind,'target':target,'brief':brief,'languages':languages or ['de','tr'],'features':{'images':True,'conversion':True}},'route':plan,'research':{'read_ids':[],'considered_27':[]},'evidence':[],'emotional_promise':{'starting_state':'','desired_state':'','truth_anchor':'','action':''},'directions':[],'selection':{'id':'','rejected':[]},'scenes':[],'image_direction':{'shots':[]},'typography':{'candidate_families':[],'systems':[]},'team':[{'role':r,'status':'NOT_RUN','recommendation':'','reason':'','tradeoff':'','evidence_ids':[],'implementation_refs':[]} for r in plan['team']],'issues':[],'checks':{},'delivery':{'stage':'PROTOTYPE','requested_status':'REVIEW_ONLY','owner_approval':False}}
 d['color_direction']={'candidates':[],'tokens':{k:'' for k in ['background','surface','text','muted_text','primary','on_primary','accent','focus','border','error']}}
 d['originality']={'compared_projects':[],'composition_differences':[],'limitations':[]}
 d['checks']={k:{'status':'NOT_RUN','evidence_ids':[],'reason':'Not executed.'} for k in required_checks(d)}
 return d
def artifact(root,path,kind,d,eid,**meta):
 if kind not in KINDS:raise ValueError('unknown evidence kind')
 p=scoped(root,path)
 result={'id':eid,'kind':kind,'path':path,'sha256':sha(p),'source_digest':d['project']['source']['digest'],'run_id':d['run']['id'],'observed_at':datetime.datetime.now(datetime.timezone.utc).isoformat()};result.update(meta);return result
def image_size(p):
 b=p.read_bytes()
 if not b.startswith((b'\x89PNG\r\n\x1a\n',b'\xff\xd8')):raise ValueError('not a PNG/JPEG screenshot')
 try:
  from PIL import Image
 except ImportError:
  Image=None
 if Image is not None:
  try:
   with Image.open(io.BytesIO(b)) as im:im.verify()
   with Image.open(io.BytesIO(b)) as im:
    if im.width*im.height>100_000_000:raise ValueError('screenshot exceeds decoding budget')
    im.load();return im.size
  except Exception as ex:raise ValueError('screenshot cannot be fully decoded: '+str(ex))
 if b.startswith(b'\xff\xd8'):raise ValueError('JPEG decoding requires Pillow; do not claim image verification when decoder is unavailable')
 # Dependency-free complete PNG validation for normal browser RGB/RGBA/gray captures.
 try:
  i=8;idat=bytearray();dims=None;ended=False
  while i+12<=len(b):
   length=int.from_bytes(b[i:i+4],'big');kind=b[i+4:i+8];data=b[i+8:i+8+length];crc=b[i+8+length:i+12+length]
   if len(data)!=length or len(crc)!=4 or zlib.crc32(kind+data)&0xffffffff!=int.from_bytes(crc,'big'):raise ValueError('truncated PNG or CRC mismatch')
   if kind==b'IHDR':
    if dims is not None or i!=8 or length!=13:raise ValueError('invalid PNG header')
    w,h,depth,color,compression,filtering,interlace=struct.unpack('>IIBBBBB',data)
    if not w or not h or w*h>100_000_000 or depth!=8 or color not in [0,2,4,6] or compression or filtering or interlace:raise ValueError('PNG mode needs Pillow decoder')
    dims=(w,h);channels={0:1,2:3,4:2,6:4}[color]
   elif kind==b'IDAT':idat.extend(data)
   elif kind==b'IEND':
    if length:raise ValueError('invalid PNG end')
    ended=True;i+=12;break
   i+=12+length
  if not dims or not ended or i!=len(b) or not idat:raise ValueError('incomplete PNG image')
  expected=(dims[0]*channels+1)*dims[1];decoder=zlib.decompressobj();pixels=decoder.decompress(bytes(idat),expected+1)
  if not decoder.eof or decoder.unused_data or len(pixels)!=expected:raise ValueError('invalid PNG pixel stream')
  stride=dims[0]*channels+1
  if any(pixels[n]>4 for n in range(0,len(pixels),stride)):raise ValueError('invalid PNG scanline filter')
  return dims
 except (ValueError,struct.error,zlib.error) as ex:raise ValueError('screenshot cannot be fully decoded: '+str(ex))
def validate(d,workspace=None):
 try:return sorted(set(_validate(d,workspace)))
 except (KeyError,TypeError,ValueError,AttributeError,OSError) as ex:return ['malformed manifest or artifact: '+str(ex)]
def _validate(d,workspace):
 errors=[]
 if not isinstance(d,dict) or d.get('schema_version')!='2.1':return ['manifest schema_version must be "2.1" (got '+json.dumps(d.get('schema_version') if isinstance(d,dict) else None)+'). Skill 1.0.3 still uses manifest schema 2.1; the 2.2 design plan is a separate file (schema "design-plan/2.2"). Pre-2.1 manifests (2.0) cannot certify a release.']
 for key in ['run','project','task','route','research','emotional_promise','selection','image_direction','typography','checks','delivery']:
  if not isinstance(d.get(key),dict):errors.append('missing/invalid object '+key)
 for key in ['evidence','team','directions','scenes','issues']:
  if not isinstance(d.get(key),list):errors.append('missing/invalid list '+key)
 if errors:return errors
 t=d['task'];p=d['project'];checks=d['checks'];delivery=d['delivery']
 if t.get('kind') not in ['new-site','redesign','repair','audit','typography','color','interaction'] or t.get('target') not in ['static','wordpress']:errors.append('explicit valid task kind and target required')
 for key in ['id','author']:
  if not text(d['run'].get(key)):errors.append('run missing '+key)
 for key in ['name','purpose']:
  if not text(p.get(key)):errors.append('project missing '+key)
 if not isinstance(t.get('languages'),list) or not t['languages'] or any(not text(x) for x in t['languages']):errors.append('task languages required')
 if not isinstance(t.get('features'),dict):errors.append('task features required')
 elif any(type(v) is not bool for v in t['features'].values()):errors.append('feature applicability values must be booleans')
 plan=route(t.get('brief',''),kind=t.get('kind'),target=t.get('target'),required_roles=d['route'].get('explicit_required_roles',[]))
 allowed_targets=targets(d)
 if set(d['route'].get('team',[]))!=set(plan['team']):errors.append('route differs from task; do not drop required specialists')
 s=p.get('source',{});digest=s.get('digest')
 if not isinstance(s.get('files'),list) or not s['files']:errors.append('project source files required')
 elif workspace is not None:
  try:
   if source_state(workspace,[f['path'] for f in s['files']])!=s:errors.append('source changed; seal-source and recheck')
  except (ValueError,OSError) as ex:errors.append('source integrity: '+str(ex))
 if not isinstance(digest,str) or not re.fullmatch('[a-f0-9]{64}',digest):errors.append('invalid source digest')
 records={};payloads={}
 for rec in d['evidence']:
  if not isinstance(rec,dict) or not text(rec.get('id')) or rec['id'] in records:errors.append('invalid/duplicate evidence ID');continue
  eid=rec['id'];records[eid]=rec
  if rec.get('kind') not in KINDS:errors.append(eid+': unknown evidence kind')
  try:stamp=datetime.datetime.fromisoformat(rec.get('observed_at','').replace('Z','+00:00'))
  except ValueError:stamp=None
  if stamp is None or stamp.tzinfo is None or not text(rec.get('run_id')):errors.append(eid+': timestamp with timezone and run_id required')
  if workspace is None:errors.append(eid+': workspace required to inspect artifact bytes');continue
  try:
   f=scoped(workspace,rec.get('path'))
   if sha(f)!=rec.get('sha256'):raise ValueError('SHA-256 mismatch')
   if rec['kind']=='browser_screenshot':image_size(f)
   elif rec['kind'] not in ['source','design_artifact']:
    if f.stat().st_size>20*1024*1024:raise ValueError('JSON artifact too large')
    payload=json.loads(f.read_text())
    if not isinstance(payload,dict):raise ValueError('evidence JSON must be object')
    payloads[eid]=payload
  except (OSError,ValueError,TypeError) as ex:errors.append(eid+': '+str(ex));continue
  if rec['kind'] in ['browser_dom','browser_screenshot'] and not text(rec.get('capture_id')):errors.append(eid+': capture_id required')
  if rec['kind']=='source' and not any(item.get('path')==rec.get('path') and item.get('sha256')==rec.get('sha256') for item in s.get('files',[])):errors.append(eid+': source artifact is not an inventoried source file')
  if rec['kind']=='browser_dom':
   q=payloads[eid]
   if not isinstance(q.get('viewport'),dict) or type(q['viewport'].get('width')) is not int or not isinstance(q.get('document'),dict) or not text(q.get('lang')):errors.append(eid+': actual viewport, document and language required')
   if not text(q.get('url')) or (canonical_url(q['url']),language(q.get('lang'))) not in allowed_targets:errors.append(eid+': wrong target URL or locale')
 if workspace is None and d['evidence']:return errors
 def refs(ids,context,current=False):
  if not isinstance(ids,list) or not ids:errors.append(context+': evidence_ids required');return []
  result=[]
  for eid in ids:
   if not isinstance(eid,str) or eid not in records:errors.append(context+': unresolved evidence ID '+str(eid));continue
   rec=records[eid]
   if current and rec.get('source_digest')!=digest:errors.append(context+': stale evidence '+eid)
   result.append(rec)
  return result
 for eid,q in payloads.items():
  if records[eid]['kind']=='read_receipt' and (not text(q.get('resource')) or not text(q.get('reason')) or not re.fullmatch('[a-f0-9]{64}',str(q.get('content_sha256','')))):errors.append(eid+': read receipt needs actual resource/content hash/reason')
  if records[eid]['kind']=='design_review':
   if not isinstance(q.get('observations'),list) or not q['observations'] or any(not text(x) for x in q['observations']):errors.append(eid+': concrete visual review observations required')
   if q.get('review_mode') not in ['self-critique','independent-agent','human']:errors.append(eid+': honest review_mode required')
   refs(q.get('artifact_ids'),eid+' reviewed artifacts',True)
 for role in plan['team']:
  matches=[x for x in d['team'] if isinstance(x,dict) and x.get('role')==role]
  if len(matches)!=1:errors.append('one handoff required: '+role);continue
  hand=matches[0]
  if hand.get('status') not in ['DONE','BLOCKED','NOT_RUN']:errors.append('invalid role status '+role)
  if hand.get('status')=='DONE':
   for key in ['recommendation','reason','tradeoff']:
    if not text(hand.get(key)):errors.append(role+' missing '+key)
   refs(hand.get('evidence_ids'),role)
   visual_roles={'architecture-director','narrative-editor','image-art-director','typography-director','color-director','experience-conversion-designer','interaction-engineer'}
   if role in visual_roles and not hand.get('implementation_refs'):errors.append('DONE role needs concrete implementation anchors '+role)
   for anchor in hand.get('implementation_refs',[]):
    if not isinstance(anchor,dict) or anchor.get('evidence_id') not in records or not text(anchor.get('anchor')):errors.append('invalid implementation anchor '+role);continue
    record=records[anchor['evidence_id']]
    if record['kind']!='source' or record.get('source_digest')!=digest:errors.append('implementation anchor needs current source '+role)
    elif workspace is not None and anchor['anchor'] not in scoped(workspace,record['path']).read_text():errors.append('implementation anchor missing in source '+role)
 for eid in d['research'].get('read_ids',[]):
  if eid not in records or records[eid]['kind']!='read_receipt':errors.append('read claim lacks recorded read receipt '+str(eid))
 if t['kind'] in FULL:
  ledger=d['research'].get('considered_27',[])
  if len(ledger)!=27 or {x.get('id') for x in ledger}!={f'AGDI-SRC-{i:02d}' for i in range(1,28)}:errors.append('27-source applicability ledger required only for full new site/redesign')
  if any(not text(x.get('reason')) or x.get('decision') not in ['APPLIED','CONSTRAINT','NOT_APPLICABLE','SOURCE_LIMITED'] for x in ledger):errors.append('invalid applicability record')
  directions=d['directions']
  if len(directions)!=3:errors.append('three structural directions required')
  else:
   for key in ['spatial_grammar','hero_medium','reading_path']:
    values=[x.get(key) for x in directions]
    if any(not text(v) for v in values) or len(set(values))<2:errors.append('directions repeat/miss '+key)
   if not any(x.get('family_count')==1 for x in directions):errors.append('one single-family alternative required')
   if not any(x.get('hero_medium')!='text' for x in directions):errors.append('one non-text hero required')
   for x in directions:refs(x.get('storyboard_ids'),'direction '+str(x.get('id')))
   if d['selection'].get('id') not in [x.get('id') for x in directions]:errors.append('selected direction missing')
   if len(d['selection'].get('rejected',[]))!=2:errors.append('two rejected directions with reasons required')
  if any(not text(d['emotional_promise'].get(k)) for k in ['starting_state','desired_state','truth_anchor','action']):errors.append('emotional transformation and proof/action required')
  if len(d['scenes'])<5:errors.append('five purposeful scenes required')
  for scene in d['scenes']:
   if any(not text(scene.get(k)) for k in ['question','feeling','proof','medium','action','headline_mode']):errors.append('scene question/feeling/proof/action chain incomplete')
  if not d['image_direction'].get('shots'):errors.append('shot plan or purposeful no-image plan required')
  for shot in d['image_direction'].get('shots',[]):
   if not isinstance(shot,dict) or any(not text(shot.get(k)) for k in ['scene','purpose','subject','light','desktop_focal','mobile_focal','rights']):errors.append('image shot needs purpose/subject/light/crop/rights')
  candidates=d['typography'].get('candidate_families',[])
  if len(candidates)<12 or len({x.get('family') for x in candidates})<12 or len({x.get('class') for x in candidates})<4:errors.append('typography needs twelve families across four classes')
  systems=d['typography'].get('systems',[])
  if len(systems)!=3 or len({x.get('role_signature') for x in systems})!=3:errors.append('typography needs three different role systems')
  colors=d.get('color_direction',{});palettes=colors.get('candidates',[])
  if len(palettes)!=3 or len({x.get('architecture') for x in palettes})!=3:errors.append('color needs three different architectures')
  if any(not text(colors.get('tokens',{}).get(k)) for k in ['background','surface','text','muted_text','primary','on_primary','accent','focus','border','error']):errors.append('color semantic tokens required')
  if len({x.get('medium') for x in d['scenes']})<3 or len({x.get('headline_mode') for x in d['scenes']})<3:errors.append('scene rhythm needs distinct media and headline modes')
 for key in required_checks(d):
  check=checks.get(key)
  if not isinstance(check,dict) or check.get('status') not in ['PASS','FAIL','NOT_RUN','NOT_APPLICABLE']:errors.append('invalid/missing check '+key);continue
  status=check['status']
  if status=='NOT_APPLICABLE' and (key not in ['images','conversion'] or t['features'].get(key) is not False or not text(check.get('reason'))):errors.append('invalid applicability exemption '+key)
  if status not in ['PASS','FAIL']:continue
  selected=refs(check.get('evidence_ids'),'check '+key,True);kinds={r['kind'] for r in selected}
  must={'source_truth':'design_review','visual_review':'design_review','originality':'design_review','typography':'design_review','image_direction':'design_review','media_rights':'rights_record','implementation':'test_log','contrast':'test_log','keyboard':'interaction_log','conversion':'interaction_log','locale':'browser_dom','images':'browser_dom','responsive_reflow':'browser_dom','wp_structure':'test_log','wp_editability':'wp_audit','wp_roundtrip':'wp_roundtrip'}
  if must[key] not in kinds:errors.append(key+': requires '+must[key]+' evidence')
  if key=='visual_review' and 'browser_screenshot' not in kinds:errors.append('visual_review requires rendered screenshot')
  for rec in selected:
   q=payloads.get(rec['id'],{})
   if rec['kind'] in ['test_log','interaction_log']:
    cases=q.get('tests')
    if not isinstance(cases,list) or not cases or any(not isinstance(c,dict) or c.get('status') not in ['PASS','FAIL'] or not text(c.get('name')) or not text(c.get('observed')) for c in cases):errors.append(key+': observed test cases required')
    elif status=='PASS' and any(c['status']=='FAIL' for c in cases):errors.append(key+': failed test contradicts PASS')
   if rec['kind']=='wp_audit' and (type(q.get('score')) is not int or q['score']!=100):errors.append('WordPress native editability must equal 100')
   if rec['kind'] in ['wp_audit','wp_roundtrip'] and (type(p.get('wp_site_id')) is not int or q.get('site_id')!=p.get('wp_site_id')):errors.append('WordPress evidence site scope mismatch')
   if rec['kind']=='wp_roundtrip' and (not all(q.get(k) is True for k in ['customer_role','edited','saved','reopened']) or not q.get('site_id')):errors.append('WordPress customer edit/save/reopen evidence incomplete')
   if key=='contrast' and rec['kind']=='test_log' and status=='PASS':
    pairs=q.get('contrast_pairs')
    if not isinstance(pairs,list) or not pairs:errors.append('contrast: measured color pairs required')
    else:
     for pair in pairs:
      threshold=pair.get('minimum',4.5)
      if type(threshold) not in (int,float) or threshold<3 or contrast(pair.get('foreground'),pair.get('background'))<threshold:errors.append('contrast: pair fails declared threshold')
   if key=='media_rights' and rec['kind']=='rights_record' and status=='PASS':
    assets=q.get('assets')
    if not isinstance(assets,list) or not assets:errors.append('media_rights: per-asset rights records required')
    else:
     for asset in assets:
      if asset.get('status') not in ['LICENSE_VERIFIED','CLIENT_OWNED'] or not text(asset.get('source')):errors.append('media_rights: unknown/unverified asset')
      refs(asset.get('evidence_ids'),'rights proof')
  if key=='responsive_reflow' and status=='PASS':
   wanted={(w,url,lang) for w in [320,375,768,1024,1440] for url,lang in allowed_targets};seen=set()
   for rec in selected:
    if rec['kind']!='browser_dom':continue
    q=payloads.get(rec['id'])
    if not isinstance(q,dict) or not text(q.get('url')):errors.append('responsive_reflow: missing valid DOM payload');continue
    seen.add((q.get('viewport',{}).get('width'),canonical_url(q['url']),language(q.get('lang'))));doc=q.get('document',{})
    if type(doc.get('client_width')) is not int or type(doc.get('scroll_width')) is not int or doc['scroll_width']>doc['client_width']+1:errors.append('responsive_reflow: missing metrics or overflow')
    paired=[r for r in selected if r['kind']=='browser_screenshot' and r.get('capture_id')==rec.get('capture_id') and r.get('run_id')==rec.get('run_id')]
    if not paired:errors.append('responsive_reflow: paired screenshot required')
    elif workspace is not None:
     for shot in paired:
      pixel_width,pixel_height=image_size(scoped(workspace,shot['path']))
      if pixel_width<doc.get('client_width',0)-2 or pixel_height<200:errors.append('responsive_reflow: screenshot is too small for declared viewport')
   if not wanted or not wanted.issubset(seen):errors.append('responsive_reflow: missing actual viewport/locale/route cases')
  if key=='locale' and status=='PASS':
   seen=set()
   for rec in selected:
    if rec['kind']!='browser_dom':continue
    q=payloads.get(rec['id'],{})
    if text(q.get('url')):seen.add((canonical_url(q['url']),language(q.get('lang'))))
   if not allowed_targets or not allowed_targets.issubset(seen):errors.append('locale: required locale/route coverage missing')
  if key=='images' and status=='PASS':
   for rec in selected:
    if rec['kind']!='browser_dom':continue
    images=payloads.get(rec['id'],{}).get('images')
    if not isinstance(images,list) or not images:errors.append('images: actual image observations required')
    elif any(not isinstance(i,dict) or i.get('loaded') is not True or not i.get('decorative') and not text(i.get('alt')) for i in images):errors.append('images: unloaded image or missing ALT')
 # Source QA is actually rerun here, rather than trusting a claim that it ran.
 if workspace is not None:
  from site_qa import scan
  owned={f['path'] for f in s.get('files',[])}
  for item in s.get('files',[]):
   if Path(item['path']).suffix.lower() not in ['.html','.htm']:continue
   report=scan(scoped(workspace,item['path']),workspace)
   if any(dep not in owned for dep in report['owned_dependencies']):errors.append('source inventory omits owned CSS/JS dependencies')
   if checks.get('implementation',{}).get('status')=='PASS' and any(f['severity'] in ['P0','P1'] for f in report['findings']):errors.append('implementation PASS contradicts current source QA')
   if checks.get('originality',{}).get('status')=='PASS':
    for finding in report['findings']:
     if finding['code']=='TYPE_COMPOSITION_REVIEW' and finding['severity']=='P2':
      exceptions=[i for i in d['issues'] if isinstance(i,dict) and i.get('code')=='TYPE_COMPOSITION_REVIEW' and i.get('status')=='ACCEPTED' and text(i.get('reason'))]
      if not exceptions:errors.append('originality PASS needs repair or an evidence-backed brand exception for repeated type composition')
      else:
       for exception in exceptions:refs(exception.get('evidence_ids'),'brand continuity exception')
 if delivery.get('stage') not in ['IDEA','PROTOTYPE','RELEASE'] or delivery.get('requested_status') not in ['REVIEW_ONLY','READY_FOR_OWNER_APPROVAL']:errors.append('invalid delivery stage/status')
 return errors
def assess(d,workspace=None):
 errors=validate(d,workspace);pending=[]
 if not errors:
  for key in required_checks(d):
   if d['checks'][key]['status'] not in ['PASS','NOT_APPLICABLE']:pending.append('check '+key+' '+d['checks'][key]['status'])
  for hand in d['team']:
   if hand.get('status')!='DONE':pending.append('role '+hand['role']+' '+hand['status'])
  for issue in d['issues']:
   if not isinstance(issue,dict):errors.append('issue must be an object');continue
   if issue.get('severity') in ['P0','P1'] and issue.get('status')!='RESOLVED':pending.append('open blocker '+str(issue.get('id')))
   if issue.get('severity')=='P2' and issue.get('status') not in ['RESOLVED','ACCEPTED']:pending.append('repair or explicitly accept P2 '+str(issue.get('id')))
   if issue.get('status')=='ACCEPTED' and not text(issue.get('reason')):pending.append('accepted issue needs reason')
  if d['delivery']['stage']!='RELEASE':pending.append('not a release stage')
  if d['delivery']['requested_status']=='READY_FOR_OWNER_APPROVAL' and pending:errors.append('requested READY without completed gates')
 status='BLOCKED' if errors else 'REVIEW_ONLY' if pending else 'READY_FOR_OWNER_APPROVAL'
 return {'valid_manifest':not errors,'release_status':status,'errors':errors,'pending':pending,'integrity_only':True,'does_not_certify':['beauty','authentic browser execution','emotion','conversion lift','legal rights'],'owner_approval_is_separate':True}
