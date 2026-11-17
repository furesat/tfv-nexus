#!/usr/bin/env python3
"""Self-contained architecture anti-clone regression tests."""
import copy,json,unittest
from pathlib import Path
from validate_directions import validate,ROOT
class TestArchitectures(unittest.TestCase):
    def setUp(self):self.sample=json.loads((ROOT/'examples/bakery-directions.json').read_text())
    def test_valid_example(self):self.assertEqual([],validate(self.sample))
    def test_three_questions_max(self):
        x=copy.deepcopy(self.sample);x['creative_brief']['questions_asked']=['a']*4
        self.assertIn('no more than three', ' '.join(validate(x)))
    def test_wrong_source(self):
        x=copy.deepcopy(self.sample);x['creative_brief']['source']='USER_CONFIRMED'
        self.assertIn('Brief provenance',' '.join(validate(x)))
    def test_same_architecture_different_text(self):
        x=copy.deepcopy(self.sample);x['directions'][1]['structured_signature']=copy.deepcopy(x['directions'][0]['structured_signature'])
        self.assertIn('cloned composition',' '.join(validate(x)))
    def test_same_spine_different_color(self):
        x=copy.deepcopy(self.sample)
        for name in ('hero_geometry','product_layout','section_flow'):
            x['directions'][1]['structured_signature'][name]=x['directions'][0]['structured_signature'][name]
        self.assertIn('cloned composition',' '.join(validate(x)))
    def test_memory_near_clone(self):
        x=copy.deepcopy(self.sample)
        mem=json.loads((ROOT/'references/PORTFOLIO_MEMORY.json').read_text())
        x['directions'][0]['structured_signature']=mem['entries'][0]['signature']
        x['chosen_direction']=x['directions'][0]['id']
        self.assertIn('Near-clone', ' '.join(validate(x)))
    def test_structural_clone_even_changed_colors(self):
        x=copy.deepcopy(self.sample)
        mem=json.loads((ROOT/'references/PORTFOLIO_MEMORY.json').read_text())
        sig=copy.deepcopy(mem['entries'][0]['signature']);sig['palette_logic']='cool-technical';sig['font_display']='some valid new font';sig['font_body']='some other valid font';sig['spatial_family']='museum'
        x['directions'][0]['structured_signature']=sig;x['chosen_direction']=x['directions'][0]['id']
        self.assertIn('Near-clone', ' '.join(validate(x)))
    def test_visual_dna_pairwise_clone(self):
        x=copy.deepcopy(self.sample)
        x['directions'][1]['visual_dna']=copy.deepcopy(x['directions'][0]['visual_dna'])
        self.assertIn('visual DNA too similar',' '.join(validate(x)))
    def test_kose_visual_dna_repeat(self):
        x=copy.deepcopy(self.sample)
        m=json.loads((ROOT/'references/PORTFOLIO_MEMORY.json').read_text())
        x['directions'][1]['visual_dna']=copy.deepcopy(m['entries'][4]['visual_dna'])
        self.assertIn('Visual DNA repeats',' '.join(validate(x)))
    def test_missing_visual_dna(self):
        x=copy.deepcopy(self.sample)
        x['directions'][0].pop('visual_dna')
        self.assertIn('Missing visual_dna',' '.join(validate(x)))
    def test_visual_dna_candidate_valid(self):
        self.assertEqual([],validate(self.sample))
    def test_missing_sketch(self):
        x=copy.deepcopy(self.sample);x['directions'][0]['wireframe'].pop('ascii_thumbnail')
        self.assertIn('missing 3-zone', ' '.join(validate(x)))
    def test_missing_wireframe(self):
        x=copy.deepcopy(self.sample);x['directions'][0].pop('wireframe')
        self.assertIn('missing 3-zone', ' '.join(validate(x)))
if __name__=='__main__':unittest.main()
