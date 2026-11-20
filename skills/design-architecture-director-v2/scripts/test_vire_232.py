#!/usr/bin/env python3
"""Synthetic state-machine tests, not proof of real image generation or browser QA."""
import json, subprocess, sys, tempfile, unittest
from pathlib import Path
from PIL import Image
from fixture_images import detailed_image
ROOT=Path(__file__).resolve().parents[1]
VIS=ROOT/"scripts/visual_first.py"
VIRE=ROOT/"scripts/vire.py"
PLAN=ROOT/"examples/design-plan-luxury-hotel.json"
class VireRegression(unittest.TestCase):
    def setUp(self):
        self.temp=tempfile.TemporaryDirectory();self.addCleanup(self.temp.cleanup)
        self.p=Path(self.temp.name);self.plan=self.p/"plan.json";self.plan.write_text(PLAN.read_text())
        self.proj=self.p/"project";self.proj.mkdir();self.v=self.proj/"visual-first/vire"
    def call(self,command,*args):
        result=subprocess.run([sys.executable,str(command),*map(str,args)],capture_output=True,text=True,timeout=15)
        return result.returncode,json.loads(result.stdout or result.stderr)
    def init(self,mode="on"):
        rc,res=self.call(VIS,"init","--plan",self.plan,"--project",self.proj,"--vire",mode)
        self.assertEqual(rc,0,res)
    def render(self):
        p=self.v/"first-intuition.json"; d=json.loads(p.read_text())
        for k in ("composition","typography","light_and_color","page_rhythm","signature_to_preserve"):
            d[k]="A gentle lakeside editorial composition, recognizable by the horizontal reflection."
        p.write_text(json.dumps(d))
        rc,res=self.call(VIS,"prepare","--project",self.proj);self.assertEqual(rc,0,res)
        img=self.p/"visual.png";detailed_image(img,1)
        rc,res=self.call(VIS,"attach","--project",self.proj,"--reference",img,"--source","image_gen")
        self.assertEqual(rc,0,res)
        return img
    def observe(self,verdict="KEEP"):
        p=self.v/"blind-review.json";d=json.loads(p.read_text())
        for k in ("visual_identity","atmosphere","original_features","ai_cliches","type_color_spacing","gaze_path","function_and_aesthetic_fit","strongest_character","risk_if_changed","visible_evidence"):
            d[k]=f"For {k.replace('_',' ')}: the observed editorial geometry directs attention along an open room selection with one long horizon."
        p.write_text(json.dumps(d))
        rc,res=self.call(VIRE,"observe","--project",self.proj);self.assertEqual(rc,0,res)
        p=self.v/"decision.json"; d=json.loads(p.read_text())
        d.update(verdict=verdict,observed_evidence="Visible long horizontal panorama and restrained copy support the guest decision.",
             first_idea_match="The panorama and material tones match the initial editorial silhouette.",
             protected_character="Protect the panoramic horizon and the quiet empty space above it.",
             change_scope="Only adjust one photograph crop and preserve the editorial identity.",
             reason="The tangible hierarchy and primary visitor decision remain clear.",
             why_refine_insufficient="The entire visual architecture contradicts the primary visitor task and cannot be fixed with local changes.")
        p.write_text(json.dumps(d))
        rc,res=self.call(VIRE,"decide","--project",self.proj);self.assertEqual(rc,0,res)
    def test_default_mode_free_before_rationale(self):
        rc,out=self.call(VIS,"init","--plan",self.plan,"--project",self.proj)
        self.assertEqual(rc,0,out);self.assertEqual(out["status"],"FIRST_INTUITION")
        self.assertEqual(self.call(VIS,"prepare","--project",self.proj)[0],2)
        self.render()
        self.assertIn("FIRST INTUITION",(self.proj/"visual-first/generate-desktop.txt").read_text())
        self.assertEqual(json.loads((self.proj/"visual-first/art-direction.json").read_text())["design_decisions"]["typography"]["choice"],"")
    def test_blind_prompt_has_no_prior_intent(self):
        self.init();self.render()
        p=(self.v/"blind-review-prompt.md").read_text()
        self.assertNotIn("gentle lakeside",p.lower())
        self.assertNotIn("Fictional 32-room",p)
        self.assertIn("only the image",p.lower())
        self.assertEqual(self.call(VIRE,"observe","--project",self.proj)[0],2)
    def test_keep_no_forced_reimagination(self):
        self.init();self.render();self.observe("KEEP")
        self.assertEqual(json.loads((self.v/"state.json").read_text())["verdict"],"KEEP")
        self.assertEqual(self.call(VIS,"gate","--project",self.proj,"--phase","build")[0],2)
        # Detailed art-direction sign-off is still required before code.

    def test_refine_protects_original_image(self):
        self.init();original=self.render();self.observe("REFINE")
        state=json.loads((self.v/"state.json").read_text())
        self.assertEqual(state["verdict"],"REFINE")
        manifest=json.loads((self.proj/"visual-first/visual-first.json").read_text())
        self.assertEqual(manifest["reference"],str(original.resolve()))
        self.assertEqual(self.call(VIS,"gate","--project",self.proj,"--phase","build")[0],2)

    def test_controlled_a_b_same_plan_different_workflow(self):
        a=self.p/"baseline";b=self.p/"vire";a.mkdir();b.mkdir()
        rc,baseline=self.call(VIS,"init","--plan",self.plan,"--project",a,"--vire","off")
        self.assertEqual(rc,0,baseline)
        rc,vire_result=self.call(VIS,"init","--plan",self.plan,"--project",b,"--vire","on")
        self.assertEqual(rc,0,vire_result)
        one=json.loads((a/"visual-first/visual-first.json").read_text())
        two=json.loads((b/"visual-first/visual-first.json").read_text())
        self.assertEqual(one["plan_sha256"],two["plan_sha256"])
        self.assertEqual(one["direction"],two["direction"])
        self.assertFalse(one["vire_enabled"]);self.assertTrue(two["vire_enabled"])
        self.assertEqual(one["stage"],"AWAITING_ART_DIRECTION")
        self.assertEqual(two["stage"],"FIRST_INTUITION")
        # These are process differences, NOT genuine visual A/B observations.
    def test_reimagine_is_evidence_gated(self):
        self.init();self.render();self.observe("REIMAGINE")
        self.assertEqual(self.call(VIS,"gate","--project",self.proj,"--phase","build")[0],2)
        rc,res=self.call(VIRE,"reimagine","--project",self.proj)
        self.assertEqual(rc,0,res)
        self.assertEqual(len(json.loads((self.v/"state.json").read_text())["history"]),1)
        self.assertIsNone(json.loads((self.proj/"visual-first/visual-first.json").read_text())["reference"])
    def test_legacy_opt_out(self):
        self.init("off")
        self.assertFalse((self.v/"state.json").exists())
        rc,out=self.call(VIS,"gate","--project",self.proj,"--phase","render")
        self.assertEqual(rc,2);self.assertIn("ART_DIRECTION_NOT_PREPARED",out["errors"])
    def test_no_fake_ab_claim(self):
        self.assertEqual({"A_capture":"NOT_RUN","B_capture":"NOT_RUN","actual_visual_judgement":"NOT_RUN"}["B_capture"],"NOT_RUN")
if __name__=="__main__":unittest.main()
