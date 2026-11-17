#!/usr/bin/env python3
"""Synthetic offline contract regressions. Fixtures are NOT real browser execution."""
import copy,json,struct,subprocess,sys,tempfile,unittest,zlib
from pathlib import Path
from run_studio import route,ALL_ROLES
from studio_contract import template,source_state,artifact,validate,assess,contrast
from site_qa import scan
from wordpress_check import check as wp_check
ROOT=Path(__file__).resolve().parents[1]
def png(w,h):
 def chunk(kind,data):return struct.pack('>I',len(data))+kind+data+struct.pack('>I',zlib.crc32(kind+data)&0xffffffff)
 return b'\x89PNG\r\n\x1a\n'+chunk(b'IHDR',struct.pack('>IIBBBBB',w,h,8,2,0,0,0))+chunk(b'IDAT',zlib.compress((b'\0'+b'\xff\xff\xff'*w)*h))+chunk(b'IEND',b'')
class ContractTests(unittest.TestCase):
 def setUp(self):
  self.tmp=tempfile.TemporaryDirectory();self.addCleanup(self.tmp.cleanup);self.w=Path(self.tmp.name)
  (self.w/'index.html').write_text('<!doctype html><html lang="de-AT"><head><title>Fixture</title></head><body><main id="main"><h1>Fixture</h1></main></body></html>')
  self.d=template('repair inquiry form',kind='repair',paths=['index.html'],root=self.w,url='https://example.test/')
  self.d['run']={'id':'synthetic-unit-run','author':'unit-fixture-not-a-browser'};self.d['project'].update(name='Synthetic fixture',purpose='Validate the contract only')
 def save(self,name,kind,data,eid,**meta):
  p=self.w/name;p.parent.mkdir(parents=True,exist_ok=True)
  p.write_bytes(data if isinstance(data,bytes) else json.dumps(data).encode())
  self.d['evidence'].append(artifact(self.w,name,kind,self.d,eid,**meta));return eid
 def browser(self,width,lang='de'):
  cid=str(width)+'-'+lang;dom='D'+cid;shot='S'+cid
  self.save('e/'+cid+'.json','browser_dom',{'url':'https://example.test/','lang':lang,'viewport':{'width':width,'height':720},'document':{'client_width':width,'scroll_width':width},'images':[]},dom,capture_id=cid)
  self.save('e/'+cid+'.png','browser_screenshot',png(width,240),shot,capture_id=cid)
  return [dom,shot]
 def complete_repair(self):
  self.d['evidence'].append(artifact(self.w,'index.html','source',self.d,'SRC'))
  ids=[]
  for lang in ['de','tr']:
   for width in [320,375,768,1024,1440]:ids+=self.browser(width,lang)
  self.save('e/tests.json','test_log',{'tests':[{'name':'synthetic source case','status':'PASS','observed':'Authored unit fixture only.'}],'contrast_pairs':[{'foreground':'#000000','background':'#ffffff','minimum':4.5}]},'QA')
  self.save('e/keys.json','interaction_log',{'tests':[{'name':'synthetic keyboard case','status':'PASS','observed':'Authored test fixture; no real browser claim.'}]},'KEY')
  self.save('e/review.json','design_review',{'review_mode':'self-critique','observations':['The fixture contains one heading; this is not a visual quality claim.'],'artifact_ids':['SRC',ids[1]]},'REVIEW')
  for h in self.d['team']:
   h.update(status='DONE',recommendation='Maintain fixture',reason='Contract unit exercise',tradeoff='No browser authenticity assertion',evidence_ids=['SRC'],implementation_refs=[{'evidence_id':'SRC','anchor':'<h1>Fixture'}])
  self.d['task']['features']={'images':False,'conversion':False}
  mapping={'source_truth':['REVIEW'],'implementation':['QA'],'visual_review':['REVIEW',ids[1]],'originality':['REVIEW'],'responsive_reflow':ids,'keyboard':['KEY'],'contrast':['QA'],'locale':[i for i in ids if i.startswith('D')]}
  for key,c in self.d['checks'].items():
   c.update(status='NOT_APPLICABLE',reason='Fixture has no images/transaction') if key in ['images','conversion'] else c.update(status='PASS',evidence_ids=mapping[key])
  self.d['delivery'].update(stage='RELEASE',requested_status='READY_FOR_OWNER_APPROVAL')
 def test_honest_partial_is_review_only(self):self.assertEqual(assess(self.d,self.w)['release_status'],'REVIEW_ONLY')
 def test_integrity_complete_fixture(self):
  self.complete_repair();self.assertEqual(validate(self.d,self.w),[]);self.assertEqual(assess(self.d,self.w)['release_status'],'READY_FOR_OWNER_APPROVAL');self.assertTrue(assess(self.d,self.w)['integrity_only'])
 def test_v20_cannot_certify(self):self.assertIn('2.1',' '.join(validate({'schema_version':'2.0'},self.w)))
 def test_nonexistent_path(self):
  self.d['evidence']=[{'id':'fake','kind':'browser_screenshot','path':'missing.png','sha256':'0'*64,'observed_at':'2026-11-17T12:00:00+00:00','run_id':'x'}];self.assertIn('does not exist',' '.join(validate(self.d,self.w)))
 def test_unresolved_id_even_in_prototype(self):
  self.d['checks']['implementation']={'status':'PASS','evidence_ids':['unknown']};self.assertIn('unresolved',' '.join(validate(self.d,self.w)))
 def test_empty_pass_is_not_accepted(self):
  self.d['checks']['implementation']={'status':'PASS','evidence_ids':[]};self.assertIn('evidence_ids required',' '.join(validate(self.d,self.w)))
 def test_hash_tampering(self):
  self.save('proof.json','test_log',{'tests':[]},'x');(self.w/'proof.json').write_text('{}');self.assertIn('SHA-256 mismatch',' '.join(validate(self.d,self.w)))
 def test_absolute_path_rejected(self):
  with self.assertRaises(ValueError):artifact(self.w,str(self.w/'index.html'),'source',self.d,'x')
 def test_parent_escape_rejected(self):
  with self.assertRaises(ValueError):artifact(self.w,'../outside','source',self.d,'x')
 def test_symlink_escape_rejected(self):
  with tempfile.TemporaryDirectory() as other:
   p=Path(other)/'secret';p.write_text('x');(self.w/'link').symlink_to(p)
   with self.assertRaises(ValueError):artifact(self.w,'link','source',self.d,'x')
 def test_source_change_invalidates_claim(self):
  self.complete_repair();(self.w/'index.html').write_text('changed');self.assertIn('source changed',' '.join(validate(self.d,self.w)))
 def test_stale_evidence_after_reseal(self):
  self.complete_repair();(self.w/'index.html').write_text('<html lang="de"><h1>Changed</h1></html>');self.d['project']['source']=source_state(self.w,['index.html']);self.assertIn('stale evidence',' '.join(validate(self.d,self.w)))
 def test_screenshot_is_not_text(self):
  self.save('fake.png','browser_screenshot',b'not an image','fake',capture_id='x');self.assertIn('PNG/JPEG',' '.join(validate(self.d,self.w)))
 def test_tiny_screenshot_not_full_viewport(self):
  self.complete_repair();rec=next(x for x in self.d['evidence'] if x['id']=='S320-de');(self.w/rec['path']).write_bytes(png(1,1));from studio_contract import sha;rec['sha256']=sha(self.w/rec['path']);self.assertIn('too small',' '.join(validate(self.d,self.w)))
 def test_missing_viewport_case(self):
  self.complete_repair();self.d['checks']['responsive_reflow']['evidence_ids'].remove('D320-de');self.assertIn('missing actual viewport',' '.join(validate(self.d,self.w)))
 def test_missing_locale_case(self):
  self.complete_repair();self.d['checks']['responsive_reflow']['evidence_ids']=[i for i in self.d['checks']['responsive_reflow']['evidence_ids'] if not i.endswith('-tr')];self.assertIn('missing actual viewport',' '.join(validate(self.d,self.w)))
 def test_wrong_capture_pair(self):
  self.complete_repair();next(x for x in self.d['evidence'] if x['id']=='S320-de')['capture_id']='wrong';self.assertIn('paired screenshot',' '.join(validate(self.d,self.w)))
 def test_wrong_url(self):
  self.browser(320);rec=self.d['evidence'][0];q=json.loads((self.w/rec['path']).read_text());q['url']='https://other.test/';(self.w/rec['path']).write_text(json.dumps(q));from studio_contract import sha;rec['sha256']=sha(self.w/rec['path']);self.assertIn('wrong target',' '.join(validate(self.d,self.w)))
 def test_overflow_cannot_pass(self):
  self.complete_repair();rec=next(x for x in self.d['evidence'] if x['id']=='D320-de');q=json.loads((self.w/rec['path']).read_text());q['document']['scroll_width']=400;(self.w/rec['path']).write_text(json.dumps(q));from studio_contract import sha;rec['sha256']=sha(self.w/rec['path']);self.assertIn('overflow',' '.join(validate(self.d,self.w)))
 def test_failed_case_cannot_support_pass(self):
  self.complete_repair();rec=next(x for x in self.d['evidence'] if x['id']=='QA');q=json.loads((self.w/rec['path']).read_text());q['tests'][0]['status']='FAIL';(self.w/rec['path']).write_text(json.dumps(q));from studio_contract import sha;rec['sha256']=sha(self.w/rec['path']);self.assertIn('contradicts PASS',' '.join(validate(self.d,self.w)))
 def test_low_contrast_cannot_pass(self):
  self.complete_repair();rec=next(x for x in self.d['evidence'] if x['id']=='QA');q=json.loads((self.w/rec['path']).read_text());q['contrast_pairs'][0]['foreground']='#bbbbbb';(self.w/rec['path']).write_text(json.dumps(q));from studio_contract import sha;rec['sha256']=sha(self.w/rec['path']);self.assertIn('pair fails',' '.join(validate(self.d,self.w)))
 def test_unknown_read_claim(self):
  self.d['research']['read_ids']=['invented'];self.assertIn('read claim',' '.join(validate(self.d,self.w)))
 def test_audit_keeps_all_specialists(self):
  r=route('Gasthaus Weingut emotion typography colors and booking audit',kind='audit');self.assertEqual(set(r['team']),set(ALL_ROLES));self.assertTrue(r['flags']['hospitality'])
 def test_explicit_roles_additive(self):self.assertIn('color-director',route('button repair',kind='repair',required_roles=['color-director'])['team'])
 def test_no_catalog_dump(self):
  r=route('hotel website');self.assertEqual(len(r['read_first']),3);self.assertFalse(any(p.endswith('.json') for p in r['read_first']))
 def test_repair_does_not_require_27_or_alternatives(self):self.assertEqual(validate(self.d,self.w),[])
 def test_new_site_needs_alternatives(self):
  self.d['task']['kind']='new-site';self.d['route']=route(self.d['task']['brief'],kind='new-site');self.assertIn('three structural',' '.join(validate(self.d,self.w)))
 def test_core_cannot_be_na(self):
  self.d['checks']['responsive_reflow']={'status':'NOT_APPLICABLE','reason':'not convenient'};self.assertIn('applicability',' '.join(validate(self.d,self.w)))
 def test_open_p1_blocks_ready(self):
  self.complete_repair();self.d['issues']=[{'id':'x','severity':'P1','status':'OPEN'}];self.assertNotEqual(assess(self.d,self.w)['release_status'],'READY_FOR_OWNER_APPROVAL')
 def test_pending_role_blocks_ready(self):
  self.complete_repair();self.d['team'][0]['status']='NOT_RUN';self.assertNotEqual(assess(self.d,self.w)['release_status'],'READY_FOR_OWNER_APPROVAL')
 def test_role_needs_implementation_anchor(self):
  self.complete_repair();h=next(x for x in self.d['team'] if x['role']=='interaction-engineer');h['implementation_refs']=[];self.assertIn('implementation anchors',' '.join(validate(self.d,self.w)))
 def test_false_anchor_rejected(self):
  self.complete_repair();self.d['team'][0]['implementation_refs'][0]['anchor']='does-not-exist';self.assertIn('anchor missing',' '.join(validate(self.d,self.w)))
 def test_owned_css_must_be_sealed(self):
  (self.w/'style.css').write_text('body{color:black}');(self.w/'index.html').write_text('<html lang="de"><head><link rel="stylesheet" href="style.css"></head><h1>X</h1></html>');self.d['project']['source']=source_state(self.w,['index.html']);self.assertIn('omits owned CSS/JS',' '.join(validate(self.d,self.w)))
 def test_transitive_js_import_is_inventoried(self):
  (self.w/'main.js').write_text('import "./booking.js";');(self.w/'booking.js').write_text('export const enabled = true;');(self.w/'index.html').write_text('<html lang="de"><script type="module" src="main.js"></script><h1>Fixture</h1></html>');self.d['project']['source']=source_state(self.w,['index.html','main.js']);self.assertIn('omits owned CSS/JS',' '.join(validate(self.d,self.w)))
 def test_transitive_css_import_and_url_are_inventoried(self):
  from site_qa import local_dependencies
  (self.w/'style.css').write_text('@import "theme.css"; body{background:url("art.svg")}');(self.w/'theme.css').write_text('@import url("style.css");');(self.w/'art.svg').write_text('<svg/>');(self.w/'index.html').write_text('<html><link rel="stylesheet" href="style.css"></html>');self.assertEqual(set(local_dependencies(self.w/'index.html',self.w)),{'style.css','theme.css','art.svg'})
 def test_full_transitive_source_change_invalidates(self):
  (self.w/'main.js').write_text('import "./booking.js";');(self.w/'booking.js').write_text('export const enabled=true;');self.d['project']['source']=source_state(self.w,['index.html','main.js','booking.js']);(self.w/'booking.js').write_text('throw new Error("broken");');self.assertIn('source changed',' '.join(validate(self.d,self.w)))
 def test_truncated_png_header_is_not_a_screenshot(self):
  from studio_contract import sha
  self.complete_repair()
  for rec in self.d['evidence']:
   if rec['kind']=='browser_screenshot':
    (self.w/rec['path']).write_bytes(b'\x89PNG\r\n\x1a\n'+b'\0'*8+struct.pack('>II',1440,720)+b'\0');rec['sha256']=sha(self.w/rec['path'])
  self.assertNotEqual(assess(self.d,self.w)['release_status'],'READY_FOR_OWNER_APPROVAL')
 def test_unsealed_copied_source_cannot_anchor_implementation(self):
  self.complete_repair();(self.w/'copy.html').write_text('<h1>Phantom</h1>');from studio_contract import sha
  rec=next(x for x in self.d['evidence'] if x['id']=='SRC');rec.update(path='copy.html',sha256=sha(self.w/'copy.html'))
  for h in self.d['team']:h['implementation_refs']=[{'evidence_id':'SRC','anchor':'<h1>Phantom'}]
  self.assertIn('not an inventoried source',' '.join(validate(self.d,self.w)))
 def test_explicit_locale_paths_pass_and_wrong_site_does_not(self):
  from studio_contract import sha
  self.complete_repair();self.d['project']['url']='https://example.test/de/';self.d['project']['routes']=[{'url':'https://example.test/'+l+'/','lang':l} for l in ['de','tr']]
  for rec in self.d['evidence']:
   if rec['kind']=='browser_dom':
    q=json.loads((self.w/rec['path']).read_text());q['url']='https://example.test/'+q['lang']+'/';(self.w/rec['path']).write_text(json.dumps(q));rec['sha256']=sha(self.w/rec['path'])
  self.assertEqual(validate(self.d,self.w),[])
  self.d['project']['routes'][1]['url']='https://wrong.test/tr/';self.assertIn('wrong target URL',' '.join(validate(self.d,self.w)))
 def test_locale_check_requires_every_requested_route(self):
  self.complete_repair();self.d['checks']['locale']['evidence_ids']=['D320-de'];self.assertIn('locale: required',' '.join(validate(self.d,self.w)))
 def test_loaded_decorative_empty_alt_is_valid(self):
  from studio_contract import sha
  self.complete_repair();self.d['task']['features']['images']=True;self.d['checks']['images']={'status':'PASS','evidence_ids':['D320-de']};rec=next(x for x in self.d['evidence'] if x['id']=='D320-de');q=json.loads((self.w/rec['path']).read_text());q['images']=[{'src':'art.png','loaded':True,'alt':'','decorative':True}];(self.w/rec['path']).write_text(json.dumps(q));rec['sha256']=sha(self.w/rec['path']);self.assertEqual(validate(self.d,self.w),[])
 def test_broken_decorative_still_fails_loading(self):
  from studio_contract import sha
  self.complete_repair();self.d['task']['features']['images']=True;self.d['checks']['images']={'status':'PASS','evidence_ids':['D320-de']};rec=next(x for x in self.d['evidence'] if x['id']=='D320-de');q=json.loads((self.w/rec['path']).read_text());q['images']=[{'src':'art.png','loaded':False,'alt':'','decorative':True}];(self.w/rec['path']).write_text(json.dumps(q));rec['sha256']=sha(self.w/rec['path']);self.assertIn('unloaded image',' '.join(validate(self.d,self.w)))
 def test_source_qa_finds_anchor_and_alt(self):
  (self.w/'index.html').write_text('<html lang="de"><h1>x</h1><a href="#absent">Go</a><img src="x.jpg"></html>');codes=[x['code'] for x in scan(self.w/'index.html',self.w)['findings']];self.assertIn('MISSING_ANCHOR',codes);self.assertIn('IMAGE_ALT',codes)
 def test_malformed_input_fails_closed(self):
  for bad in [[],None,{'schema_version':'2.1'},dict(self.d,checks=[]),dict(self.d,project=None)]:self.assertTrue(validate(bad,self.w))
 def test_missing_kind_does_not_shrink_gates(self):
  self.d['task']['kind']=None;self.assertIn('explicit valid task',' '.join(validate(self.d,self.w)))
 def test_verify_requires_workspace(self):
  self.complete_repair();self.assertIn('workspace required',' '.join(validate(self.d)))
 def test_wordpress_target_adds_editor_gates(self):
  self.d['task']['target']='wordpress';self.d['route']=route(self.d['task']['brief'],kind='repair',target='wordpress');self.assertIn('wp_roundtrip',' '.join(validate(self.d,self.w)))
 def test_wrong_wp_export_scope(self):self.assertTrue(wp_check({'site_id':2,'blocks':[]},['core/paragraph'],1))
 def test_wp_html_layout_rejected(self):self.assertIn('uneditable',' '.join(wp_check({'site_id':1,'blocks':[{'blockName':'core/html','attrs':{}}]},['core/html'],1)))
 def test_wp_native_tree_passes_offline_only(self):self.assertEqual(wp_check({'site_id':1,'blocks':[{'blockName':'core/paragraph','attrs':{}}]},['core/paragraph'],1),[])
 def test_wcag_math(self):self.assertAlmostEqual(contrast('#000000','#ffffff'),21)
 def test_cli_does_not_overwrite_existing_manifest(self):
  p=self.w/'manifest.json';p.write_text('{}');r=subprocess.run([sys.executable,str(ROOT/'scripts/studio.py'),'init','--brief','repair','--kind','repair','--source','index.html','--name','x','--purpose','y','--run-id','z','--author','tester','--workspace',str(self.w),'--manifest',str(p)],capture_output=True,text=True);self.assertEqual(r.returncode,2);self.assertEqual(p.read_text(),'{}')
if __name__=='__main__':unittest.main(verbosity=2)
