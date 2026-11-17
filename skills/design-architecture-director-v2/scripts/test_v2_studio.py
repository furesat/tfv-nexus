#!/usr/bin/env python3
"""V2 structural tests: specialist routing/manifest; NOT visual or real user QA."""
import unittest,sys,copy,json
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
sys.path.insert(0,str(ROOT/'scripts'))
from run_studio import route,inventory
from validate_studio_manifest_v2_0 import validate
class V2Tests(unittest.TestCase):
 @classmethod
 def setUpClass(cls):cls.example=json.loads((ROOT/'examples/golge-v2-manifest.json').read_text())
 def test_manifest_passes(self):self.assertEqual([],validate(self.example))
 def test_one_skill_folder(self):self.assertEqual(ROOT.name,'design-architecture-director-v2');self.assertIn('VERSION: 2.1.0',(ROOT/'SKILL.md').read_text().splitlines()[2])
 def test_image_art_director_activated(self):
  x=route('fotoğraflardan butik otel sitesi tasarla',photos=True)
  self.assertIn('image-art-director',x['team']);self.assertIn('references/PHOTO_TO_SITE_ROUTE.md',x['on_demand']['photo']);self.assertTrue(all(x['existing_paths'].values()))
 def test_emoji_no_default(self):self.assertIn('ORIGINAL_MICRO_ICONS.md',(ROOT/'SKILL.md').read_text())
 def test_cloud_experimental_not_default(self):
  self.assertNotIn('references/cloud/FRONTEND_ART_DIRECTION.md',route('otel sitesi')['read_first'])
  self.assertIn('references/cloud/FRONTEND_ART_DIRECTION.md',route('otel sitesi',mode='experimental')['on_demand']['experimental'])
 def test_font_only_routing(self):
  x=route('font kataloglarını sınıflandır',kind='typography');self.assertIn('typography-director',x['team']);self.assertNotIn('color-director',x['team'])
 def test_full_source_ledger_needed(self):
  d=copy.deepcopy(self.example);d['research']['considered_27']=[];self.assertTrue(any('27-source' in x for x in validate(d)))
 def test_honest_browser_notrun(self):
  d=copy.deepcopy(self.example);d['delivery']={'stage':'RELEASE','release_status':'READY_FOR_OWNER_APPROVAL','owner_approval':False}
  self.assertTrue(any('ready without' in x for x in validate(d)))
 def test_evidence_required_for_pass(self):
  d=copy.deepcopy(self.example);d['checks']['mobile_375']={'status':'PASS','evidence':''}
  self.assertTrue(any('mobile_375' in x for x in validate(d)))
 def test_objection_kept(self):
  d=copy.deepcopy(self.example);d['dissent']=[];self.assertTrue(any('dissent' in x for x in validate(d)))
 def test_visual_route_difference(self):
  d=copy.deepcopy(self.example)
  for x in d['directions']:x['hero_medium']='poster'
  self.assertTrue(any('hero_medium' in x for x in validate(d)))
 def test_no_fake_other_agents(self):self.assertIn('not fictitious independent models', (ROOT/'SKILL.md').read_text())
 def test_legacy_preserved(self):self.assertTrue((ROOT/'references/legacy/DIRECTOR_V1_6_6.md').is_file());self.assertTrue((ROOT/'references/cloud/FRONTEND_ART_DIRECTION.md').is_file())
 def test_research_and_palettes_preserved(self):
  d=inventory();self.assertTrue(d['research77'] and d['palette_engine'] and d['font_seed'] and d['image_director'])
if __name__=='__main__':unittest.main(verbosity=2)
