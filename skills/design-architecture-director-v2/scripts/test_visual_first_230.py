#!/usr/bin/env python3
"""Regression tests for visually-led art direction, real image and iterative comparison."""
import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path
from PIL import Image
from fixture_images import detailed_image

BASE=Path(__file__).resolve().parents[1]
CLI=BASE/"scripts/visual_first.py"
PLAN=BASE/"examples/design-plan-luxury-hotel.json"
AREAS=("composition","typography","color","copy","imagery",
       "spacing","surfaces","iconography","interaction","motion")

class VisualFirstContractTests(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.project=Path(self.tmp.name)
        self.plan=self.project/"design-plan.json"
        self.plan.write_text(PLAN.read_text(encoding="utf8"),encoding="utf8")
        self.site=self.project/"site"
        self.site.mkdir()
        (self.site/"index.html").write_text("<main><h1>FALTE / WIEN</h1></main>",encoding="utf8")

    def run_cli(self,*args):
        p=subprocess.run([sys.executable,str(CLI),*map(str,args)],
                         capture_output=True,text=True,timeout=25)
        return p.returncode,json.loads(p.stdout or p.stderr)

    def init(self):
        rc,j=self.run_cli("init","--plan",self.plan,"--project",self.project,"--vire","off")
        self.assertEqual(rc,0,j)

    def complete_direction(self):
        path=self.project/"visual-first/art-direction.json"
        data=json.loads(path.read_text())
        for k in data["intent"]:
            data["intent"][k]=f"For {k.replace('_',' ')}: a material-led experience moves from surprise to trust with deliberate theatrical light."
        for k,row in data["research_review"].items():
            row["status"]="APPLIED"
            row["decision_impact"]=f"The {k} source changes how this project's visual scenes express true materials."
            row["limitations"]=f"The {k} source cannot scientifically certify personal beauty or conversion."
        for k,row in data["design_decisions"].items():
            row.update({
              "choice":f"Use a custom brand-specific {k} rhythm with intentional variation.",
              "emotion":f"{k}: Create tangible intimacy with a distinct sensory tension and visual relief.",
              "beauty_rationale":f"{k}: Reflect directional light across a crafted visual rhythm; reject easy decoration.",
              "brand_specificity":f"{k}: Tie the aesthetic to the studio's material, clients and atmosphere.",
              "rejected_convention":f"{k}: Generic symmetrical card grid and generic safe decoration.",
              "rejection_reason":f"{k}: It flattens the studio's material and lacks a distinctive visual gesture.",
              "implementation":f"{k}: Build an original responsive composition using semantic CSS and genuine assets.",
              "self_critique":f"{k}: Risks visual fatigue; check rhythm, legibility and hierarchy in screenshots.",
              "basis":"ARTISTIC_JUDGMENT",
            })
        data["icon_policy"]={
          "mode":"NONE",
          "visual_language":"No icons are needed; typographic labels preserve this visual atmosphere.",
          "how_originality_will_be_checked":"Check the rendered UI and scan source for emoji or stock icons."
        }
        data["accountability"]["why_beauty_leads"]="Emotional response, spatial tension and materiality define the artistic choices."
        data["accountability"]["tradeoffs_that_preserve_truth_accessibility_and_conversion"]="Use legible type, real actions and truthful proof without turning accessibility into a visual template."
        path.write_text(json.dumps(data,ensure_ascii=False),encoding="utf8")
        return path

    def prepared_reference(self):
        self.init()
        self.complete_direction()
        rc,j=self.run_cli("prepare","--project",self.project)
        self.assertEqual(rc,0,j)
        ref=self.project/"visual.png"
        detailed_image(ref,1)
        rc,j=self.run_cli("attach","--project",self.project,
                          "--reference",ref,"--source","image_gen")
        self.assertEqual(rc,0,j)
        return ref

    def test_no_art_direction_stops_render(self):
        self.init()
        rc,j=self.run_cli("gate","--project",self.project,"--phase","render")
        self.assertEqual(rc,2,j)
        self.assertIn("ART_DIRECTION_NOT_PREPARED",j["errors"])
        rc,j=self.run_cli("prepare","--project",self.project)
        self.assertEqual(rc,2,j)
        self.assertGreater(len(j["errors"]),5)

    def test_full_art_direction_allows_build(self):
        self.prepared_reference()
        for phase in ("render","build"):
            rc,j=self.run_cli("gate","--project",self.project,"--phase",phase)
            self.assertEqual(rc,0,j)
        generated=(self.project/"visual-first/generate-desktop.txt").read_text()
        self.assertIn("No emoji",generated)
        self.assertIn("TYPOGRAPHY:",generated)

    def test_changes_to_art_direction_invalidate_image(self):
        self.prepared_reference()
        path=self.project/"visual-first/art-direction.json"
        path.write_text(path.read_text()+"\n")
        rc,j=self.run_cli("gate","--project",self.project,"--phase","build")
        self.assertEqual(rc,2,j)
        self.assertIn("ART_DIRECTION_CHANGED_REPREPARE",j["errors"])

    def test_plan_change_invalidates_image(self):
        self.prepared_reference()
        self.plan.write_text(self.plan.read_text()+"\n")
        rc,j=self.run_cli("gate","--project",self.project,"--phase","build")
        self.assertEqual(rc,2,j)
        self.assertEqual(j["status"],"ERROR")

    def test_two_screenshots_and_repair_are_required(self):
        self.prepared_reference()
        capture="Chromium locally captured project homepage at a 1440x900 viewport."
        first=self.project/"first.png"
        detailed_image(first,2)
        rc,j=self.run_cli("compare","--project",self.project,"--actual",first,
                           "--capture-details",capture,"--site-root",self.site)
        self.assertEqual(rc,0,j)
        rc,j=self.run_cli("gate","--project",self.project,"--phase","release","--site-root",self.site)
        self.assertEqual(rc,2,j)
        self.assertIn("MISSING_VISUAL_REPAIR_ITERATION",j["errors"])
        second=self.project/"second.png"
        (self.site/"index.html").write_text("<main class='rebuilt'><h1>FALTE / WIEN</h1><p>Handmade light.</p></main>",encoding="utf8")
        detailed_image(second,3)
        rc,j=self.run_cli("compare","--project",self.project,"--actual",second,
                           "--capture-details",capture,"--site-root",self.site)
        self.assertEqual(rc,0,j)
        rc,j=self.run_cli("review","--project",self.project,"--decision","approve",
                           "--notes","Visual rhythm and text proportions were inspected in the second screenshot.",
                           "--changes","Adjusted gallery scale, typography position and light/dark rhythm.")
        self.assertEqual(rc,0,j)
        rc,j=self.run_cli("gate","--project",self.project,"--phase","release","--site-root",self.site)
        self.assertEqual(rc,0,j)
        self.assertTrue((self.project/"visual-first/diff-desktop-round-01.png").exists())
        self.assertTrue((self.project/"visual-first/diff-desktop-round-02.png").exists())
        rc,j=self.run_cli("gate","--project",self.project,"--phase","release","--site-root",self.site,
                           "--require-human")
        self.assertEqual(rc,2,j)
        self.assertIn("HUMAN_REVIEW_NOT_INDEPENDENTLY_VERIFIABLE",j["errors"])

    def test_reusing_the_same_screenshot_does_not_count_as_repair(self):
        self.prepared_reference()
        first=self.project/"first.png"
        detailed_image(first,2)
        details="Chromium screenshot at 1440 by 900 from tested static local page."
        self.run_cli("compare","--project",self.project,"--actual",first,
                     "--capture-details",details,"--site-root",self.site)
        (self.site/"index.html").write_text("<main><h1>Updated!</h1></main>",encoding="utf8")
        rc,j=self.run_cli("compare","--project",self.project,"--actual",first,
                           "--capture-details",details,"--site-root",self.site)
        self.assertEqual(rc,2,j)
        self.assertIn("Repeated screenshot",j["error"])

    def test_matching_artboard_bytes_are_not_approved(self):
        # 1.0.1: the artboard itself is refused already at compare, not only at approval.
        ref=self.prepared_reference()
        details="Chromium screenshot at 1440 by 900 from tested static local page."
        rc,j=self.run_cli("compare","--project",self.project,"--actual",ref,
                           "--capture-details",details,"--site-root",self.site)
        self.assertEqual(rc,2,j)
        self.assertTrue(any("SCREENSHOT_IS_THE_ARTBOARD" in e for e in j["errors"]))

    def test_emoji_blocks_release(self):
        self.prepared_reference()
        (self.site/"index.html").write_text('<main><p>Look 😀</p></main>',encoding="utf8")
        rc,j=self.run_cli("gate","--project",self.project,"--phase","release","--site-root",self.site)
        self.assertEqual(rc,2,j)
        self.assertTrue(any("FORBIDDEN_UI_ICON" in issue for issue in j["errors"]))

    def test_public_process_labels_block_release(self):
        self.prepared_reference()
        (self.site/"index.html").write_text(
            '<main><p data-en="AN ORIGINAL VISUAL METAPHOR. NO AUDIO ANALYSIS.">AN ORIGINAL VISUAL METAPHOR. NO AUDIO ANALYSIS.</p></main>',
            encoding="utf8")
        rc,j=self.run_cli("gate","--project",self.project,"--phase","release","--site-root",self.site)
        self.assertEqual(rc,2,j)
        self.assertTrue(any("FORBIDDEN_UI_ICON" in issue and "creator/QA" in issue for issue in j["errors"]))

if __name__=="__main__":
    unittest.main()
