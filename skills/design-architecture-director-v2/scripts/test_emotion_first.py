#!/usr/bin/env python3
"""Offline regression tests for emotion-first workflow and structure."""
import sys,json,copy,unittest
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parent))
from validate_emotion_plan import validate
ROOT=Path(__file__).resolve().parents[1]
class TestEmotion(unittest.TestCase):
 @classmethod
 def setUpClass(cls):cls.plan=json.loads((ROOT/'examples/desert-emotion-plan.json').read_text())
 def test_sample(self):self.assertEqual(validate(self.plan),[])
 def test_missing_transformation(self):
  d=copy.deepcopy(self.plan);del d['emotional_promise']['transformation_after'];self.assertTrue(validate(d))
 def test_two_routes(self):
  d=copy.deepcopy(self.plan);d['directions']=d['directions'][:2];self.assertTrue(validate(d))
 def test_repeated_direction(self):
  d=copy.deepcopy(self.plan);d['directions'][2]['emotional_mechanism']=d['directions'][1]['emotional_mechanism'];self.assertTrue(validate(d))
 def test_missing_proof(self):
  d=copy.deepcopy(self.plan);del d['scenes'][2]['proof'];self.assertTrue(validate(d))
 def test_unsupported_evidence(self):
  d=copy.deepcopy(self.plan);d['scenes'][0]['evidence_status']='SCIENTIFICALLY_PROVEN';self.assertTrue(validate(d))
 def test_uniform_media(self):
  d=copy.deepcopy(self.plan)
  for s in d['scenes']:s['dominant_medium']='poster'
  self.assertTrue(validate(d))
 def test_uniform_headlines(self):
  d=copy.deepcopy(self.plan)
  for s in d['scenes']:s['headline_mode']='poster-display'
  self.assertTrue(validate(d))
 def test_no_reassurance(self):
  d=copy.deepcopy(self.plan);d['scenes']=[s for s in d['scenes'] if s['scene_role']!='reassure'];self.assertTrue(validate(d))
 def test_no_decision(self):
  d=copy.deepcopy(self.plan)
  for s in d['scenes']:
   if s['scene_role']=='decide':s['scene_role']='orient'
   if s['scene_role']=='compare':s['scene_role']='humanize'
  self.assertTrue(validate(d))
 def test_no_test_fabrication(self):
  d=copy.deepcopy(self.plan);d['verification']['audience_interviews']='CERTIFIED';self.assertTrue(validate(d))
 def test_research_docs_are_original(self):
  docs=list((ROOT/'references/emotion-intelligence/sources').glob('EMO-*.md'))
  self.assertGreaterEqual(len(docs),13)
  for f in docs:self.assertIn('Source URL:',f.read_text())
 def test_priority_in_skill(self):
  s=(ROOT/'SKILL.md').read_text();self.assertIn('EMOTION-FIRST DESIGN GATE',s);self.assertIn('references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md',s)
if __name__=='__main__':unittest.main(verbosity=2)
